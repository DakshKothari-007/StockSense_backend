<?php

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, PATCH, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(200);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST" && $_SERVER["REQUEST_METHOD"] !== "PATCH") {
    http_response_code(405);
    echo json_encode([
        "status" => false,
        "success" => false,
        "message" => "Method Not Allowed. Only POST or PATCH requests are allowed.",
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

$hasName = array_key_exists("name", $data);
$hasStatus = array_key_exists("status", $data);
$hasPin = array_key_exists("pin", $data) && $data["pin"] !== null && $data["pin"] !== "";

if (!$hasName && !$hasStatus && !$hasPin) {
    http_response_code(422);
    echo json_encode([
        "status" => false,
        "success" => false,
        "message" => "Provide at least one field to update: name, status, or pin.",
        "data" => (object)[]
    ]);
    exit;
}

$updates = [];
$params = [];

if ($hasName) {
    $name = trim((string)$data["name"]);
    if ($name === "" || mb_strlen($name) > 100) {
        http_response_code(422);
        echo json_encode([
            "status" => false,
            "success" => false,
            "message" => "Staff name must be 1 to 100 characters.",
            "data" => (object)[]
        ]);
        exit;
    }
    $updates[] = "name = ?";
    $params[] = $name;
}

$newStatus = null;
if ($hasStatus) {
    $newStatus = strtolower(trim((string)$data["status"]));
    if (!in_array($newStatus, ["active", "disabled"], true)) {
        http_response_code(422);
        echo json_encode([
            "status" => false,
            "success" => false,
            "message" => "Status must be 'active' or 'disabled'.",
            "data" => (object)[]
        ]);
        exit;
    }
    $updates[] = "status = ?";
    $params[] = $newStatus;
    if ($newStatus === "active") {
        $updates[] = "failed_attempts = 0";
        $updates[] = "locked_until = NULL";
    }
}

if ($hasPin) {
    $pin = (string)$data["pin"];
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
    $updates[] = "pin_hash = ?";
    $params[] = password_hash($pin, PASSWORD_DEFAULT);
    $updates[] = "failed_attempts = 0";
    $updates[] = "locked_until = NULL";
}

try {
    $checkStmt = $pdo->prepare("SELECT id FROM staff_accounts WHERE id = ? AND shop_owner_id = ? LIMIT 1");
    $checkStmt->execute([$staffId, $shopOwnerId]);
    if (!$checkStmt->fetch()) {
        http_response_code(404);
        echo json_encode([
            "status" => false,
            "success" => false,
            "message" => "Staff account not found in your shop.",
            "data" => (object)[]
        ]);
        exit;
    }

    $pdo->beginTransaction();

    $sql = "UPDATE staff_accounts SET " . implode(", ", $updates) . " WHERE id = ? AND shop_owner_id = ?";
    $params[] = $staffId;
    $params[] = $shopOwnerId;
    $updateStmt = $pdo->prepare($sql);
    $updateStmt->execute($params);

    // Disabling a staff member kills all their tokens right away
    if ($newStatus === "disabled") {
        $revokeStmt = $pdo->prepare("DELETE FROM tokens WHERE staff_id = ? AND user_id = ?");
        $revokeStmt->execute([$staffId, $shopOwnerId]);
    }

    $pdo->commit();

    $fetchStmt = $pdo->prepare("
        SELECT id, shop_owner_id, name, username, status, failed_attempts, locked_until, created_at, last_login_at
        FROM staff_accounts
        WHERE id = ? AND shop_owner_id = ?
        LIMIT 1
    ");
    $fetchStmt->execute([$staffId, $shopOwnerId]);
    $staff = $fetchStmt->fetch(PDO::FETCH_ASSOC);

    http_response_code(200);
    echo json_encode([
        "status" => true,
        "success" => true,
        "message" => "Staff account updated successfully.",
        "data" => [
            "staff" => [
                "id" => (int)$staff["id"],
                "shop_owner_id" => (int)$staff["shop_owner_id"],
                "name" => $staff["name"],
                "username" => $staff["username"],
                "status" => $staff["status"],
                "failed_attempts" => (int)$staff["failed_attempts"],
                "locked_until" => $staff["locked_until"],
                "created_at" => $staff["created_at"],
                "last_login_at" => $staff["last_login_at"]
            ]
        ]
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Staff update error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        "status" => false,
        "success" => false,
        "message" => "Unable to update staff account.",
        "data" => (object)[]
    ]);
}
