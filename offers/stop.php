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
    $pStmt = $pdo->prepare("SELECT id FROM products WHERE id = ? AND shop_owner_id = ? LIMIT 1");
    $pStmt->execute([$productId, $shopOwnerId]);
    if (!$pStmt->fetch()) {
        http_response_code(404);
        echo json_encode([
            "status" => false,
            "message" => "Product not found in your shop inventory.",
            "data" => (object)[]
        ]);
        exit;
    }

    $upd = $pdo->prepare("
        UPDATE product_offers
        SET status = 'stopped', stopped_at = NOW()
        WHERE shop_owner_id = ? AND product_id = ? AND status = 'active'
    ");
    $upd->execute([$shopOwnerId, $productId]);

    if ($upd->rowCount() === 0) {
        http_response_code(404);
        echo json_encode([
            "status" => false,
            "message" => "No active offer found for this product.",
            "data" => (object)[]
        ]);
        exit;
    }

    http_response_code(200);
    echo json_encode([
        "status" => true,
        "message" => "Offer plan stopped.",
        "data" => [
            "product_id" => $productId,
            "status" => "stopped"
        ]
    ]);
} catch (Throwable $e) {
    error_log("Stop offer error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        "status" => false,
        "message" => "Failed to stop offer plan.",
        "data" => (object)[]
    ]);
}
