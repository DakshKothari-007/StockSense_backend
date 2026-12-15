<?php

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo "Forbidden: CLI execution only.\n";
    exit(1);
}

/**
 * Automated end-to-end test suite for Offer Plan Phase 2 (batch-tied offers & split price lines).
 * Uses a throwaway database (dropped in finally), PHP_BINARY, and php -S output redirected to NUL.
 */

date_default_timezone_set('Asia/Kolkata');

require_once __DIR__ . '/../includes/BatchHelper.php';
require_once __DIR__ . '/../migrations/19_add_batch_id_to_offers_and_sales_items.php';

$testDb = 'stocksense_test_offer_batches_' . getmypid();
$dbHost = '127.0.0.1';
$dbUser = 'root';
$dbPass = '';
$port = 18937;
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
    $expPast = $today->modify('-2 days')->format('Y-m-d');
    $exp5 = $today->modify('+5 days')->format('Y-m-d');
    $exp10 = $today->modify('+10 days')->format('Y-m-d');
    $exp20 = $today->modify('+20 days')->format('Y-m-d');
    $exp25 = $today->modify('+25 days')->format('Y-m-d');

    $rootPdo->prepare("INSERT INTO owner_account (id, full_name, email, password, shop_name) VALUES (1, 'Owner A', 'oa@test.local', 'x', 'Shop A'), (2, 'Owner B', 'ob@test.local', 'x', 'Shop B')")->execute();
    $rootPdo->prepare("INSERT INTO user_settings (user_id) VALUES (1), (2)")->execute();

    $tokA = 'tok_ob_a_' . bin2hex(random_bytes(8));
    $tokB = 'tok_ob_b_' . bin2hex(random_bytes(8));
    $stTok = 'tok_ob_st_' . bin2hex(random_bytes(8));
    $rootPdo->prepare("INSERT INTO tokens (user_id, role, token_hash, expires_at) VALUES (1, 'owner', ?, DATE_ADD(NOW(), INTERVAL 1 DAY)), (2, 'owner', ?, DATE_ADD(NOW(), INTERVAL 1 DAY))")
        ->execute([hash('sha256', $tokA), hash('sha256', $tokB)]);

    $rootPdo->prepare("INSERT INTO staff_accounts (id, shop_owner_id, name, username, pin_hash, status) VALUES (1, 1, 'Cashier', 'cashob', 'x', 'active')")->execute();
    $rootPdo->prepare("INSERT INTO tokens (user_id, staff_id, role, token_hash, expires_at) VALUES (1, 1, 'staff', ?, DATE_ADD(NOW(), INTERVAL 1 DAY))")
        ->execute([hash('sha256', $stTok)]);

    // Products:
    // 1: Split Milk (price 100, cost 60, total 14: 4@exp5 + 10@exp20)
    // 2: Undated Rice (price 80, cost 50, total 10, no batches)
    // 3: Expired Cheese (price 100, cost 60, total 5, 5@expPast)
    // 4: Sub-batch Curd (price 100, cost 60, total 10: 6@exp10 + 4@exp25)
    // 5: BatchDateChange Butter (price 100, cost 60, total 8: 8@exp10)
    // 6: Bundle Partner Tea (price 60, cost 50, total 20, undated)
    // 7: Migration Backfill Test (price 100, cost 60, total 6: 6@exp10)
    // 8: Shop B product
    $rootPdo->exec("INSERT INTO products (id, shop_owner_id, name, sku, category, price, cost_price, units, min_stock_threshold) VALUES
        (1, 1, 'Split Milk', 'SKU-1', 'Dairy', 100, 60, 14, 2),
        (2, 1, 'Undated Rice', 'SKU-2', 'Grains', 80, 50, 10, 2),
        (3, 1, 'Expired Cheese', 'SKU-3', 'Dairy', 100, 60, 5, 2),
        (4, 1, 'SubBatch Curd', 'SKU-4', 'Dairy', 100, 60, 10, 2),
        (5, 1, 'ChangeDate Butter', 'SKU-5', 'Dairy', 100, 60, 8, 2),
        (6, 1, 'Bundle Tea', 'SKU-6', 'Beverages', 60, 50, 20, 2),
        (7, 1, 'Backfill Item', 'SKU-7', 'Dairy', 100, 60, 6, 2),
        (8, 2, 'Shop B Item', 'SKU-8', 'General', 100, 60, 10, 2)
    ");

    $rootPdo->beginTransaction();
    $b1Offer = BatchHelper::addBatch($rootPdo, 1, 1, 4, $mfg, $exp5, 'manual', null);
    $b1Next = BatchHelper::addBatch($rootPdo, 1, 1, 10, $mfg, $exp20, 'manual', null);
    $b3Exp = BatchHelper::addBatch($rootPdo, 1, 3, 5, $mfg, $expPast, 'manual', null);
    $b4Offer = BatchHelper::addBatch($rootPdo, 1, 4, 6, $mfg, $exp10, 'manual', null);
    BatchHelper::addBatch($rootPdo, 1, 4, 4, $mfg, $exp25, 'manual', null);
    $b5 = BatchHelper::addBatch($rootPdo, 1, 5, 8, $mfg, $exp10, 'manual', null);
    $b7 = BatchHelper::addBatch($rootPdo, 1, 7, 6, $mfg, $exp10, 'manual', null);
    $rootPdo->commit();

    // Migration 19 backfill + idempotency
    $end10 = OfferHelper::expectedEndDate($exp10, $today);
    $endBad = $today->modify('+12 days')->format('Y-m-d');
    $rootPdo->prepare("INSERT INTO product_offers (id, shop_owner_id, product_id, batch_id, plan_type, start_date, end_date, schedule_json, status) VALUES
        (901, 1, 7, NULL, 'balanced', ?, ?, '[]', 'active'),
        (902, 1, 7, NULL, 'gentle', ?, ?, '[]', 'active')
    ")->execute([$today->format('Y-m-d'), $end10, $today->format('Y-m-d'), $endBad]);

    runMigration19($rootPdo, true);
    $b901 = $rootPdo->query("SELECT batch_id, status FROM product_offers WHERE id = 901")->fetch(PDO::FETCH_ASSOC);
    $s902 = $rootPdo->query("SELECT status FROM product_offers WHERE id = 902")->fetchColumn();
    check('Migration 19 backfills matching offer batch_id and completes unmatched offer',
        (int)$b901['batch_id'] === (int)$b7['id'] && $b901['status'] === 'active' && $s902 === 'completed'
    );
    runMigration19($rootPdo, true);
    $b901Again = $rootPdo->query("SELECT batch_id, status FROM product_offers WHERE id = 901")->fetch(PDO::FETCH_ASSOC);
    check('Migration 19 is idempotent', (int)$b901Again['batch_id'] === (int)$b7['id'] && $b901Again['status'] === 'active');
    $rootPdo->exec("DELETE FROM product_offers WHERE id IN (901, 902)");

    // Start php -S with throwaway DB
    $backendDir = realpath(__DIR__ . '/..');
    $env = getenv();
    $env['STOCKSENSE_DB_HOST'] = $dbHost;
    $env['STOCKSENSE_DB_NAME'] = $testDb;
    $env['STOCKSENSE_DB_USER'] = $dbUser;
    $env['STOCKSENSE_DB_PASS'] = $dbPass;
    $cmd = escapeshellarg(PHP_BINARY) . " -S 127.0.0.1:{$port} -t " . escapeshellarg($backendDir);
    $descriptors = [0 => ['file', 'NUL', 'r'], 1 => ['file', 'NUL', 'w'], 2 => ['file', 'NUL', 'w']];
    $proc = proc_open($cmd, $descriptors, $pipes, $backendDir, $env);
    usleep(500000);

    // 1. Staff & cross-shop isolation
    $stStart = httpReq('POST', "{$baseUrl}/offers/start.php", ['product_id' => 1, 'plan_type' => 'balanced'], $stTok);
    $stStop = httpReq('POST', "{$baseUrl}/offers/stop.php", ['product_id' => 1], $stTok);
    $obStart = httpReq('POST', "{$baseUrl}/offers/start.php", ['product_id' => 1, 'plan_type' => 'balanced'], $tokB);
    check('Staff blocked on start/stop (403) and other shop gets 404',
        $stStart['code'] === 403 && $stStop['code'] === 403 && $obStart['code'] === 404
    );

    // 2. Start rejected when no dated batch or nearest batch expired
    $rNoDate = httpReq('POST', "{$baseUrl}/offers/start.php", ['product_id' => 2, 'plan_type' => 'balanced'], $tokA);
    $rExp = httpReq('POST', "{$baseUrl}/offers/start.php", ['product_id' => 3, 'plan_type' => 'balanced'], $tokA);
    check('Start rejected when no dated batch (422) or nearest batch expired (422)',
        $rNoDate['code'] === 422 && $rExp['code'] === 422
    );

    // 3. Start ties to nearest non-expired batch (#1 -> b1Offer: 4@exp5)
    $start1 = httpReq('POST', "{$baseUrl}/offers/start.php", ['product_id' => 1, 'plan_type' => 'balanced'], $tokA);
    $off1 = $start1['json']['data']['offer'] ?? [];
    check('Start ties to nearest non-expired batch with batch_id and applies_to_units=4',
        $start1['code'] === 201
        && (int)($off1['batch_id'] ?? 0) === (int)$b1Offer['id']
        && (int)($off1['applies_to_units'] ?? 0) === 4
        && ($off1['batch_expiry_date'] ?? '') === $exp5,
        $start1['body']
    );
    $offer1Price = (float)($off1['offer_price'] ?? 0);

    // 4. Preview vs Create for selling 10 with 4 in offer batch -> 2 split lines
    $prev10 = httpReq('POST', "{$baseUrl}/sales/preview_offers.php", ['items' => [['product_id' => 1, 'quantity' => 10]]], $tokA);
    $prevItem = $prev10['json']['data']['items'][0] ?? [];
    $expectedSub10 = round(4 * $offer1Price + 6 * 100.0, 2);
    check('Preview returns 2 price_breakdown entries (4 offer + 6 normal) and exact subtotal',
        $prev10['code'] === 200
        && count($prevItem['price_breakdown'] ?? []) === 2
        && (int)($prevItem['price_breakdown'][0]['qty'] ?? 0) === 4
        && (float)($prevItem['price_breakdown'][0]['unit_price'] ?? 0) === $offer1Price
        && (int)($prevItem['price_breakdown'][1]['qty'] ?? 0) === 6
        && (float)($prevItem['price_breakdown'][1]['unit_price'] ?? 0) === 100.0
        && (float)($prev10['json']['data']['subtotal'] ?? 0) === $expectedSub10,
        $prev10['body']
    );

    $sale10 = httpReq('POST', "{$baseUrl}/sales/create.php", ['items' => [['product_id' => 1, 'quantity' => 10]]], $tokA);
    $sale10Data = $sale10['json']['data'] ?? [];
    $sale10Items = $sale10Data['items'] ?? [];
    check('Create inserts 2 split rows matching preview subtotal & total',
        $sale10['code'] === 201
        && count($sale10Items) === 2
        && (int)$sale10Items[0]['quantity'] === 4
        && (float)$sale10Items[0]['unit_price'] === $offer1Price
        && (int)$sale10Items[0]['batch_id'] === (int)$b1Offer['id']
        && (int)$sale10Items[1]['quantity'] === 6
        && (float)$sale10Items[1]['unit_price'] === 100.0
        && $sale10Items[1]['original_price'] === null
        && (float)$sale10Data['total_amount'] === $expectedSub10,
        $sale10['body']
    );

    $b1OfferLeft = (int)$rootPdo->query("SELECT units FROM product_batches WHERE id = " . (int)$b1Offer['id'])->fetchColumn();
    $b1NextLeft = (int)$rootPdo->query("SELECT units FROM product_batches WHERE id = " . (int)$b1Next['id'])->fetchColumn();
    $off1Status = $rootPdo->query("SELECT status FROM product_offers WHERE id = " . (int)$off1['offer_id'])->fetchColumn();
    check('Stock deducted 4 from offer batch (0) and 6 from next batch (4), and offer completed',
        $b1OfferLeft === 0 && $b1NextLeft === 4 && $off1Status === 'completed'
    );

    // Next sale on product 1 (2 units) is all normal price (1 row)
    $sale2 = httpReq('POST', "{$baseUrl}/sales/create.php", ['items' => [['product_id' => 1, 'quantity' => 2]]], $tokA);
    $sale2Items = $sale2['json']['data']['items'] ?? [];
    check('Next sale after offer batch sold out is all normal (1 row @ 100)',
        $sale2['code'] === 201 && count($sale2Items) === 1 && (float)$sale2Items[0]['unit_price'] === 100.0 && $sale2Items[0]['offer_id'] === null
    );

    // 5. Sell fewer than offer batch units (Product 4: 6 in offer batch, sell 3 -> 1 offer row)
    $start4 = httpReq('POST', "{$baseUrl}/offers/start.php", ['product_id' => 4, 'plan_type' => 'balanced'], $tokA);
    $sale4 = httpReq('POST', "{$baseUrl}/sales/create.php", ['items' => [['product_id' => 4, 'quantity' => 3]]], $tokA);
    $sale4Items = $sale4['json']['data']['items'] ?? [];
    $off4Status = $rootPdo->query("SELECT status FROM product_offers WHERE product_id = 4 ORDER BY id DESC LIMIT 1")->fetchColumn();
    check('Selling fewer than offer batch (3 of 6) creates 1 offer row and keeps offer active',
        $sale4['code'] === 201 && count($sale4Items) === 1 && $sale4Items[0]['offer_id'] !== null && $off4Status === 'active'
    );

    // 6. batch_update changes batch expiry_date -> offer closes
    $start5 = httpReq('POST', "{$baseUrl}/offers/start.php", ['product_id' => 5, 'plan_type' => 'balanced'], $tokA);
    $bu5 = httpReq('POST', "{$baseUrl}/inventory/batch_update.php", ['batch_id' => (int)$b5['id'], 'expiry_date' => $exp25], $tokA);
    $off5Status = $rootPdo->query("SELECT status FROM product_offers WHERE product_id = 5 ORDER BY id DESC LIMIT 1")->fetchColumn();
    check('Offer closes (completed) when batch_update changes batch expiry_date',
        $start5['code'] === 201 && $bu5['code'] === 200 && $off5Status === 'completed'
    );

    // 7. Expired batch gets no offer (sell 1 of Product 3 -> normal 100)
    $saleExp = httpReq('POST', "{$baseUrl}/sales/create.php", ['items' => [['product_id' => 3, 'quantity' => 1]]], $tokA);
    $saleExpLine = $saleExp['json']['data']['items'][0] ?? [];
    check('Expired batch gets no offer (charges normal 100)',
        $saleExp['code'] === 201 && (float)$saleExpLine['unit_price'] === 100.0 && $saleExpLine['offer_id'] === null
    );

    // 8. Bundle + offer cost cap still holds with split rows
    // Product 4 now has 3 units left in offer batch (cost 60) + 4 in next batch (cost 60).
    // Bundle between Product 4 (100) + Product 6 (60, cost 50), bundle offer_price = 100 (huge discount 60).
    // Sell 5 of Product 4 (3 offer + 2 normal) + 5 of Product 6:
    // Total cost = 5*60 + 5*50 = 300 + 250 = 550. Bundle cap must keep total_amount >= 550!
    $rootPdo->exec("INSERT INTO bundle_offers (shop_owner_id, product_id_1, product_id_2, combined_price, offer_price, status) VALUES (1, 4, 6, 160.00, 100.00, 'active')");
    $prevCap = httpReq('POST', "{$baseUrl}/sales/preview_offers.php", ['items' => [['product_id' => 4, 'quantity' => 5], ['product_id' => 6, 'quantity' => 5]]], $tokA);
    $saleCap = httpReq('POST', "{$baseUrl}/sales/create.php", ['items' => [['product_id' => 4, 'quantity' => 5], ['product_id' => 6, 'quantity' => 5]]], $tokA);
    check('Bundle + offer cost cap holds with split rows and preview equals create',
        $prevCap['code'] === 200 && $saleCap['code'] === 201
        && (float)$prevCap['json']['data']['total_amount'] >= 550.0
        && (float)$prevCap['json']['data']['total_amount'] === (float)$saleCap['json']['data']['total_amount']
        && (float)$prevCap['json']['data']['bundle_discount'] === (float)$saleCap['json']['data']['bundle_discount'],
        json_encode([$prevCap['json']['data'], $saleCap['json']['data']])
    );

    // 9. sales/list.php shows split rows for the first sale (Split Milk)
    $listRes = httpReq('GET', "{$baseUrl}/sales/list.php?limit=10", null, $tokA);
    $bills = $listRes['json']['data']['bills'] ?? [];
    $splitBill = null;
    foreach ($bills as $b) {
        if ($b['bill_no'] === $sale10Data['bill_no']) $splitBill = $b;
    }
    check('sales/list.php returns the 2 split rows for Split Milk bill',
        $splitBill !== null && count($splitBill['items'] ?? []) === 2 && (int)$splitBill['total_quantity'] === 10
    );

    // 10. sales/summary.php & dashboard/summary.php totals match sum of bills
    $sumDb = (float)$rootPdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM sales WHERE shop_owner_id = 1")->fetchColumn();
    $salesSum = httpReq('GET', "{$baseUrl}/sales/summary.php?days=1", null, $tokA);
    $dashSum = httpReq('GET', "{$baseUrl}/dashboard/summary.php", null, $tokA);
    check('sales/summary and dashboard/summary totals match exact sum of bills',
        round((float)($salesSum['json']['data']['total_sales_amount'] ?? -1), 2) === round($sumDb, 2)
        && round((float)($dashSum['json']['data']['sales']['today_sales_amount'] ?? -1), 2) === round($sumDb, 2)
    );

} finally {
    $cleanupTestEnv();
}

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
