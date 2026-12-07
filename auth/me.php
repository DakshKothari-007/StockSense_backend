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
    header("Allow: GET");
    http_response_code(405);
    echo json_encode([
        "status" => false,
        "success" => false,
        "message" => "Method Not Allowed. Only GET requests are allowed.",
        "data" => (object)[]
    ]);
    exit;
}

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../inventory/auth_helper.php";
require_once __DIR__ . "/../includes/AvatarCatalog.php";

$auth = authenticateShopOwner($pdo);
$isStaff = isStaffAuth($auth);

$userData = [
    "id" => (int)$auth["id"],
    "shop_owner_id" => (int)$auth["id"],
    "role" => $isStaff ? "staff" : "owner",
    "staff_id" => $isStaff ? (int)$auth["staff_id"] : null,
    "name" => $isStaff ? ($auth["staff_name"] ?? "") : ($auth["full_name"] ?? ""),
    "full_name" => $isStaff ? ($auth["staff_name"] ?? "") : ($auth["full_name"] ?? ""),
    "username" => $isStaff ? ($auth["staff_username"] ?? null) : null,
    "shop_name" => $auth["shop_name"] ?? "",
    "store_id" => "GB-BLR-00" . $auth["id"],
    "location" => $auth["location"] ?? "",
    "store_type" => $auth["store_type"] ?? "",
    "currency" => $auth["currency"] ?? "INR",
    "expires_at" => $auth["expires_at"] ?? null,
];

if (!$isStaff) {
    $userData["email"] = $auth["email"] ?? "";
    $userData["gstin"] = $auth["gstin"] ?? null;
    $userData["avatar"] = avatar_format_from_row($auth);
}

http_response_code(200);
echo json_encode([
    "status" => true,
    "success" => true,
    "message" => "Authenticated session details.",
    "data" => $userData
]);
