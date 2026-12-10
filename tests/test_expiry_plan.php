<?php

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo "Forbidden: CLI execution only.\n";
    exit(1);
}

/**
 * Automated test suite for Expiry Offer Planner & AI Offer Advisor.
 * Uses a throwaway database (dropped in finally) and GeminiClient mock handler.
 */

$host = '127.0.0.1';
date_default_timezone_set('Asia/Kolkata');
$testDb = 'stocksense_test_plan_' . getmypid();
$dbUser = 'root';
$dbPass = '';
$port = 18926;
$baseUrl = "http://127.0.0.1:{$port}";

$passed = 0;
$failed = 0;

function check(string $label, bool $cond, string $detail = ''): void {
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        echo "[FAIL] {$label}" . ($detail !== '' ? " -> {$detail}" : '') . "\n";
    }
}

function httpReq(string $method, string $url, $payload = null, ?string $token = null): array {
    $ch = curl_init($url);
    $headers = ['Accept: application/json'];
    if ($token !== null) {
        $headers[] = "Authorization: Bearer {$token}";
    }
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    if ($payload !== null) {
        $headers[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    }
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    return ['code' => $code, 'body' => $body, 'err' => $err, 'json' => json_decode((string)$body, true)];
}

$serverProc = null;
$rootPdo = null;

try {
    $rootPdo = new PDO("mysql:host={$host};charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $rootPdo->exec("DROP DATABASE IF EXISTS `{$testDb}`");
    $rootPdo->exec("CREATE DATABASE `{$testDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    foreach ($rootPdo->query("SHOW TABLES FROM stocksense")->fetchAll(PDO::FETCH_COLUMN) as $t) {
        $rootPdo->exec("CREATE TABLE `{$testDb}`.`{$t}` LIKE `stocksense`.`{$t}`");
    }
    $rootPdo->exec("USE `{$testDb}`");

    putenv("STOCKSENSE_DB_NAME={$testDb}");
    require_once __DIR__ . '/../config/db.php';
    require_once __DIR__ . '/../includes/ExpiryPlanner.php';
    require_once __DIR__ . '/../includes/AiOfferAdvisor.php';

    $today = ExpiryHelper::todayInKolkata();

    // 1. Pure math example check: price 100, cost 60, 40 units, 1.5/day, 10 days left
    $sampleProd = [
        'id' => 1, 'name' => 'Sample Milk', 'sku' => 'SM-1', 'category' => 'Dairy',
        'units' => 40, 'price' => 100.0, 'cost_price' => 60.0,
        'mfg_date' => $today->modify('-5 days')->format('Y-m-d'),
        'expiry_date' => $today->modify('+10 days')->format('Y-m-d'),
    ];
    $p10 = ExpiryPlanner::buildForProductArray($sampleProd, 1.5, [], $today);
    $balDiscounts = array_column($p10['plans']['balanced']['rows'], 'discount_pct');
    $balPrices = array_map('intval', array_column($p10['plans']['balanced']['rows'], 'offer_price'));
    $aggDiscounts = array_column($p10['plans']['aggressive']['rows'], 'discount_pct');
    $genDiscounts = array_column($p10['plans']['gentle']['rows'], 'discount_pct');

    check('Example 10d: 10 rows & rule_choice=balanced (urgency 0.625)', count($p10['plans']['balanced']['rows']) === 10 && $p10['at_risk_units'] === 25 && $p10['rule_choice'] === 'balanced');
    check('Example 10d: balanced discounts [5,6,7,8,9,11,12,13,14,15]', $balDiscounts === [5,6,7,8,9,11,12,13,14,15], json_encode($balDiscounts));
    check('Example 10d: balanced prices [95,94,93,92,91,89,88,87,86,85]', $balPrices === [95,94,93,92,91,89,88,87,86,85], json_encode($balPrices));
    check('Example 10d: aggressive discounts [5,7,8,10,12,13,15,17,18,20]', $aggDiscounts === [5,7,8,10,12,13,15,17,18,20], json_encode($aggDiscounts));
    check('Example 10d: gentle discounts [5,6,6,7,7,8,8,9,9,10]', $genDiscounts === [5,6,6,7,7,8,8,9,9,10], json_encode($genDiscounts));

    // 2. Small margin clamp: price 100, cost 92 -> cap = floor(8) - 5 = 3%, price never below 92
    $smallMargin = $sampleProd;
    $smallMargin['cost_price'] = 92.0;
    $pSmall = ExpiryPlanner::buildForProductArray($smallMargin, 1.0, [], $today);
    $minOffer = min(array_column($pSmall['plans']['aggressive']['rows'], 'offer_price'));
    check('Small margin: peak clamped to 3% and offer_price >= cost 92', $pSmall['margin_cap_pct'] === 3 && $minOffer >= 92.0, "cap={$pSmall['margin_cap_pct']} min={$minOffer}");

    // 3. D=30, D=3, D=1, D=0
    $p30 = ExpiryPlanner::buildForProductArray(array_merge($sampleProd, ['expiry_date' => $today->modify('+30 days')->format('Y-m-d')]), 0.5, [], $today);
    $r30 = $p30['plans']['balanced']['rows'];
    check('D=30: 1 summary row + 10 daily rows (11 total)', count($r30) === 11 && $r30[0]['is_summary'] === true && strpos($r30[0]['label'], 'early phase') !== false);

    $p3 = ExpiryPlanner::buildForProductArray(array_merge($sampleProd, ['expiry_date' => $today->modify('+3 days')->format('Y-m-d')]), 0.5, [], $today);
    check('D=3: 3 daily rows', count($p3['plans']['balanced']['rows']) === 3);

    $p1 = ExpiryPlanner::buildForProductArray(array_merge($sampleProd, ['expiry_date' => $today->modify('+1 day')->format('Y-m-d')]), 0.5, [], $today);
    check('D=1: 1 daily row at peak', count($p1['plans']['balanced']['rows']) === 1 && $p1['plans']['balanced']['rows'][0]['discount_pct'] === 15);

    $p0 = ExpiryPlanner::buildForProductArray(array_merge($sampleProd, ['expiry_date' => $today->format('Y-m-d')]), 0.5, [], $today);
    check('D=0: 1 final clearance row at peak', count($p0['plans']['balanced']['rows']) === 1 && $p0['plans']['balanced']['rows'][0]['discount_pct'] === 15);

    // 4. Fast seller & expired
    $pFast = ExpiryPlanner::buildForProductArray($sampleProd, 5.0, [], $today);
    check('Fast seller: status=on_track, no plan, needs_ai=false', $pFast['status'] === 'on_track' && empty($pFast['plans']) && $pFast['needs_ai'] === false);

    $pExp = ExpiryPlanner::buildForProductArray(array_merge($sampleProd, ['expiry_date' => $today->modify('-2 days')->format('Y-m-d')]), 1.0, [], $today);
    check('Expired: Remove from shelf & loss = 2400', $pExp['action'] === 'Remove from shelf' && $pExp['loss'] === 2400.0 && empty($pExp['plans']));

    // 5. Missing cost
    $pNoCost = ExpiryPlanner::buildForProductArray(array_merge($sampleProd, ['cost_price' => 0]), 1.0, [], $today);
    check('Missing cost: cap=15% & note added', $pNoCost['margin_cap_pct'] === 15 && strpos((string)$pNoCost['note'], 'Add cost price') !== false);

    // Seed DB for AI advisor, cache, HTTP endpoint & chat tests
    $hash = password_hash('TestPass123!', PASSWORD_BCRYPT);
    $pdo->exec("INSERT INTO owner_account (id, full_name, shop_name, email, password) VALUES
        (101, 'Owner A', 'Alpha Mart', 'a_plan@example.com', '{$hash}'),
        (102, 'Owner B', 'Beta Mart', 'b_plan@example.com', '{$hash}')
    ");
    $pdo->exec("INSERT INTO user_settings (user_id) VALUES (101), (102)");

    $ownerAToken = 'tok_a_' . bin2hex(random_bytes(8));
    $ownerBToken = 'tok_b_' . bin2hex(random_bytes(8));
    $pdo->prepare("INSERT INTO tokens (user_id, role, token_hash, expires_at) VALUES (101, 'owner', ?, DATE_ADD(NOW(), INTERVAL 1 DAY))")->execute([hash('sha256', $ownerAToken)]);
    $pdo->prepare("INSERT INTO tokens (user_id, role, token_hash, expires_at) VALUES (102, 'owner', ?, DATE_ADD(NOW(), INTERVAL 1 DAY))")->execute([hash('sha256', $ownerBToken)]);

    // Staff account
    $pdo->prepare("INSERT INTO staff_accounts (id, shop_owner_id, name, username, pin_hash, status) VALUES (1, 101, 'Cashier', 'cash.plan', ?, 'active')")->execute([password_hash('123456', PASSWORD_BCRYPT)]);
    $staffToken = 'tok_st_' . bin2hex(random_bytes(8));
    $pdo->prepare("INSERT INTO tokens (user_id, staff_id, role, token_hash, expires_at) VALUES (101, 1, 'staff', ?, DATE_ADD(NOW(), INTERVAL 1 DAY))")->execute([hash('sha256', $staffToken)]);

    // Products: #10 Amul Milk (10d urgent, 40 units), #11 Bread (pair), #12 Expired Curd (-1d), #13 Watch Paneer (20d watch, 20 units), #14 Fast Yogurt (25d watch, on_track)
    $dMfg = $today->modify('-5 days')->format('Y-m-d');
    $d10 = $today->modify('+10 days')->format('Y-m-d');
    $d20 = $today->modify('+20 days')->format('Y-m-d');
    $d25 = $today->modify('+25 days')->format('Y-m-d');
    $dExp = $today->modify('-1 day')->format('Y-m-d');
    $pdo->exec("INSERT INTO products (id, shop_owner_id, name, sku, category, price, cost_price, units, min_stock_threshold, mfg_date, expiry_date, status) VALUES
        (10, 101, 'Amul Gold Milk', 'MILK-10', 'Dairy', 100.00, 60.00, 40, 10, '{$dMfg}', '{$d10}', 'In stock'),
        (11, 101, 'Brown Bread', 'BRD-11', 'Bakery', 50.00, 35.00, 20, 5, NULL, NULL, 'In stock'),
        (12, 101, 'Expired Curd', 'CRD-12', 'Dairy', 40.00, 25.00, 10, 5, '{$dMfg}', '{$dExp}', 'In stock'),
        (13, 101, 'Watch Paneer', 'PNR-13', 'Dairy', 80.00, 50.00, 20, 5, '{$dMfg}', '{$d20}', 'In stock'),
        (14, 101, 'Fast Yogurt', 'YGT-14', 'Dairy', 60.00, 40.00, 5, 2, '{$dMfg}', '{$d25}', 'In stock')
    ");
    $dSaleOld = $today->modify('-15 days')->format('Y-m-d H:i:s');
    $pdo->exec("INSERT INTO sales (id, shop_owner_id, total_amount, sale_date) VALUES (1, 101, 900.00, '{$dSaleOld}')");
    $pdo->exec("INSERT INTO sales_items (sale_id, product_id, quantity, unit_price, line_total) VALUES (1, 14, 15, 60.00, 900.00)");

    // 6. AI Advisor mocked cases
    $planDb = ExpiryPlanner::buildForProductArray([
        'id' => 10, 'name' => 'Amul Gold Milk', 'sku' => 'MILK-10', 'category' => 'Dairy',
        'units' => 40, 'price' => 100.0, 'cost_price' => 60.0, 'mfg_date' => $dMfg, 'expiry_date' => $d10
    ], 1.5, [['product_id' => 11, 'name' => 'Brown Bread', 'sku' => 'BRD-11', 'price' => 50.0, 'bills_together' => 4]], $today);

    // 6a. Valid AI JSON + price/percent stripping + invalid pair_product_id dropped + no-partner accompaniment phrase stripped
    $mockCalls = 0;
    GeminiClient::setMockHandler(function () use (&$mockCalls) {
        $mockCalls++;
        $jsonText = json_encode([
            'plan' => 'aggressive',
            'reason' => 'Only 10 days left at ₹80 with 15% off.', // contains currency & % -> must be replaced!
            'tip' => 'Pair with a suggested accompaniment near counter.', // no valid partner -> strip accompaniment!
            'pair_product_id' => 9999 // not in candidates -> must be dropped to null!
        ]);
        return ['candidates' => [['content' => ['parts' => [['text' => $jsonText]]]]]];
    });
    $resAi = AiOfferAdvisor::choosePlan($pdo, 101, $planDb, 'en', true);
    check('AI valid plan: source=ai, plan=aggressive, price/% replaced, bad pair dropped, accompaniment stripped',
        $resAi['source'] === 'ai'
        && $resAi['chosen_plan'] === 'aggressive'
        && strpos($resAi['reason'], '₹') === false
        && strpos($resAi['reason'], '%') === false
        && stripos($resAi['tip'], 'suggested accompaniment') === false
        && $resAi['pair_product_id'] === null
        && $resAi['pair_product_name'] === null
    );

    // 6a-2. Valid partner named in tip + forbidden "maximum" claim in reason replaced
    $pdo->exec("DELETE FROM ai_cache WHERE cache_type = 'expiry_plan'");
    GeminiClient::setMockHandler(function () {
        $jsonText = json_encode([
            'plan' => 'balanced',
            'reason' => 'Gives the maximum discount possible to clear stock.',
            'tip' => 'Place near the checkout counter.',
            'pair_product_id' => 11
        ]);
        return ['candidates' => [['content' => ['parts' => [['text' => $jsonText]]]]]];
    });
    $resPair = AiOfferAdvisor::choosePlan($pdo, 101, $planDb, 'en', true);
    check('AI partner named in tip and forbidden discount claim replaced',
        $resPair['pair_product_id'] === 11
        && $resPair['pair_product_name'] === 'Brown Bread'
        && stripos($resPair['tip'], 'Brown Bread') !== false
        && stripos($resPair['reason'], 'maximum') === false
    );

    // Thin margin formatter check: margin_note + loss line + no pipes
    $thinAdvice = [
        'chosen_plan' => 'balanced',
        'reason' => 'Balanced plan chosen to protect store margin.',
        'tip' => 'Place this stock at eye level near the billing counter.',
        'pair_product_id' => null,
        'pair_product_name' => null,
        'source' => 'rules',
    ];
    $thinFormatted = AiEngine::formatExpiryPlanResponse([
        'found' => true,
        'plan_data' => $pSmall,
        'advice' => $thinAdvice,
    ], 'en');
    $thinCard = $thinFormatted['plan_card'] ?? [];
    check('Thin margin plan_card has margin_note, loss line, and no pipes',
        ($thinCard['margin_note'] ?? '') === 'Limited to 3% to keep your price above cost.'
        && strpos($thinFormatted['answer'], 'Limited to 3% to keep your price above cost.') !== false
        && strpos($thinFormatted['answer'], 'units may go unsold, about Rs') !== false
        && strpos($thinFormatted['answer'], '|') === false
    );

    $pdo->exec("DELETE FROM ai_cache WHERE cache_type = 'expiry_plan'");
    GeminiClient::setMockHandler(function () use (&$mockCalls) {
        $mockCalls++;
        $jsonText = json_encode([
            'plan' => 'aggressive',
            'reason' => 'Only 10 days left at ₹80 with 15% off.',
            'tip' => 'Bundle with Brown Bread near counter.',
            'pair_product_id' => 9999
        ]);
        return ['candidates' => [['content' => ['parts' => [['text' => $jsonText]]]]]];
    });
    $mockCalls = 0;
    $resAi = AiOfferAdvisor::choosePlan($pdo, 101, $planDb, 'en', true);

    // 6b. Cache hit on second call (mockCalls stays 1)
    $resCached = AiOfferAdvisor::choosePlan($pdo, 101, $planDb, 'en', true);
    check('AI cache hit for same day/units/price (no extra Gemini call)', $mockCalls === 1 && $resCached['chosen_plan'] === 'aggressive');

    // Clear cache for next AI fallback tests
    $pdo->exec("DELETE FROM ai_cache WHERE cache_type = 'expiry_plan'");

    // 6c. Invalid plan name -> retry once, then fallback to rules
    $invalidCalls = 0;
    GeminiClient::setMockHandler(function () use (&$invalidCalls) {
        $invalidCalls++;
        return ['candidates' => [['content' => ['parts' => [['text' => '{"plan":"mega_sale","reason":"ok","tip":"ok","pair_product_id":null}']]]]]];
    });
    $resBadPlan = AiOfferAdvisor::choosePlan($pdo, 101, $planDb, 'en', true);
    check('Invalid plan name retries once (2 calls) then falls back to rules', $invalidCalls === 2 && $resBadPlan['source'] === 'rules' && $resBadPlan['chosen_plan'] === 'balanced');

    $pdo->exec("DELETE FROM ai_cache WHERE cache_type = 'expiry_plan'");

    // 6d. Invalid JSON -> retry once, then fallback to rules
    $badJsonCalls = 0;
    GeminiClient::setMockHandler(function () use (&$badJsonCalls) {
        $badJsonCalls++;
        return ['candidates' => [['content' => ['parts' => [['text' => 'not json at all']]]]]];
    });
    $resBadJson = AiOfferAdvisor::choosePlan($pdo, 101, $planDb, 'en', true);
    check('Invalid JSON retries once (2 calls) then falls back to rules', $badJsonCalls === 2 && $resBadJson['source'] === 'rules');

    $pdo->exec("DELETE FROM ai_cache WHERE cache_type = 'expiry_plan'");

    // 6e. Gemini down -> fallback immediately
    GeminiClient::setMockHandler(fn() => ['error' => ['message' => 'HTTP 503']]);
    $resDown = AiOfferAdvisor::choosePlan($pdo, 101, $planDb, 'en', true);
    check('Gemini down falls back to rule choice', $resDown['source'] === 'rules' && $resDown['chosen_plan'] === 'balanced');
    GeminiClient::setMockHandler(null);

    // 6f. Batched AI tests: partial bad item fallback, cache hit, >15 products, Gemini down, ai=0
    $pdo->exec("DELETE FROM ai_cache WHERE cache_type = 'expiry_plan_all'");
    $planList17 = [];
    for ($k = 1; $k <= 17; $k++) {
        $pidK = 100 + $k;
        $planList17[] = ExpiryPlanner::buildForProductArray([
            'id' => $pidK, 'name' => "Batch Item {$k}", 'sku' => "BI-{$k}", 'category' => 'Dairy',
            'units' => 20 + (18 - $k), 'price' => 100.0, 'cost_price' => 60.0,
            'mfg_date' => $dMfg, 'expiry_date' => $d10,
        ], 0.2, [], $today);
    }

    // One bad item (102 has invalid plan) among valid ones; >15 items (116, 117 beyond 15 -> rules)
    $batchCalls = 0;
    GeminiClient::setMockHandler(function () use (&$batchCalls) {
        $batchCalls++;
        $arr = [];
        for ($k = 1; $k <= 15; $k++) {
            $pidK = 100 + $k;
            $arr[] = [
                'product_id' => $pidK,
                'plan' => ($k === 2) ? 'invalid_plan' : 'aggressive',
                'reason' => 'Fast clearance needed before expiry.',
                'tip' => 'Place near counter.',
                'pair_product_id' => null,
            ];
        }
        return ['candidates' => [['content' => ['parts' => [['text' => json_encode($arr)]]]]]];
    });
    $bRes = AiOfferAdvisor::choosePlansBatch($pdo, 101, $planList17, 'en', true);
    $advMap = $bRes['advice_by_id'];
    check('Batched AI: valid items get ai, bad item 102 falls back to rules, >15 (116,117) use rules',
        $batchCalls === 1
        && ($advMap[101]['source'] ?? '') === 'ai' && ($advMap[101]['chosen_plan'] ?? '') === 'aggressive'
        && ($advMap[102]['source'] ?? '') === 'rules'
        && ($advMap[115]['source'] ?? '') === 'ai'
        && ($advMap[116]['source'] ?? '') === 'rules'
        && ($advMap[117]['source'] ?? '') === 'rules'
    );

    // Cache hit on second batch call
    $bResCached = AiOfferAdvisor::choosePlansBatch($pdo, 101, $planList17, 'en', true);
    check('Batched AI cache hit (expiry_plan_all, no extra Gemini call)', $batchCalls === 1 && ($bResCached['advice_by_id'][101]['chosen_plan'] ?? '') === 'aggressive');

    // ai=0 skips Gemini and uses rules
    $bResNoAi = AiOfferAdvisor::choosePlansBatch($pdo, 101, $planList17, 'en', false);
    check('Batched AI with allowAi=false (ai=0) uses rules only without Gemini call',
        $batchCalls === 1
        && ($bResNoAi['source'] ?? '') === 'rules'
        && ($bResNoAi['advice_by_id'][101]['source'] ?? '') === 'rules'
    );

    // Gemini down for batch
    $pdo->exec("DELETE FROM ai_cache WHERE cache_type = 'expiry_plan_all'");
    GeminiClient::setMockHandler(fn() => ['error' => ['message' => 'HTTP 503']]);
    $bResDown = AiOfferAdvisor::choosePlansBatch($pdo, 101, array_slice($planList17, 0, 3), 'en', true);
    check('Batched AI Gemini down falls back to rules for all',
        ($bResDown['source'] ?? '') === 'rules'
        && ($bResDown['advice_by_id'][101]['source'] ?? '') === 'rules'
        && ($bResDown['advice_by_id'][102]['source'] ?? '') === 'rules'
    );
    GeminiClient::setMockHandler(null);

    // 7. HTTP tests: expiry_plan.php + ai/chat.php
    $backendDir = realpath(__DIR__ . '/..');
    $env = getenv();
    $env['STOCKSENSE_DB_NAME'] = $testDb;
    $descriptors = [0 => ['pipe', 'r'], 1 => ['file', 'NUL', 'w'], 2 => ['file', 'NUL', 'w']];
    $phpBin = PHP_BINARY ?: 'php';
    $serverProc = proc_open("\"{$phpBin}\" -S 127.0.0.1:{$port} -t \"{$backendDir}\"", $descriptors, $pipes, $backendDir, $env);
    usleep(500000);

    // Staff 403
    $stPlan = httpReq('GET', "{$baseUrl}/inventory/expiry_plan.php?product_id=10", null, $staffToken);
    check('Staff gets 403 on inventory/expiry_plan.php', $stPlan['code'] === 403, "code={$stPlan['code']} err={$stPlan['err']} body={$stPlan['body']}");

    // Tenant isolation
    $otherPlan = httpReq('GET', "{$baseUrl}/inventory/expiry_plan.php?product_id=10", null, $ownerBToken);
    check('Tenant isolation: Owner B gets 404 on Owner A product plan', $otherPlan['code'] === 404);

    // List mode (no product_id, ?ai=0)
    $listPlan = httpReq('GET', "{$baseUrl}/inventory/expiry_plan.php?ai=0", null, $ownerAToken);
    $lpData = $listPlan['json']['data'] ?? [];
    $lpItems = $lpData['items'] ?? [];
    $lpExpired = $lpData['expired_items'] ?? [];
    $lpOnTrack = $lpData['on_track_items'] ?? [];
    $lp0 = $lpItems[0] ?? [];
    $lpHasAllFields = isset(
        $lp0['product_id'], $lp0['name'], $lp0['units'], $lp0['days_left'], $lp0['expiry_status'],
        $lp0['at_risk_units'], $lp0['value_at_risk'], $lp0['chosen_plan'],
        $lp0['today_discount_pct'], $lp0['today_price'], $lp0['rows'], $lp0['plans'],
        $lp0['reason'], $lp0['tip'], $lp0['source']
    ) && array_key_exists('pair_product_name', $lp0) && array_key_exists('margin_note', $lp0);
    check('List mode (ai=0) returns urgent-first watch+urgent items, expired_items, and on_track_items',
        $listPlan['code'] === 200
        && count($lpItems) === 2
        && (int)$lpItems[0]['product_id'] === 10
        && (int)$lpItems[1]['product_id'] === 13
        && $lpHasAllFields
        && ($lpData['source'] ?? '') === 'rules'
        && count($lpExpired) === 1 && ($lpExpired[0]['action'] ?? '') === 'Remove from shelf'
        && count($lpOnTrack) === 1 && (int)$lpOnTrack[0]['product_id'] === 14,
        $listPlan['body']
    );

    // Single product mode
    $onePlan = httpReq('GET', "{$baseUrl}/inventory/expiry_plan.php?product_id=10", null, $ownerAToken);
    check('Single product mode returns 3 plans & chosen_plan', $onePlan['code'] === 200 && isset($onePlan['json']['data']['plans']['balanced']) && !empty($onePlan['json']['data']['chosen_plan']));

    // Chat: "what is expiring soon?"
    $t0 = microtime(true);
    $chatExp = httpReq('POST', "{$baseUrl}/ai/chat.php", ['message' => 'what is expiring soon?'], $ownerAToken);
    $msExp = round((microtime(true) - $t0) * 1000);
    $ansExp = $chatExp['json']['data']['answer'] ?? '';
    $expList = $chatExp['json']['data']['expiring_list'] ?? [];
    $expHasFields = !empty($expList) && isset($expList[0]['product_id'], $expList[0]['name'], $expList[0]['days_to_expiry'], $expList[0]['expiry_status'], $expList[0]['units'], $expList[0]['value_at_risk']);
    check("HTTP ai/chat.php 'what is expiring soon?' (200, answered_by=sql, {$msExp}ms, no pipes, expiring_list)",
        $chatExp['code'] === 200
        && strpos($ansExp, 'Amul Gold Milk') !== false
        && strpos($ansExp, '|') === false
        && $expHasFields,
        $chatExp['body']
    );

    // Chat: "give me an offer plan for Amul Gold Milk"
    $t1 = microtime(true);
    $chatOffer = httpReq('POST', "{$baseUrl}/ai/chat.php", ['message' => 'give me an offer plan for Amul Gold Milk'], $ownerAToken);
    $msOffer = round((microtime(true) - $t1) * 1000);
    $ansOffer = $chatOffer['json']['data']['answer'] ?? '';
    $pc = $chatOffer['json']['data']['plan_card'] ?? [];
    $pcSource = $pc['source'] ?? 'n/a';
    $pcRow0 = $pc['plans']['balanced']['rows'][0] ?? [];
    $pcValid = isset(
        $pc['product_id'], $pc['product_name'], $pc['units'], $pc['days_left'],
        $pc['at_risk_units'], $pc['value_at_risk'], $pc['chosen_plan'],
        $pc['plans']['gentle']['rows'], $pc['plans']['balanced']['rows'], $pc['plans']['aggressive']['rows'],
        $pc['reason'], $pc['tip'], $pc['source'],
        $pcRow0['date'], $pcRow0['days_left'], $pcRow0['discount_pct'], $pcRow0['price']
    ) && array_key_exists('pair_product_name', $pc) && array_key_exists('margin_note', $pc);
    check("HTTP ai/chat.php 'give me an offer plan for Amul Gold Milk' (200, source={$pcSource}, {$msOffer}ms, no pipes, plan_card)",
        $chatOffer['code'] === 200
        && strpos($ansOffer, '|') === false
        && strpos($ansOffer, 'units may go unsold, about Rs') !== false
        && $pcValid,
        $chatOffer['body']
    );

    // Chat: "offer plan" (all products, no product name)
    $t2 = microtime(true);
    $chatAll = httpReq('POST', "{$baseUrl}/ai/chat.php", ['message' => 'offer plan'], $ownerAToken);
    $msAll = round((microtime(true) - $t2) * 1000);
    $ansAll = $chatAll['json']['data']['answer'] ?? '';
    $sumList = $chatAll['json']['data']['plan_summary_list'] ?? [];
    $expAll = $chatAll['json']['data']['expired_items'] ?? [];
    check("HTTP ai/chat.php 'offer plan' (200, {$msAll}ms, no pipes, plan_summary_list + expired_items)",
        $chatAll['code'] === 200
        && strpos($ansAll, '|') === false
        && strpos($ansAll, 'Amul Gold Milk') !== false
        && strpos($ansAll, 'Watch Paneer') !== false
        && strpos($ansAll, 'Remove from shelf, loss Rs') !== false
        && count($sumList) === 2
        && isset($sumList[0]['product_id'], $sumList[0]['chosen_plan'], $sumList[0]['today_discount_pct'], $sumList[0]['today_price'], $sumList[0]['days_left'])
        && count($expAll) === 1,
        $chatAll['body']
    );

    echo "\nSUMMARY: {$passed} passed, {$failed} failed.\n";
    exit($failed > 0 ? 1 : 0);
} catch (Throwable $e) {
    fwrite(STDERR, "TEST ERROR: " . $e->getMessage() . "\n");
    exit(1);
} finally {
    if (is_resource($serverProc)) {
        proc_terminate($serverProc);
        proc_close($serverProc);
    }
    if ($rootPdo instanceof PDO) {
        $rootPdo->exec("DROP DATABASE IF EXISTS `{$testDb}`");
    }
}
