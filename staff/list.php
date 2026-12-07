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
        "success" => false,
        "message" => "Method Not Allowed. Only GET requests are allowed.",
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

try {
    $stmt = $pdo->prepare("
        SELECT id, shop_owner_id, name, username, status, failed_attempts, locked_until, created_at, last_login_at
        FROM staff_accounts
        WHERE shop_owner_id = ?
        ORDER BY created_at DESC, id DESC
    ");
    $stmt->execute([$shopOwnerId]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $staffList = [];
    foreach ($rows as $row) {
        $staffList[] = [
            "id" => (int)$row["id"],
            "shop_owner_id" => (int)$row["shop_owner_id"],
            "name" => $row["name"],
            "username" => $row["username"],
            "status" => $row["status"],
            "failed_attempts" => (int)$row["failed_attempts"],
            "locked_until" => $row["locked_until"],
            "created_at" => $row["created_at"],
            "last_login_at" => $row["last_login_at"]
        ];
    }

    http_response_code(200);
    echo json_encode([
        "status" => true,
        "success" => true,
        "message" => "Staff accounts retrieved successfully.",
        "data" => [
            "count" => count($staffList),
            "max_staff" => 10,
            "staff" => $staffList
        ]
    ]);
} catch (Throwable $e) {
    error_log("Staff list error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        "status" => false,
        "success" => false,
        "message" => "Unable to fetch staff accounts.",
        "data" => (object)[]
    ]);
}
