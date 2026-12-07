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
    header("Allow: POST");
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
$auth = authenticateShopOwner($pdo);
if (!isStaffAuth($auth)) {
    http_response_code(403);
    echo json_encode([
        "status" => false,
        "success" => false,
        "message" => "Only staff accounts can send restock requests.",
        "data" => (object)[]
    ]);
    exit;
}

$shopOwnerId = (int)$auth["id"];
$staffId = (int)$auth["staff_id"];
$staffName = trim((string)($auth["staff_name"] ?? "Staff"));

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

$productId = (int)($data["product_id"] ?? 0);
if ($productId <= 0) {
    http_response_code(422);
    echo json_encode([
        "status" => false,
        "success" => false,
        "message" => "product_id is required.",
        "data" => (object)[]
    ]);
    exit;
}

$rawNote = isset($data["note"]) ? (string)$data["note"] : "";
$cleanNote = trim(strip_tags($rawNote));
if (mb_strlen($cleanNote) > 100) {
    http_response_code(422);
    echo json_encode([
        "status" => false,
        "success" => false,
        "message" => "Note must be 100 characters or fewer.",
        "data" => (object)[]
    ]);
    exit;
}
$note = $cleanNote !== "" ? $cleanNote : null;

try {
    // 1. Verify product belongs to the staff member's shop (no cost fields selected)
    $pStmt = $pdo->prepare("
        SELECT id, name, units
        FROM products
        WHERE id = ? AND shop_owner_id = ?
        LIMIT 1
    ");
    $pStmt->execute([$productId, $shopOwnerId]);
    $product = $pStmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        http_response_code(404);
        echo json_encode([
            "status" => false,
            "success" => false,
            "message" => "Product not found in your shop inventory.",
            "data" => (object)[]
        ]);
        exit;
    }

    // 2. Enforce 1 request per staff per product per 12 hours
    $limitStmt = $pdo->prepare("
        SELECT id, created_at
        FROM staff_stock_requests
        WHERE shop_owner_id = ?
          AND staff_id = ?
          AND product_id = ?
          AND created_at > DATE_SUB(NOW(), INTERVAL 12 HOUR)
        ORDER BY created_at DESC
        LIMIT 1
    ");
    $limitStmt->execute([$shopOwnerId, $staffId, $productId]);
    if ($limitStmt->fetch()) {
        http_response_code(429);
        echo json_encode([
            "status" => false,
            "success" => false,
            "error_code" => "RESTOCK_RATE_LIMITED",
            "message" => "You already asked the owner to reorder this item recently. Please try again after 12 hours.",
            "data" => (object)[]
        ]);
        exit;
    }

    // 3. Save request
    $insStmt = $pdo->prepare("
        INSERT INTO staff_stock_requests (shop_owner_id, staff_id, product_id, note)
        VALUES (?, ?, ?, ?)
    ");
    $insStmt->execute([$shopOwnerId, $staffId, $productId, $note]);
    $requestId = (int)$pdo->lastInsertId();

    $units = (int)$product["units"];

    // 4. Send FCM push to owner devices (failure never breaks request save)
    try {
        require_once __DIR__ . "/../includes/PushNotifier.php";
        $pushTitle = "Restock request";
        $pushBody = "{$staffName} asked to reorder {$product['name']} ({$units} units left)";
        PushNotifier::send(
            $pdo,
            $shopOwnerId,
            'low_stock',
            $pushTitle,
            $pushBody,
            ['type' => 'low_stock', 'product_id' => $productId],
            "staff_request:{$requestId}"
        );
    } catch (Throwable $pushEx) {
        error_log("Staff restock push error: " . $pushEx->getMessage());
    }

    http_response_code(201);
    echo json_encode([
        "status" => true,
        "success" => true,
        "message" => "Restock request sent to owner.",
        "data" => [
            "request_id" => $requestId,
            "product_id" => $productId,
            "product_name" => $product["name"],
            "units" => $units,
            "note" => $note
        ]
    ]);
} catch (Throwable $e) {
    error_log("Staff request_restock error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        "status" => false,
        "success" => false,
        "message" => "Unable to send restock request.",
        "data" => (object)[]
    ]);
}
