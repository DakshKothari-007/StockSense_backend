<?php

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo "Forbidden: CLI execution only.\n";
    exit(1);
}

/**
 * Automated end-to-end test suite for Staff Accounts, RBAC, Data Hiding,
 * Shop Isolation, Lockout, and Owner Staff Management.
 *
 * Runs against a throwaway `stocksense_test` database via a local PHP server
 * so the live `stocksense` database is never modified.
 */

$host = '127.0.0.1';
date_default_timezone_set('Asia/Kolkata');
$testDb = 'stocksense_test_' . getmypid();
$dbUser = 'root';
$dbPass = '';
$port = 18923;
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

function httpReq(string $method, string $url, ?array $payload = null, string $token = ''): array {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    $headers = ['Content-Type: application/json'];
    if ($token !== '') {
        $headers[] = "Authorization: Bearer {$token}";
    }
    if ($payload !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    }
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['code' => $code, 'body' => $body, 'json' => json_decode((string)$body, true)];
}

$serverProc = null;
$rootPdo = null;

try {
    // 1. Create throwaway test database and load docs/OG.sql
    $rootPdo = new PDO("mysql:host={$host};charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $rootPdo->exec("DROP DATABASE IF EXISTS `{$testDb}`");
    $rootPdo->exec("CREATE DATABASE `{$testDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $rootPdo->exec("USE `{$testDb}`");

    $ogSql = file_get_contents(__DIR__ . '/../docs/OG.sql');
    if ($ogSql === false) {
        throw new RuntimeException('Unable to read docs/OG.sql');
    }
    $rootPdo->exec($ogSql);

    // Apply Migration 12 on the throwaway test DB (safe even if OG.sql already includes it)
    $backendDir = realpath(__DIR__ . '/..');
    $phpBin = PHP_BINARY;
    $migOut = [];
    $migExit = 0;
    exec("set STOCKSENSE_DB_NAME={$testDb}&& \"{$phpBin}\" \"{$backendDir}/migrations/12_add_staff_accounts.php\" 2>&1", $migOut, $migExit);
    if ($migExit !== 0) {
        throw new RuntimeException("Migration 12 failed on test DB: " . implode("\n", $migOut));
    }
    exec("set STOCKSENSE_DB_NAME={$testDb}&& \"{$phpBin}\" \"{$backendDir}/migrations/13_add_staff_stock_requests.php\" 2>&1", $migOut, $migExit);
    if ($migExit !== 0) {
        throw new RuntimeException("Migration 13 failed on test DB: " . implode("\n", $migOut));
    }
    exec("set STOCKSENSE_DB_NAME={$testDb}&& \"{$phpBin}\" \"{$backendDir}/migrations/14_add_product_expiry_dates.php\" 2>&1", $migOut, $migExit);
    if ($migExit !== 0) {
        throw new RuntimeException("Migration 14 failed on test DB: " . implode("\n", $migOut));
    }
    exec("set STOCKSENSE_DB_NAME={$testDb}&& \"{$phpBin}\" \"{$backendDir}/migrations/16_create_product_offers.php\" 2>&1", $migOut, $migExit);
    if ($migExit !== 0) {
        throw new RuntimeException("Migration 16 failed on test DB: " . implode("\n", $migOut));
    }
    exec("set STOCKSENSE_DB_NAME={$testDb}&& \"{$phpBin}\" \"{$backendDir}/migrations/17_add_offer_columns_to_sales_items.php\" 2>&1", $migOut, $migExit);
    if ($migExit !== 0) {
        throw new RuntimeException("Migration 17 failed on test DB: " . implode("\n", $migOut));
    }
    exec("set STOCKSENSE_DB_NAME={$testDb}&& \"{$phpBin}\" \"{$backendDir}/migrations/18_create_product_batches.php\" 2>&1", $migOut, $migExit);
    if ($migExit !== 0) {
        throw new RuntimeException("Migration 18 failed on test DB: " . implode("\n", $migOut));
    }
    exec("set STOCKSENSE_DB_NAME={$testDb}&& \"{$phpBin}\" \"{$backendDir}/migrations/19_add_batch_id_to_offers_and_sales_items.php\" 2>&1", $migOut, $migExit);
    if ($migExit !== 0) {
        throw new RuntimeException("Migration 19 failed on test DB: " . implode("\n", $migOut));
    }

    // 2. Start isolated PHP built-in server pointing to STOCKSENSE_DB_NAME=$testDb
    $cmd = "set STOCKSENSE_DB_NAME={$testDb}&& \"{$phpBin}\" -S 127.0.0.1:{$port} -t \"{$backendDir}\"";
    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['file', 'NUL', 'w'],
        2 => ['file', 'NUL', 'w'],
    ];
    $serverProc = proc_open($cmd, $descriptors, $pipes);
    if (!is_resource($serverProc)) {
        throw new RuntimeException('Failed to start test PHP server.');
    }

    // Wait for server to listen
    $ready = false;
    for ($i = 0; $i < 25; $i++) {
        usleep(150000);
        $fp = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2);
        if ($fp) {
            fclose($fp);
            $ready = true;
            break;
        }
    }
    if (!$ready) {
        throw new RuntimeException('Test PHP server did not become ready.');
    }

    // 3. Seed two shops (Shop A and Shop B), owner tokens, products, and open POs
    $pwdHash = password_hash('TestPass123!', PASSWORD_DEFAULT);
    $insOwner = $rootPdo->prepare("INSERT INTO owner_account (full_name, shop_name, email, password, currency) VALUES (?, ?, ?, ?, 'INR')");
    $insOwner->execute(['Owner A', 'Shop Alpha', 'ownera@test.local', $pwdHash]);
    $shopAId = (int)$rootPdo->lastInsertId();
    $insOwner->execute(['Owner B', 'Shop Beta', 'ownerb@test.local', $pwdHash]);
    $shopBId = (int)$rootPdo->lastInsertId();

    $ownerAToken = bin2hex(random_bytes(32));
    $ownerBToken = bin2hex(random_bytes(32));
    $insTok = $rootPdo->prepare("INSERT INTO tokens (user_id, role, token_hash, expires_at) VALUES (?, 'owner', ?, DATE_ADD(NOW(), INTERVAL 7 DAY))");
    $insTok->execute([$shopAId, hash('sha256', $ownerAToken)]);
    $insTok->execute([$shopBId, hash('sha256', $ownerBToken)]);

    $insProd = $rootPdo->prepare("INSERT INTO products (shop_owner_id, name, sku, category, price, cost_price, units, min_stock_threshold) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $insProd->execute([$shopAId, 'Alpha Tea 250g', 'SKU-A-1', 'Beverages', 120.00, 80.00, 25, 5]);
    $prodAId = (int)$rootPdo->lastInsertId();
    $insProd->execute([$shopBId, 'Beta Coffee 100g', 'SKU-B-1', 'Beverages', 200.00, 140.00, 30, 5]);
    $prodBId = (int)$rootPdo->lastInsertId();

    // Create an open PO for Shop A and an open PO for Shop B
    $insPo = $rootPdo->prepare("INSERT INTO purchase_orders (shop_owner_id, order_no, status, total_estimated_cost, total_items, total_units) VALUES (?, ?, 'placed', ?, 1, 10)");
    $insPo->execute([$shopAId, 'PO-A-001', 800.00]);
    $poAId = (int)$rootPdo->lastInsertId();
    $insPo->execute([$shopBId, 'PO-B-001', 1400.00]);
    $poBId = (int)$rootPdo->lastInsertId();

    $insPoi = $rootPdo->prepare("INSERT INTO purchase_order_items (purchase_order_id, product_id, quantity, cost_price, line_estimated_cost) VALUES (?, ?, 10, ?, ?)");
    $insPoi->execute([$poAId, $prodAId, 80.00, 800.00]);
    $insPoi->execute([$poBId, $prodBId, 140.00, 1400.00]);

    // 4. Owner creates staff account
    $res = httpReq('POST', "{$baseUrl}/staff/create.php", [
        'name' => 'Raju Cashier',
        'username' => 'raju.pos',
        'pin' => '123456',
    ], $ownerAToken);
    check('Owner creates staff returns 201', $res['code'] === 201 && ($res['json']['status'] ?? false) === true, $res['body']);
    $staffId = (int)($res['json']['data']['staff']['id'] ?? 0);
    check('Created staff never returns pin or pin_hash', !isset($res['json']['data']['staff']['pin']) && !isset($res['json']['data']['staff']['pin_hash']));

    // Duplicate username across another shop must fail (409)
    $dupRes = httpReq('POST', "{$baseUrl}/staff/create.php", [
        'name' => 'Another Raju',
        'username' => 'raju.pos',
        'pin' => '654321',
    ], $ownerBToken);
    check('Duplicate username across shops rejected with 409', $dupRes['code'] === 409);

    // Owner lists staff (never returns pin_hash)
    $listRes = httpReq('GET', "{$baseUrl}/staff/list.php", null, $ownerAToken);
    check('Owner lists staff returns 200', $listRes['code'] === 200 && ($listRes['json']['data']['count'] ?? 0) === 1);
    $listedStaff = $listRes['json']['data']['staff'][0] ?? [];
    check('Staff list omits pin and pin_hash', !array_key_exists('pin', $listedStaff) && !array_key_exists('pin_hash', $listedStaff));

    // 5. Staff login: invalid PIN format, wrong username/PIN same message, 5-attempt lockout
    $badFmt = httpReq('POST', "{$baseUrl}/auth/staff_login.php", ['username' => 'raju.pos', 'pin' => '12345']);
    check('5-digit PIN rejected with 422', $badFmt['code'] === 422);

    $wrongUser = httpReq('POST', "{$baseUrl}/auth/staff_login.php", ['username' => 'nobody.user', 'pin' => '123456']);
    $wrongPin1 = httpReq('POST', "{$baseUrl}/auth/staff_login.php", ['username' => 'raju.pos', 'pin' => '000000']);
    check('Wrong username and wrong PIN return same 401 message', $wrongUser['code'] === 401 && $wrongPin1['code'] === 401 && ($wrongUser['json']['message'] ?? '') === ($wrongPin1['json']['message'] ?? ''));

    // 4 more wrong PINs -> 5th triggers lockout (429)
    for ($attempt = 2; $attempt <= 4; $attempt++) {
        $r = httpReq('POST', "{$baseUrl}/auth/staff_login.php", ['username' => 'raju.pos', 'pin' => '000000']);
        check("Wrong PIN attempt {$attempt} returns 401", $r['code'] === 401);
    }
    $lockRes = httpReq('POST', "{$baseUrl}/auth/staff_login.php", ['username' => 'raju.pos', 'pin' => '000000']);
    check('5th wrong PIN locks account with 429', $lockRes['code'] === 429 && ($lockRes['json']['error_code'] ?? '') === 'ACCOUNT_LOCKED');

    // Even right PIN fails while locked
    $lockedRightPin = httpReq('POST', "{$baseUrl}/auth/staff_login.php", ['username' => 'raju.pos', 'pin' => '123456']);
    check('Locked staff blocked even with right PIN (429)', $lockedRightPin['code'] === 429);

    // Owner resets PIN (clears lockout)
    $resetRes = httpReq('POST', "{$baseUrl}/staff/update.php", ['staff_id' => $staffId, 'pin' => '654321'], $ownerAToken);
    check('Owner resets staff PIN (200)', $resetRes['code'] === 200);

    // Staff logs in with new PIN
    $loginRes = httpReq('POST', "{$baseUrl}/auth/staff_login.php", ['username' => 'raju.pos', 'pin' => '654321']);
    check('Staff login succeeds after PIN reset', $loginRes['code'] === 200 && ($loginRes['json']['role'] ?? '') === 'staff' && ($loginRes['json']['staff_name'] ?? '') === 'Raju Cashier' && ($loginRes['json']['shop_name'] ?? '') === 'Shop Alpha', $loginRes['body']);
    $staffToken = (string)($loginRes['json']['token'] ?? '');

    // Verify token expiry is ~12 hours (between 11h and 13h from now)
    $expTs = strtotime((string)($loginRes['json']['expires_at'] ?? ''));
    $diffHours = ($expTs - time()) / 3600;
    check('Staff token expiry is ~12 hours', $diffHours > 11 && $diffHours <= 12.2, "diffHours={$diffHours}");

    // auth/me.php works for staff and owner
    $meStaff = httpReq('GET', "{$baseUrl}/auth/me.php", null, $staffToken);
    check('auth/me.php returns role=staff for staff token', $meStaff['code'] === 200 && ($meStaff['json']['data']['role'] ?? '') === 'staff');
    $meOwner = httpReq('GET', "{$baseUrl}/auth/me.php", null, $ownerAToken);
    check('auth/me.php returns role=owner for owner token', $meOwner['code'] === 200 && ($meOwner['json']['data']['role'] ?? '') === 'owner');

    // 6. Staff blocked from EVERY owner-only endpoint (403)
    $ownerOnlyEndpoints = [
        ['POST', '/ai/chat.php', ['message' => 'hi']],
        ['GET', '/ai/daily_summary.php', null],
        ['POST', '/ai/explain.php', ['type' => 'reorder']],
        ['GET', '/dashboard/summary.php', null],
        ['POST', '/import/execute.php', []],
        ['GET', '/import/get_history.php', null],
        ['POST', '/import/preview.php', []],
        ['POST', '/import/upload.php', []],
        ['POST', '/import/validate.php', []],
        ['GET', '/insights/history.php', null],
        ['GET', '/insights/product_pairs.php', null],
        ['POST', '/insights/respond.php', []],
        ['GET', '/insights/slow_moving.php', null],
        ['POST', '/inventory/add_product.php', ['name' => 'X']],
        ['POST', '/inventory/update_product.php', ['id' => $prodAId]],
        ['POST', '/inventory/delete_product.php', ['id' => $prodAId]],
        ['GET', '/inventory/export_products.php', null],
        ['GET', '/inventory/expiry_plan.php', null],
        ['POST', '/inventory/batch_update.php', ['batch_id' => 1]],
        ['POST', '/inventory/batch_assign_date.php', ['product_id' => $prodAId]],
        ['POST', '/inventory/write_off_expired.php', ['product_id' => $prodAId]],
        ['POST', '/inventory/import_inventory.php', []],
        ['POST', '/notifications/dismiss.php', []],
        ['GET', '/notifications/list.php', null],
        ['POST', '/notifications/mark_all_read.php', []],
        ['POST', '/notifications/mark_read.php', []],
        ['POST', '/notifications/register_device.php', []],
        ['GET', '/notifications/unread_count.php', null],
        ['POST', '/notifications/unregister_device.php', []],
        ['POST', '/offers/end.php', []],
        ['GET', '/offers/list.php', null],
        ['POST', '/offers/start.php', []],
        ['POST', '/offers/stop.php', []],
        ['GET', '/offers/active.php', null],
        ['POST', '/reorder/cancel.php', ['order_id' => $poAId]],
        ['POST', '/reorder/create_order.php', []],
        ['POST', '/reorder/delete.php', ['order_id' => $poAId]],
        ['GET', '/reorder/list.php', null],
        ['POST', '/sales/import.php', []],
        ['GET', '/sales/product_history.php?product_id=' . $prodAId, null],
        ['POST', '/settings/change_password.php', []],
        ['GET', '/settings/get.php', null],
        ['POST', '/settings/reset_defaults.php', []],
        ['POST', '/settings/update.php', []],
        ['POST', '/auth/change_password.php', []],
        ['GET', '/auth/get_settings.php', null],
        ['POST', '/auth/update_settings.php', []],
        ['POST', '/auth/delete_account.php', []],
        ['POST', '/auth/remove_avatar.php', []],
        ['POST', '/auth/update_avatar.php', []],
        ['GET', '/auth/profile.php', null],
        ['POST', '/auth/update_profile.php', ['full_name' => 'Hack']],
        ['POST', '/auth/update_shop.php', ['shop_name' => 'Hack']],
        ['POST', '/staff/create.php', ['name' => 'X', 'username' => 'hack.user', 'pin' => '111111']],
        ['GET', '/staff/list.php', null],
        ['POST', '/staff/update.php', ['staff_id' => $staffId, 'name' => 'Hack']],
        ['POST', '/staff/delete.php', ['staff_id' => $staffId]],
    ];

    foreach ($ownerOnlyEndpoints as [$method, $path, $payload]) {
        $r = httpReq($method, "{$baseUrl}{$path}", $payload, $staffToken);
        check("Staff blocked on {$method} {$path} (403)", $r['code'] === 403, "got HTTP {$r['code']}: {$r['body']}");
    }

    // 7. Data hiding: cost_price absent for staff, present for owner
    $staffProds = httpReq('GET', "{$baseUrl}/inventory/get_products.php", null, $staffToken);
    $p0 = $staffProds['json']['data']['products'][0] ?? [];
    check('Staff get_products omits cost_price & raw_cost_price', $staffProds['code'] === 200 && !array_key_exists('cost_price', $p0) && !array_key_exists('raw_cost_price', $p0));

    $ownerProds = httpReq('GET', "{$baseUrl}/inventory/get_products.php", null, $ownerAToken);
    $op0 = $ownerProds['json']['data']['products'][0] ?? [];
    check('Owner get_products still includes cost_price', $ownerProds['code'] === 200 && array_key_exists('cost_price', $op0));

    $staffDetail = httpReq('GET', "{$baseUrl}/inventory/get_product_detail.php?id={$prodAId}", null, $staffToken);
    $sd = $staffDetail['json']['data'] ?? [];
    check('Staff get_product_detail omits cost_price & estimatedCost', $staffDetail['code'] === 200 && !array_key_exists('cost_price', $sd) && !array_key_exists('raw_cost_price', $sd) && !array_key_exists('estimatedCost', $sd));

    // Staff cannot see Shop B product detail
    $crossProd = httpReq('GET', "{$baseUrl}/inventory/get_product_detail.php?id={$prodBId}", null, $staffToken);
    check('Staff cannot see Shop B product (404)', $crossProd['code'] === 404);

    // 8. Staff creates a sale and bill list shows staff name
    $saleRes = httpReq('POST', "{$baseUrl}/sales/create.php", [
        'source' => 'web',
        'items' => [['product_id' => $prodAId, 'quantity' => 2]],
    ], $staffToken);
    check('Staff creates sale (201)', $saleRes['code'] === 201 && (int)($saleRes['json']['data']['created_by_staff_id'] ?? 0) === $staffId, $saleRes['body']);

    // Staff cannot create sale with Shop B product
    $crossSale = httpReq('POST', "{$baseUrl}/sales/create.php", [
        'source' => 'web',
        'items' => [['product_id' => $prodBId, 'quantity' => 1]],
    ], $staffToken);
    check('Staff cannot sell Shop B product (404)', $crossSale['code'] === 404);

    $salesList = httpReq('GET', "{$baseUrl}/sales/list.php", null, $staffToken);
    $bill0 = $salesList['json']['data']['bills'][0] ?? [];
    check('Sales list shows staff_name who billed it', $salesList['code'] === 200 && ($bill0['staff_name'] ?? '') === 'Raju Cashier');

    $salesSummary = httpReq('GET', "{$baseUrl}/sales/summary.php?period=today", null, $staffToken);
    check('Staff can read own shop sales summary (200)', $salesSummary['code'] === 200);

    // 9. Purchase orders: staff can list & receive own shop PO, cost hidden, cannot receive Shop B PO
    $poList = httpReq('GET', "{$baseUrl}/reorder/orders.php?status=placed", null, $staffToken);
    $po0 = $poList['json']['data']['orders'][0] ?? [];
    $poItem0 = $po0['items'][0] ?? [];
    check('Staff reorder/orders.php omits cost fields', $poList['code'] === 200 && !array_key_exists('total_estimated_cost', $po0) && !array_key_exists('cost_price', $poItem0) && !array_key_exists('line_estimated_cost', $poItem0));

    $receiveCross = httpReq('POST', "{$baseUrl}/reorder/receive.php", ['order_id' => $poBId], $staffToken);
    check('Staff cannot receive Shop B PO (404)', $receiveCross['code'] === 404);

    $receiveOwn = httpReq('POST', "{$baseUrl}/reorder/receive.php", ['order_id' => $poAId], $staffToken);
    check('Staff can receive own shop PO (200)', $receiveOwn['code'] === 200 && (int)($receiveOwn['json']['data']['received_by_staff_id'] ?? 0) === $staffId, $receiveOwn['body']);

    // 9b. Staff Home endpoint: own bills only, no cost/profit/margin, shop isolation, owner call works
    $insProd->execute([$shopAId, 'Alpha Low Sugar', 'SKU-A-LOW', 'Staples', 45.00, 30.00, 2, 10]);
    $insProd->execute([$shopBId, 'Beta Low Spice', 'SKU-B-LOW', 'Spices', 60.00, 40.00, 1, 10]);
    // Owner A creates a sale that should NOT appear in Staff A's my_sales_today / my_recent_bills
    httpReq('POST', "{$baseUrl}/sales/create.php", [
        'source' => 'web',
        'items' => [['product_id' => $prodAId, 'quantity' => 1]],
    ], $ownerAToken);

    $staffHome = httpReq('GET', "{$baseUrl}/staff/home.php", null, $staffToken);
    $shData = $staffHome['json']['data'] ?? [];
    $shJsonText = (string)$staffHome['body'];
    $lowNames = array_column($shData['low_stock'] ?? [], 'name');
    check(
        'Staff home returns 200 with own bills only (1 bill, not owner bill)',
        $staffHome['code'] === 200 &&
        ($shData['staff_name'] ?? '') === 'Raju Cashier' &&
        ($shData['shop_name'] ?? '') === 'Shop Alpha' &&
        (int)($shData['my_sales_today']['bill_count'] ?? -1) === 1 &&
        count($shData['my_recent_bills'] ?? []) === 1,
        $shJsonText
    );
    check(
        'Staff home omits cost_price, profit, margin everywhere',
        strpos($shJsonText, 'cost_price') === false &&
        strpos($shJsonText, 'profit') === false &&
        strpos($shJsonText, 'margin') === false
    );
    check(
        'Staff home low_stock includes Shop A low item and excludes Shop B',
        in_array('Alpha Low Sugar', $lowNames, true) && !in_array('Beta Low Spice', $lowNames, true)
    );

    $ownerHome = httpReq('GET', "{$baseUrl}/staff/home.php", null, $ownerAToken);
    check('Owner can also call staff/home.php (200)', $ownerHome['code'] === 200 && ($ownerHome['json']['data']['role'] ?? '') === 'owner');

    // 9c. Staff restock request -> owner notifications list -> mark read -> dismiss
    $lowProdId = (int)($shData['low_stock'][0]['id'] ?? $prodAId);
    $reqRes = httpReq('POST', "{$baseUrl}/staff/request_restock.php", [
        'product_id' => $lowProdId,
        'note' => '<b>Urgently</b> needed for evening rush',
    ], $staffToken);
    $reqId = (int)($reqRes['json']['data']['request_id'] ?? 0);
    check(
        'Staff can send restock request (201, strips HTML tags)',
        $reqRes['code'] === 201 &&
        $reqId > 0 &&
        ($reqRes['json']['data']['note'] ?? '') === 'Urgently needed for evening rush' &&
        strpos((string)$reqRes['body'], 'cost_price') === false,
        $reqRes['body']
    );

    $reqDup = httpReq('POST', "{$baseUrl}/staff/request_restock.php", [
        'product_id' => $lowProdId,
        'note' => 'Again',
    ], $staffToken);
    check('12-hour limit blocks duplicate restock request (429)', $reqDup['code'] === 429 && ($reqDup['json']['error_code'] ?? '') === 'RESTOCK_RATE_LIMITED');

    $reqCross = httpReq('POST', "{$baseUrl}/staff/request_restock.php", [
        'product_id' => $prodBId,
    ], $staffToken);
    check('Staff cannot request restock for Shop B product (404)', $reqCross['code'] === 404);

    $ownerNotifs = httpReq('GET', "{$baseUrl}/notifications/list.php", null, $ownerAToken);
    $notifItems = $ownerNotifs['json']['data']['items'] ?? [];
    $expectedKey = "staff_request:{$reqId}";
    $foundNotif = null;
    foreach ($notifItems as $ni) {
        if (($ni['key'] ?? '') === $expectedKey) {
            $foundNotif = $ni;
            break;
        }
    }
    check(
        'Owner notifications list shows staff restock request with type=low_stock and note',
        $ownerNotifs['code'] === 200 &&
        $foundNotif !== null &&
        ($foundNotif['type'] ?? '') === 'low_stock' &&
        strpos((string)($foundNotif['title'] ?? ''), 'Raju Cashier') !== false &&
        strpos((string)($foundNotif['body'] ?? ''), 'Urgently needed for evening rush') !== false,
        $ownerNotifs['body']
    );

    $markReadRes = httpReq('POST', "{$baseUrl}/notifications/mark_read.php", ['key' => $expectedKey], $ownerAToken);
    check('Owner can mark staff restock notification read (200)', $markReadRes['code'] === 200);

    $dismissRes = httpReq('POST', "{$baseUrl}/notifications/dismiss.php", ['key' => $expectedKey], $ownerAToken);
    check('Owner can dismiss staff restock notification (200)', $dismissRes['code'] === 200);

    $ownerNotifsAfter = httpReq('GET', "{$baseUrl}/notifications/list.php", null, $ownerAToken);
    $keysAfter = array_column($ownerNotifsAfter['json']['data']['items'] ?? [], 'key');
    check('Dismissed staff restock notification no longer in owner list', !in_array($expectedKey, $keysAfter, true));

    // 10. Disabling staff kills their tokens immediately and blocks login
    $disableRes = httpReq('POST', "{$baseUrl}/staff/update.php", ['staff_id' => $staffId, 'status' => 'disabled'], $ownerAToken);
    check('Owner disables staff (200)', $disableRes['code'] === 200);

    $afterDisable = httpReq('GET', "{$baseUrl}/auth/me.php", null, $staffToken);
    check('Disabled staff token rejected immediately (401)', $afterDisable['code'] === 401);

    $disabledLogin = httpReq('POST', "{$baseUrl}/auth/staff_login.php", ['username' => 'raju.pos', 'pin' => '654321']);
    check('Disabled staff login blocked (403)', $disabledLogin['code'] === 403);

    // 10b. Delete staff: cross-shop blocked (404), owner delete succeeds (200), login/token fail, sales kept with Owner fallback
    $rootPdo->exec("DELETE FROM rate_limits");
    $rootPdo->exec("DELETE FROM login_attempts");
    $tempCreate = httpReq('POST', "{$baseUrl}/staff/create.php", ['name' => 'Temp Del', 'username' => 'temp.del', 'pin' => '112233'], $ownerAToken);
    $tempStaffId = (int)($tempCreate['json']['data']['staff']['id'] ?? 0);
    check('Create temp staff for delete token check (201)', $tempCreate['code'] === 201 && $tempStaffId > 0);
    $freshLogin = httpReq('POST', "{$baseUrl}/auth/staff_login.php", ['username' => 'temp.del', 'pin' => '112233']);
    $freshStaffToken = $freshLogin['json']['token'] ?? $freshLogin['json']['data']['token'] ?? '';
    check('Temp staff gets fresh token (200)', $freshLogin['code'] === 200 && $freshStaffToken !== '', "got HTTP {$freshLogin['code']}: {$freshLogin['body']}");

    $crossDelete = httpReq('POST', "{$baseUrl}/staff/delete.php", ['staff_id' => $tempStaffId], $ownerBToken);
    check('Owner B cannot delete Owner A staff (404)', $crossDelete['code'] === 404);

    $delTemp = httpReq('POST', "{$baseUrl}/staff/delete.php", ['staff_id' => $tempStaffId], $ownerAToken);
    check('Owner A deletes temp staff (200)', $delTemp['code'] === 200 && (int)($delTemp['json']['data']['deleted_staff_id'] ?? 0) === $tempStaffId);

    $afterDelMe = httpReq('GET', "{$baseUrl}/auth/me.php", null, $freshStaffToken);
    check('Deleted staff token fails immediately (401)', $afterDelMe['code'] === 401);

    $deletedLogin = httpReq('POST', "{$baseUrl}/auth/staff_login.php", ['username' => 'temp.del', 'pin' => '112233']);
    check('Deleted staff cannot log in (401)', $deletedLogin['code'] === 401);

    $delRaju = httpReq('POST', "{$baseUrl}/staff/delete.php", ['staff_id' => $staffId], $ownerAToken);
    check('Owner A deletes staff who created sale (200)', $delRaju['code'] === 200);

    $salesAfterDel = httpReq('GET', "{$baseUrl}/sales/list.php?page=1&limit=20", null, $ownerAToken);
    $billsAfterDel = $salesAfterDel['json']['data']['bills'] ?? [];
    check('Sales created by deleted staff still exist with Billed by Owner', $salesAfterDel['code'] === 200 && count($billsAfterDel) >= 1 && (($billsAfterDel[0]['billed_by'] ?? '') === 'Owner'));

    // 11. Structural default-deny guard: every endpoint file must be either on the staff allow list,
    // an explicit public/helper file, or call requireOwner() / block staff tokens.
    $staffAllowList = [
        'auth/staff_login.php',
        'auth/logout.php',
        'auth/me.php',
        'sales/create.php',
        'sales/preview_offers.php',
        'sales/list.php',
        'sales/summary.php',
        'inventory/get_products.php',
        'inventory/get_product_detail.php',
        'reorder/orders.php',
        'reorder/receive.php',
        'staff/home.php',
        'staff/request_restock.php',
    ];
    $publicAuthFiles = [
        'auth/login.php',
        'auth/signup.php',
        'auth/forgot_password.php',
        'auth/reset_password.php',
    ];
    $internalHelperFiles = [
        'import/ColumnMatcher.php',
        'import/SpreadsheetReader.php',
        'insights/slow_moving_helper.php',
        'inventory/auth_helper.php',
        'notifications/notifications_helper.php',
        'sales/bundle_discount_helper.php',
        'settings/settings_helper.php',
    ];

    $apiFolders = ['ai', 'auth', 'dashboard', 'import', 'insights', 'inventory', 'notifications', 'offers', 'reorder', 'sales', 'settings', 'staff'];
    $unprotectedEndpoints = [];
    foreach ($apiFolders as $folder) {
        $files = glob("{$backendDir}/{$folder}/*.php") ?: [];
        foreach ($files as $filePath) {
            $rel = str_replace('\\', '/', substr($filePath, strlen($backendDir) + 1));
            if (
                in_array($rel, $staffAllowList, true) ||
                in_array($rel, $publicAuthFiles, true) ||
                in_array($rel, $internalHelperFiles, true)
            ) {
                continue;
            }
            $src = file_get_contents($filePath) ?: '';
            $hasRequireOwner = strpos($src, 'requireOwner(') !== false;
            $delegatesToSettings = (bool)preg_match('/require\s+__DIR__\s*\.\s*["\']\/\.\.\/settings\/[a-z_]+\.php["\']/', $src);
            $blocksStaffRole = strpos($src, "FORBIDDEN_STAFF") !== false;
            if (!$hasRequireOwner && !$delegatesToSettings && !$blocksStaffRole) {
                $unprotectedEndpoints[] = $rel;
            }
        }
    }
    check(
        'Every endpoint file is either staff-allowed or calls requireOwner()',
        count($unprotectedEndpoints) === 0,
        'Unprotected: ' . implode(', ', $unprotectedEndpoints)
    );

    echo "\nSUMMARY: {$passed} passed, {$failed} failed.\n";
    exit($failed > 0 ? 1 : 0);
} catch (Throwable $e) {
    echo "TEST ERROR: " . $e->getMessage() . "\n";
    exit(1);
} finally {
    if (is_resource($serverProc)) {
        proc_terminate($serverProc);
        proc_close($serverProc);
    }
    if ($rootPdo instanceof PDO) {
        try {
            $rootPdo->exec("DROP DATABASE IF EXISTS `{$testDb}`");
        } catch (Throwable $ignore) {
        }
    }
}
