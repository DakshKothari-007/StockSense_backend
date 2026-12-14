<?php

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(200);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode([
        "status" => false,
        "message" => "Method Not Allowed. Only POST requests are allowed.",
        "data" => (object)[]
    ]);
    exit;
}

// Set timezones to Asia/Kolkata
date_default_timezone_set('Asia/Kolkata');

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../inventory/auth_helper.php";
require_once __DIR__ . "/bundle_discount_helper.php";
require_once __DIR__ . "/../includes/StockStatusHelper.php";
require_once __DIR__ . "/../includes/OfferHelper.php";
require_once __DIR__ . "/../includes/BatchHelper.php";

$pdo->exec("SET time_zone = '+05:30'");
$owner = authenticateShopOwner($pdo);
$shopOwnerId = (int)$owner["id"];

$raw = file_get_contents("php://input");
$data = json_decode($raw, true);

if (!is_array($data)) {
    http_response_code(400);
    echo json_encode([
        "status" => false,
        "message" => "Invalid JSON payload.",
        "data" => (object)[]
    ]);
    exit;
}

// 1. Determine source (app/web); bill_no is generated server-side as INV-000001 per shop
$clientBillNo = trim($data["bill_no"] ?? "");
$rawSource = strtolower(trim($data["source"] ?? ""));
if (in_array($rawSource, ["app", "web"], true)) {
    $source = $rawSource;
} elseif (stripos($clientBillNo, "WEB-") === 0) {
    $source = "web";
} else {
    $source = "app";
}

// 2. Validate sale_date
$nowTs = time();
$saleDateStr = trim($data["sale_date"] ?? "");
if ($saleDateStr === "") {
    $saleDate = date('Y-m-d H:i:s', $nowTs);
} else {
    $parsedTs = strtotime($saleDateStr);
    if ($parsedTs === false) {
        http_response_code(400);
        echo json_encode([
            "status" => false,
            "message" => "Invalid sale_date format. Expected valid datetime string.",
            "data" => (object)[]
        ]);
        exit;
    }
    // Reject future sale_date (allowing 60s clock skew)
    if ($parsedTs > ($nowTs + 60)) {
        http_response_code(400);
        echo json_encode([
            "status" => false,
            "message" => "Future sale_date is not allowed. Provided: {$saleDateStr}.",
            "data" => (object)[]
        ]);
        exit;
    }
    $saleDate = date('Y-m-d H:i:s', $parsedTs);
}

$notes = isset($data["notes"]) ? substr(trim($data["notes"]), 0, 255) : null;

// 3. Validate items
$rawItems = $data["items"] ?? null;
if (!is_array($rawItems) || empty($rawItems)) {
    http_response_code(400);
    echo json_encode([
        "status" => false,
        "message" => "The 'items' list is required and cannot be empty.",
        "data" => (object)[]
    ]);
    exit;
}

if (count($rawItems) > 100) {
    http_response_code(400);
    echo json_encode([
        "status" => false,
        "message" => "Items limit exceeded: A bill cannot have more than 100 items.",
        "data" => (object)[]
    ]);
    exit;
}

// 4. Merge duplicate product lines before stock check (Rule 3)
$mergedItems = [];
foreach ($rawItems as $idx => $item) {
    if (!is_array($item)) {
        http_response_code(400);
        echo json_encode([
            "status" => false,
            "message" => "Item at index {$idx} must be an object.",
            "data" => (object)[]
        ]);
        exit;
    }

    $productId = (int)($item["product_id"] ?? 0);
    $sku = trim($item["sku"] ?? "");
    $qty = (int)($item["quantity"] ?? 0);

    if ($productId <= 0 && $sku === "") {
        http_response_code(400);
        echo json_encode([
            "status" => false,
            "message" => "Item at index {$idx} requires a valid product_id or sku.",
            "data" => (object)[]
        ]);
        exit;
    }

    if ($qty <= 0) {
        http_response_code(400);
        echo json_encode([
            "status" => false,
            "message" => "Item quantity must be a positive integer greater than 0.",
            "data" => (object)[]
        ]);
        exit;
    }

    $key = $productId > 0 ? "id:{$productId}" : "sku:{$sku}";
    if (!isset($mergedItems[$key])) {
        $mergedItems[$key] = [
            "product_id" => $productId,
            "sku" => $sku,
            "quantity" => 0
        ];
    }
    $mergedItems[$key]["quantity"] += $qty;
}

try {
    $removedOfferIds = validate_removed_offer_ids($pdo, $shopOwnerId, $data["removed_offer_ids"] ?? null);
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    echo json_encode([
        "status" => false,
        "message" => $e->getMessage(),
        "data" => (object)[]
    ]);
    exit;
}

try {
    $pdo->beginTransaction();

    // 5. Validate products and perform atomic stock reduction
    $processedItems = [];
    $qtyByProductId = [];
    $priceByProductId = [];
    $totalCost = 0.00;
    $hasExpiryOffer = false;
    $totalAmount = 0.00;

    foreach ($mergedItems as $item) {
        // Resolve product
        if ($item["product_id"] > 0) {
            $pStmt = $pdo->prepare("SELECT id, name, sku, price, cost_price, units, expiry_date FROM products WHERE id = ? AND shop_owner_id = ? LIMIT 1");
            $pStmt->execute([$item["product_id"], $shopOwnerId]);
        } else {
            $pStmt = $pdo->prepare("SELECT id, name, sku, price, cost_price, units, expiry_date FROM products WHERE sku = ? AND shop_owner_id = ? LIMIT 1");
            $pStmt->execute([$item["sku"], $shopOwnerId]);
        }

        $product = $pStmt->fetch(PDO::FETCH_ASSOC);
        if (!$product) {
            $pdo->rollBack();
            http_response_code(404);
            $identifier = $item["product_id"] > 0 ? "ID {$item['product_id']}" : "SKU {$item['sku']}";
            echo json_encode([
                "status" => false,
                "message" => "Product with {$identifier} does not exist in your store inventory.",
                "data" => (object)[]
            ]);
            exit;
        }

        $prodId = (int)$product["id"];
        $qty = $item["quantity"];

        // Rule 1: Ignore client unit_price, use products.price from DB (or active product offer price on offer batch)
        $dbPrice = round((float)$product["price"], 2);
        $activeOffer = OfferHelper::activeOfferFor($pdo, $shopOwnerId, $product);
        $lineCost = max(0.0, (float)($product["cost_price"] ?? 0.0));
        $totalCost += round($qty * $lineCost, 2);

        // Rule 2: Atomic stock deduction
        // UPDATE products SET units = units - ? WHERE id=? AND shop_owner_id=? AND units >= ?
        $updateStmt = $pdo->prepare("UPDATE products SET units = units - ? WHERE id = ? AND shop_owner_id = ? AND units >= ?");
        $updateStmt->execute([$qty, $prodId, $shopOwnerId, $qty]);

        if ($updateStmt->rowCount() === 0) {
            // Insufficient stock -> Rollback and return detailed 400
            $currStmt = $pdo->prepare("SELECT units FROM products WHERE id = ? AND shop_owner_id = ?");
            $currStmt->execute([$prodId, $shopOwnerId]);
            $currentUnits = (int)$currStmt->fetchColumn();

            $pdo->rollBack();
            http_response_code(400);
            echo json_encode([
                "status" => false,
                "message" => "Insufficient stock for product '{$product['name']}' (SKU: {$product['sku']}). Requested: {$qty}, Available: {$currentUnits}.",
                "data" => [
                    "product_id" => $prodId,
                    "product_name" => $product["name"],
                    "sku" => $product["sku"],
                    "requested_quantity" => $qty,
                    "available_units" => $currentUnits
                ]
            ]);
            exit;
        }

        $allocations = BatchHelper::deductFifo($pdo, $shopOwnerId, $prodId, $qty);

        $offerBatchId = ($activeOffer !== null) ? ($activeOffer["batch_id"] ?? null) : null;
        $hasValidOffer = ($activeOffer !== null && (float)$activeOffer["offer_price"] < $dbPrice);
        $offerQty = 0;
        $normalBatchId = null;

        if ($hasValidOffer) {
            if ($offerBatchId !== null) {
                foreach ($allocations as $al) {
                    if ($al["batch_id"] !== null && (int)$al["batch_id"] === (int)$offerBatchId) {
                        $offerQty += (int)$al["qty"];
                    } elseif ($normalBatchId === null && $al["batch_id"] !== null) {
                        $normalBatchId = (int)$al["batch_id"];
                    }
                }
            } else {
                $offerQty = $qty;
            }
        } elseif (count($allocations) === 1 && $allocations[0]["batch_id"] !== null) {
            $normalBatchId = (int)$allocations[0]["batch_id"];
        }

        $offerQty = min($qty, max(0, $offerQty));
        $normalQty = $qty - $offerQty;

        if ($offerQty > 0 && $hasValidOffer) {
            $offerUnitPrice = (float)$activeOffer["offer_price"];
            $offerLineTotal = round($offerQty * $offerUnitPrice, 2);
            $totalAmount += $offerLineTotal;
            $hasExpiryOffer = true;
            $processedItems[] = [
                "product_id" => $prodId,
                "product_name" => $product["name"],
                "sku" => $product["sku"],
                "quantity" => $offerQty,
                "unit_price" => $offerUnitPrice,
                "original_price" => $dbPrice,
                "offer_discount_pct" => (float)$activeOffer["pct"],
                "offer_id" => (int)$activeOffer["offer_id"],
                "batch_id" => $offerBatchId,
                "line_total" => $offerLineTotal
            ];
        }

        if ($normalQty > 0) {
            $normalLineTotal = round($normalQty * $dbPrice, 2);
            $totalAmount += $normalLineTotal;
            $processedItems[] = [
                "product_id" => $prodId,
                "product_name" => $product["name"],
                "sku" => $product["sku"],
                "quantity" => $normalQty,
                "unit_price" => $dbPrice,
                "original_price" => null,
                "offer_discount_pct" => null,
                "offer_id" => null,
                "batch_id" => $normalBatchId,
                "line_total" => $normalLineTotal
            ];
        }

        $qtyByProductId[$prodId] = ($qtyByProductId[$prodId] ?? 0) + $qty;
        $priceByProductId[$prodId] = ($offerQty > 0 && $normalQty === 0 && $hasValidOffer)
            ? (float)$activeOffer["offer_price"]
            : $dbPrice;
    }

    StockStatusHelper::syncProductStatuses($pdo, array_keys($qtyByProductId));

    $discountCalc = calculate_bundle_discounts_for_items(
        $pdo,
        $shopOwnerId,
        $qtyByProductId,
        $priceByProductId,
        $removedOfferIds,
        $processedItems
    );
    $discountCalc = cap_bundle_discount_by_cost($discountCalc, $totalCost, $hasExpiryOffer);
    $subtotal = $discountCalc["subtotal"];
    $bundleDiscount = $discountCalc["bundle_discount"];
    $totalAmount = $discountCalc["total_amount"];
    $appliedOffers = $discountCalc["applied_offers"];
    $appliedOffersJson = !empty($appliedOffers) ? json_encode($appliedOffers) : null;

    // 6. Generate consecutive per-shop bill_no (INV-000001) inside the same transaction
    $ensureCounter = $pdo->prepare("
        INSERT INTO bill_counters (shop_owner_id, last_number)
        VALUES (?, 0)
        ON DUPLICATE KEY UPDATE shop_owner_id = shop_owner_id
    ");
    $ensureCounter->execute([$shopOwnerId]);

    $lockCounter = $pdo->prepare("SELECT last_number FROM bill_counters WHERE shop_owner_id = ? FOR UPDATE");
    $lockCounter->execute([$shopOwnerId]);
    $lastNum = (int)$lockCounter->fetchColumn();
    $nextNum = $lastNum + 1;

    $updateCounter = $pdo->prepare("UPDATE bill_counters SET last_number = ? WHERE shop_owner_id = ?");
    $updateCounter->execute([$nextNum, $shopOwnerId]);

    $billNo = sprintf("INV-%06d", $nextNum);
    if (strlen($billNo) > 16) {
        throw new RuntimeException("Generated bill_no exceeds 16 characters.");
    }

    // 7. Insert into sales
    $createdByStaffId = isStaffAuth($owner) ? (int)$owner["staff_id"] : null;
    $insertSale = $pdo->prepare("
        INSERT INTO sales (shop_owner_id, bill_no, source, created_by_staff_id, sale_date, total_amount, bundle_discount, applied_offers_json, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $insertSale->execute([$shopOwnerId, $billNo, $source, $createdByStaffId, $saleDate, $totalAmount, $bundleDiscount, $appliedOffersJson, $notes]);
    $saleId = (int)$pdo->lastInsertId();

    // 8. Insert into sales_items
    $insertItem = $pdo->prepare("
        INSERT INTO sales_items (sale_id, product_id, quantity, unit_price, original_price, offer_discount_pct, offer_id, batch_id, line_total)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    foreach ($processedItems as $pi) {
        $insertItem->execute([
            $saleId,
            $pi["product_id"],
            $pi["quantity"],
            $pi["unit_price"],
            $pi["original_price"],
            $pi["offer_discount_pct"],
            $pi["offer_id"],
            $pi["batch_id"] ?? null,
            $pi["line_total"]
        ]);
    }

    $pdo->commit();

    // Post-commit push notification for low-stock products (failure never affects main request)
    try {
        require_once __DIR__ . "/../includes/PushNotifier.php";
        foreach ($processedItems as $pi) {
            $pCheck = $pdo->prepare("SELECT id, name, units, min_stock_threshold FROM products WHERE id = ? AND shop_owner_id = ?");
            $pCheck->execute([$pi['product_id'], $shopOwnerId]);
            $prodRow = $pCheck->fetch(PDO::FETCH_ASSOC);
            if ($prodRow && $prodRow['min_stock_threshold'] !== null) {
                $uInfo = BatchHelper::usableUnitsForProduct($pdo, $shopOwnerId, (int)$pi['product_id']);
                $prodRow['units'] = $uInfo['usable_units'];
                if ($prodRow['units'] <= (int)$prodRow['min_stock_threshold']) {
                    PushNotifier::triggerLowStock($pdo, $shopOwnerId, $prodRow);
                }
            }
        }
    } catch (Throwable $pushEx) {
        error_log("Sale create push notification error: " . $pushEx->getMessage());
    }

    $responseData = [
        "sale_id" => $saleId,
        "bill_no" => $billNo,
        "source" => $source,
        "sale_date" => $saleDate,
        "total_items" => count($processedItems),
        "total_quantity" => array_sum(array_column($processedItems, "quantity")),
        "subtotal" => $subtotal,
        "bundle_discount" => $bundleDiscount,
        "total_amount" => $totalAmount,
        "applied_offers" => $appliedOffers,
        "notes" => $notes,
        "items" => $processedItems
    ];
    if ($createdByStaffId !== null) {
        $responseData["created_by_staff_id"] = $createdByStaffId;
        $responseData["staff_name"] = $owner["staff_name"] ?? null;
        $responseData["billed_by"] = $owner["staff_name"] ?? null;
    }

    http_response_code(201);
    echo json_encode([
        "status" => true,
        "message" => "Sale bill recorded successfully and inventory stock updated.",
        "data" => $responseData
    ]);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Sale create transaction error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        "status" => false,
        "message" => "Internal server error while creating sale bill.",
        "data" => (object)[]
    ]);
}
