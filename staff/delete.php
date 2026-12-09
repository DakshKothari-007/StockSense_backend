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
        "success" => false,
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

$data = json_decode(file_get_contents("php://input"), true);
if (!is_array($data)) {
    http_response_code(400);
    echo json_encode([
        "status" => false,
        "success" => false,
        "message" => "Invalid JSON payload.",
        "data" => (object)[]
    ]);
    exit;
}

$staffId = (int)($data["staff_id"] ?? $data["id"] ?? 0);
if ($staffId <= 0) {
    http_response_code(400);
    echo json_encode([
        "status" => false,
        "success" => false,
        "message" => "staff_id is required.",
        "data" => (object)[]
    ]);
    exit;
}

try {
    $checkStmt = $pdo->prepare("
        SELECT id, shop_owner_id, name, username
        FROM staff_accounts
        WHERE id = ? AND shop_owner_id = ?
        LIMIT 1
    ");
    $checkStmt->execute([$staffId, $shopOwnerId]);
    $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);

    if (!$existing) {
        http_response_code(404);
        echo json_encode([
            "status" => false,
            "success" => false,
            "message" => "Staff account not found.",
            "data" => (object)[]
        ]);
        exit;
    }

    $pdo->beginTransaction();

    $deleteStmt = $pdo->prepare("DELETE FROM staff_accounts WHERE id = ? AND shop_owner_id = ?");
    $deleteStmt->execute([$staffId, $shopOwnerId]);

    $pdo->commit();

    http_response_code(200);
    echo json_encode([
        "status" => true,
        "success" => true,
        "message" => "Staff account deleted successfully.",
        "data" => [
            "deleted_staff_id" => $staffId,
            "staff_id" => $staffId
        ]
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Staff delete error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        "status" => false,
        "success" => false,
        "message" => "Unable to delete staff account.",
        "data" => (object)[]
    ]);
}
