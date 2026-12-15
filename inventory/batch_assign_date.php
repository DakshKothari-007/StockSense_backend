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

$expRaw = $data["expiry_date"] ?? null;
if ($expRaw === null || trim((string)$expRaw) === "") {
    http_response_code(422);
    echo json_encode([
        "status" => false,
        "message" => "expiry_date is required.",
        "data" => (object)[]
    ]);
    exit;
}

$hasMfg = array_key_exists("mfg_date", $data) && $data["mfg_date"] !== null && trim((string)$data["mfg_date"]) !== "";
$mfgRaw = $hasMfg ? $data["mfg_date"] : null;

$v = ExpiryHelper::validateDates($mfgRaw, $expRaw, null, null, $hasMfg, true);
if (!$v["ok"]) {
    http_response_code(422);
    echo json_encode([
        "status" => false,
        "message" => $v["error"],
        "data" => (object)[]
    ]);
    exit;
}

try {
    $pdo->beginTransaction();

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

    $totalUnits = max(0, (int)$product["units"]);

    $datedStmt = $pdo->prepare("
        SELECT COALESCE(SUM(units), 0)
        FROM product_batches
        WHERE shop_owner_id = ? AND product_id = ? AND units > 0 AND expiry_date IS NOT NULL
        FOR UPDATE
    ");
    $datedStmt->execute([$shopOwnerId, $productId]);
    $datedUnits = (int)$datedStmt->fetchColumn();
    $undatedUnits = max(0, $totalUnits - $datedUnits);

    if ($undatedUnits <= 0) {
        $pdo->rollBack();
        http_response_code(422);
        echo json_encode([
            "status" => false,
            "message" => "No undated units available for this product.",
            "data" => (object)[]
        ]);
        exit;
    }

    $hasUnits = array_key_exists("units", $data) && $data["units"] !== null && $data["units"] !== "";
    if ($hasUnits) {
        if (!is_numeric($data["units"]) || (int)$data["units"] != $data["units"] || (int)$data["units"] <= 0) {
            $pdo->rollBack();
            http_response_code(422);
            echo json_encode([
                "status" => false,
                "message" => "units must be a positive integer.",
                "data" => (object)[]
            ]);
            exit;
        }
        $assignUnits = (int)$data["units"];
        if ($assignUnits > $undatedUnits) {
            $pdo->rollBack();
            http_response_code(422);
            echo json_encode([
                "status" => false,
                "message" => "Requested units ({$assignUnits}) exceed undated units ({$undatedUnits}).",
                "data" => (object)[]
            ]);
            exit;
        }
    } else {
        $assignUnits = $undatedUnits;
    }

    BatchHelper::addBatch(
        $pdo,
        $shopOwnerId,
        $productId,
        $assignUnits,
        $v["mfg_date"],
        $v["expiry_date"],
        "manual"
    );

    BatchHelper::syncProduct($pdo, $shopOwnerId, $productId);

    $uInfo = BatchHelper::usableUnitsForProduct($pdo, $shopOwnerId, $productId);
    $usableUnits = $uInfo["usable_units"];
    $expiredUnits = $uInfo["expired_units"];

    $newStatus = StockStatusHelper::computeStatus(
        $usableUnits,
        (int)($product["min_stock_threshold"] ?? 10),
        $product["status"] ?? null
    );
    if ($newStatus !== ($product["status"] ?? null)) {
        $pdo->prepare("UPDATE products SET status = ? WHERE id = ? AND shop_owner_id = ?")
            ->execute([$newStatus, $productId, $shopOwnerId]);
    }

    $batches = BatchHelper::getBatchesForProduct($pdo, $shopOwnerId, $productId);
    $newDatedSum = 0;
    foreach ($batches as $b) {
        $newDatedSum += (int)$b["units"];
    }
    $newUndatedUnits = max(0, $totalUnits - $newDatedSum);

    $pdo->commit();

    http_response_code(200);
    echo json_encode([
        "status" => true,
        "message" => "Expiry date assigned to {$assignUnits} unit" . ($assignUnits === 1 ? "" : "s") . ".",
        "data" => [
            "product_id" => $productId,
            "assigned_units" => $assignUnits,
            "total_units" => $totalUnits,
            "usable_units" => $usableUnits,
            "expired_units" => $expiredUnits,
            "undated_units" => $newUndatedUnits,
            "batches" => $batches
        ]
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Batch assign date error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        "status" => false,
        "message" => "Failed to assign expiry date.",
        "data" => (object)[]
    ]);
}
