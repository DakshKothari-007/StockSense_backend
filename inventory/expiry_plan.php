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
require_once __DIR__ . "/../includes/OfferHelper.php";

$owner = authenticateShopOwner($pdo);
requireOwner($owner);
$shopOwnerId = (int)$owner["id"];

$productId = isset($_GET["product_id"]) ? (int)$_GET["product_id"] : 0;
$allowAi = !isset($_GET["ai"]) || (string)$_GET["ai"] !== "0";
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

        $advice = AiOfferAdvisor::choosePlan($pdo, $shopOwnerId, $planData, $lang, $allowAi);
        $pRowStmt = $pdo->prepare("SELECT id, price, cost_price, units, expiry_date FROM products WHERE id = ? AND shop_owner_id = ? LIMIT 1");
        $pRowStmt->execute([$productId, $shopOwnerId]);
        $pRow = $pRowStmt->fetch(PDO::FETCH_ASSOC);
        $singleActiveOffer = $pRow ? OfferHelper::activeOfferFor($pdo, $shopOwnerId, $pRow) : null;

        http_response_code(200);
        echo json_encode([
            "status" => true,
            "message" => "Expiry offer plan generated successfully.",
            "data" => [
                "facts" => $planData["facts"],
                "active_offer" => $singleActiveOffer,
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
                "offer_possible" => !empty($planData["offer_possible"]),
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

    // No product_id: list all watch and urgent products with batched AI (up to 15), plus expired_items and on_track_items
    $shopPlan = ExpiryPlanner::buildShopPlan($pdo, $shopOwnerId);
    $offerPlans = $shopPlan["offer_plans"];
    $expiredItems = $shopPlan["expired_items"];
    $onTrackItems = $shopPlan["on_track_items"];

    $batchResult = AiOfferAdvisor::choosePlansBatch($pdo, $shopOwnerId, $offerPlans, $lang, $allowAi);
    $adviceById = $batchResult["advice_by_id"];

    $activeOffersByPid = [];
    foreach (OfferHelper::activeOffersForShop($pdo, $shopOwnerId) as $ao) {
        $activeOffersByPid[(int)$ao["product_id"]] = [
            "offer_id" => $ao["offer_id"],
            "batch_id" => $ao["batch_id"] ?? null,
            "plan_type" => $ao["plan_type"],
            "pct" => $ao["pct"],
            "offer_price" => $ao["offer_price"],
            "original_price" => $ao["original_price"],
            "ends_on" => $ao["ends_on"],
            "applies_to_units" => $ao["applies_to_units"] ?? $ao["batch_units"] ?? null,
            "batch_expiry_date" => $ao["batch_expiry_date"] ?? null,
        ];
    }

    $items = [];
    foreach ($offerPlans as $planData) {
        $facts = $planData["facts"];
        $pid = (int)$facts["product_id"];
        $advice = $adviceById[$pid] ?? [
            "chosen_plan" => $planData["rule_choice"] ?? "balanced",
            "reason" => "",
            "tip" => "",
            "pair_product_name" => null,
            "source" => "rules",
        ];

        $chosenKey = $advice["chosen_plan"] ?? ($planData["rule_choice"] ?? "balanced");
        $chosenPlan = $planData["plans"][$chosenKey] ?? reset($planData["plans"]);
        $chosenRowsRaw = $chosenPlan["rows"] ?? [];
        $firstRow = $chosenRowsRaw[0] ?? null;

        $formatRows = function (array $rawRows): array {
            $out = [];
            foreach ($rawRows as $r) {
                $out[] = [
                    "date" => (string)($r["date"] ?? ""),
                    "days_left" => isset($r["days_left"]) ? (int)$r["days_left"] : 0,
                    "discount_pct" => (int)($r["discount_pct"] ?? 0),
                    "price" => round((float)($r["offer_price"] ?? 0), 2),
                    "is_summary" => !empty($r["is_summary"]),
                    "label" => (string)($r["label"] ?? ""),
                ];
            }
            return $out;
        };

        $formattedPlans = [];
        foreach (["gentle", "balanced", "aggressive"] as $pKey) {
            $pObj = $planData["plans"][$pKey] ?? null;
            if (!$pObj) {
                continue;
            }
            $formattedPlans[$pKey] = [
                "key" => $pKey,
                "label" => $pObj["label"],
                "peak_discount_pct" => $pObj["peak_discount_pct"],
                "end_price" => $pObj["end_price"] ?? null,
                "effective_pct" => $pObj["effective_pct"] ?? 0,
                "can_start" => !empty($pObj["can_start"]),
                "no_offer_reason" => $pObj["no_offer_reason"] ?? null,
                "rows" => $formatRows($pObj["rows"] ?? []),
            ];
        }

        $marginNote = !empty($chosenPlan["was_clamped"])
            ? "Limited to {$chosenPlan['peak_discount_pct']}% to keep your price above cost."
            : null;

        $items[] = [
            "product_id" => $pid,
            "name" => $facts["name"],
            "units" => $facts["units"],
            "total_units" => $facts["total_units"] ?? $facts["units"],
            "batch_units" => $facts["batch_units"] ?? $facts["units"],
            "days_left" => $facts["days_to_expiry"],
            "expiry_status" => $facts["expiry_status"],
            "at_risk_units" => $planData["at_risk_units"],
            "value_at_risk" => $planData["value_at_risk"],
            "chosen_plan" => $chosenKey,
            "today_discount_pct" => $firstRow ? (int)$firstRow["discount_pct"] : 0,
            "today_price" => $firstRow ? round((float)$firstRow["offer_price"], 2) : $facts["price"],
            "rows" => $formatRows($chosenRowsRaw),
            "plans" => $formattedPlans,
            "reason" => $advice["reason"],
            "tip" => $advice["tip"],
            "pair_product_name" => $advice["pair_product_name"] ?? null,
            "margin_note" => $marginNote,
            "source" => $advice["source"],
            "offer_possible" => !empty($planData["offer_possible"]),
            "active_offer" => $activeOffersByPid[$pid] ?? null,
        ];
    }

    $expiredLossTotal = 0.0;
    try {
        $woStmt = $pdo->prepare("
            SELECT COALESCE(SUM(cost_value), 0)
            FROM stock_write_offs
            WHERE shop_owner_id = ? AND reason = 'expired' AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        ");
        $woStmt->execute([$shopOwnerId]);
        $expiredLossTotal = round((float)$woStmt->fetchColumn(), 2);
    } catch (Throwable $e) {
        $expiredLossTotal = 0.0;
    }

    http_response_code(200);
    echo json_encode([
        "status" => true,
        "message" => "Expiring products offer plans retrieved successfully.",
        "data" => [
            "count" => count($items),
            "items" => $items,
            "expired_items" => $expiredItems,
            "on_track_items" => $onTrackItems,
            "expired_loss_total" => $expiredLossTotal,
            "source" => $batchResult["source"] ?? "rules",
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
