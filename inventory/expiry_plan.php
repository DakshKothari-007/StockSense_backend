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
        "message" => "Only GET requests are allowed.",
        "data" => (object)[]
    ]);
    exit;
}

date_default_timezone_set('Asia/Kolkata');

require_once __DIR__ . "/auth_helper.php";
require_once __DIR__ . "/../includes/ExpiryPlanner.php";
require_once __DIR__ . "/../includes/AiOfferAdvisor.php";

$owner = authenticateShopOwner($pdo);
requireOwner($owner);
$shopOwnerId = (int)$owner["id"];

$productId = isset($_GET["product_id"]) ? (int)$_GET["product_id"] : 0;
$lang = strtolower(trim((string)($_GET["lang"] ?? "en")));
if (!in_array($lang, ["en", "hi", "ta"], true)) {
    $lang = "en";
}

try {
    if ($productId > 0) {
        $planData = ExpiryPlanner::buildForProduct($pdo, $shopOwnerId, $productId);
        if ($planData === null) {
            http_response_code(404);
            echo json_encode([
                "status" => false,
                "message" => "Product not found in your shop inventory.",
                "data" => (object)[]
            ]);
            exit;
        }

        $advice = AiOfferAdvisor::choosePlan($pdo, $shopOwnerId, $planData, $lang, true);

        http_response_code(200);
        echo json_encode([
            "status" => true,
            "message" => "Expiry offer plan generated successfully.",
            "data" => [
                "facts" => $planData["facts"],
                "status" => $planData["status"],
                "action" => $planData["action"],
                "note" => $planData["note"],
                "expected_sold" => $planData["expected_sold"],
                "at_risk_units" => $planData["at_risk_units"],
                "urgency" => $planData["urgency"],
                "value_at_risk" => $planData["value_at_risk"],
                "loss" => $planData["loss"],
                "margin_pct" => $planData["margin_pct"],
                "margin_cap_pct" => $planData["margin_cap_pct"],
                "plans" => $planData["plans"],
                "chosen_plan" => $advice["chosen_plan"],
                "reason" => $advice["reason"],
                "tip" => $advice["tip"],
                "pair_product_id" => $advice["pair_product_id"],
                "pair_product_name" => $advice["pair_product_name"],
                "pair_candidates" => $planData["pair_candidates"],
                "source" => $advice["source"],
            ]
        ]);
        exit;
    }

    // No product_id: list all watch, urgent, and expired products with rule-based summary (no AI)
    $todayDt = ExpiryHelper::todayInKolkata();
    $watchEndStr = $todayDt->modify('+' . ExpiryHelper::EXPIRY_WATCH_DAYS . ' days')->format('Y-m-d');

    $stmt = $pdo->prepare("
        SELECT id, shop_owner_id, name, sku, category, price, cost_price, units, min_stock_threshold, mfg_date, expiry_date, status, icon_key
        FROM products
        WHERE shop_owner_id = ?
          AND expiry_date IS NOT NULL
          AND expiry_date <= ?
          AND (status IS NULL OR (status NOT LIKE '%Archived%' AND status NOT LIKE '%Inactive%'))
        ORDER BY expiry_date ASC, id ASC
    ");
    $stmt->execute([$shopOwnerId, $watchEndStr]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $items = [];
    foreach ($rows as $row) {
        $pid = (int)$row["id"];
        $velocity = ExpiryPlanner::getProductVelocity($pdo, $shopOwnerId, $pid);
        $planData = ExpiryPlanner::buildForProductArray($row, $velocity, [], $todayDt);
        $facts = $planData["facts"];

        $items[] = [
            "product_id" => $pid,
            "name" => $facts["name"],
            "sku" => $facts["sku"],
            "category" => $facts["category"],
            "units" => $facts["units"],
            "price" => $facts["price"],
            "cost_price" => $facts["cost_price"],
            "mfg_date" => $facts["mfg_date"],
            "expiry_date" => $facts["expiry_date"],
            "days_to_expiry" => $facts["days_to_expiry"],
            "expiry_status" => $facts["expiry_status"],
            "avg_daily_sales" => $facts["avg_daily_sales"],
            "at_risk_units" => $planData["at_risk_units"],
            "urgency" => $planData["urgency"],
            "value_at_risk" => $planData["value_at_risk"],
            "loss" => $planData["loss"],
            "suggested_plan" => $planData["rule_choice"],
            "status" => $planData["status"],
            "action" => $planData["action"],
            "note" => $planData["note"],
        ];
    }

    usort($items, function ($a, $b) {
        $cmp = ($b["value_at_risk"] <=> $a["value_at_risk"]);
        if ($cmp !== 0) return $cmp;
        return ($a["days_to_expiry"] ?? 9999) <=> ($b["days_to_expiry"] ?? 9999);
    });

    http_response_code(200);
    echo json_encode([
        "status" => true,
        "message" => "Expiring products summary retrieved successfully.",
        "data" => [
            "count" => count($items),
            "items" => $items
        ]
    ]);
} catch (Throwable $e) {
    error_log("Expiry plan error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        "status" => false,
        "message" => "Unable to generate expiry offer plan.",
        "data" => (object)[]
    ]);
}
