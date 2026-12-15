<?php

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo "Forbidden: CLI execution only.\n";
    exit(1);
}

/**
 * Automated end-to-end test suite for Product Offers ("Start plan"),
 * automatic billing discount, read endpoints, cleanup hooks, and daily offer notifications.
 * Uses a throwaway database (dropped in finally), PHP_BINARY, and php -S output redirected to NUL.
 */

date_default_timezone_set('Asia/Kolkata');
$testDb = 'stocksense_test_offers_' . getmypid();
$dbHost = '127.0.0.1';
$dbUser = 'root';
$dbPass = '';
$port = 18930;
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
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [
        'code' => $code,
        'body' => (string)$body,
        'json' => json_decode((string)$body, true),
    ];
}

$rootPdo = null;
require_once __DIR__ . '/test_db_helper.php';
$proc = null;
$rootPdo = null;
$tempFiles = [];
$cleanupTestEnv = testDbRegisterCleanup($testDb, $dbHost, $dbUser, $dbPass, $proc, $tempFiles, $rootPdo);

try {
    $rootPdo = new PDO("mysql:host={$dbHost};charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $rootPdo->exec("DROP DATABASE IF EXISTS `{$testDb}`");
    $rootPdo->exec("CREATE DATABASE `{$testDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    foreach ($rootPdo->query("SHOW TABLES FROM stocksense")->fetchAll(PDO::FETCH_COLUMN) as $t) {
        $rootPdo->exec("CREATE TABLE `{$testDb}`.`{$t}` LIKE `stocksense`.`{$t}`");
    }
    $rootPdo->exec("USE `{$testDb}`");

    $today = new DateTimeImmutable('today', new DateTimeZone('Asia/Kolkata'));
    $mfg = $today->modify('-5 days')->format('Y-m-d');
    $exp10 = $today->modify('+10 days')->format('Y-m-d');
    $exp5 = $today->modify('+5 days')->format('Y-m-d');
    $expPast = $today->modify('-2 days')->format('Y-m-d');
    $expNew = $today->modify('+25 days')->format('Y-m-d');

    $hash = password_hash('TestPass123!', PASSWORD_BCRYPT);
    $rootPdo->exec("INSERT INTO owner_account (id, full_name, shop_name, email, password) VALUES
        (101, 'Owner A', 'Alpha Store', 'a_off@test.com', '{$hash}'),
        (102, 'Owner B', 'Beta Store', 'b_off@test.com', '{$hash}')
    ");
    $rootPdo->exec("INSERT INTO user_settings (user_id) VALUES (101), (102)");

    $ownerATok = 'tok_off_a_' . bin2hex(random_bytes(8));
    $ownerBTok = 'tok_off_b_' . bin2hex(random_bytes(8));
    $rootPdo->prepare("INSERT INTO tokens (user_id, role, token_hash, expires_at) VALUES (101, 'owner', ?, DATE_ADD(NOW(), INTERVAL 1 DAY))")->execute([hash('sha256', $ownerATok)]);
    $rootPdo->prepare("INSERT INTO tokens (user_id, role, token_hash, expires_at) VALUES (102, 'owner', ?, DATE_ADD(NOW(), INTERVAL 1 DAY))")->execute([hash('sha256', $ownerBTok)]);

    $rootPdo->prepare("INSERT INTO staff_accounts (id, shop_owner_id, name, username, pin_hash, status) VALUES (1, 101, 'Cashier', 'cash.off', ?, 'active')")->execute([password_hash('123456', PASSWORD_BCRYPT)]);
    $staffTok = 'tok_off_st_' . bin2hex(random_bytes(8));
    $rootPdo->prepare("INSERT INTO tokens (user_id, staff_id, role, token_hash, expires_at) VALUES (101, 1, 'staff', ?, DATE_ADD(NOW(), INTERVAL 1 DAY))")->execute([hash('sha256', $staffTok)]);

    // #10 Bread: price 100, cost 60, 40 units, exp in 10d -> balanced today=5%, price=95
    // #11 Thin Margin Milk: price 100, cost 96, 20 units, exp in 5d -> floor((4/100)*100)-5 = 0% cap, price never < 96
    // #12 No Expiry: no expiry_date
    // #13 Zero Units: 0 units, exp in 5d
    // #14 Expired: 5 units, exp in past
    // #15 WriteOff Test: 10 units, exp in 5d (started then expired in DB before write-off)
    // #20 Shop B item
    $rootPdo->exec("INSERT INTO products (id, shop_owner_id, name, sku, category, price, cost_price, units, min_stock_threshold, mfg_date, expiry_date, status) VALUES
        (10, 101, 'Bread', 'BRD-10', 'Bakery', 100.00, 60.00, 40, 5, '{$mfg}', '{$exp10}', 'In stock'),
        (11, 101, 'Thin Milk', 'MLK-11', 'Dairy', 100.00, 93.00, 20, 5, '{$mfg}', '{$exp5}', 'In stock'),
        (12, 101, 'Rice', 'RIC-12', 'Grains', 80.00, 50.00, 15, 5, NULL, NULL, 'In stock'),
        (13, 101, 'Zero Butter', 'BTR-13', 'Dairy', 60.00, 40.00, 0, 5, '{$mfg}', '{$exp5}', 'Out of stock'),
        (14, 101, 'Old Curd', 'CRD-14', 'Dairy', 50.00, 30.00, 5, 5, '{$mfg}', '{$expPast}', 'In stock'),
        (15, 101, 'Cake', 'CAK-15', 'Bakery', 200.00, 120.00, 10, 2, '{$mfg}', '{$exp5}', 'In stock'),
        (16, 101, 'Butter Equal', 'BTR-16', 'Dairy', 55.00, 55.00, 15, 2, '{$mfg}', '{$exp5}', 'In stock'),
        (17, 101, 'Butter OneBelow', 'BTR-17', 'Dairy', 55.00, 54.00, 15, 2, '{$mfg}', '{$exp5}', 'In stock'),
        (20, 102, 'Shop B Item', 'SHB-20', 'General', 50.00, 30.00, 10, 2, '{$mfg}', '{$exp5}', 'In stock')
    ");

    // Start PHP built-in server with NUL output
    $backendDir = realpath(__DIR__ . '/..');
    $env = getenv();
    $env['STOCKSENSE_DB_NAME'] = $testDb;
    $env['STOCKSENSE_DB_HOST'] = $dbHost;
    $env['STOCKSENSE_DB_USER'] = $dbUser;
    $env['STOCKSENSE_DB_PASS'] = $dbPass;
    $cmd = escapeshellarg(PHP_BINARY) . " -S 127.0.0.1:{$port} -t " . escapeshellarg($backendDir);
    $spec = [0 => ['file', 'NUL', 'r'], 1 => ['file', 'NUL', 'w'], 2 => ['file', 'NUL', 'w']];
    $proc = proc_open($cmd, $spec, $pipes, $backendDir, $env);
    usleep(500000);

    // 1. Start offer validations
    $rNoExp = httpReq('POST', "{$baseUrl}/offers/start.php", ['product_id' => 12, 'plan_type' => 'balanced'], $ownerATok);
    check('Rejects product with no expiry date (422)', $rNoExp['code'] === 422, $rNoExp['body']);

    $rZero = httpReq('POST', "{$baseUrl}/offers/start.php", ['product_id' => 13, 'plan_type' => 'balanced'], $ownerATok);
    check('Rejects product with 0 units (422)', $rZero['code'] === 422, $rZero['body']);

    $rExp = httpReq('POST', "{$baseUrl}/offers/start.php", ['product_id' => 14, 'plan_type' => 'balanced'], $ownerATok);
    check('Rejects expired product (422)', $rExp['code'] === 422, $rExp['body']);

    $rCross = httpReq('POST', "{$baseUrl}/offers/start.php", ['product_id' => 20, 'plan_type' => 'balanced'], $ownerATok);
    check('Rejects other shop product (404)', $rCross['code'] === 404, $rCross['body']);

    // 2. Staff blocked on start/stop/active
    $stStart = httpReq('POST', "{$baseUrl}/offers/start.php", ['product_id' => 10, 'plan_type' => 'balanced'], $staffTok);
    $stStop = httpReq('POST', "{$baseUrl}/offers/stop.php", ['product_id' => 10], $staffTok);
    $stActive = httpReq('GET', "{$baseUrl}/offers/active.php", null, $staffTok);
    check('Staff gets 403 on offers/start, stop, active', $stStart['code'] === 403 && $stStop['code'] === 403 && $stActive['code'] === 403);

    // 3. Start balanced offer on Bread (#10)
    $startRes = httpReq('POST', "{$baseUrl}/offers/start.php", ['product_id' => 10, 'plan_type' => 'balanced'], $ownerATok);
    $offer10 = $startRes['json']['data']['offer'] ?? [];
    $expectedEnd10 = $today->modify('+9 days')->format('Y-m-d');
    check('Start offer returns 201 with today pct=5, offer_price=95, end_date=expiry-1',
        $startRes['code'] === 201
        && (int)($offer10['pct'] ?? -1) === 5
        && (float)($offer10['offer_price'] ?? 0) === 95.0
        && ($offer10['end_date'] ?? '') === $expectedEnd10
        && count($offer10['schedule'] ?? []) === 10,
        $startRes['body']
    );

    // Second start rejected
    $startDup = httpReq('POST', "{$baseUrl}/offers/start.php", ['product_id' => 10, 'plan_type' => 'gentle'], $ownerATok);
    check('Second start on same product rejected (409)', $startDup['code'] === 409, $startDup['body']);

    // Thin margin (#11): cost 93, price 100 -> peak capped at 2%, offer_price=98 >= 93, effective pct=2
    $startThin = httpReq('POST', "{$baseUrl}/offers/start.php", ['product_id' => 11, 'plan_type' => 'aggressive'], $ownerATok);
    $offer11 = $startThin['json']['data']['offer'] ?? [];
    check('Thin margin offer price never goes below cost (98 >= 93) and reports effective pct=2',
        $startThin['code'] === 201 && (float)($offer11['offer_price'] ?? 0) === 98.0 && (int)($offer11['pct'] ?? 0) === 2,
        $startThin['body']
    );

    // Zero-margin products (#16 cost=price=55, #17 cost=54 price=55) rejected with no_margin
    $startEq = httpReq('POST', "{$baseUrl}/offers/start.php", ['product_id' => 16, 'plan_type' => 'balanced'], $ownerATok);
    $startOne = httpReq('POST', "{$baseUrl}/offers/start.php", ['product_id' => 17, 'plan_type' => 'balanced'], $ownerATok);
    check('Zero-margin (cost=price) rejected with 422 no_margin',
        $startEq['code'] === 422 && ($startEq['json']['error_code'] ?? '') === 'no_margin',
        $startEq['body']
    );
    check('Near-zero margin (cost=price-1) rejected with 422 no_margin',
        $startOne['code'] === 422 && ($startOne['json']['error_code'] ?? '') === 'no_margin',
        $startOne['body']
    );

    // 4. Read endpoints show active_offer (owner + staff)
    $gpStaff = httpReq('GET', "{$baseUrl}/inventory/get_products.php?search=BRD-10", null, $staffTok);
    $gpOffer = $gpStaff['json']['data']['products'][0]['active_offer'] ?? null;
    check('Staff get_products shows active_offer with pct=5, offer_price=95',
        $gpOffer !== null && (int)$gpOffer['pct'] === 5 && (float)$gpOffer['offer_price'] === 95.0,
        json_encode($gpOffer)
    );

    $gpdStaff = httpReq('GET', "{$baseUrl}/inventory/get_product_detail.php?id=10", null, $staffTok);
    $gpdOffer = $gpdStaff['json']['data']['product']['active_offer'] ?? null;
    check('Staff get_product_detail shows active_offer', $gpdOffer !== null && (float)$gpdOffer['offer_price'] === 95.0);

    $epRes = httpReq('GET', "{$baseUrl}/inventory/expiry_plan.php?ai=0", null, $ownerATok);
    $epItems = $epRes['json']['data']['items'] ?? [];
    $epBread = null;
    $epButterEq = null;
    foreach ($epItems as $epi) {
        if ((int)($epi['product_id'] ?? 0) === 10) $epBread = $epi;
        if ((int)($epi['product_id'] ?? 0) === 16) $epButterEq = $epi;
    }
    check('expiry_plan.php includes active_offer and offer_possible=true on Bread',
        $epBread !== null && !empty($epBread['active_offer']['offer_id']) && !empty($epBread['offer_possible'])
    );
    check('expiry_plan.php sets offer_possible=false, can_start=false, no_offer_reason when cost=price',
        $epButterEq !== null
        && ($epButterEq['offer_possible'] ?? true) === false
        && ($epButterEq['plans']['balanced']['can_start'] ?? true) === false
        && !empty($epButterEq['plans']['balanced']['no_offer_reason']),
        json_encode($epButterEq)
    );

    $actOwnerA = httpReq('GET', "{$baseUrl}/offers/active.php", null, $ownerATok);
    $actOwnerB = httpReq('GET', "{$baseUrl}/offers/active.php", null, $ownerBTok);
    check('offers/active.php returns 2 for Owner A and 0 for Owner B (tenant isolation)',
        $actOwnerA['code'] === 200 && count($actOwnerA['json']['data']['offers'] ?? []) === 2
        && $actOwnerB['code'] === 200 && count($actOwnerB['json']['data']['offers'] ?? []) === 0
    );

    // 5. Billing applies offer price & stores original_price, offer_discount_pct, offer_id
    // Staff also sends a fake unit_price=10 -> backend ignores it and charges 95!
    $saleRes = httpReq('POST', "{$baseUrl}/sales/create.php", [
        'items' => [
            ['product_id' => 10, 'quantity' => 2, 'unit_price' => 10],
        ]
    ], $staffTok);
    $saleData = $saleRes['json']['data'] ?? [];
    $saleLine = $saleData['items'][0] ?? [];
    check('Billing charges offer_price=95 (total=190) and returns original_price=100, pct=5',
        $saleRes['code'] === 201
        && (float)($saleData['total_amount'] ?? 0) === 190.0
        && (float)($saleLine['unit_price'] ?? 0) === 95.0
        && (float)($saleLine['original_price'] ?? 0) === 100.0
        && (float)($saleLine['offer_discount_pct'] ?? 0) === 5.0,
        $saleRes['body']
    );

    // Verify sales_items DB row and sales/list.php and sales/summary.php revenue
    $siRow = $rootPdo->query("SELECT unit_price, original_price, offer_discount_pct, offer_id, line_total FROM sales_items ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    check('sales_items stores unit_price=95, original_price=100, pct=5, offer_id',
        (float)$siRow['unit_price'] === 95.0
        && (float)$siRow['original_price'] === 100.0
        && (float)$siRow['offer_discount_pct'] === 5.0
        && (int)$siRow['offer_id'] === (int)$offer10['offer_id']
        && (float)$siRow['line_total'] === 190.0,
        json_encode($siRow)
    );

    $sumRes = httpReq('GET', "{$baseUrl}/sales/summary.php?days=1", null, $ownerATok);
    check('sales/summary.php uses charged price (190)',
        (float)($sumRes['json']['data']['total_sales_amount'] ?? 0) === 190.0,
        $sumRes['body']
    );

    // 6. Daily notification created once and deduped in push_log
    $notif1 = httpReq('GET', "{$baseUrl}/notifications/list.php?type=offer", null, $ownerATok);
    $nItems = $notif1['json']['data']['items'] ?? [];
    check('Daily offer notification returned with Today\'s offers text',
        count($nItems) === 1 && strpos((string)($nItems[0]['body'] ?? ''), "Today's offers: ") === 0 && strpos((string)($nItems[0]['body'] ?? ''), "Bread 5% off ₹95") !== false,
        json_encode($nItems)
    );

    // Insert a dummy device token first, then verify push_log dedupe!
    $rootPdo->exec("INSERT INTO device_tokens (shop_id, user_id, fcm_token, platform) VALUES (101, 101, 'dummy_fcm_tok_101', 'android')");
    putenv("STOCKSENSE_DB_NAME={$testDb}");
    require_once __DIR__ . '/../includes/PushNotifier.php';
    $p2 = PushNotifier::send($rootPdo, 101, 'offer', "Today's offers", $nItems[0]['body'], ['type' => 'offer'], "offer:daily:101:" . $today->format('Y-m-d'));
    $p3 = PushNotifier::send($rootPdo, 101, 'offer', "Today's offers", $nItems[0]['body'], ['type' => 'offer'], "offer:daily:101:" . $today->format('Y-m-d'));
    check('PushNotifier offer push dedupes once per day', ($p2['reason'] ?? '') !== 'deduplicated' && ($p3['reason'] ?? '') === 'deduplicated', json_encode([$p2, $p3]));

    // 7. Ignored cases:
    // 7a) units = 0 -> ignored
    $rootPdo->exec("UPDATE products SET units = 0 WHERE id = 10");
    $gpZero = httpReq('GET', "{$baseUrl}/inventory/get_products.php?search=BRD-10", null, $ownerATok);
    check('Offer ignored when units = 0', ($gpZero['json']['data']['products'][0]['active_offer'] ?? null) === null);
    $rootPdo->exec("UPDATE products SET units = 38 WHERE id = 10");

    // 7b) after end_date -> ignored & completed
    $yesterday = $today->modify('-1 day')->format('Y-m-d');
    $rootPdo->exec("UPDATE product_offers SET end_date = '{$yesterday}' WHERE id = " . (int)$offer10['offer_id']);
    $gpAfterEnd = httpReq('GET', "{$baseUrl}/inventory/get_products.php?search=BRD-10", null, $ownerATok);
    $statusAfterEnd = $rootPdo->query("SELECT status FROM product_offers WHERE id = " . (int)$offer10['offer_id'])->fetchColumn();
    check('Offer ignored and marked completed after end_date', ($gpAfterEnd['json']['data']['products'][0]['active_offer'] ?? null) === null && $statusAfterEnd === 'completed');

    // 7c) expiry date changed via update_product -> completed and ignored
    $reStart = httpReq('POST', "{$baseUrl}/offers/start.php", ['product_id' => 10, 'plan_type' => 'gentle'], $ownerATok);
    $offer10bId = (int)($reStart['json']['data']['offer']['offer_id'] ?? 0);
    $updExp = httpReq('POST', "{$baseUrl}/inventory/update_product.php", ['id' => 10, 'expiry_date' => $expNew], $ownerATok);
    $statusAfterExpChg = $rootPdo->query("SELECT status FROM product_offers WHERE id = {$offer10bId}")->fetchColumn();
    check('Changing expiry_date completes active offer', $updExp['code'] === 200 && $statusAfterExpChg === 'completed');

    // 7d) stop works & billing charges full price (100) after stop
    $stopRes = httpReq('POST', "{$baseUrl}/offers/stop.php", ['product_id' => 11], $ownerATok);
    $saleFull = httpReq('POST', "{$baseUrl}/sales/create.php", ['items' => [['product_id' => 11, 'quantity' => 1]]], $ownerATok);
    $saleFullLine = $saleFull['json']['data']['items'][0] ?? [];
    check('Stop works and billing charges full price (100) with null offer fields',
        $stopRes['code'] === 200
        && (float)($saleFullLine['unit_price'] ?? 0) === 100.0
        && array_key_exists('original_price', $saleFullLine)
        && $saleFullLine['original_price'] === null,
        $saleFull['body']
    );

    // 7e) write_off_expired completes active offer
    $startCake = httpReq('POST', "{$baseUrl}/offers/start.php", ['product_id' => 15, 'plan_type' => 'balanced'], $ownerATok);
    $cakeOfferId = (int)($startCake['json']['data']['offer']['offer_id'] ?? 0);
    $rootPdo->exec("UPDATE products SET expiry_date = '{$expPast}' WHERE id = 15");
    $woCake = httpReq('POST', "{$baseUrl}/inventory/write_off_expired.php", ['product_id' => 15], $ownerATok);
    $cakeOfferStatus = $rootPdo->query("SELECT status FROM product_offers WHERE id = {$cakeOfferId}")->fetchColumn();
    check('write_off_expired completes active offer', $woCake['code'] === 200 && $cakeOfferStatus === 'completed');

    // 8. Stacking check (documenting current behaviour): active expiry offer + bundle deal on same bill
    $rootPdo->exec("INSERT INTO products (id, shop_owner_id, name, sku, category, price, cost_price, units, min_stock_threshold, mfg_date, expiry_date, status) VALUES
        (30, 101, 'Stack A', 'STK-A', 'Dairy', 100.00, 90.00, 20, 2, '{$mfg}', '{$exp5}', 'In stock'),
        (31, 101, 'Stack B', 'STK-B', 'Dairy', 60.00, 50.00, 20, 2, NULL, NULL, 'In stock')
    ");
    $rootPdo->exec("INSERT INTO bundle_offers (shop_owner_id, product_id_1, product_id_2, offer_price, combined_price, status) VALUES (101, 30, 31, 128.00, 160.00, 'active')");
    $startStack = httpReq('POST', "{$baseUrl}/offers/start.php", ['product_id' => 30, 'plan_type' => 'aggressive'], $ownerATok);
    $stackPrev = httpReq('POST', "{$baseUrl}/sales/preview_offers.php", [
        'items' => [
            ['product_id' => 30, 'quantity' => 1],
            ['product_id' => 31, 'quantity' => 1],
        ]
    ], $ownerATok);
    $stackSale = httpReq('POST', "{$baseUrl}/sales/create.php", [
        'items' => [
            ['product_id' => 30, 'quantity' => 1],
            ['product_id' => 31, 'quantity' => 1],
        ]
    ], $ownerATok);
    $spData = $stackPrev['json']['data'] ?? [];
    $ssData = $stackSale['json']['data'] ?? [];
    check('Stacking capped at cost: preview & create return subtotal=155, bundle_discount=15, total=140 (= cost 90+50)',
        $startStack['code'] === 201
        && $stackPrev['code'] === 200
        && $stackSale['code'] === 201
        && abs((float)($spData['subtotal'] ?? 0) - 155.0) < 0.01
        && abs((float)($spData['bundle_discount'] ?? 0) - 15.0) < 0.01
        && abs((float)($spData['total_amount'] ?? 0) - 140.0) < 0.01
        && abs((float)($ssData['subtotal'] ?? 0) - 155.0) < 0.01
        && abs((float)($ssData['bundle_discount'] ?? 0) - 15.0) < 0.01
        && abs((float)($ssData['total_amount'] ?? 0) - 140.0) < 0.01,
        $stackSale['body']
    );

    // Bundle without any expiry offer is unchanged (not capped by cost)
    httpReq('POST', "{$baseUrl}/offers/stop.php", ['product_id' => 30], $ownerATok);
    $rootPdo->exec("UPDATE products SET cost_price = 95.00 WHERE id = 30");
    $rootPdo->exec("UPDATE products SET cost_price = 55.00 WHERE id = 31"); // combined cost 150 > bundle 128
    $noOfferSale = httpReq('POST', "{$baseUrl}/sales/create.php", [
        'items' => [
            ['product_id' => 30, 'quantity' => 1],
            ['product_id' => 31, 'quantity' => 1],
        ]
    ], $ownerATok);
    $noData = $noOfferSale['json']['data'] ?? [];
    check('Bundle without expiry offer is unchanged (subtotal=160, bundle_discount=32, total=128)',
        $noOfferSale['code'] === 201
        && abs((float)($noData['subtotal'] ?? 0) - 160.0) < 0.01
        && abs((float)($noData['bundle_discount'] ?? 0) - 32.0) < 0.01
        && abs((float)($noData['total_amount'] ?? 0) - 128.0) < 0.01,
        $noOfferSale['body']
    );
} finally {
    $cleanupTestEnv();
}

echo "\nSUMMARY: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
