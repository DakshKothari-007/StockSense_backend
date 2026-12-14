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

$batchId = isset($data["batch_id"]) && is_numeric($data["batch_id"]) ? (int)$data["batch_id"] : 0;
if ($batchId <= 0) {
    http_response_code(422);
    echo json_encode([
        "status" => false,
        "message" => "Valid batch_id is required.",
        "data" => (object)[]
    ]);
    exit;
}

$hasMfg = array_key_exists("mfg_date", $data);
$hasExp = array_key_exists("expiry_date", $data);
$hasUnits = array_key_exists("units", $data);

if (!$hasMfg && !$hasExp && !$hasUnits) {
    http_response_code(422);
    echo json_encode([
        "status" => false,
        "message" => "Provide at least one of expiry_date, mfg_date, or units.",
        "data" => (object)[]
    ]);
    exit;
}

try {
    $pdo->beginTransaction();

    $bStmt = $pdo->prepare("
        SELECT id, shop_owner_id, product_id, units, mfg_date, expiry_date, source, reorder_order_id, created_at
        FROM product_batches
        WHERE id = ? AND shop_owner_id = ?
        LIMIT 1
        FOR UPDATE
    ");
    $bStmt->execute([$batchId, $shopOwnerId]);
    $batch = $bStmt->fetch(PDO::FETCH_ASSOC);

    if (!$batch) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode([
            "status" => false,
            "message" => "Batch not found in your shop inventory.",
            "data" => (object)[]
        ]);
        exit;
    }

    $productId = (int)$batch["product_id"];

    $pStmt = $pdo->prepare("
        SELECT id, units, min_stock_threshold, status
        FROM products
        WHERE id = ? AND shop_owner_id = ?
        LIMIT 1
        FOR UPDATE
    ");
    $pStmt->execute([$productId, $shopOwnerId]);
    $product = $pStmt->fetch(PDO::FETCH_ASSOC);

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

    $oldBatchUnits = (int)$batch["units"];
    $newBatchUnits = $oldBatchUnits;
    if ($hasUnits) {
        if (!is_numeric($data["units"]) || (int)$data["units"] < 0) {
            $pdo->rollBack();
            http_response_code(422);
            echo json_encode([
                "status" => false,
                "message" => "units must be a non-negative integer.",
                "data" => (object)[]
            ]);
            exit;
        }
        $newBatchUnits = (int)$data["units"];
    }

    $newMfg = $batch["mfg_date"] ?? null;
    $newExp = $batch["expiry_date"] ?? null;

    if ($hasMfg || $hasExp) {
        if ($hasExp && ($data["expiry_date"] === null || trim((string)$data["expiry_date"]) === "")) {
            $pdo->rollBack();
            http_response_code(422);
            echo json_encode([
                "status" => false,
                "message" => "expiry_date cannot be empty for a batch.",
                "data" => (object)[]
            ]);
            exit;
        }
        $v = ExpiryHelper::validateDates(
            $data["mfg_date"] ?? null,
            $data["expiry_date"] ?? null,
            $newMfg,
            $newExp,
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
        $newMfg = $v["mfg_date"];
        $newExp = $v["expiry_date"];
    }

    $delta = $newBatchUnits - $oldBatchUnits;
    $oldProductUnits = (int)$product["units"];
    $newProductUnits = $oldProductUnits + $delta;

    $otherStmt = $pdo->prepare("
        SELECT COALESCE(SUM(units), 0)
        FROM product_batches
        WHERE shop_owner_id = ? AND product_id = ? AND id <> ? AND units > 0 AND expiry_date IS NOT NULL
    ");
    $otherStmt->execute([$shopOwnerId, $productId, $batchId]);
    $otherBatchesSum = (int)$otherStmt->fetchColumn();

    if ($newProductUnits < 0 || $newProductUnits < $otherBatchesSum) {
        $pdo->rollBack();
        http_response_code(422);
        echo json_encode([
            "status" => false,
            "message" => "Resulting product stock cannot be negative or below the sum of other batches.",
            "data" => (object)[]
        ]);
        exit;
    }

    $finalBatchId = $batchId;
    $merged = false;

    if ($newExp !== null && $newExp !== ($batch["expiry_date"] ?? null)) {
        $dupStmt = $pdo->prepare("
            SELECT id, units, mfg_date
            FROM product_batches
            WHERE shop_owner_id = ? AND product_id = ? AND expiry_date = ? AND id <> ?
            ORDER BY id ASC
            LIMIT 1
            FOR UPDATE
        ");
        $dupStmt->execute([$shopOwnerId, $productId, $newExp, $batchId]);
        $dup = $dupStmt->fetch(PDO::FETCH_ASSOC);

        if ($dup) {
            $finalBatchId = (int)$dup["id"];
            $mergedMfg = $newMfg ?? ($dup["mfg_date"] ?? null);
            $pdo->prepare("
                UPDATE product_batches
                SET units = units + ?, mfg_date = ?
                WHERE id = ? AND shop_owner_id = ?
            ")->execute([$newBatchUnits, $mergedMfg, $finalBatchId, $shopOwnerId]);
            $pdo->prepare("DELETE FROM product_batches WHERE id = ? AND shop_owner_id = ?")
                ->execute([$batchId, $shopOwnerId]);
            $merged = true;
        }
    }

    if (!$merged) {
        $pdo->prepare("
            UPDATE product_batches
            SET units = ?, mfg_date = ?, expiry_date = ?
            WHERE id = ? AND shop_owner_id = ?
        ")->execute([$newBatchUnits, $newMfg, $newExp, $batchId, $shopOwnerId]);
    }

    if ($delta !== 0) {
        $newStatus = StockStatusHelper::computeStatus(
            $newProductUnits,
            (int)($product["min_stock_threshold"] ?? 10),
            $product["status"] ?? null
        );
        $pdo->prepare("
            UPDATE products
            SET units = ?, status = ?
            WHERE id = ? AND shop_owner_id = ?
        ")->execute([$newProductUnits, $newStatus, $productId, $shopOwnerId]);
    }

    BatchHelper::syncProduct($pdo, $shopOwnerId, $productId);

    $outStmt = $pdo->prepare("SELECT id, product_id, units, mfg_date, expiry_date, source, reorder_order_id, created_at FROM product_batches WHERE id = ? LIMIT 1");
    $outStmt->execute([$finalBatchId]);
    $updatedBatch = $outStmt->fetch(PDO::FETCH_ASSOC);

    $pdo->commit();

    $meta = ExpiryHelper::compute($updatedBatch["mfg_date"] ?? null, $updatedBatch["expiry_date"] ?? null, null, (int)$updatedBatch["units"]);

    http_response_code(200);
    echo json_encode([
        "status" => true,
        "message" => $merged ? "Batch merged into existing expiry date." : "Batch updated successfully.",
        "data" => [
            "merged" => $merged,
            "total_units" => $newProductUnits,
            "batch" => [
                "id" => (int)$updatedBatch["id"],
                "product_id" => (int)$updatedBatch["product_id"],
                "units" => (int)$updatedBatch["units"],
                "mfg_date" => $meta["mfg_date"],
                "expiry_date" => $meta["expiry_date"],
                "expiry_status" => $meta["expiry_status"],
                "days_left" => $meta["days_to_expiry"],
            ]
        ]
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Batch update error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        "status" => false,
        "message" => "Failed to update batch.",
        "data" => (object)[]
    ]);
}
