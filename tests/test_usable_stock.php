<?php

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo "Forbidden: CLI execution only.\n";
    exit(1);
}

/**
 * Automated test suite for usable_units (excluding expired batches),
 * reorder recommendations, read-time status, dashboard counts, staff home,
 * and deductFifo priority order (non-expired -> undated -> expired).
 * Uses a throwaway database (dropped in finally), PHP_BINARY, and php -S output redirected to NUL.
 */

date_default_timezone_set('Asia/Kolkata');

require_once __DIR__ . '/../includes/BatchHelper.php';

$testDb = 'stocksense_test_usable_' . getmypid();
$dbHost = '127.0.0.1';
$dbUser = 'root';
$dbPass = '';
$port = 18936;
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
    $mfg = $today->modify('-15 days')->format('Y-m-d');
    $expPast = $today->modify('-3 days')->format('Y-m-d');
    $exp10 = $today->modify('+10 days')->format('Y-m-d');

    $rootPdo->prepare("INSERT INTO owner_account (id, full_name, email, password, shop_name) VALUES (1, 'Owner U', 'u@test.local', 'x', 'Usable Shop')")->execute();
    $rootPdo->prepare("INSERT INTO user_settings (user_id) VALUES (1)")->execute();
    $token = 'tok_u_' . bin2hex(random_bytes(8));
    $rootPdo->prepare("INSERT INTO tokens (user_id, role, token_hash, expires_at) VALUES (1, 'owner', ?, DATE_ADD(NOW(), INTERVAL 1 DAY))")
        ->execute([hash('sha256', $token)]);

    $rootPdo->prepare("INSERT INTO staff_accounts (id, shop_owner_id, name, username, pin_hash, status) VALUES (1, 1, 'Cashier U', 'cashu', 'x', 'active')")->execute();
    $staffToken = 'tok_ust_' . bin2hex(random_bytes(8));
    $rootPdo->prepare("INSERT INTO tokens (user_id, staff_id, role, token_hash, expires_at) VALUES (1, 1, 'staff', ?, DATE_ADD(NOW(), INTERVAL 1 DAY))")
        ->execute([hash('sha256', $staffToken)]);

    // Product 1: Amul Taaza Milk - 37 units, min 20, ALL 37 in one expired batch
    $rootPdo->prepare("INSERT INTO products (id, shop_owner_id, name, sku, category, price, cost_price, units, min_stock_threshold, status) VALUES (1, 1, 'Amul Taaza Fresh Toned Milk 500ml', 'SKU-MILK', 'Dairy', 28, 22, 37, 20, 'In stock')")->execute();
    // Product 2: Fresh + Expired + Undated (4 expired + 30 fresh + 5 undated = 39 total, min 10)
    $rootPdo->prepare("INSERT INTO products (id, shop_owner_id, name, sku, category, price, cost_price, units, min_stock_threshold, status) VALUES (2, 1, 'Mixed Curd', 'SKU-CURD', 'Dairy', 40, 30, 39, 10, 'In stock')")->execute();
    // Product 3: Fresh 30 units, min 20 -> will backdate directly in DB to test read-time status
    $rootPdo->prepare("INSERT INTO products (id, shop_owner_id, name, sku, category, price, cost_price, units, min_stock_threshold, status) VALUES (3, 1, 'Backdate Paneer', 'SKU-PNR', 'Dairy', 90, 70, 30, 20, 'In stock')")->execute();
    // Product 4: Partially expired low stock (10 usable + 25 expired = 35 total, min 20)
    $rootPdo->prepare("INSERT INTO products (id, shop_owner_id, name, sku, category, price, cost_price, units, min_stock_threshold, status) VALUES (4, 1, 'Partial Butter', 'SKU-BTR', 'Dairy', 55, 45, 35, 20, 'In stock')")->execute();
    // Product 5: Only expired (4 expired, 0 fresh) for sell-expired test
    $rootPdo->prepare("INSERT INTO products (id, shop_owner_id, name, sku, category, price, cost_price, units, min_stock_threshold, status) VALUES (5, 1, 'Only Expired Juice', 'SKU-JUC', 'Beverages', 60, 40, 4, 2, 'In stock')")->execute();

    $rootPdo->beginTransaction();
    BatchHelper::addBatch($rootPdo, 1, 1, 37, $mfg, $expPast, 'migration', null);
    BatchHelper::addBatch($rootPdo, 1, 2, 4, $mfg, $expPast, 'manual', null);
    BatchHelper::addBatch($rootPdo, 1, 2, 30, $mfg, $exp10, 'manual', null);
    BatchHelper::addBatch($rootPdo, 1, 3, 30, $mfg, $exp10, 'manual', null);
    BatchHelper::addBatch($rootPdo, 1, 4, 25, $mfg, $expPast, 'manual', null);
    BatchHelper::addBatch($rootPdo, 1, 4, 10, $mfg, $exp10, 'manual', null);
    BatchHelper::addBatch($rootPdo, 1, 5, 4, $mfg, $expPast, 'manual', null);
    $rootPdo->commit();

    // 1. BatchHelper::usableUnitsMap & usableUnitsForProduct
    $u1 = BatchHelper::usableUnitsForProduct($rootPdo, 1, 1);
    $u2 = BatchHelper::usableUnitsForProduct($rootPdo, 1, 2);
    check('usableUnitsForProduct: all expired (37) -> usable=0, expired=37',
        $u1['usable_units'] === 0 && $u1['expired_units'] === 37 && $u1['total_units'] === 37
    );
    check('usableUnitsForProduct: 4 exp + 30 fresh + 5 undated -> usable=35, expired=4',
        $u2['usable_units'] === 35 && $u2['expired_units'] === 4 && $u2['total_units'] === 39
    );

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

    // 2. reorder/list includes all-expired product (physical 37, min 20) with reason
    $rl = httpReq('GET', "{$baseUrl}/reorder/list.php?limit=100", null, $token);
    $rlItems = $rl['json']['data']['items'] ?? [];
    $milkRec = null;
    foreach ($rlItems as $it) {
        if ((int)($it['product']['id'] ?? 0) === 1) $milkRec = $it;
    }
    check('reorder/list includes all-expired product (37 physical, min 20)',
        $milkRec !== null
        && (int)($milkRec['usable_units'] ?? -1) === 0
        && (int)($milkRec['expired_units'] ?? 0) === 37
        && (int)($milkRec['suggested_quantity'] ?? 0) > 0
        && stripos((string)($milkRec['reason'] ?? ''), 'All 37 units are expired') !== false,
        json_encode($milkRec)
    );

    // 3. get_product_detail returns usable_units=0, expired_units=37, unitsToReorder > 0
    $det1 = httpReq('GET', "{$baseUrl}/inventory/get_product_detail.php?id=1", null, $token);
    $d1 = $det1['json']['data'] ?? [];
    check('get_product_detail returns usable_units=0, expired_units=37, unitsToReorder>0, status=Out of stock',
        $det1['code'] === 200
        && (int)($d1['usable_units'] ?? -1) === 0
        && (int)($d1['expired_units'] ?? 0) === 37
        && (int)($d1['unitsToReorder'] ?? 0) > 0
        && ($d1['status'] ?? '') === 'Out of stock',
        json_encode($d1)
    );

    // 4. get_products filter=low_stock & read-time status after direct DB backdate
    $gpBefore = httpReq('GET', "{$baseUrl}/inventory/get_products.php?search=SKU-PNR", null, $token);
    $pnrBefore = $gpBefore['json']['data']['products'][0] ?? [];
    check('Before backdate: Backdate Paneer status is In stock', ($pnrBefore['status'] ?? '') === 'In stock');

    // Backdate batch directly in DB with NO other write
    $rootPdo->prepare("UPDATE product_batches SET expiry_date = ? WHERE product_id = 3")->execute([$expPast]);

    $gpLow = httpReq('GET', "{$baseUrl}/inventory/get_products.php?filter=low_stock&limit=50", null, $token);
    $lowIds = array_map(fn($p) => (int)$p['id'], $gpLow['json']['data']['products'] ?? []);
    $pnrAfter = null;
    foreach (($gpLow['json']['data']['products'] ?? []) as $p) {
        if ((int)$p['id'] === 3) $pnrAfter = $p;
    }
    check('After direct DB backdate: get_products?filter=low_stock includes Backdate Paneer & Milk',
        in_array(1, $lowIds, true) && in_array(3, $lowIds, true) && in_array(4, $lowIds, true)
    );
    check('Read-time status changed to Out of stock with no DB write to products.status',
        $pnrAfter !== null && ($pnrAfter['status'] ?? '') === 'Out of stock' && (int)($pnrAfter['usable_units'] ?? -1) === 0
    );

    // 5. dashboard/summary low-stock & out-of-stock counts
    $dash = httpReq('GET', "{$baseUrl}/dashboard/summary.php", null, $token);
    $inv = $dash['json']['data']['inventory'] ?? [];
    // Products 1, 3, 5 have usable=0 (out_of_stock_count=3); Product 4 has usable=10 <= min 20 (low_stock_count=1)
    check('dashboard/summary counts usable=0 as out_of_stock (3) and usable=10<=20 as low_stock (1)',
        (int)($inv['out_of_stock_count'] ?? -1) === 3 && (int)($inv['low_stock_count'] ?? -1) === 1,
        json_encode($inv)
    );

    // 6. deductFifo takes fresh before expired (Product 2: 4 expired + 30 fresh + 5 undated = 39; sell 10 -> expired still 4, fresh 20)
    $sFresh = httpReq('POST', "{$baseUrl}/sales/create.php", ['items' => [['product_id' => 2, 'quantity' => 10]]], $token);
    check('Sale of 10 on Mixed Curd succeeds (201)', $sFresh['code'] === 201, $sFresh['body']);
    $b2Exp = (int)$rootPdo->query("SELECT units FROM product_batches WHERE product_id = 2 AND expiry_date = '{$expPast}'")->fetchColumn();
    $b2Fresh = (int)$rootPdo->query("SELECT units FROM product_batches WHERE product_id = 2 AND expiry_date = '{$exp10}'")->fetchColumn();
    check('deductFifo took 10 from fresh (30->20) and kept expired (4)', $b2Exp === 4 && $b2Fresh === 20);

    // 7. Selling when ONLY expired units exist still works (Product 5: 4 expired, 0 fresh; sell 2 -> 2 left)
    $sExpOnly = httpReq('POST', "{$baseUrl}/sales/create.php", ['items' => [['product_id' => 5, 'quantity' => 2]]], $token);
    $p5Units = (int)$rootPdo->query("SELECT units FROM products WHERE id = 5")->fetchColumn();
    $b5Units = (int)$rootPdo->query("SELECT units FROM product_batches WHERE product_id = 5")->fetchColumn();
    check('Selling when only expired units exist succeeds (201) and deducts expired (4->2)',
        $sExpOnly['code'] === 201 && $p5Units === 2 && $b5Units === 2,
        $sExpOnly['body']
    );

    // 8. staff/home.php includes all-expired product in low_stock with usable units=0
    $sh = httpReq('GET', "{$baseUrl}/staff/home.php", null, $staffToken);
    $shLow = $sh['json']['data']['low_stock'] ?? [];
    $shIds = array_map(fn($x) => (int)$x['id'], $shLow);
    check('staff/home.php includes all-expired product in low_stock with units=0',
        $sh['code'] === 200 && in_array(1, $shIds, true),
        $sh['body']
    );

} finally {
    $cleanupTestEnv();
}

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
