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

$name = trim((string)($data["name"] ?? ""));
$username = strtolower(trim((string)($data["username"] ?? "")));
$pin = isset($data["pin"]) ? (string)$data["pin"] : "";

if ($name === "" || mb_strlen($name) > 100) {
    http_response_code(422);
    echo json_encode([
        "status" => false,
        "success" => false,
        "message" => "Staff name is required (1 to 100 characters).",
        "data" => (object)[]
    ]);
    exit;
}

if (!preg_match('/^[a-z0-9._]{3,20}$/', $username)) {
    http_response_code(422);
    echo json_encode([
        "status" => false,
        "success" => false,
        "message" => "Username must be 3-20 characters using lowercase letters, digits, dot, or underscore.",
        "data" => (object)[]
    ]);
    exit;
}

if (!preg_match('/^\d{6}$/', $pin)) {
    http_response_code(422);
    echo json_encode([
        "status" => false,
        "success" => false,
        "message" => "PIN must be exactly 6 digits.",
        "data" => (object)[]
    ]);
    exit;
}

try {
    // Enforce max 10 staff per shop
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM staff_accounts WHERE shop_owner_id = ?");
    $countStmt->execute([$shopOwnerId]);
    if ((int)$countStmt->fetchColumn() >= 10) {
        http_response_code(422);
        echo json_encode([
            "status" => false,
            "success" => false,
            "error_code" => "STAFF_LIMIT_REACHED",
            "message" => "Maximum of 10 staff accounts allowed per shop.",
            "data" => (object)[]
        ]);
        exit;
    }

    // Check global username uniqueness
    $dupStmt = $pdo->prepare("SELECT id FROM staff_accounts WHERE username = ? LIMIT 1");
    $dupStmt->execute([$username]);
    if ($dupStmt->fetch()) {
        http_response_code(409);
        echo json_encode([
            "status" => false,
            "success" => false,
            "error_code" => "USERNAME_TAKEN",
            "message" => "This username is already taken.",
            "data" => (object)[]
        ]);
        exit;
    }

    $pinHash = password_hash($pin, PASSWORD_DEFAULT);

    $insertStmt = $pdo->prepare("
        INSERT INTO staff_accounts (shop_owner_id, name, username, pin_hash, status)
        VALUES (?, ?, ?, ?, 'active')
    ");
    $insertStmt->execute([$shopOwnerId, $name, $username, $pinHash]);
    $staffId = (int)$pdo->lastInsertId();

    $fetchStmt = $pdo->prepare("
        SELECT id, shop_owner_id, name, username, status, created_at, last_login_at
        FROM staff_accounts
        WHERE id = ? AND shop_owner_id = ?
        LIMIT 1
    ");
    $fetchStmt->execute([$staffId, $shopOwnerId]);
    $staff = $fetchStmt->fetch(PDO::FETCH_ASSOC);

    http_response_code(201);
    echo json_encode([
        "status" => true,
        "success" => true,
        "message" => "Staff account created successfully.",
        "data" => [
            "staff" => [
                "id" => (int)$staff["id"],
                "shop_owner_id" => (int)$staff["shop_owner_id"],
                "name" => $staff["name"],
                "username" => $staff["username"],
                "status" => $staff["status"],
                "created_at" => $staff["created_at"],
                "last_login_at" => $staff["last_login_at"]
            ]
        ]
    ]);
} catch (Throwable $e) {
    error_log("Staff create error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        "status" => false,
        "success" => false,
        "message" => "Unable to create staff account.",
        "data" => (object)[]
    ]);
}
