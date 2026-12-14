<?php

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-User-Id, X-User-Email");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(200);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode([
        "status" => false,
        "message" => "Only POST requests are allowed.",
        "data" => (object)[]
    ]);
    exit;
}

require_once __DIR__ . "/auth_helper.php";
require_once __DIR__ . "/../import/ColumnMatcher.php";
require_once __DIR__ . "/../includes/IconClassifier.php";
require_once __DIR__ . "/../includes/StockStatusHelper.php";
require_once __DIR__ . "/../includes/ExpiryHelper.php";
require_once __DIR__ . "/../includes/BatchHelper.php";
$owner = authenticateShopOwner($pdo);
requireOwner($owner);
$shopOwnerId = (int)$owner["id"];

$data = json_decode(file_get_contents("php://input"), true);
if (!is_array($data)) {
    http_response_code(400);
    echo json_encode([
        "status" => false,
        "message" => "Invalid JSON payload.",
        "data" => (object)[]
    ]);
    exit;
}

// Field extraction and validation
$name = trim($data["name"] ?? "");
$userSku = isset($data["sku"]) && is_string($data["sku"]) ? trim($data["sku"]) : "";
$category = trim($data["category"] ?? "General");
$description = trim($data["description"] ?? "");
$price = isset($data["price"]) ? (float)$data["price"] : -1;
$costPrice = isset($data["cost_price"]) ? (float)$data["cost_price"] : 0.00;
$units = isset($data["units"]) ? (int)$data["units"] : -1;
$minStockThreshold = isset($data["min_stock_threshold"]) ? (int)$data["min_stock_threshold"] : 10;
$status = isset($data["status"]) ? trim($data["status"]) : null;
$iconType = isset($data["icon_type"]) ? (int)$data["icon_type"] : 0;

if ($name === "" || strlen($name) > 150) {
    http_response_code(422);
    echo json_encode([
        "status" => false,
        "message" => "Product name is required (max 150 characters).",
        "data" => (object)[]
    ]);
    exit;
}

if ($userSku !== "" && strlen($userSku) > 50) {
    http_response_code(422);
    echo json_encode([
        "status" => false,
        "message" => "SKU cannot exceed 50 characters.",
        "data" => (object)[]
    ]);
    exit;
}

if ($price < 0) {
    http_response_code(422);
    echo json_encode([
        "status" => false,
        "message" => "Valid selling price (>= 0) is required.",
        "data" => (object)[]
    ]);
    exit;
}

if ($units < 0) {
    http_response_code(422);
    echo json_encode([
        "status" => false,
        "message" => "Valid units quantity (>= 0) is required.",
        "data" => (object)[]
    ]);
    exit;
}

$dateValidation = ExpiryHelper::validateDates(
    $data["mfg_date"] ?? null,
    $data["expiry_date"] ?? null,
    null,
    null,
    array_key_exists("mfg_date", $data),
    array_key_exists("expiry_date", $data)
);
if (!$dateValidation["ok"]) {
    http_response_code(422);
    echo json_encode([
        "status" => false,
        "message" => $dateValidation["error"],
        "data" => (object)[]
    ]);
    exit;
}
$mfgDate = $dateValidation["mfg_date"];
$expiryDate = $dateValidation["expiry_date"];

// Auto set status if not provided
if (empty($status)) {
    $status = StockStatusHelper::computeStatus($units, $minStockThreshold, null);
}

try {
    // 1. Resolve SKU: explicit user SKU vs server-generated stable unique SKU
    if ($userSku !== "") {
        $dupCheck = $pdo->prepare("SELECT id FROM products WHERE shop_owner_id = ? AND sku = ? LIMIT 1");
        $dupCheck->execute([$shopOwnerId, $userSku]);
        if ($dupCheck->fetch()) {
            http_response_code(409);
            echo json_encode([
                "status" => false,
                "message" => "A product with this SKU already exists.",
                "data" => (object)[]
            ]);
            exit;
        }
        $finalSku = $userSku;
    } else {
        $finalSku = ColumnMatcher::generateUniqueSku($pdo, $shopOwnerId, $name, $category, 10);
        if ($finalSku === null) {
            http_response_code(409);
            echo json_encode([
                "status" => false,
                "message" => "Unable to generate a unique SKU after 10 attempts. Please specify a SKU manually.",
                "data" => (object)[]
            ]);
            exit;
        }
    }

    // 2. Resolve icon_key: explicit owner choice vs auto-classification
    $rawIconKey = isset($data["icon_key"]) && is_string($data["icon_key"]) ? trim($data["icon_key"]) : null;
    $finalIconKey = null;
    $isManualIcon = 0;

    if ($rawIconKey !== null && $rawIconKey !== "") {
        if (!IconClassifier::isValidKey($rawIconKey)) {
            http_response_code(422);
            echo json_encode([
                "status" => false,
                "message" => "Invalid icon_key '{$rawIconKey}'. Must be a valid catalog key.",
                "data" => (object)[]
            ]);
            exit;
        }
        $finalIconKey = strtolower($rawIconKey);
        $isManualIcon = 1;
    } else {
        $finalIconKey = IconClassifier::classify($name, $category);
        $isManualIcon = 0;
    }

    // 3. Insert product
    $insertSql = "INSERT INTO products 
        (shop_owner_id, name, sku, category, description, price, cost_price, units, min_stock_threshold, mfg_date, expiry_date, status, icon_type, icon_key, icon_is_manual)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($insertSql);
    $stmt->execute([
        $shopOwnerId,
        $name,
        $finalSku,
        $category,
        $description ?: null,
        $price,
        $costPrice,
        $units,
        $minStockThreshold,
        $mfgDate,
        $expiryDate,
        $status ?: null,
        $iconType,
        $finalIconKey,
        $isManualIcon
    ]);

    $newId = (int)$pdo->lastInsertId();
    if ($expiryDate !== null && $units > 0) {
        BatchHelper::addBatch($pdo, $shopOwnerId, $newId, $units, $mfgDate, $expiryDate, 'add', null);
    }
    $expiryMeta = ExpiryHelper::compute($mfgDate, $expiryDate);

    http_response_code(201);
    echo json_encode([
        "status" => true,
        "message" => "Product added to inventory successfully.",
        "data" => array_merge([
            "id" => (string)$newId,
            "name" => $name,
            "sku" => $finalSku,
            "category" => $category,
            "description" => $description,
            "price" => "₹" . rtrim(rtrim(number_format($price, 2), '0'), '.'),
            "raw_price" => $price,
            "cost_price" => "₹" . rtrim(rtrim(number_format($costPrice, 2), '0'), '.'),
            "raw_cost_price" => $costPrice,
            "units" => (string)$units,
            "min_stock_threshold" => $minStockThreshold,
            "status" => $status,
            "iconType" => $iconType,
            "icon_key" => $finalIconKey
        ], $expiryMeta)
    ]);

} catch (PDOException $e) {
    error_log("Failed to insert product: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        "status" => false,
        "message" => "Unable to add product to inventory.",
        "data" => (object)[]
    ]);
}
?>
