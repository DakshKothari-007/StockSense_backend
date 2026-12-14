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

date_default_timezone_set('Asia/Kolkata');

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../inventory/auth_helper.php";
require_once __DIR__ . "/bundle_discount_helper.php";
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

$rawItems = $data["items"] ?? [];
if (!is_array($rawItems)) {
    http_response_code(400);
    echo json_encode([
        "status" => false,
        "message" => "The 'items' field must be an array.",
        "data" => (object)[]
    ]);
    exit;
}

if (empty($rawItems)) {
    http_response_code(200);
    echo json_encode([
        "status" => true,
        "message" => "No items in cart.",
        "data" => [
            "subtotal" => 0.0,
            "bundle_discount" => 0.0,
            "total_amount" => 0.0,
            "applied_offers" => []
        ]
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

try {
    $removedOfferIds = validate_removed_offer_ids($pdo, $shopOwnerId, $data["removed_offer_ids"] ?? null);

    $qtyByProductId = [];
    $priceByProductId = [];
    $splitLines = [];
    $previewItems = [];
    $totalCost = 0.0;
    $hasExpiryOffer = false;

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
        if (($productId <= 0 && $sku === "") || $qty <= 0) {
            continue;
        }

        if ($productId > 0) {
            $pStmt = $pdo->prepare("SELECT id, name, sku, price, cost_price, units, expiry_date FROM products WHERE id = ? AND shop_owner_id = ? LIMIT 1");
            $pStmt->execute([$productId, $shopOwnerId]);
        } else {
            $pStmt = $pdo->prepare("SELECT id, name, sku, price, cost_price, units, expiry_date FROM products WHERE sku = ? AND shop_owner_id = ? LIMIT 1");
            $pStmt->execute([$sku, $shopOwnerId]);
        }
        $product = $pStmt->fetch(PDO::FETCH_ASSOC);
        if (!$product) {
            continue;
        }

        $pid = (int)$product["id"];
        $qtyByProductId[$pid] = ($qtyByProductId[$pid] ?? 0) + $qty;
        $lineCost = max(0.0, (float)($product["cost_price"] ?? 0.0));
        $totalCost += round($qty * $lineCost, 2);
        $dbPrice = round((float)$product["price"], 2);
        $activeOffer = OfferHelper::activeOfferFor($pdo, $shopOwnerId, $product);
        $hasValidOffer = ($activeOffer !== null && (float)$activeOffer["offer_price"] < $dbPrice);

        $allocations = BatchHelper::previewFifo($pdo, $shopOwnerId, $pid, $qty);
        $offerBatchId = $hasValidOffer ? ($activeOffer["batch_id"] ?? null) : null;
        $offerQty = 0;

        if ($hasValidOffer) {
            if ($offerBatchId !== null) {
                foreach ($allocations as $al) {
                    if ($al["batch_id"] !== null && (int)$al["batch_id"] === (int)$offerBatchId) {
                        $offerQty += (int)$al["qty"];
                    }
                }
            } else {
                $offerQty = $qty;
            }
        }
        $offerQty = min($qty, max(0, $offerQty));
        $normalQty = $qty - $offerQty;

        $breakdown = [];
        $lineTotalSum = 0.0;
        if ($offerQty > 0 && $hasValidOffer) {
            $hasExpiryOffer = true;
            $offerPrice = (float)$activeOffer["offer_price"];
            $offerTotal = round($offerQty * $offerPrice, 2);
            $lineTotalSum += $offerTotal;
            $splitLines[] = [
                "product_id" => $pid,
                "quantity" => $offerQty,
                "unit_price" => $offerPrice,
                "line_total" => $offerTotal,
            ];
            $breakdown[] = [
                "qty" => $offerQty,
                "unit_price" => $offerPrice,
                "original_price" => $dbPrice,
                "offer_discount_pct" => (float)$activeOffer["pct"],
            ];
        }
        if ($normalQty > 0) {
            $normalTotal = round($normalQty * $dbPrice, 2);
            $lineTotalSum += $normalTotal;
            $splitLines[] = [
                "product_id" => $pid,
                "quantity" => $normalQty,
                "unit_price" => $dbPrice,
                "line_total" => $normalTotal,
            ];
            $breakdown[] = [
                "qty" => $normalQty,
                "unit_price" => $dbPrice,
                "original_price" => null,
                "offer_discount_pct" => null,
            ];
        }

        $priceByProductId[$pid] = ($offerQty > 0 && $normalQty === 0 && $hasValidOffer)
            ? (float)$activeOffer["offer_price"]
            : $dbPrice;

        $previewItems[] = [
            "product_id" => $pid,
            "quantity" => $qty,
            "unit_price" => ($offerQty > 0 && $normalQty === 0 && $hasValidOffer) ? (float)$activeOffer["offer_price"] : $dbPrice,
            "original_price" => ($offerQty > 0 && $hasValidOffer) ? $dbPrice : null,
            "offer_discount_pct" => ($offerQty > 0 && $hasValidOffer) ? (float)$activeOffer["pct"] : null,
            "line_total" => round($lineTotalSum, 2),
            "price_breakdown" => $breakdown,
        ];
    }

    $calc = calculate_bundle_discounts_for_items($pdo, $shopOwnerId, $qtyByProductId, $priceByProductId, $removedOfferIds, $splitLines);
    $calc = cap_bundle_discount_by_cost($calc, $totalCost, $hasExpiryOffer);
    $calc["items"] = $previewItems;

    http_response_code(200);
    echo json_encode([
        "status" => true,
        "message" => "Bundle offers previewed successfully.",
        "data" => $calc
    ]);
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    echo json_encode([
        "status" => false,
        "message" => $e->getMessage(),
        "data" => (object)[]
    ]);
} catch (Throwable $e) {
    error_log("Preview offers error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        "status" => false,
        "message" => "Internal server error while previewing bundle offers.",
        "data" => (object)[]
    ]);
}
