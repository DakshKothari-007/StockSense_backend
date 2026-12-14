<?php

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-User-Id, X-User-Email");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(200);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    http_response_code(405);
    echo json_encode([
        "status" => false,
        "message" => "Only GET requests are allowed.",
        "data" => (object)[]
    ]);
    exit;
}

require_once __DIR__ . "/auth_helper.php";
require_once __DIR__ . "/../includes/StockStatusHelper.php";
require_once __DIR__ . "/../includes/ExpiryHelper.php";
require_once __DIR__ . "/../includes/OfferHelper.php";
require_once __DIR__ . "/../includes/BatchHelper.php";
$owner = authenticateShopOwner($pdo);
$shopOwnerId = (int)$owner["id"];

// Parse search and filter parameters
$search = trim($_GET["search"] ?? $_GET["q"] ?? "");
$filter = strtolower(trim($_GET["filter"] ?? "0"));
$category = trim($_GET["category"] ?? "");
$expiryFilter = strtolower(trim($_GET["expiry"] ?? ""));
$page = max(1, (int)($_GET["page"] ?? 1));
$limit = isset($_GET["limit"]) ? max(0, min(100, (int)$_GET["limit"])) : 0;

$whereClauses = ["shop_owner_id = ?"];
$params = [$shopOwnerId];

// 1. Search Query (name or SKU)
if ($search !== "") {
    $whereClauses[] = "(name LIKE ? OR sku LIKE ?)";
    $like = "%" . $search . "%";
    $params[] = $like;
    $params[] = $like;
}

// 2. Filter (0: All, 1: Low stock, 2: Slow moving, out_of_stock)
$todayFilterStr = ExpiryHelper::todayInKolkata()->format('Y-m-d');
$usableExpr = StockStatusHelper::usableUnitsSqlExpr('products');
if ($filter === "1" || $filter === "low_stock" || $filter === "lowstock") {
    $whereClauses[] = "(({$usableExpr} <= 0 OR (min_stock_threshold > 0 AND {$usableExpr} <= min_stock_threshold)) AND (status IS NULL OR (status NOT LIKE '%Archived%' AND status NOT LIKE '%Inactive%')))";
    $params[] = $todayFilterStr;
    $params[] = $todayFilterStr;
} elseif ($filter === "out_of_stock" || $filter === "outofstock") {
    $whereClauses[] = "({$usableExpr} <= 0 AND (status IS NULL OR (status NOT LIKE '%Archived%' AND status NOT LIKE '%Inactive%')))";
    $params[] = $todayFilterStr;
} elseif ($filter === "2" || $filter === "slow_moving" || $filter === "slowmoving") {
    $whereClauses[] = "(status LIKE '%Slow moving%')";
}

// 3. Category Filter
if ($category !== "" && strtolower($category) !== "all") {
    $whereClauses[] = "category = ?";
    $params[] = $category;
}

// 4. Expiry Filter (watch | urgent | expired | at_risk)
if ($expiryFilter !== "") {
    $todayDt = ExpiryHelper::todayInKolkata();
    $todayStr = $todayDt->format('Y-m-d');
    $urgentEndStr = $todayDt->modify('+' . ExpiryHelper::EXPIRY_URGENT_DAYS . ' days')->format('Y-m-d');
    $watchEndStr = $todayDt->modify('+' . ExpiryHelper::EXPIRY_WATCH_DAYS . ' days')->format('Y-m-d');

    if ($expiryFilter === "expired") {
        $whereClauses[] = "(expiry_date IS NOT NULL AND expiry_date < ?)";
        $params[] = $todayStr;
    } elseif ($expiryFilter === "urgent") {
        $whereClauses[] = "(expiry_date IS NOT NULL AND expiry_date >= ? AND expiry_date <= ?)";
        $params[] = $todayStr;
        $params[] = $urgentEndStr;
    } elseif ($expiryFilter === "watch") {
        $whereClauses[] = "(expiry_date IS NOT NULL AND expiry_date > ? AND expiry_date <= ?)";
        $params[] = $urgentEndStr;
        $params[] = $watchEndStr;
    } elseif ($expiryFilter === "at_risk") {
        $whereClauses[] = "(expiry_date IS NOT NULL AND expiry_date <= ?)";
        $params[] = $watchEndStr;
    } else {
        http_response_code(422);
        echo json_encode([
            "status" => false,
            "message" => "Invalid expiry filter. Allowed: watch, urgent, expired, at_risk.",
            "data" => (object)[]
        ]);
        exit;
    }
}

$orderBy = ($expiryFilter !== "" || strtolower(trim($_GET["sort"] ?? "")) === "expiry")
    ? "ORDER BY (expiry_date IS NULL) ASC, expiry_date ASC, id ASC"
    : "ORDER BY id ASC";

try {
    // Total count for pagination
    $countSql = "SELECT COUNT(*) FROM products WHERE " . implode(" AND ", $whereClauses);
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $totalCount = (int)$countStmt->fetchColumn();

    $sql = "SELECT id, shop_owner_id, name, sku, category, description, price, cost_price, units, min_stock_threshold, mfg_date, expiry_date, status, icon_type, icon_key, created_at, updated_at
            FROM products
            WHERE " . implode(" AND ", $whereClauses) . "
            {$orderBy}";

    if ($limit > 0) {
        $offset = ($page - 1) * $limit;
        $sql .= " LIMIT {$limit} OFFSET {$offset}";
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $productIds = array_map(fn($r) => (int)$r["id"], $rows);
    $nearestBatchUnitsMap = !empty($productIds) ? BatchHelper::getNearestBatchUnitsMap($pdo, $shopOwnerId, $productIds) : [];
    $usableUnitsMap = !empty($productIds) ? BatchHelper::usableUnitsMap($pdo, $shopOwnerId, $productIds) : [];

    $formattedProducts = [];
    foreach ($rows as $row) {
        $pid = (int)$row["id"];
        $units = (int)$row["units"];
        $uInfo = $usableUnitsMap[$pid] ?? ['usable_units' => $units, 'expired_units' => 0, 'total_units' => $units];
        $usableUnits = $uInfo['usable_units'];
        $expiredUnits = $uInfo['expired_units'];
        $batchUnits = $nearestBatchUnitsMap[$pid] ?? null;
        $threshold = (int)$row["min_stock_threshold"];
        $status = StockStatusHelper::computeStatus($usableUnits, $threshold, $row["status"] ?? null);
        $statusColorHex = StockStatusHelper::statusColorHex($status);

        $expiryMeta = ExpiryHelper::compute($row["mfg_date"] ?? null, $row["expiry_date"] ?? null, null, $units);
        $activeOffer = OfferHelper::activeOfferFor($pdo, $shopOwnerId, $row);

        $item = array_merge([
            "id" => (string)$row["id"],
            "name" => $row["name"],
            "sku" => $row["sku"],
            "category" => $row["category"],
            "description" => $row["description"] ?? "",
            "price" => "₹" . rtrim(rtrim(number_format((float)$row["price"], 2), '0'), '.'),
            "raw_price" => (float)$row["price"],
            "cost_price" => "₹" . rtrim(rtrim(number_format((float)$row["cost_price"], 2), '0'), '.'),
            "raw_cost_price" => (float)$row["cost_price"],
            "units" => (string)$units,
            "raw_units" => $units,
            "total_units" => $units,
            "usable_units" => $usableUnits,
            "expired_units" => $expiredUnits,
            "batch_units" => $batchUnits,
            "min_stock_threshold" => $threshold,
            "status" => $status,
            "statusColorHex" => $statusColorHex,
            "iconType" => (int)$row["icon_type"],
            "icon_key" => $row["icon_key"],
            "active_offer" => $activeOffer,
            "created_at" => $row["created_at"],
            "updated_at" => $row["updated_at"]
        ], $expiryMeta);
        if (isStaffAuth($owner)) {
            unset($item["cost_price"], $item["raw_cost_price"]);
        }
        $formattedProducts[] = $item;
    }

    http_response_code(200);
    echo json_encode([
        "status" => true,
        "message" => "Inventory products retrieved successfully.",
        "data" => [
            "shop_name" => $owner["shop_name"] ?? "",
            "total_products" => $totalCount,
            "total_count" => $totalCount,
            "page" => $page,
            "limit" => $limit,
            "filter" => $filter,
            "category" => $category,
            "search" => $search,
            "products" => $formattedProducts
        ]
    ]);

} catch (PDOException $e) {
    error_log("Failed to fetch inventory products: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        "status" => false,
        "message" => "Unable to load inventory products.",
        "data" => (object)[]
    ]);
}
?>
