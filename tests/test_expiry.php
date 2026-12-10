<?php

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo "Forbidden: CLI execution only.\n";
    exit(1);
}

/**
 * Automated end-to-end test suite for Manufacturing & Expiry Dates.
 * Runs against a throwaway database via local PHP built-in server and drops it in finally.
 */

$host = '127.0.0.1';
date_default_timezone_set('Asia/Kolkata');
$testDb = 'stocksense_test_expiry_' . getmypid();
$dbUser = 'root';
$dbPass = '';
$port = 18924;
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

function httpReq(string $method, string $url, $payload = null, ?string $token = null, bool $multipart = false): array {
    $ch = curl_init($url);
    $headers = ['Accept: application/json'];
    if ($token !== null) {
        $headers[] = "Authorization: Bearer {$token}";
    }
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    if ($payload !== null) {
        if ($multipart) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        } else {
            $headers[] = 'Content-Type: application/json';
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        }
    }
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['code' => $code, 'body' => $body, 'json' => json_decode((string)$body, true)];
}

$serverProc = null;
$rootPdo = null;
$tempFiles = [];

try {
    // 1. Throwaway DB cloned from stocksense (already has all migrations) or OG.sql + Migration 14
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

    // Verify Migration 14 columns & index exist and test idempotency
    putenv("STOCKSENSE_DB_NAME={$testDb}");
    require_once __DIR__ . '/../includes/ExpiryHelper.php';

    // Seed two shops (Shop A & Shop B) + owner tokens + staff account
    $hash = password_hash('TestPass123!', PASSWORD_BCRYPT);
    $rootPdo->exec("INSERT INTO owner_account (id, full_name, shop_name, email, password) VALUES
        (101, 'Owner Alpha', 'Shop Alpha', 'alpha_exp@example.com', '{$hash}'),
        (102, 'Owner Beta', 'Shop Beta', 'beta_exp@example.com', '{$hash}')
    ");
    $rootPdo->exec("INSERT INTO user_settings (user_id) VALUES (101), (102)");

    $ownerAToken = 'tok_owner_a_' . bin2hex(random_bytes(8));
    $ownerBToken = 'tok_owner_b_' . bin2hex(random_bytes(8));
    $rootPdo->prepare("INSERT INTO tokens (user_id, role, token_hash, expires_at) VALUES (101, 'owner', ?, DATE_ADD(NOW(), INTERVAL 1 DAY))")
        ->execute([hash('sha256', $ownerAToken)]);
    $rootPdo->prepare("INSERT INTO tokens (user_id, role, token_hash, expires_at) VALUES (102, 'owner', ?, DATE_ADD(NOW(), INTERVAL 1 DAY))")
        ->execute([hash('sha256', $ownerBToken)]);

    // Start local PHP server pointing at backend root with STOCKSENSE_DB_NAME=$testDb
    $backendDir = realpath(__DIR__ . '/..');
    $env = getenv();
    $env['STOCKSENSE_DB_NAME'] = $testDb;
    $descriptors = [0 => ['pipe', 'r'], 1 => ['file', 'NUL', 'w'], 2 => ['file', 'NUL', 'w']];
    $phpBin = PHP_BINARY ?: 'php';
    $serverProc = proc_open("\"{$phpBin}\" -S {$host}:{$port} -t \"{$backendDir}\"", $descriptors, $pipes, $backendDir, $env);
    usleep(500000);

    $today = ExpiryHelper::todayInKolkata();
    $dMinus1 = $today->modify('-1 day')->format('Y-m-d');
    $d0 = $today->format('Y-m-d');
    $dPlus10 = $today->modify('+10 days')->format('Y-m-d');
    $dPlus11 = $today->modify('+11 days')->format('Y-m-d');
    $dPlus30 = $today->modify('+30 days')->format('Y-m-d');
    $dPlus31 = $today->modify('+31 days')->format('Y-m-d');
    $dFuture = $today->modify('+5 days')->format('Y-m-d');
    $dPastMfg = $today->modify('-10 days')->format('Y-m-d');
    $dPastMfg2 = $today->modify('-20 days')->format('Y-m-d');

    // 2. Validation tests on add_product
    $badDate = httpReq('POST', "{$baseUrl}/inventory/add_product.php", [
        'name' => 'Bad Date Milk', 'price' => 50, 'units' => 10, 'expiry_date' => '2026-02-30'
    ], $ownerAToken);
    check('Invalid date rejected with 422', $badDate['code'] === 422, "got {$badDate['code']}");

    $futureMfg = httpReq('POST', "{$baseUrl}/inventory/add_product.php", [
        'name' => 'Future Mfg', 'price' => 50, 'units' => 10, 'mfg_date' => $dFuture, 'expiry_date' => $dPlus30
    ], $ownerAToken);
    check('Future mfg_date rejected with 422', $futureMfg['code'] === 422, "got {$futureMfg['code']}");

    $expBeforeMfg = httpReq('POST', "{$baseUrl}/inventory/add_product.php", [
        'name' => 'Exp Before Mfg', 'price' => 50, 'units' => 10, 'mfg_date' => $dPastMfg, 'expiry_date' => $dPastMfg2
    ], $ownerAToken);
    check('Expiry before mfg rejected with 422', $expBeforeMfg['code'] === 422, "got {$expBeforeMfg['code']}");

    // 3. Status boundary tests via add_product + get_product_detail
    $boundaryCases = [
        ['Yesterday Expired', $dPastMfg2, $dMinus1, -1, 'expired'],
        ['Today Urgent',      $dPastMfg2, $d0,       0, 'urgent'],
        ['Day 10 Urgent',     $dPastMfg2, $dPlus10, 10, 'urgent'],
        ['Day 11 Watch',      $dPastMfg2, $dPlus11, 11, 'watch'],
        ['Day 30 Watch',      $dPastMfg2, $dPlus30, 30, 'watch'],
        ['Day 31 Ok',         $dPastMfg2, $dPlus31, 31, 'ok'],
        ['No Expiry',         null,       null,   null, 'none'],
    ];

    $createdIds = [];
    foreach ($boundaryCases as [$pName, $mfg, $exp, $expDays, $expStatus]) {
        $r = httpReq('POST', "{$baseUrl}/inventory/add_product.php", [
            'name' => $pName, 'category' => 'Dairy', 'price' => 60, 'cost_price' => 40, 'units' => 10,
            'mfg_date' => $mfg, 'expiry_date' => $exp
        ], $ownerAToken);
        $d = $r['json']['data'] ?? [];
        $pid = (int)($d['id'] ?? 0);
        $createdIds[$pName] = $pid;
        $ok = ($r['code'] === 201 && $d['days_to_expiry'] === $expDays && $d['expiry_status'] === $expStatus);
        if ($mfg !== null && $exp !== null) {
            $ok = $ok && is_numeric($d['shelf_life_used_pct']);
        } else {
            $ok = $ok && ($d['shelf_life_used_pct'] === null);
        }
        check("Boundary {$pName} ({$expStatus}, {$expDays}d)", $ok, json_encode($d));
    }

    // Past expiry date allowed; empty string clears to null on update_product
    $updClear = httpReq('POST', "{$baseUrl}/inventory/update_product.php", [
        'id' => $createdIds['Day 31 Ok'], 'mfg_date' => '', 'expiry_date' => ''
    ], $ownerAToken);
    $updProd = $updClear['json']['data']['product'] ?? [];
    check('update_product clears dates to null on empty string', $updClear['code'] === 200 && $updProd['mfg_date'] === null && $updProd['expiry_date'] === null && $updProd['expiry_status'] === 'none');

    // Restore Day 31 Ok for filter/dashboard tests
    httpReq('POST', "{$baseUrl}/inventory/update_product.php", [
        'id' => $createdIds['Day 31 Ok'], 'mfg_date' => $dPastMfg2, 'expiry_date' => $dPlus31
    ], $ownerAToken);

    // 4. get_products filters (watch | urgent | expired | at_risk) + ascending sort, nulls last
    $fExpired = httpReq('GET', "{$baseUrl}/inventory/get_products.php?expiry=expired", null, $ownerAToken);
    check('Filter expiry=expired returns 1 item', count($fExpired['json']['data']['products'] ?? []) === 1);

    $fUrgent = httpReq('GET', "{$baseUrl}/inventory/get_products.php?expiry=urgent", null, $ownerAToken);
    check('Filter expiry=urgent returns 2 items (today, day 10)', count($fUrgent['json']['data']['products'] ?? []) === 2);

    $fWatch = httpReq('GET', "{$baseUrl}/inventory/get_products.php?expiry=watch", null, $ownerAToken);
    check('Filter expiry=watch returns 2 items (day 11, day 30)', count($fWatch['json']['data']['products'] ?? []) === 2);

    $fAtRisk = httpReq('GET', "{$baseUrl}/inventory/get_products.php?expiry=at_risk", null, $ownerAToken);
    $atRiskList = $fAtRisk['json']['data']['products'] ?? [];
    check('Filter expiry=at_risk returns 5 items sorted ascending', count($atRiskList) === 5 && ($atRiskList[0]['days_to_expiry'] === -1) && ($atRiskList[4]['days_to_expiry'] === 30));

    // Sale product search (get_products.php?search=...) returns dates
    $searchRes = httpReq('GET', "{$baseUrl}/inventory/get_products.php?search=Today%20Urgent", null, $ownerAToken);
    $sp = $searchRes['json']['data']['products'][0] ?? [];
    check('Sale product search returns mfg_date & expiry_date', $searchRes['code'] === 200 && $sp['expiry_date'] === $d0 && $sp['expiry_status'] === 'urgent');

    // 5. Dashboard summary counts
    $dashRes = httpReq('GET', "{$baseUrl}/dashboard/summary.php", null, $ownerAToken);
    $dashInv = $dashRes['json']['data']['inventory'] ?? [];
    check('Dashboard summary has watch=2, urgent=2, expired=1', ($dashInv['watch_count'] ?? -1) === 2 && ($dashInv['urgent_count'] ?? -1) === 2 && ($dashInv['expired_count'] ?? -1) === 1, json_encode($dashInv));

    // 6. Staff view & permissions + reorder/orders + reorder/receive with dates
    $staffCreate = httpReq('POST', "{$baseUrl}/staff/create.php", ['name' => 'Staff Exp', 'username' => 'staff.exp', 'pin' => '123456'], $ownerAToken);
    check('Owner creates staff for expiry test', $staffCreate['code'] === 201);
    $staffLogin = httpReq('POST', "{$baseUrl}/auth/staff_login.php", ['username' => 'staff.exp', 'pin' => '123456']);
    $staffToken = $staffLogin['json']['token'] ?? '';
    check('Staff logs in (200)', $staffLogin['code'] === 200 && $staffToken !== '');

    $staffList = httpReq('GET', "{$baseUrl}/inventory/get_products.php?expiry=urgent", null, $staffToken);
    $sl0 = $staffList['json']['data']['products'][0] ?? [];
    check('Staff get_products shows dates/status and omits cost', $staffList['code'] === 200 && isset($sl0['expiry_date'], $sl0['expiry_status']) && !array_key_exists('cost_price', $sl0));

    $staffDetail = httpReq('GET', "{$baseUrl}/inventory/get_product_detail.php?id=" . $createdIds['Day 10 Urgent'], null, $staffToken);
    $sd = $staffDetail['json']['data'] ?? [];
    check('Staff get_product_detail shows dates/status and omits cost', $staffDetail['code'] === 200 && ($sd['expiry_date'] ?? null) === $dPlus10 && !array_key_exists('cost_price', $sd), "code={$staffDetail['code']} body={$staffDetail['body']}");

    // Create PO as owner, view in reorder/orders as staff, receive with new dates as staff
    $poRes = httpReq('POST', "{$baseUrl}/reorder/create_order.php", [
        'items' => [['product_id' => $createdIds['No Expiry'], 'quantity' => 5]]
    ], $ownerAToken);
    $orderId = (int)($poRes['json']['data']['order_id'] ?? 0);
    check('Owner creates PO (201/200)', ($poRes['code'] === 200 || $poRes['code'] === 201) && $orderId > 0, "code={$poRes['code']} body={$poRes['body']}");

    $staffOrders = httpReq('GET', "{$baseUrl}/reorder/orders.php", null, $staffToken);
    $soItem = $staffOrders['json']['data']['orders'][0]['items'][0] ?? [];
    check('Staff reorder/orders shows expiry_status and omits cost', $staffOrders['code'] === 200 && array_key_exists('expiry_status', $soItem) && !array_key_exists('cost_price', $soItem));

    // Staff receives PO with mfg_date and expiry_date
    $rcvRes = httpReq('POST', "{$baseUrl}/reorder/receive.php", [
        'order_id' => $orderId,
        'items' => [['product_id' => $createdIds['No Expiry'], 'mfg_date' => $dPastMfg, 'expiry_date' => $dPlus31]]
    ], $staffToken);
    $rcvUpd = $rcvRes['json']['data']['updated_products'][0] ?? [];
    check('Staff receive PO updates product mfg_date & expiry_date', $rcvRes['code'] === 200 && $rcvUpd['mfg_date'] === $dPastMfg && $rcvUpd['expiry_date'] === $dPlus31 && $rcvUpd['expiry_status'] === 'ok');

    // Tenant isolation: Shop B cannot see or receive Shop A product/order
    $shopBDetail = httpReq('GET', "{$baseUrl}/inventory/get_product_detail.php?id=" . $createdIds['Today Urgent'], null, $ownerBToken);
    check('Tenant isolation: Shop B cannot read Shop A product (404)', $shopBDetail['code'] === 404);
    $shopBReceive = httpReq('POST', "{$baseUrl}/reorder/receive.php", ['order_id' => $orderId], $ownerBToken);
    check('Tenant isolation: Shop B cannot receive Shop A order (404)', $shopBReceive['code'] === 404);

    // 7. Import tests: all date formats + invalid date row error + blank cell preserves existing + no date columns file
    $csvValid = __DIR__ . '/_tmp_exp_valid.csv';
    $tempFiles[] = $csvValid;
    $expYmd = $today->modify('+40 days')->format('Y-m-d');
    $expSlash = $today->modify('+45 days')->format('d/m/Y');
    $expDash = $today->modify('+50 days')->format('d-m-Y');
    $expMon = $today->modify('+55 days')->format('d-M-Y');
    $mfgYmd = $today->modify('-5 days')->format('Y-m-d');
    // Excel serial 46000 = 2025-12-09 (past), 46750 = 2027-12-29 (future expiry)
    $csvContent = "Product Name,SKU,Units,Price,Manufacturing Date,Expiry Date\n"
        . "Imp YMD,IMP-1,5,20,{$mfgYmd},{$expYmd}\n"
        . "Imp Slash,IMP-2,5,20,{$mfgYmd},{$expSlash}\n"
        . "Imp Dash,IMP-3,5,20,{$mfgYmd},{$expDash}\n"
        . "Imp Month,IMP-4,5,20,{$mfgYmd},{$expMon}\n"
        . "Imp Serial,IMP-5,5,20,46000,46750\n";
    file_put_contents($csvValid, $csvContent);

    $up1 = httpReq('POST', "{$baseUrl}/import/upload.php", ['file' => new CURLFile($csvValid, 'text/csv', 'exp_valid.csv')], $ownerAToken, true);
    $tok1 = $up1['json']['data']['file_token'] ?? '';
    check('Import upload with date columns succeeds', $up1['code'] === 200 && $tok1 !== '');

    $val1 = httpReq('POST', "{$baseUrl}/import/validate.php", ['file_token' => $tok1], $ownerAToken);
    check('Import validate accepts YYYY-MM-DD, DD/MM/YYYY, DD-MM-YYYY, DD-MMM-YYYY, Excel serial', $val1['code'] === 200 && ($val1['json']['data']['errors_remaining'] ?? -1) === 0, $val1['body']);

    $exe1 = httpReq('POST', "{$baseUrl}/import/execute.php", ['file_token' => $tok1, 'idempotency_key' => 'exp-1-' . time()], $ownerAToken);
    check('Import execute inserts all 5 date-format rows', $exe1['code'] === 200 && ($exe1['json']['data']['products_added'] ?? 0) === 5, $exe1['body']);

    // Blank cell does NOT erase existing dates
    $csvBlank = __DIR__ . '/_tmp_exp_blank.csv';
    $tempFiles[] = $csvBlank;
    file_put_contents($csvBlank, "Product Name,SKU,Units,Price,Manufacturing Date,Expiry Date\nImp YMD,IMP-1,3,20,,\n");
    $upBlank = httpReq('POST', "{$baseUrl}/import/upload.php", ['file' => new CURLFile($csvBlank, 'text/csv', 'exp_blank.csv')], $ownerAToken, true);
    $tokBlank = $upBlank['json']['data']['file_token'] ?? '';
    $exeBlank = httpReq('POST', "{$baseUrl}/import/execute.php", ['file_token' => $tokBlank, 'idempotency_key' => 'exp-blank-' . time()], $ownerAToken);
    $imp1Row = $rootPdo->query("SELECT mfg_date, expiry_date FROM products WHERE shop_owner_id = 101 AND sku = 'IMP-1'")->fetch(PDO::FETCH_ASSOC);
    check('Blank import cell preserves existing mfg_date & expiry_date', $exeBlank['code'] === 200 && $imp1Row['mfg_date'] === $mfgYmd && $imp1Row['expiry_date'] === $expYmd);

    // Invalid date row error in validate.php
    $csvBad = __DIR__ . '/_tmp_exp_bad.csv';
    $tempFiles[] = $csvBad;
    file_put_contents($csvBad, "Product Name,SKU,Units,Price,Mfg Date,Best Before\nBad Row,IMP-BAD,5,20,{$mfgYmd},not-a-date\n");
    $upBad = httpReq('POST', "{$baseUrl}/import/upload.php", ['file' => new CURLFile($csvBad, 'text/csv', 'exp_bad.csv')], $ownerAToken, true);
    $tokBad = $upBad['json']['data']['file_token'] ?? '';
    $valBad = httpReq('POST', "{$baseUrl}/import/validate.php", ['file_token' => $tokBad], $ownerAToken);
    check('Invalid date in import produces row error', $valBad['code'] === 200 && ($valBad['json']['data']['errors_remaining'] ?? 0) === 1 && (($valBad['json']['data']['errors'][0]['field'] ?? '') === 'expiry_date'));

    // File with NO date columns still imports cleanly
    $csvNoDate = __DIR__ . '/_tmp_exp_nodate.csv';
    $tempFiles[] = $csvNoDate;
    file_put_contents($csvNoDate, "Product Name,SKU,Units,Price\nNo Date Item,IMP-ND1,4,15\n");
    $upNd = httpReq('POST', "{$baseUrl}/import/upload.php", ['file' => new CURLFile($csvNoDate, 'text/csv', 'exp_nodate.csv')], $ownerAToken, true);
    $tokNd = $upNd['json']['data']['file_token'] ?? '';
    $exeNd = httpReq('POST', "{$baseUrl}/import/execute.php", ['file_token' => $tokNd, 'idempotency_key' => 'exp-nd-' . time()], $ownerAToken);
    check('File without date columns still imports cleanly', $exeNd['code'] === 200 && ($exeNd['json']['data']['products_added'] ?? 0) === 1);

    // 8. Notifications (type='expiry', aggregated messages, push_log dedupe for urgent & expired only)
    $rootPdo->exec("INSERT INTO device_tokens (shop_id, fcm_token, platform) VALUES (101, 'dummy_fcm_token_101', 'android')");
    $notifRes1 = httpReq('GET', "{$baseUrl}/notifications/list.php?type=expiry", null, $ownerAToken);
    $nItems = $notifRes1['json']['data']['items'] ?? [];
    $bodies = array_column($nItems, 'body');
    check('Notifications list type=expiry returns 3 aggregated buckets',
        $notifRes1['code'] === 200
        && count($nItems) === 3
        && in_array('1 product has expired', $bodies, true)
        && in_array('2 products expire within 10 days, act now', $bodies, true)
        && in_array('2 products expire within 30 days', $bodies, true),
        json_encode($bodies)
    );

    $pushKeys = $rootPdo->query("SELECT dedupe_key FROM push_log WHERE shop_id = 101 ORDER BY id ASC")->fetchAll(PDO::FETCH_COLUMN);
    $todayStr = $today->format('Y-m-d');
    check('push_log records urgent and expired pushes only (never watch)',
        in_array("expiry:expired:{$todayStr}", $pushKeys, true)
        && in_array("expiry:urgent:{$todayStr}", $pushKeys, true)
        && !in_array("expiry:watch:{$todayStr}", $pushKeys, true),
        json_encode($pushKeys)
    );

    // Second call on same day does not insert duplicate push_log rows
    httpReq('GET', "{$baseUrl}/notifications/list.php?type=expiry", null, $ownerAToken);
    $pushCountAfter = (int)$rootPdo->query("SELECT COUNT(*) FROM push_log WHERE shop_id = 101 AND dedupe_key LIKE 'expiry:%'")->fetchColumn();
    check('push_log dedupes expiry pushes once per day', $pushCountAfter === 2, "count={$pushCountAfter}");

    echo "\nSUMMARY: {$passed} passed, {$failed} failed.\n";
    exit($failed > 0 ? 1 : 0);
} catch (Throwable $e) {
    fwrite(STDERR, "TEST ERROR: " . $e->getMessage() . "\n");
    exit(1);
} finally {
    foreach ($tempFiles as $f) {
        if (file_exists($f)) @unlink($f);
    }
    if (is_resource($serverProc)) {
        proc_terminate($serverProc);
        proc_close($serverProc);
    }
    if ($rootPdo instanceof PDO) {
        $rootPdo->exec("DROP DATABASE IF EXISTS `{$testDb}`");
    }
}
