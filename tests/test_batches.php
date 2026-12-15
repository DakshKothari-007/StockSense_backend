<?php

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo "Forbidden: CLI execution only.\n";
    exit(1);
}

/**
 * Automated test suite for Batch-wise Expiry (Migration 18, BatchHelper, FIFO sales,
 * receive, update_product, write_off_expired, batch_update, offer closure, tenant/role isolation).
 * Uses a throwaway database (dropped in finally), PHP_BINARY, and php -S output redirected to NUL.
 */

date_default_timezone_set('Asia/Kolkata');

require_once __DIR__ . '/../includes/BatchHelper.php';
require_once __DIR__ . '/../migrations/18_create_product_batches.php';

$testDb = 'stocksense_test_batches_' . getmypid();
$dbHost = '127.0.0.1';
$dbUser = 'root';
$dbPass = '';
$port = 18935;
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

function checkInvariant(PDO $pdo, int $ownerId, int $productId, string $context): void {
    $pStmt = $pdo->prepare("SELECT units FROM products WHERE id = ? AND shop_owner_id = ?");
    $pStmt->execute([$productId, $ownerId]);
    $total = (int)$pStmt->fetchColumn();

    $bStmt = $pdo->prepare("SELECT COALESCE(SUM(units), 0) FROM product_batches WHERE product_id = ? AND shop_owner_id = ? AND units > 0 AND expiry_date IS NOT NULL");
    $bStmt->execute([$productId, $ownerId]);
    $batchSum = (int)$bStmt->fetchColumn();

    check("Invariant holds ({$context}): batchSum={$batchSum} <= total={$total}", $batchSum <= $total && $total >= 0);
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
    $exp8 = $today->modify('+8 days')->format('Y-m-d');
    $exp20 = $today->modify('+20 days')->format('Y-m-d');
    $exp25 = $today->modify('+25 days')->format('Y-m-d');

    $rootPdo->prepare("
        INSERT INTO owner_account (id, full_name, email, password, shop_name) VALUES
        (1, 'Owner A', 'batch_a@test.local', 'x', 'Batch Shop A'),
        (2, 'Owner B', 'batch_b@test.local', 'x', 'Batch Shop B')
    ")->execute();

    $tokenA = 'tok_bat_a_' . bin2hex(random_bytes(8));
    $tokenB = 'tok_bat_b_' . bin2hex(random_bytes(8));
    $staffToken = 'tok_bat_st_' . bin2hex(random_bytes(8));
    $rootPdo->prepare("INSERT INTO tokens (user_id, role, token_hash, expires_at) VALUES (1, 'owner', ?, DATE_ADD(NOW(), INTERVAL 1 DAY)), (2, 'owner', ?, DATE_ADD(NOW(), INTERVAL 1 DAY))")
        ->execute([hash('sha256', $tokenA), hash('sha256', $tokenB)]);

    $rootPdo->prepare("INSERT INTO staff_accounts (id, shop_owner_id, name, username, pin_hash, status) VALUES (1, 1, 'Staff A', 'staffa', 'x', 'active')")
        ->execute();
    $rootPdo->prepare("INSERT INTO tokens (user_id, staff_id, role, token_hash, expires_at) VALUES (1, 1, 'staff', ?, DATE_ADD(NOW(), INTERVAL 1 DAY))")
        ->execute([hash('sha256', $staffToken)]);

    // 1. Migration backfill + idempotency
    $rootPdo->prepare("
        INSERT INTO products (id, shop_owner_id, name, sku, category, price, cost_price, units, min_stock_threshold, mfg_date, expiry_date, status)
        VALUES
        (1, 1, 'Migrated Dated', 'SKU-M1', 'Dairy', 50, 30, 10, 2, ?, ?, 'In stock'),
        (2, 1, 'Migrated Undated', 'SKU-M2', 'General', 40, 20, 5, 2, NULL, NULL, 'In stock')
    ")->execute([$mfg, $exp8]);

    runMigration18($rootPdo, true);
    $cnt1 = (int)$rootPdo->query("SELECT COUNT(*) FROM product_batches WHERE product_id = 1")->fetchColumn();
    $cnt2 = (int)$rootPdo->query("SELECT COUNT(*) FROM product_batches WHERE product_id = 2")->fetchColumn();
    $u1 = (int)$rootPdo->query("SELECT units FROM product_batches WHERE product_id = 1")->fetchColumn();
    check('Migration 18 backfills dated product', $cnt1 === 1 && $u1 === 10 && $cnt2 === 0);

    runMigration18($rootPdo, true);
    $cnt1Again = (int)$rootPdo->query("SELECT COUNT(*) FROM product_batches WHERE product_id = 1")->fetchColumn();
    check('Migration 18 is idempotent (no duplicate batches)', $cnt1Again === 1);

    // 2. addBatch merge on same date
    $rootPdo->prepare("INSERT INTO products (id, shop_owner_id, name, sku, category, price, cost_price, units, min_stock_threshold) VALUES (3, 1, 'FIFO Milk', 'SKU-FIFO', 'Dairy', 60, 40, 15, 2)")->execute();
    $rootPdo->beginTransaction();
    BatchHelper::addBatch($rootPdo, 1, 3, 2, $mfg, $exp5, 'manual', null);
    BatchHelper::addBatch($rootPdo, 1, 3, 3, $mfg, $exp5, 'manual', null);
    BatchHelper::addBatch($rootPdo, 1, 3, 5, $mfg, $exp20, 'manual', null);
    $rootPdo->commit();

    $fifoBatches = $rootPdo->query("SELECT units, expiry_date FROM product_batches WHERE product_id = 3 ORDER BY expiry_date ASC")->fetchAll(PDO::FETCH_ASSOC);
    check('addBatch merges same expiry_date (2+3=5)', count($fifoBatches) === 2 && (int)$fifoBatches[0]['units'] === 5 && (int)$fifoBatches[1]['units'] === 5);
    $prod3Exp = $rootPdo->query("SELECT expiry_date FROM products WHERE id = 3")->fetchColumn();
    check('syncProduct picks nearest expiry (exp5)', $prod3Exp === $exp5);
    checkInvariant($rootPdo, 1, 3, 'after addBatch');

    // Start PHP built-in server with throwaway DB
    $backendDir = realpath(__DIR__ . '/..');
    $env = getenv();
    $env['STOCKSENSE_DB_HOST'] = $dbHost;
    $env['STOCKSENSE_DB_NAME'] = $testDb;
    $env['STOCKSENSE_DB_USER'] = $dbUser;
    $env['STOCKSENSE_DB_PASS'] = $dbPass;
    $cmd = escapeshellarg(PHP_BINARY) . " -S 127.0.0.1:{$port} -t " . escapeshellarg($backendDir);
    $descriptors = [
        0 => ['file', 'NUL', 'r'],
        1 => ['file', 'NUL', 'w'],
        2 => ['file', 'NUL', 'w'],
    ];
    $proc = proc_open($cmd, $descriptors, $pipes, $backendDir, $env);
    if (!is_resource($proc)) {
        throw new RuntimeException('Failed to start php -S');
    }
    usleep(500000);

    // 3. FIFO across 2 dated batches plus undated (total=15: B1=5@exp5, B2=5@exp20, undated=5)
    $s1 = httpReq('POST', "{$baseUrl}/sales/create.php", ['items' => [['product_id' => 3, 'quantity' => 3]]], $tokenA);
    check('Sale 1 (3 units) returns 201', $s1['code'] === 201, $s1['body']);
    $b3After1 = $rootPdo->query("SELECT units, expiry_date FROM product_batches WHERE product_id = 3 ORDER BY expiry_date ASC")->fetchAll(PDO::FETCH_ASSOC);
    check('FIFO took 3 from oldest batch (5->2)', (int)$b3After1[0]['units'] === 2 && (int)$b3After1[1]['units'] === 5);
    checkInvariant($rootPdo, 1, 3, 'after sale 1');

    $s2 = httpReq('POST', "{$baseUrl}/sales/create.php", ['items' => [['product_id' => 3, 'quantity' => 4]]], $tokenA);
    check('Sale 2 (4 units) returns 201', $s2['code'] === 201, $s2['body']);
    $b3After2 = $rootPdo->query("SELECT units, expiry_date FROM product_batches WHERE product_id = 3 ORDER BY expiry_date ASC")->fetchAll(PDO::FETCH_ASSOC);
    $prod3ExpAfter2 = $rootPdo->query("SELECT expiry_date FROM products WHERE id = 3")->fetchColumn();
    check('FIFO exhausted B1 (0) and took 2 from B2 (5->3)', (int)$b3After2[0]['units'] === 0 && (int)$b3After2[1]['units'] === 3);
    check('syncProduct moved nearest expiry to exp20', $prod3ExpAfter2 === $exp20);
    checkInvariant($rootPdo, 1, 3, 'after sale 2');

    // 4. Selling more than dated sum (remaining: B2=3, undated=5, total=8; sell 6 -> B2=0, total=2, expiry=NULL)
    $s3 = httpReq('POST', "{$baseUrl}/sales/create.php", ['items' => [['product_id' => 3, 'quantity' => 6]]], $tokenA);
    check('Sale 3 (6 units > dated 3) returns 201', $s3['code'] === 201, $s3['body']);
    $p3Row = $rootPdo->query("SELECT units, expiry_date FROM products WHERE id = 3")->fetch(PDO::FETCH_ASSOC);
    check('Sale 3 leaves 2 undated units and NULL expiry_date', (int)$p3Row['units'] === 2 && $p3Row['expiry_date'] === null);
    checkInvariant($rootPdo, 1, 3, 'after sale 3');

    // 5. Expired batch counts as nearest until written off; write-off removes only expired batch
    $rootPdo->prepare("INSERT INTO products (id, shop_owner_id, name, sku, category, price, cost_price, units, min_stock_threshold) VALUES (4, 1, 'Mixed Cheese', 'SKU-CHZ', 'Dairy', 100, 60, 12, 2)")->execute();
    $rootPdo->beginTransaction();
    BatchHelper::addBatch($rootPdo, 1, 4, 4, $mfg, $expPast, 'manual', null);
    BatchHelper::addBatch($rootPdo, 1, 4, 8, $mfg, $exp20, 'manual', null);
    $rootPdo->commit();

    $p4Sync = $rootPdo->query("SELECT expiry_date FROM products WHERE id = 4")->fetchColumn();
    check('Expired batch counts as nearest', $p4Sync === $expPast);

    $det4 = httpReq('GET', "{$baseUrl}/inventory/get_product_detail.php?id=4", null, $tokenA);
    check('get_product_detail returns 2 batches ordered by expiry', $det4['code'] === 200 && count($det4['json']['data']['batches'] ?? []) === 2 && ($det4['json']['data']['batches'][0]['expiry_status'] ?? '') === 'expired');

    $listRes = httpReq('GET', "{$baseUrl}/inventory/get_products.php?search=SKU-CHZ", null, $tokenA);
    $listItem = $listRes['json']['data']['products'][0] ?? [];
    check('get_products includes total_units=12 and batch_units=4', (int)($listItem['total_units'] ?? 0) === 12 && (int)($listItem['batch_units'] ?? 0) === 4);

    // expiry_plan expired_items uses batch units (4 * 60 = 240), not total (12 * 60 = 720)
    $planBeforeWo = httpReq('GET', "{$baseUrl}/inventory/expiry_plan.php?ai=0", null, $tokenA);
    $expItem4 = null;
    foreach (($planBeforeWo['json']['data']['expired_items'] ?? []) as $ei) {
        if ((int)$ei['product_id'] === 4) $expItem4 = $ei;
    }
    check('expiry_plan expired_items uses batch units (4, loss 240)', $expItem4 !== null && (int)$expItem4['units'] === 4 && (float)$expItem4['loss_at_cost'] === 240.0);

    $wo4 = httpReq('POST', "{$baseUrl}/inventory/write_off_expired.php", ['product_id' => 4], $tokenA);
    check('write_off_expired removes only expired batch (4 units, 1 batch, loss 240)',
        $wo4['code'] === 200
        && (int)($wo4['json']['data']['units_removed'] ?? 0) === 4
        && (int)($wo4['json']['data']['batches_removed'] ?? 0) === 1
        && (float)($wo4['json']['data']['cost_value'] ?? 0) === 240.0
    );
    $p4AfterWo = $rootPdo->query("SELECT units, expiry_date FROM products WHERE id = 4")->fetch(PDO::FETCH_ASSOC);
    check('After write-off, product has 8 units and fresh exp20', (int)$p4AfterWo['units'] === 8 && $p4AfterWo['expiry_date'] === $exp20);
    checkInvariant($rootPdo, 1, 4, 'after write_off');

    $planAfterWo = httpReq('GET', "{$baseUrl}/inventory/expiry_plan.php?ai=0", null, $tokenA);
    check('expired_loss_total reflects batch write-off (240)', (float)($planAfterWo['json']['data']['expired_loss_total'] ?? 0) === 240.0);

    // 6. Receive with and without dates + warning rule
    $rootPdo->prepare("INSERT INTO products (id, shop_owner_id, name, sku, category, price, cost_price, units, min_stock_threshold) VALUES (5, 1, 'Recv Butter', 'SKU-RCV', 'Dairy', 50, 30, 3, 2)")->execute();
    $rootPdo->beginTransaction();
    BatchHelper::addBatch($rootPdo, 1, 5, 3, $mfg, $expPast, 'manual', null);
    $rootPdo->commit();

    $rootPdo->prepare("INSERT INTO purchase_orders (id, shop_owner_id, order_no, status, total_items, total_units) VALUES (1, 1, 'PO-001', 'placed', 1, 5)")->execute();
    $rootPdo->prepare("INSERT INTO purchase_order_items (purchase_order_id, product_id, quantity, cost_price, line_estimated_cost) VALUES (1, 5, 5, 30, 150)")->execute();
    $rcvNoDates = httpReq('POST', "{$baseUrl}/reorder/receive.php", ['order_id' => 1], $tokenA);
    check('Receive without dates emits warning when expired batch exists',
        $rcvNoDates['code'] === 200 && !empty($rcvNoDates['json']['data']['warnings'])
    );
    checkInvariant($rootPdo, 1, 5, 'after receive no dates');

    $rootPdo->prepare("INSERT INTO purchase_orders (id, shop_owner_id, order_no, status, total_items, total_units) VALUES (2, 1, 'PO-002', 'placed', 1, 6)")->execute();
    $rootPdo->prepare("INSERT INTO purchase_order_items (purchase_order_id, product_id, quantity, cost_price, line_estimated_cost) VALUES (2, 5, 6, 30, 180)")->execute();
    $rcvWithDates = httpReq('POST', "{$baseUrl}/reorder/receive.php", ['order_id' => 2, 'items' => [['product_id' => 5, 'mfg_date' => $mfg, 'expiry_date' => $exp25]]], $tokenA);
    check('Receive with dates creates batch (6 units @ exp25)',
        $rcvWithDates['code'] === 200
        && (int)$rootPdo->query("SELECT COUNT(*) FROM product_batches WHERE product_id = 5 AND expiry_date = '{$exp25}' AND units = 6")->fetchColumn() === 1
    );
    checkInvariant($rootPdo, 1, 5, 'after receive with dates');

    // 7. update_product increase with date & decrease via reduceManual
    $updInc = httpReq('POST', "{$baseUrl}/inventory/update_product.php", ['id' => 4, 'units' => 12, 'mfg_date' => $mfg, 'expiry_date' => $exp25], $tokenA);
    check('update_product increase with dates adds batch (4 units @ exp25)',
        $updInc['code'] === 200
        && (int)$rootPdo->query("SELECT units FROM product_batches WHERE product_id = 4 AND expiry_date = '{$exp25}'")->fetchColumn() === 4
    );
    checkInvariant($rootPdo, 1, 4, 'after update_product increase');

    $updDec = httpReq('POST', "{$baseUrl}/inventory/update_product.php", ['id' => 4, 'units' => 6], $tokenA);
    $b4Exp20 = (int)$rootPdo->query("SELECT units FROM product_batches WHERE product_id = 4 AND expiry_date = '{$exp20}'")->fetchColumn();
    $b4Exp25 = (int)$rootPdo->query("SELECT units FROM product_batches WHERE product_id = 4 AND expiry_date = '{$exp25}'")->fetchColumn();
    check('update_product decrease reduces oldest batch first (8->2, 4 stays)', $updDec['code'] === 200 && $b4Exp20 === 2 && $b4Exp25 === 4);
    checkInvariant($rootPdo, 1, 4, 'after update_product decrease');

    // 8. batch_update delta, merge, negative reject, tenant isolation, staff 403
    $b4Id1 = (int)$rootPdo->query("SELECT id FROM product_batches WHERE product_id = 4 AND expiry_date = '{$exp20}'")->fetchColumn();
    $buDelta = httpReq('POST', "{$baseUrl}/inventory/batch_update.php", ['batch_id' => $b4Id1, 'units' => 5], $tokenA);
    check('batch_update units delta (2->5) moves products.units (6->9)',
        $buDelta['code'] === 200 && (int)($buDelta['json']['data']['total_units'] ?? 0) === 9
    );
    checkInvariant($rootPdo, 1, 4, 'after batch_update delta');

    $buNeg = httpReq('POST', "{$baseUrl}/inventory/batch_update.php", ['batch_id' => $b4Id1, 'units' => -1], $tokenA);
    check('batch_update rejects negative units (422)', $buNeg['code'] === 422);

    $buMerge = httpReq('POST', "{$baseUrl}/inventory/batch_update.php", ['batch_id' => $b4Id1, 'expiry_date' => $exp25], $tokenA);
    $b4MergedUnits = (int)$rootPdo->query("SELECT units FROM product_batches WHERE product_id = 4 AND expiry_date = '{$exp25}'")->fetchColumn();
    check('batch_update merges into existing batch on same expiry_date (5+4=9)',
        $buMerge['code'] === 200 && !empty($buMerge['json']['data']['merged']) && $b4MergedUnits === 9
    );
    checkInvariant($rootPdo, 1, 4, 'after batch_update merge');

    $buOtherShop = httpReq('POST', "{$baseUrl}/inventory/batch_update.php", ['batch_id' => $buMerge['json']['data']['batch']['id'], 'units' => 1], $tokenB);
    check('Other shop cannot touch batch (404)', $buOtherShop['code'] === 404);

    $buStaff = httpReq('POST', "{$baseUrl}/inventory/batch_update.php", ['batch_id' => $buMerge['json']['data']['batch']['id'], 'units' => 1], $staffToken);
    check('Staff cannot call batch_update (403)', $buStaff['code'] === 403);

    // 9. Offer closes when nearest batch sells out and nearest date changes
    $rootPdo->prepare("INSERT INTO products (id, shop_owner_id, name, sku, category, price, cost_price, units, min_stock_threshold) VALUES (6, 1, 'Offer Curd', 'SKU-CURD', 'Dairy', 80, 40, 8, 2)")->execute();
    $rootPdo->beginTransaction();
    BatchHelper::addBatch($rootPdo, 1, 6, 3, $mfg, $exp8, 'manual', null);
    BatchHelper::addBatch($rootPdo, 1, 6, 5, $mfg, $exp25, 'manual', null);
    $rootPdo->commit();

    $startOffer = httpReq('POST', "{$baseUrl}/offers/start.php", ['product_id' => 6, 'plan_type' => 'balanced'], $tokenA);
    check('Start offer succeeds on nearest batch (exp8)', $startOffer['code'] === 200 || $startOffer['code'] === 201, $startOffer['body']);

    $sellOfferBatch = httpReq('POST', "{$baseUrl}/sales/create.php", ['items' => [['product_id' => 6, 'quantity' => 3]]], $tokenA);
    check('Sell out nearest batch (3 units) succeeds', $sellOfferBatch['code'] === 201, $sellOfferBatch['body']);
    $offerStatus = $rootPdo->query("SELECT status FROM product_offers WHERE product_id = 6 ORDER BY id DESC LIMIT 1")->fetchColumn();
    check('Active offer closes (completed) when nearest batch sells out and date changes', $offerStatus === 'completed');

} finally {
    $cleanupTestEnv();
}

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
