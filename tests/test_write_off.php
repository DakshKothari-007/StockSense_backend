<?php

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo "Forbidden: CLI execution only.\n";
    exit(1);
}

/**
 * Automated test suite for write_off_expired.php and 0-unit expiry filtering.
 * Uses a throwaway database (dropped in finally), PHP_BINARY, and php -S output redirected to NUL.
 */

date_default_timezone_set('Asia/Kolkata');
$testDb = 'stocksense_test_writeoff_' . getmypid();
$dbHost = '127.0.0.1';
$dbUser = 'root';
$dbPass = '';
$port = 18928;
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
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    if ($payload !== null) {
        $headers[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    }
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    return [
        'code' => $code,
        'body' => (string)$body,
        'json' => json_decode((string)$body, true),
        'err' => $err,
    ];
}

$serverProc = null;
$rootPdo = null;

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

    putenv("STOCKSENSE_DB_NAME={$testDb}");
    require_once __DIR__ . '/../includes/ExpiryHelper.php';

    $today = ExpiryHelper::todayInKolkata();
    $dMfg = $today->modify('-10 days')->format('Y-m-d');
    $dExp = $today->modify('-2 days')->format('Y-m-d');
    $dWatch = $today->modify('+15 days')->format('Y-m-d');
    $dUrg = $today->modify('+3 days')->format('Y-m-d');

    $hash = password_hash('TestPass123!', PASSWORD_BCRYPT);
    $rootPdo->exec("INSERT INTO owner_account (id, full_name, shop_name, email, password) VALUES
        (101, 'Owner A', 'Alpha Store', 'a_wo@example.com', '{$hash}'),
        (102, 'Owner B', 'Beta Store', 'b_wo@example.com', '{$hash}')
    ");
    $rootPdo->exec("INSERT INTO user_settings (user_id) VALUES (101), (102)");

    $ownerAToken = 'tok_wo_a_' . bin2hex(random_bytes(8));
    $ownerBToken = 'tok_wo_b_' . bin2hex(random_bytes(8));
    $rootPdo->prepare("INSERT INTO tokens (user_id, role, token_hash, expires_at) VALUES (101, 'owner', ?, DATE_ADD(NOW(), INTERVAL 1 DAY))")->execute([hash('sha256', $ownerAToken)]);
    $rootPdo->prepare("INSERT INTO tokens (user_id, role, token_hash, expires_at) VALUES (102, 'owner', ?, DATE_ADD(NOW(), INTERVAL 1 DAY))")->execute([hash('sha256', $ownerBToken)]);

    $rootPdo->prepare("INSERT INTO staff_accounts (id, shop_owner_id, name, username, pin_hash, status) VALUES (1, 101, 'Cashier', 'cash.wo', ?, 'active')")->execute([password_hash('123456', PASSWORD_BCRYPT)]);
    $staffToken = 'tok_wo_st_' . bin2hex(random_bytes(8));
    $rootPdo->prepare("INSERT INTO tokens (user_id, staff_id, role, token_hash, expires_at) VALUES (101, 1, 'staff', ?, DATE_ADD(NOW(), INTERVAL 1 DAY))")->execute([hash('sha256', $staffToken)]);

    // #10 Expired Milk: 12 units * price 50 (stock val 600), cost 30 (loss 360)
    // #11 Urgent Bread: 5 units * price 40 (stock val 200), cost 25
    // #12 Zero-unit Watch Cheese: 0 units, watch date -> must NOT appear in counts/plan/notifications
    $rootPdo->exec("INSERT INTO products (id, shop_owner_id, name, sku, category, price, cost_price, units, min_stock_threshold, mfg_date, expiry_date, status) VALUES
        (10, 101, 'Expired Milk', 'MILK-10', 'Dairy', 50.00, 30.00, 12, 5, '{$dMfg}', '{$dExp}', 'In stock'),
        (11, 101, 'Urgent Bread', 'BRD-11', 'Bakery', 40.00, 25.00, 5, 2, '{$dMfg}', '{$dUrg}', 'In stock'),
        (12, 101, 'Zero Watch Cheese', 'CHS-12', 'Dairy', 100.00, 70.00, 0, 2, '{$dMfg}', '{$dWatch}', 'Out of stock')
    ");

    $backendDir = realpath(__DIR__ . '/..');
    $env = getenv();
    $env['STOCKSENSE_DB_NAME'] = $testDb;
    $descriptors = [0 => ['pipe', 'r'], 1 => ['file', 'NUL', 'w'], 2 => ['file', 'NUL', 'w']];
    $phpBin = PHP_BINARY ?: 'php';
    $serverProc = proc_open("\"{$phpBin}\" -S 127.0.0.1:{$port} -t \"{$backendDir}\"", $descriptors, $pipes, $backendDir, $env);
    usleep(500000);

    // 1. Before write-off: dashboard counts & stock value
    $dashBefore = httpReq('GET', "{$baseUrl}/dashboard/summary.php", null, $ownerAToken);
    $invBefore = $dashBefore['json']['data']['inventory'] ?? [];
    check('Before write-off: expired=1, urgent=1, watch=0 (0-unit excluded), stock_value=800',
        $dashBefore['code'] === 200
        && (int)($invBefore['expired_count'] ?? -1) === 1
        && (int)($invBefore['urgent_count'] ?? -1) === 1
        && (int)($invBefore['watch_count'] ?? -1) === 0
        && (float)($invBefore['total_stock_value'] ?? 0) === 800.0,
        json_encode($invBefore)
    );

    // 2. Staff gets 403
    $stRes = httpReq('POST', "{$baseUrl}/inventory/write_off_expired.php", ['product_id' => 10], $staffToken);
    check('Staff gets 403 on write_off_expired.php', $stRes['code'] === 403);

    // 3. Wrong shop gets 404
    $wrongShop = httpReq('POST', "{$baseUrl}/inventory/write_off_expired.php", ['product_id' => 10], $ownerBToken);
    check('Wrong shop gets 404 on write_off_expired.php', $wrongShop['code'] === 404);

    // 4. Not expired gives 422
    $notExp = httpReq('POST', "{$baseUrl}/inventory/write_off_expired.php", ['product_id' => 11], $ownerAToken);
    check('Not expired product gives 422', $notExp['code'] === 422 && stripos((string)($notExp['json']['message'] ?? ''), 'not expired') !== false);

    // 5. Success write-off: exact loss 360 (12 * 30), units=0, status='Out of stock'
    $woRes = httpReq('POST', "{$baseUrl}/inventory/write_off_expired.php", ['product_id' => 10], $ownerAToken);
    $woData = $woRes['json']['data'] ?? [];
    check('Write-off succeeds with units_removed=12, loss=360, new_status=Out of stock',
        $woRes['code'] === 200
        && (int)($woData['units_removed'] ?? 0) === 12
        && (float)($woData['loss'] ?? 0) === 360.0
        && ($woData['new_status'] ?? '') === 'Out of stock',
        $woRes['body']
    );

    // Verify units became 0 in DB
    $dbUnits = (int)$rootPdo->query("SELECT units FROM products WHERE id = 10")->fetchColumn();
    check('DB product units became 0', $dbUnits === 0);

    // 6. Double call when units already 0 -> no new row, units_removed=0
    $woDouble = httpReq('POST', "{$baseUrl}/inventory/write_off_expired.php", ['product_id' => 10], $ownerAToken);
    $woCount = (int)$rootPdo->query("SELECT COUNT(*) FROM stock_write_offs WHERE shop_owner_id = 101 AND product_id = 10")->fetchColumn();
    check('Double call returns 200 with units_removed=0 and no duplicate row',
        $woDouble['code'] === 200
        && (int)($woDouble['json']['data']['units_removed'] ?? -1) === 0
        && $woCount === 1
    );

    // 7. After write-off: dashboard expired_count=0, expired_loss_total=360, stock_value=200
    $dashAfter = httpReq('GET', "{$baseUrl}/dashboard/summary.php", null, $ownerAToken);
    $invAfter = $dashAfter['json']['data']['inventory'] ?? [];
    check('After write-off: expired_count=0, expired_loss_total=360, stock_value=200 (decreased)',
        $dashAfter['code'] === 200
        && (int)($invAfter['expired_count'] ?? -1) === 0
        && (float)($invAfter['expired_loss_total'] ?? 0) === 360.0
        && (float)($invAfter['total_stock_value'] ?? 0) === 200.0,
        json_encode($invAfter)
    );

    // 8. Notifications drop expired alert after write-off
    $notifRes = httpReq('GET', "{$baseUrl}/notifications/list.php?type=expiry", null, $ownerAToken);
    $notifItems = $notifRes['json']['data']['items'] ?? [];
    $hasExpiredNotif = false;
    foreach ($notifItems as $ni) {
        if (($ni['key'] ?? '') === 'expiry:expired:' . $today->format('Y-m-d')) {
            $hasExpiredNotif = true;
        }
    }
    check('Expiry notifications no longer include expired bucket after write-off', $notifRes['code'] === 200 && !$hasExpiredNotif);

    // 9. Plan list excludes 0-unit expired product and includes expired_loss_total=360
    $planList = httpReq('GET', "{$baseUrl}/inventory/expiry_plan.php?ai=0", null, $ownerAToken);
    $plData = $planList['json']['data'] ?? [];
    check('Plan list has 0 expired_items, excludes 0-unit Cheese, and has expired_loss_total=360',
        $planList['code'] === 200
        && empty($plData['expired_items'])
        && count($plData['items'] ?? []) === 1
        && (int)($plData['items'][0]['product_id'] ?? 0) === 11
        && (float)($plData['expired_loss_total'] ?? 0) === 360.0,
        $planList['body']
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
