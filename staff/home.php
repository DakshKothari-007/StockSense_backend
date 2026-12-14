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

date_default_timezone_set('Asia/Kolkata');

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../inventory/auth_helper.php";

$pdo->exec("SET time_zone = '+05:30'");
$auth = authenticateShopOwner($pdo);
$shopOwnerId = (int)$auth["id"];
$isStaff = isStaffAuth($auth);
$staffId = $isStaff ? (int)$auth["staff_id"] : null;

$todayStart = date('Y-m-d 00:00:00');
$tomorrowStart = date('Y-m-d 00:00:00', strtotime('+1 day'));

try {
    // 1. Today's sales for this staff member (or shop if called by owner)
    if ($staffId !== null) {
        $salesStmt = $pdo->prepare("
            SELECT
                COUNT(*) AS bill_count,
                COALESCE(SUM(total_amount), 0.00) AS total_amount
            FROM sales
            WHERE shop_owner_id = ?
              AND created_by_staff_id = ?
              AND sale_date >= ?
              AND sale_date < ?
        ");
        $salesStmt->execute([$shopOwnerId, $staffId, $todayStart, $tomorrowStart]);
    } else {
        $salesStmt = $pdo->prepare("
            SELECT
                COUNT(*) AS bill_count,
                COALESCE(SUM(total_amount), 0.00) AS total_amount
            FROM sales
            WHERE shop_owner_id = ?
              AND sale_date >= ?
              AND sale_date < ?
        ");
        $salesStmt->execute([$shopOwnerId, $todayStart, $tomorrowStart]);
    }
    $salesRow = $salesStmt->fetch(PDO::FETCH_ASSOC);

    $mySalesToday = [
        "bill_count" => (int)($salesRow["bill_count"] ?? 0),
        "total_amount" => round((float)($salesRow["total_amount"] ?? 0), 2),
    ];

    // 2. Last 5 bills created by this staff member (or shop if called by owner)
    if ($staffId !== null) {
        $billsStmt = $pdo->prepare("
            SELECT
                s.id,
                s.bill_no,
                s.sale_date,
                s.total_amount,
                COUNT(si.id) AS item_count
            FROM sales s
            LEFT JOIN sales_items si ON si.sale_id = s.id
            WHERE s.shop_owner_id = ?
              AND s.created_by_staff_id = ?
            GROUP BY s.id, s.bill_no, s.sale_date, s.total_amount
            ORDER BY s.sale_date DESC, s.id DESC
            LIMIT 5
        ");
        $billsStmt->execute([$shopOwnerId, $staffId]);
    } else {
        $billsStmt = $pdo->prepare("
            SELECT
                s.id,
                s.bill_no,
                s.sale_date,
                s.total_amount,
                COUNT(si.id) AS item_count
            FROM sales s
            LEFT JOIN sales_items si ON si.sale_id = s.id
            WHERE s.shop_owner_id = ?
            GROUP BY s.id, s.bill_no, s.sale_date, s.total_amount
            ORDER BY s.sale_date DESC, s.id DESC
            LIMIT 5
        ");
        $billsStmt->execute([$shopOwnerId]);
    }

    $recentBills = [];
    foreach ($billsStmt->fetchAll(PDO::FETCH_ASSOC) as $b) {
        $recentBills[] = [
            "id" => (int)$b["id"],
            "bill_no" => $b["bill_no"],
            "sale_date" => $b["sale_date"],
            "time" => date('h:i A', strtotime((string)$b["sale_date"])),
            "total_amount" => round((float)$b["total_amount"], 2),
            "item_count" => (int)$b["item_count"],
        ];
    }

    // 3. Open purchase orders waiting to be received
    $poStmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM purchase_orders
        WHERE shop_owner_id = ? AND status = 'placed'
    ");
    $poStmt->execute([$shopOwnerId]);
    $openOrdersCount = (int)$poStmt->fetchColumn();

    // 4. Up to 5 low-stock products (lowest usable stock first, no cost/profit/margin)
    require_once __DIR__ . "/../includes/StockStatusHelper.php";
    require_once __DIR__ . "/../includes/ExpiryHelper.php";
    $todayStr = ExpiryHelper::todayInKolkata()->format('Y-m-d');
    $usableExpr = StockStatusHelper::usableUnitsSqlExpr('products');
    $lowStmt = $pdo->prepare("
        SELECT
            id,
            name,
            sku,
            category,
            icon_key,
            ({$usableExpr}) AS usable_units,
            min_stock_threshold
        FROM products
        WHERE shop_owner_id = ?
          AND ({$usableExpr}) <= min_stock_threshold
        ORDER BY usable_units ASC, id ASC
        LIMIT 5
    ");
    $lowStmt->execute([$todayStr, $shopOwnerId, $todayStr]);

    $lowStock = [];
    foreach ($lowStmt->fetchAll(PDO::FETCH_ASSOC) as $p) {
        $lowStock[] = [
            "id" => (int)$p["id"],
            "name" => $p["name"],
            "sku" => $p["sku"],
            "category" => $p["category"],
            "icon_key" => $p["icon_key"],
            "units" => (int)$p["usable_units"],
            "min_stock" => (int)$p["min_stock_threshold"],
        ];
    }

    http_response_code(200);
    echo json_encode([
        "status" => true,
        "success" => true,
        "message" => "Staff home summary retrieved successfully.",
        "data" => [
            "role" => $isStaff ? "staff" : "owner",
            "staff_name" => $isStaff ? ($auth["staff_name"] ?? "") : ($auth["full_name"] ?? ""),
            "shop_name" => $auth["shop_name"] ?? "",
            "my_sales_today" => $mySalesToday,
            "my_recent_bills" => $recentBills,
            "open_orders_count" => $openOrdersCount,
            "low_stock" => $lowStock,
        ]
    ]);
} catch (Throwable $e) {
    error_log("Staff home error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        "status" => false,
        "success" => false,
        "message" => "Unable to load staff home summary.",
        "data" => (object)[]
    ]);
}
