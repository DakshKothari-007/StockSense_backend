<?php

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(200);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    http_response_code(405);
    echo json_encode([
        "status" => false,
        "message" => "Method Not Allowed. Only GET requests are allowed.",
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

try {
    $offers = OfferHelper::activeOffersForShop($pdo, $shopOwnerId);
    http_response_code(200);
    echo json_encode([
        "status" => true,
        "message" => "Active offers retrieved.",
        "data" => [
            "count" => count($offers),
            "offers" => $offers
        ]
    ]);
} catch (Throwable $e) {
    error_log("Active offers error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        "status" => false,
        "message" => "Failed to fetch active offers.",
        "data" => (object)[]
    ]);
}
