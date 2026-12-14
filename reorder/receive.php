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
require_once __DIR__ . "/../includes/StockStatusHelper.php";
require_once __DIR__ . "/../includes/ExpiryHelper.php";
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

$orderId = (int)($data["order_id"] ?? 0);
$orderNo = trim($data["order_no"] ?? "");

if ($orderId <= 0 && $orderNo === "") {
    http_response_code(400);
    echo json_encode([
        "status" => false,
        "message" => "order_id or order_no is required.",
        "data" => (object)[]
    ]);
    exit;
}

try {
    $pdo->beginTransaction();

    // 1. Resolve Order ID
    if ($orderId <= 0) {
        $findStmt = $pdo->prepare("SELECT id FROM purchase_orders WHERE order_no = ? AND shop_owner_id = ? LIMIT 1");
        $findStmt->execute([$orderNo, $shopOwnerId]);
        $orderId = (int)$findStmt->fetchColumn();
    }

    // 2. Rule 4: Atomic status update first
    // UPDATE purchase_orders SET status='received', received_at=NOW(), received_by_staff_id=? WHERE id=? AND shop_owner_id=? AND status='placed'
    $receivedByStaffId = isStaffAuth($owner) ? (int)$owner["staff_id"] : null;
    $updateOrderStmt = $pdo->prepare("
        UPDATE purchase_orders 
        SET status = 'received', received_at = NOW(), received_by_staff_id = ?
        WHERE id = ? AND shop_owner_id = ? AND status = 'placed'
    ");
    $updateOrderStmt->execute([$receivedByStaffId, $orderId, $shopOwnerId]);

    if ($updateOrderStmt->rowCount() === 0) {
        $pdo->rollBack();

        // Check why update failed
        $checkStmt = $pdo->prepare("SELECT id, order_no, status, received_at FROM purchase_orders WHERE id = ? AND shop_owner_id = ? LIMIT 1");
        $checkStmt->execute([$orderId, $shopOwnerId]);
        $orderInfo = $checkStmt->fetch(PDO::FETCH_ASSOC);

        if (!$orderInfo) {
            http_response_code(404);
            echo json_encode([
                "status" => false,
                "message" => "Purchase order not found in your store records.",
                "data" => (object)[]
            ]);
            exit;
        }

        http_response_code(400);
        $reason = ($orderInfo["status"] === "received") 
            ? "Order '{$orderInfo['order_no']}' has already been received (on {$orderInfo['received_at']}). Receiving twice is not permitted."
            : "Order '{$orderInfo['order_no']}' is currently '{$orderInfo['status']}' and cannot be received.";

        echo json_encode([
            "status" => false,
            "message" => $reason,
            "data" => [
                "order_id" => (int)$orderInfo["id"],
                "order_no" => $orderInfo["order_no"],
                "current_status" => $orderInfo["status"]
            ]
        ]);
        exit;
    }

    // 3. Add stock only after order status update succeeds, in the same transaction (Rule 4)
    $itemsStmt = $pdo->prepare("
        SELECT poi.product_id, poi.quantity, p.name, p.sku, p.units, p.mfg_date, p.expiry_date
        FROM purchase_order_items poi
        INNER JOIN products p ON poi.product_id = p.id
        WHERE poi.purchase_order_id = ? AND p.shop_owner_id = ?
    ");
    $itemsStmt->execute([$orderId, $shopOwnerId]);
    $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

    $itemDatesByProduct = [];
    if (!empty($data["items"]) && is_array($data["items"])) {
        foreach ($data["items"] as $reqItem) {
            if (!is_array($reqItem)) continue;
            $reqPid = (int)($reqItem["product_id"] ?? 0);
            if ($reqPid > 0) {
                $itemDatesByProduct[$reqPid] = $reqItem;
            }
        }
    }

    $updateStockStmt = $pdo->prepare("
        UPDATE products 
        SET units = units + ? 
        WHERE id = ? AND shop_owner_id = ?
    ");
    $updateDatesStmt = $pdo->prepare("
        UPDATE products
        SET mfg_date = ?, expiry_date = ?
        WHERE id = ? AND shop_owner_id = ?
    ");

    $updatedStockList = [];
    $receivedProductIds = [];
    $warnings = [];
    foreach ($items as $it) {
        $pid = (int)$it["product_id"];
        $qty = (int)$it["quantity"];
        $prevUnits = (int)$it["units"];
        $newUnits = $prevUnits + $qty;

        $effMfg = $it["mfg_date"] ?? null;
        $effExp = $it["expiry_date"] ?? null;
        $override = $itemDatesByProduct[$pid] ?? null;
        $hasMfg = $override !== null && array_key_exists("mfg_date", $override) && $override["mfg_date"] !== null && trim((string)$override["mfg_date"]) !== "";
        $hasExp = $override !== null && array_key_exists("expiry_date", $override) && $override["expiry_date"] !== null && trim((string)$override["expiry_date"]) !== "";

        if ($hasMfg || $hasExp) {
            $v = ExpiryHelper::validateDates(
                $override["mfg_date"] ?? null,
                $override["expiry_date"] ?? null,
                null,
                null,
                $hasMfg,
                $hasExp
            );
            if (!$v["ok"]) {
                $pdo->rollBack();
                http_response_code(422);
                echo json_encode([
                    "status" => false,
                    "message" => $v["error"],
                    "data" => (object)[]
                ]);
                exit;
            }
            $updateStockStmt->execute([$qty, $pid, $shopOwnerId]);
            if ($v["expiry_date"] !== null) {
                BatchHelper::addBatch($pdo, $shopOwnerId, $pid, $qty, $v["mfg_date"], $v["expiry_date"], "receive", $orderId);
            } else {
                BatchHelper::syncProduct($pdo, $shopOwnerId, $pid);
            }
        } else {
            $updateStockStmt->execute([$qty, $pid, $shopOwnerId]);
            if ($prevUnits <= 0) {
                $updateDatesStmt->execute([null, null, $pid, $shopOwnerId]);
            } else {
                $expiredBatches = BatchHelper::expiredBatches($pdo, $shopOwnerId, $pid);
                if (!empty($expiredBatches) || ExpiryHelper::compute($effMfg, $effExp)["expiry_status"] === "expired") {
                    $warnings[] = [
                        "product_id" => $pid,
                        "name" => $it["name"],
                        "message" => "Old stock is expired. Remove it first, or enter the new expiry date."
                    ];
                }
            }
            BatchHelper::syncProduct($pdo, $shopOwnerId, $pid);
        }

        $receivedProductIds[] = $pid;
        $nearest = BatchHelper::nearestBatch($pdo, $shopOwnerId, $pid);
        $effMfg = $nearest["mfg_date"] ?? null;
        $effExp = $nearest["expiry_date"] ?? null;

        $expiryMeta = ExpiryHelper::compute($effMfg, $effExp, null, $newUnits);
        $updatedStockList[] = array_merge([
            "product_id" => $pid,
            "product_name" => $it["name"],
            "sku" => $it["sku"],
            "received_units" => $qty,
            "previous_stock" => $prevUnits,
            "new_stock" => $newUnits
        ], $expiryMeta);
    }

    StockStatusHelper::syncProductStatuses($pdo, $receivedProductIds);

    $pdo->commit();

    // Fetch order details for response
    $oStmt = $pdo->prepare("SELECT order_no, received_at FROM purchase_orders WHERE id = ?");
    $oStmt->execute([$orderId]);
    $orderMeta = $oStmt->fetch(PDO::FETCH_ASSOC);

    $responseData = [
        "order_id" => $orderId,
        "order_no" => $orderMeta["order_no"],
        "status" => "received",
        "received_at" => $orderMeta["received_at"],
        "total_products_updated" => count($updatedStockList),
        "updated_products" => $updatedStockList,
        "warnings" => $warnings
    ];
    if ($receivedByStaffId !== null) {
        $responseData["received_by_staff_id"] = $receivedByStaffId;
        $responseData["received_by_name"] = $owner["staff_name"] ?? null;
    }

    http_response_code(200);
    echo json_encode([
        "status" => true,
        "message" => "Purchase order successfully marked as received. Stock quantities added to inventory.",
        "data" => $responseData
    ]);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Receive purchase order error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        "status" => false,
        "message" => "An internal server error occurred while processing order receipt.",
        "data" => (object)[]
    ]);
}
