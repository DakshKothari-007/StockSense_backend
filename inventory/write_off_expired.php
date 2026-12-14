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

require_once __DIR__ . "/auth_helper.php";
require_once __DIR__ . "/../includes/ExpiryHelper.php";
require_once __DIR__ . "/../includes/StockStatusHelper.php";
require_once __DIR__ . "/../includes/OfferHelper.php";
require_once __DIR__ . "/../includes/BatchHelper.php";

$owner = authenticateShopOwner($pdo);
requireOwner($owner);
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

$productId = isset($data["product_id"]) && is_numeric($data["product_id"]) ? (int)$data["product_id"] : 0;
if ($productId <= 0) {
    http_response_code(422);
    echo json_encode([
        "status" => false,
        "message" => "Valid product_id is required.",
        "data" => (object)[]
    ]);
    exit;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        SELECT id, name, units, min_stock_threshold, cost_price, mfg_date, expiry_date, status
        FROM products
        WHERE id = ? AND shop_owner_id = ?
        LIMIT 1
        FOR UPDATE
    ");
    $stmt->execute([$productId, $shopOwnerId]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode([
            "status" => false,
            "message" => "Product not found in your shop inventory.",
            "data" => (object)[]
        ]);
        exit;
    }

    $currentUnits = max(0, (int)$product["units"]);
    $minThreshold = (int)($product["min_stock_threshold"] ?? 10);
    $newStatus = StockStatusHelper::computeStatus(0, $minThreshold, $product["status"] ?? null);

    if ($currentUnits === 0) {
        $pdo->rollBack();
        http_response_code(200);
        echo json_encode([
            "status" => true,
            "message" => "Product already has 0 units in stock. No write-off recorded.",
            "data" => [
                "product_id" => $productId,
                "units_removed" => 0,
                "loss" => 0.0,
                "cost_value" => 0.0,
                "batches_removed" => 0,
                "new_status" => $newStatus
            ]
        ]);
        exit;
    }

    $expiredBatches = BatchHelper::expiredBatches($pdo, $shopOwnerId, $productId);
    $costPrice = max(0.0, (float)($product["cost_price"] ?? 0));

    if (!empty($expiredBatches)) {
        $totalRemoved = 0;
        $totalLoss = 0.0;
        $batchesRemoved = 0;
        $updBatchStmt = $pdo->prepare("UPDATE product_batches SET units = 0 WHERE id = ? AND shop_owner_id = ?");
        $insStmt = $pdo->prepare("
            INSERT INTO stock_write_offs (shop_owner_id, product_id, units, cost_value, reason)
            VALUES (?, ?, ?, ?, 'expired')
        ");

        foreach ($expiredBatches as $b) {
            $bUnits = (int)$b["units"];
            if ($bUnits <= 0) continue;
            $bLoss = round($bUnits * $costPrice, 2);
            $updBatchStmt->execute([(int)$b["id"], $shopOwnerId]);
            $insStmt->execute([$shopOwnerId, $productId, $bUnits, $bLoss]);
            $totalRemoved += $bUnits;
            $totalLoss = round($totalLoss + $bLoss, 2);
            $batchesRemoved++;
        }

        $remainingUnits = max(0, $currentUnits - $totalRemoved);
        $newStatus = StockStatusHelper::computeStatus($remainingUnits, $minThreshold, $product["status"] ?? null);
        $updStmt = $pdo->prepare("
            UPDATE products
            SET units = ?, status = ?
            WHERE id = ? AND shop_owner_id = ?
        ");
        $updStmt->execute([$remainingUnits, $newStatus, $productId, $shopOwnerId]);

        BatchHelper::syncProduct($pdo, $shopOwnerId, $productId);
    } else {
        // Fallback when product has no batches at all (legacy row)
        $anyBatch = BatchHelper::nearestBatch($pdo, $shopOwnerId, $productId);
        $expMeta = ExpiryHelper::compute($product["mfg_date"] ?? null, $product["expiry_date"] ?? null);
        if ($anyBatch !== null || $expMeta["expiry_status"] !== "expired") {
            $pdo->rollBack();
            http_response_code(422);
            echo json_encode([
                "status" => false,
                "message" => "Product is not expired",
                "data" => (object)[]
            ]);
            exit;
        }

        $totalRemoved = $currentUnits;
        $totalLoss = round($currentUnits * $costPrice, 2);
        $batchesRemoved = 0;

        $updStmt = $pdo->prepare("
            UPDATE products
            SET units = 0, status = ?, mfg_date = NULL, expiry_date = NULL
            WHERE id = ? AND shop_owner_id = ?
        ");
        $updStmt->execute([$newStatus, $productId, $shopOwnerId]);

        OfferHelper::completeActiveOffersForProduct($pdo, $shopOwnerId, $productId);

        $insStmt = $pdo->prepare("
            INSERT INTO stock_write_offs (shop_owner_id, product_id, units, cost_value, reason)
            VALUES (?, ?, ?, ?, 'expired')
        ");
        $insStmt->execute([$shopOwnerId, $productId, $totalRemoved, $totalLoss]);
    }

    $pdo->commit();

    http_response_code(200);
    echo json_encode([
        "status" => true,
        "message" => "Expired stock written off successfully.",
        "data" => [
            "product_id" => $productId,
            "units_removed" => $totalRemoved,
            "loss" => $totalLoss,
            "cost_value" => $totalLoss,
            "batches_removed" => $batchesRemoved,
            "new_status" => $newStatus
        ]
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Write off expired error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        "status" => false,
        "message" => "Failed to write off expired stock.",
        "data" => (object)[]
    ]);
}
