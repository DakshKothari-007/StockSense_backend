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
require_once __DIR__ . "/../includes/OfferHelper.php";

$pdo->exec("SET time_zone = '+05:30'");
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
$planType = trim((string)($data["plan_type"] ?? ""));

if ($productId <= 0 || $planType === "") {
    http_response_code(422);
    echo json_encode([
        "status" => false,
        "message" => "product_id and plan_type are required.",
        "data" => (object)[]
    ]);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT id, name, sku, category, price, cost_price, units, mfg_date, expiry_date
        FROM products
        WHERE id = ? AND shop_owner_id = ?
        LIMIT 1
    ");
    $stmt->execute([$productId, $shopOwnerId]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        http_response_code(404);
        echo json_encode([
            "status" => false,
            "message" => "Product not found in your shop inventory.",
            "data" => (object)[]
        ]);
        exit;
    }

    $res = OfferHelper::startOffer($pdo, $shopOwnerId, $product, $planType);
    if (!$res["ok"]) {
        http_response_code((int)($res["code"] ?? 422));
        $errBody = [
            "status" => false,
            "message" => $res["error"] ?? "Unable to start offer.",
            "data" => (object)[]
        ];
        if (!empty($res["error_code"])) {
            $errBody["error_code"] = $res["error_code"];
        }
        echo json_encode($errBody);
        exit;
    }

    http_response_code(201);
    echo json_encode([
        "status" => true,
        "message" => "Offer plan started.",
        "data" => [
            "offer" => $res["offer"]
        ]
    ]);
} catch (Throwable $e) {
    error_log("Start offer error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        "status" => false,
        "message" => "Failed to start offer plan.",
        "data" => (object)[]
    ]);
}
