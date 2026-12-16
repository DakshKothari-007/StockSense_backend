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
        "message" => "Only POST requests are allowed."
    ]);
    exit;
}

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../includes/AvatarCatalog.php";

$data = json_decode(file_get_contents("php://input"), true);
if (!is_array($data)) {
    http_response_code(400);
    echo json_encode([
        "status" => false,
        "success" => false,
        "message" => "Invalid JSON payload."
    ]);
    exit;
}

// 1. Accept Bearer token strictly from Authorization header
$authHeader = '';
if (function_exists('getallheaders')) {
    $headers = getallheaders();
    $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
}
if (empty($authHeader)) {
    if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'];
    } elseif (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        $authHeader = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
    }
}

$token = null;
if (preg_match('/Bearer\s+(\S+)/i', $authHeader, $matches)) {
    $token = trim($matches[1]);
}

$userId = (int)($data["user_id"] ?? $data["id"] ?? 0);
$email = strtolower(trim($data["email"] ?? $data["current_email"] ?? ""));
$shopName = trim($data["shop_name"] ?? $data["name"] ?? "");
$location = isset($data["location"]) ? trim($data["location"]) : null;
$storeType = isset($data["store_type"]) ? trim($data["store_type"]) : null;
$currency = isset($data["currency"]) ? trim($data["currency"]) : null;

$gstinProvided = array_key_exists("gstin", $data);
$gstin = null;
if ($gstinProvided) {
    $rawGstin = is_string($data["gstin"]) ? trim($data["gstin"]) : "";
    if ($rawGstin !== "") {
        $gstin = strtoupper($rawGstin);
        if (!preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/', $gstin)) {
            http_response_code(422);
            echo json_encode([
                "status" => false,
                "success" => false,
                "message" => "Invalid GSTIN format. Expected 15 characters (e.g. 29ABCDE1234F1Z5)."
            ]);
            exit;
        }
    } else {
        $gstin = null;
    }
}

// Resolve user from token if available (and block staff tokens)
if ($token) {
    $tokenHash = hash('sha256', $token);
    $nowIst = (new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d H:i:s');
    $tokenStmt = $pdo->prepare("
        SELECT user_id, COALESCE(role, 'owner') AS role FROM tokens
        WHERE token_hash = ? AND expires_at > ?
        LIMIT 1
    ");
    $tokenStmt->execute([$tokenHash, $nowIst]);
    $tokenRow = $tokenStmt->fetch(PDO::FETCH_ASSOC);
    if ($tokenRow) {
        if ($tokenRow['role'] === 'staff') {
            http_response_code(403);
            echo json_encode([
                "status" => false,
                "success" => false,
                "error_code" => "FORBIDDEN_STAFF",
                "message" => "Not allowed for staff"
            ]);
            exit;
        }
        if ($userId <= 0) {
            $userId = (int)$tokenRow['user_id'];
        }
    }
}

if (empty($shopName)) {
    http_response_code(422);
    echo json_encode([
        "status" => false,
        "success" => false,
        "message" => "Shop name is required."
    ]);
    exit;
}

if ($userId <= 0 && empty($email)) {
    http_response_code(401);
    echo json_encode([
        "status" => false,
        "success" => false,
        "message" => "User ID, email, or valid authentication token is required."
    ]);
    exit;
}

if (strlen($shopName) > 150) {
    http_response_code(422);
    echo json_encode([
        "status" => false,
        "success" => false,
        "message" => "Shop name cannot exceed 150 characters."
    ]);
    exit;
}

if ($location !== null && strlen($location) > 255) {
    http_response_code(422);
    echo json_encode([
        "status" => false,
        "success" => false,
        "message" => "Location cannot exceed 255 characters."
    ]);
    exit;
}

$allowedStoreTypes = [
    "Neighbourhood supermarket",
    "Medium supermarket",
    "Grocery / Kirana store",
    "Other"
];

if ($storeType !== null && $storeType !== "" && !in_array($storeType, $allowedStoreTypes, true)) {
    http_response_code(422);
    echo json_encode([
        "status" => false,
        "success" => false,
        "message" => "Invalid store type. Allowed values are: " . implode(", ", $allowedStoreTypes)
    ]);
    exit;
}

try {
    if ($userId > 0) {
        $stmt = $pdo->prepare("SELECT id, shop_name, location, store_type, currency, email FROM owner_account WHERE id = ? LIMIT 1");
        $stmt->execute([$userId]);
    } else {
        $stmt = $pdo->prepare("SELECT id, shop_name, location, store_type, currency, email FROM owner_account WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
    }

    $existing = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$existing) {
        http_response_code(404);
        echo json_encode([
            "status" => false,
            "success" => false,
            "message" => "Account not found."
        ]);
        exit;
    }

    $targetId = (int)$existing["id"];

    // Build update parameters
    $fields = ["shop_name = ?"];
    $params = [$shopName];

    if ($location !== null) {
        $fields[] = "location = ?";
        $params[] = $location;
    }
    if ($storeType !== null && $storeType !== "") {
        $fields[] = "store_type = ?";
        $params[] = $storeType;
    }
    if ($currency !== null && $currency !== "") {
        $fields[] = "currency = ?";
        $params[] = $currency;
    }
    if ($gstinProvided) {
        $fields[] = "gstin = ?";
        $params[] = $gstin;
    }

    $params[] = $targetId;

    $updateSql = "UPDATE owner_account SET " . implode(", ", $fields) . " WHERE id = ?";
    $updateStmt = $pdo->prepare($updateSql);
    $updateStmt->execute($params);

    $fetchStmt = $pdo->prepare("SELECT id, full_name, shop_name, location, store_type, currency, gstin, avatar_style, avatar_seed, avatar_options, email, created_at, updated_at FROM owner_account WHERE id = ?");
    $fetchStmt->execute([$targetId]);
    $shop = $fetchStmt->fetch(PDO::FETCH_ASSOC);

    $formattedShop = [
        "id" => (int) $shop["id"],
        "store_id" => "GB-BLR-00" . $shop["id"],
        "full_name" => $shop["full_name"],
        "shop_name" => $shop["shop_name"],
        "location" => $shop["location"] ?? "",
        "store_type" => $shop["store_type"] ?? "",
        "currency" => $shop["currency"] ?? "",
        "gstin" => $shop["gstin"] ?? null,
        "avatar" => avatar_format_from_row($shop),
        "email" => $shop["email"],
        "role" => "Owner",
        "plan" => "StockSense Starter",
        "data_snapshot" => $shop["updated_at"] ?? $shop["created_at"] ?? "",
        "created_at" => $shop["created_at"],
        "updated_at" => $shop["updated_at"]
    ];

    echo json_encode([
        "status" => true,
        "success" => true,
        "message" => "Shop details updated successfully.",
        "shop" => $formattedShop,
        "profile" => $formattedShop,
        "user" => $formattedShop,
        "data" => $formattedShop
    ]);

} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode([
        "status" => false,
        "success" => false,
        "message" => "Database error occurred."
    ]);
}
?>
