<?php

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo "Forbidden: CLI execution only.\n";
    exit(1);
}

/**
 * Automated end-to-end test suite for inventory/batch_assign_date.php
 * and undated_units on get_product_detail.php.
 * Runs against a throwaway database via local PHP built-in server and drops it in finally.
 */

date_default_timezone_set('Asia/Kolkata');
$host = '127.0.0.1';
$testDb = 'stocksense_test_assign_date_' . getmypid();
$dbUser = 'root';
$dbPass = '';
$port = 18931;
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
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['code' => $code, 'body' => $body, 'json' => json_decode((string)$body, true)];
}

require_once __DIR__ . '/test_db_helper.php';
$serverProc = null;
$rootPdo = null;
$tempFiles = [];
$cleanupTestEnv = testDbRegisterCleanup($testDb, $host, $dbUser, $dbPass, $serverProc, $tempFiles, $rootPdo);

try {
    $rootPdo = new PDO("mysql:host={$host};charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $rootPdo->exec("DROP DATABASE IF EXISTS `{$testDb}`");
    $rootPdo->exec("CREATE DATABASE `{$testDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $tables = $rootPdo->query("SHOW TABLES FROM stocksense")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $t) {
        $rootPdo->exec("CREATE TABLE `{$testDb}`.`{$t}` LIKE `stocksense`.`{$t}`");
    }
    $rootPdo->exec("USE `{$testDb}`");

    $hash = password_hash('TestPass123!', PASSWORD_BCRYPT);
    $rootPdo->exec("INSERT INTO owner_account (id, full_name, shop_name, email, password) VALUES
        (101, 'Owner Alpha', 'Shop Alpha', 'alpha_assign@example.com', '{$hash}'),
        (102, 'Owner Beta', 'Shop Beta', 'beta_assign@example.com', '{$hash}')
    ");
    $rootPdo->exec("INSERT INTO user_settings (user_id) VALUES (101), (102)");
    $rootPdo->prepare("INSERT INTO staff_accounts (id, shop_owner_id, name, username, pin_hash, status) VALUES (201, 101, 'Staff Alpha', 'staff_assign', ?, 'active')")
        ->execute([password_hash('123456', PASSWORD_BCRYPT)]);

    $ownerAToken = 'tok_assign_a_' . bin2hex(random_bytes(8));
    $ownerBToken = 'tok_assign_b_' . bin2hex(random_bytes(8));
    $staffAToken = 'tok_assign_s_' . bin2hex(random_bytes(8));

    $rootPdo->prepare("INSERT INTO tokens (user_id, role, token_hash, expires_at) VALUES (101, 'owner', ?, DATE_ADD(NOW(), INTERVAL 1 DAY))")
        ->execute([hash('sha256', $ownerAToken)]);
    $rootPdo->prepare("INSERT INTO tokens (user_id, role, token_hash, expires_at) VALUES (102, 'owner', ?, DATE_ADD(NOW(), INTERVAL 1 DAY))")
        ->execute([hash('sha256', $ownerBToken)]);
    $rootPdo->prepare("INSERT INTO tokens (user_id, role, staff_id, token_hash, expires_at) VALUES (101, 'staff', 201, ?, DATE_ADD(NOW(), INTERVAL 1 DAY))")
        ->execute([hash('sha256', $staffAToken)]);

    $backendDir = realpath(__DIR__ . '/..');
    $env = getenv();
    $env['STOCKSENSE_DB_NAME'] = $testDb;
    $descriptors = [0 => ['pipe', 'r'], 1 => ['file', 'NUL', 'w'], 2 => ['file', 'NUL', 'w']];
    $phpBin = PHP_BINARY ?: 'php';
    $serverProc = proc_open("\"{$phpBin}\" -S {$host}:{$port} -t \"{$backendDir}\"", $descriptors, $pipes, $backendDir, $env);
    usleep(500000);

    $dPlus20 = date('Y-m-d', strtotime('+20 days'));
    $dPlus10 = date('Y-m-d', strtotime('+10 days'));
    $dPlus40 = date('Y-m-d', strtotime('+40 days'));
    $dPast5 = date('Y-m-d', strtotime('-5 days'));
    $dMfgPast = date('Y-m-d', strtotime('-15 days'));

    // 1. Product A: 10 undated units initially
    $addA = httpReq('POST', "{$baseUrl}/inventory/add_product.php", [
        'name' => 'Undated Rice 1kg',
        'price' => 80,
        'cost_price' => 60,
        'units' => 10,
        'min_stock_threshold' => 5
    ], $ownerAToken);
    check('Add undated product A succeeds', $addA['code'] === 201 && !empty($addA['json']['data']['id']), $addA['body']);
    $prodAId = (int)$addA['json']['data']['id'];

    $detA0 = httpReq('GET', "{$baseUrl}/inventory/get_product_detail.php?id={$prodAId}", null, $ownerAToken);
    check('get_product_detail returns undated_units=10', (int)($detA0['json']['data']['undated_units'] ?? -1) === 10);

    // 2. Assign partial (4 units) with future expiry + mfg
    $assignPart = httpReq('POST', "{$baseUrl}/inventory/batch_assign_date.php", [
        'product_id' => $prodAId,
        'expiry_date' => $dPlus20,
        'mfg_date' => $dMfgPast,
        'units' => 4
    ], $ownerAToken);
    check('Assign partial (4 units) succeeds', $assignPart['code'] === 200 && ($assignPart['json']['status'] ?? false) === true, $assignPart['body']);
    check('Partial assign: undated_units=6', (int)($assignPart['json']['data']['undated_units'] ?? -1) === 6);
    check('Partial assign: total_units unchanged (10)', (int)($assignPart['json']['data']['total_units'] ?? -1) === 10);
    check('Partial assign: usable_units=10, expired_units=0', (int)($assignPart['json']['data']['usable_units'] ?? -1) === 10 && (int)($assignPart['json']['data']['expired_units'] ?? -1) === 0);

    // 3. Reject units > undated (7 > 6)
    $over = httpReq('POST', "{$baseUrl}/inventory/batch_assign_date.php", [
        'product_id' => $prodAId,
        'expiry_date' => $dPlus10,
        'units' => 7
    ], $ownerAToken);
    check('Units above undated rejected (422)', $over['code'] === 422, "got {$over['code']}");

    // 4. Reject units <= 0
    $zeroUnits = httpReq('POST', "{$baseUrl}/inventory/batch_assign_date.php", [
        'product_id' => $prodAId,
        'expiry_date' => $dPlus10,
        'units' => 0
    ], $ownerAToken);
    check('Units <= 0 rejected (422)', $zeroUnits['code'] === 422, "got {$zeroUnits['code']}");

    // 5. Reject expiry before mfg
    $badDates = httpReq('POST', "{$baseUrl}/inventory/batch_assign_date.php", [
        'product_id' => $prodAId,
        'expiry_date' => $dMfgPast,
        'mfg_date' => $dPlus10,
        'units' => 2
    ], $ownerAToken);
    check('Expiry before mfg rejected (422)', $badDates['code'] === 422, "got {$badDates['code']}");

    // 6. Same-date merge: assign 2 more units to $dPlus20
    $merge = httpReq('POST', "{$baseUrl}/inventory/batch_assign_date.php", [
        'product_id' => $prodAId,
        'expiry_date' => $dPlus20,
        'units' => 2
    ], $ownerAToken);
    check('Same-date merge succeeds', $merge['code'] === 200);
    $batchesAfterMerge = $merge['json']['data']['batches'] ?? [];
    check('Same-date merge keeps 1 batch with 6 units', count($batchesAfterMerge) === 1 && (int)$batchesAfterMerge[0]['units'] === 6);
    check('undated_units is now 4', (int)($merge['json']['data']['undated_units'] ?? -1) === 4);

    // 7. Assign all remaining undated (omit units) with an EARLIER date ($dPlus10) -> nearest updates
    $assignAll = httpReq('POST', "{$baseUrl}/inventory/batch_assign_date.php", [
        'product_id' => $prodAId,
        'expiry_date' => $dPlus10
    ], $ownerAToken);
    check('Assign remaining (omit units) succeeds', $assignAll['code'] === 200);
    check('undated_units is now 0', (int)($assignAll['json']['data']['undated_units'] ?? -1) === 0);

    $detA1 = httpReq('GET', "{$baseUrl}/inventory/get_product_detail.php?id={$prodAId}", null, $ownerAToken);
    check('products.units unchanged (10)', (int)($detA1['json']['data']['raw_units'] ?? -1) === 10);
    check('Nearest expiry_date updated to +10 days', ($detA1['json']['data']['expiry_date'] ?? '') === $dPlus10);
    $sumBatchesA = array_sum(array_map(fn($b) => (int)$b['units'], $detA1['json']['data']['batches'] ?? []));
    check('Invariant holds: sum(batches) <= products.units', $sumBatchesA === 10 && $sumBatchesA <= 10);

    // 8. Reject when undated is 0
    $noUndated = httpReq('POST', "{$baseUrl}/inventory/batch_assign_date.php", [
        'product_id' => $prodAId,
        'expiry_date' => $dPlus40
    ], $ownerAToken);
    check('Zero undated rejected (422)', $noUndated['code'] === 422, "got {$noUndated['code']}");

    // 9. Past expiry date allowed -> units count as expired & usable_units drops
    $addB = httpReq('POST', "{$baseUrl}/inventory/add_product.php", [
        'name' => 'Undated Milk 500ml',
        'price' => 30,
        'cost_price' => 25,
        'units' => 12,
        'min_stock_threshold' => 5
    ], $ownerAToken);
    $prodBId = (int)$addB['json']['data']['id'];

    $assignPast = httpReq('POST', "{$baseUrl}/inventory/batch_assign_date.php", [
        'product_id' => $prodBId,
        'expiry_date' => $dPast5,
        'units' => 8
    ], $ownerAToken);
    check('Past expiry date allowed (200)', $assignPast['code'] === 200, $assignPast['body']);
    check('Past date lowers usable_units to 4 and expired_units to 8', (int)($assignPast['json']['data']['usable_units'] ?? -1) === 4 && (int)($assignPast['json']['data']['expired_units'] ?? -1) === 8);
    check('Past date leaves undated_units=4', (int)($assignPast['json']['data']['undated_units'] ?? -1) === 4);

    // 10. Staff blocked (403) and other shop blocked (404)
    $staffCall = httpReq('POST', "{$baseUrl}/inventory/batch_assign_date.php", [
        'product_id' => $prodBId,
        'expiry_date' => $dPlus20
    ], $staffAToken);
    check('Staff blocked with 403', $staffCall['code'] === 403, "got {$staffCall['code']}");

    $otherShopCall = httpReq('POST', "{$baseUrl}/inventory/batch_assign_date.php", [
        'product_id' => $prodBId,
        'expiry_date' => $dPlus20
    ], $ownerBToken);
    check('Another shop blocked with 404', $otherShopCall['code'] === 404, "got {$otherShopCall['code']}");

    echo "\nSummary: {$passed} passed, {$failed} failed\n";
    exit($failed > 0 ? 1 : 0);
} finally {
    $cleanupTestEnv();
}
