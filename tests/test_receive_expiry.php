<?php

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo "Forbidden: CLI execution only.\n";
    exit(1);
}

/**
 * Automated test suite for expiry date handling on receiving stock
 * (reorder/receive.php, import/execute.php ADD mode, inventory/update_product.php,
 *  inventory/write_off_expired.php, and 0-unit expiry_status = "none").
 * Uses a throwaway database (dropped in finally), PHP_BINARY, and php -S output to NUL.
 */

date_default_timezone_set('Asia/Kolkata');
$testDb = 'stocksense_test_rcvex_' . getmypid();
$dbHost = '127.0.0.1';
$dbUser = 'root';
$dbPass = '';
$port = 18929;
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

function httpMultipart(string $url, array $fields, string $filePath, string $token): array {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ["Authorization: Bearer {$token}", "Accept: application/json"]);
    $fields['file'] = new CURLFile($filePath, 'text/csv', basename($filePath));
    curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['code' => $code, 'body' => (string)$body, 'json' => json_decode((string)$body, true)];
}

$rootPdo = null;
require_once __DIR__ . '/test_db_helper.php';
$proc = null;
$tmpCsv = null;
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
    $pastMfg = $today->modify('-60 days')->format('Y-m-d');
    $pastExp = $today->modify('-5 days')->format('Y-m-d');
    $futMfg = $today->modify('-2 days')->format('Y-m-d');
    $futExp = $today->modify('+45 days')->format('Y-m-d');
    $newMfg = $today->format('Y-m-d');
    $newExp = $today->modify('+90 days')->format('Y-m-d');

    $hash = password_hash('TestPass123!', PASSWORD_BCRYPT);
    $rootPdo->exec("INSERT INTO owner_account (id, full_name, email, password, shop_name) VALUES (101, 'Owner A', 'a_rcvex@test.com', '{$hash}', 'Shop A')");
    $rootPdo->exec("INSERT INTO user_settings (user_id, import_mode) VALUES (101, 'ADD')");
    $token = 'tok_rcvex_' . bin2hex(random_bytes(8));
    $rootPdo->prepare("INSERT INTO tokens (user_id, role, token_hash, expires_at) VALUES (101, 'owner', ?, DATE_ADD(NOW(), INTERVAL 1 DAY))")->execute([hash('sha256', $token)]);

    // Products for PO receive (1..4)
    $insProd = $rootPdo->prepare("INSERT INTO products (id, shop_owner_id, name, sku, price, cost_price, units, mfg_date, expiry_date, status) VALUES (?, 101, ?, ?, 50, 30, ?, ?, ?, 'In stock')");
    $insProd->execute([1, 'PO Given Dates', 'PO-1', 0, $pastMfg, $pastExp]);       // Case 1: dates given -> set them
    $insProd->execute([2, 'PO Zero Clear', 'PO-2', 0, $pastMfg, $pastExp]);        // Case 2: 0 units, no dates -> clear
    $insProd->execute([3, 'PO Past Warn', 'PO-3', 5, $pastMfg, $pastExp]);         // Case 3: >0 units, past exp, no dates -> keep + warning
    $insProd->execute([4, 'PO Future Keep', 'PO-4', 5, $futMfg, $futExp]);         // Case 4: >0 units, future exp, no dates -> keep

    // Products for Import ADD mode (11..14)
    $insProd->execute([11, 'Imp Given Dates', 'IMP-1', 0, $pastMfg, $pastExp]);
    $insProd->execute([12, 'Imp Zero Clear', 'IMP-2', 0, $pastMfg, $pastExp]);
    $insProd->execute([13, 'Imp Past Warn', 'IMP-3', 4, $pastMfg, $pastExp]);
    $insProd->execute([14, 'Imp Future Keep', 'IMP-4', 4, $futMfg, $futExp]);

    // Products for update_product units change (21..22) and write_off_expired (23)
    $insProd->execute([21, 'Upd Zero Clear', 'UPD-1', 0, $pastMfg, $pastExp]);
    $insProd->execute([22, 'Upd Past Warn', 'UPD-2', 6, $pastMfg, $pastExp]);
    $insProd->execute([23, 'WriteOff Clear', 'WO-1', 8, $pastMfg, $pastExp]);

    // PO #1 containing products 1,2,3,4
    $rootPdo->exec("INSERT INTO purchase_orders (id, shop_owner_id, order_no, status, total_items, total_units) VALUES (1, 101, 'PO-TEST-1', 'placed', 4, 40)");
    $rootPdo->exec("INSERT INTO purchase_order_items (purchase_order_id, product_id, quantity, cost_price, line_estimated_cost) VALUES
        (1, 1, 10, 30, 300),
        (1, 2, 10, 30, 300),
        (1, 3, 10, 30, 300),
        (1, 4, 10, 30, 300)");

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

    // 0. 0-unit product with expired date has expiry_status 'none' in get_products & get_product_detail
    $gp = httpReq('GET', "{$baseUrl}/inventory/get_products.php?search=PO-2", null, $token);
    $gpItem = $gp['json']['data']['products'][0] ?? [];
    check('0-unit product has expiry_status=none in get_products', ($gpItem['expiry_status'] ?? '') === 'none', json_encode($gpItem));

    $gpd = httpReq('GET', "{$baseUrl}/inventory/get_product_detail.php?id=2", null, $token);
    $gpdProd = $gpd['json']['data']['product'] ?? [];
    check('0-unit product has expiry_status=none in get_product_detail', ($gpdProd['expiry_status'] ?? '') === 'none', json_encode($gpdProd));

    // 1. reorder/receive.php
    $rcvRes = httpReq('POST', "{$baseUrl}/reorder/receive.php", [
        'order_id' => 1,
        'items' => [
            ['product_id' => 1, 'mfg_date' => $newMfg, 'expiry_date' => $newExp],
            ['product_id' => 2, 'mfg_date' => null, 'expiry_date' => null],
            // 3 & 4 omitted
        ]
    ], $token);
    check('PO receive returns 200', $rcvRes['code'] === 200, $rcvRes['body']);
    $rcvWarns = $rcvRes['json']['data']['warnings'] ?? [];
    check('PO receive returns 1 warning for product 3 only',
        count($rcvWarns) === 1
        && (int)($rcvWarns[0]['product_id'] ?? 0) === 3
        && ($rcvWarns[0]['message'] ?? '') === 'Old stock is expired. Remove it first, or enter the new expiry date.',
        json_encode($rcvWarns)
    );

    $p1 = $rootPdo->query("SELECT mfg_date, expiry_date FROM products WHERE id=1")->fetch(PDO::FETCH_ASSOC);
    $p2 = $rootPdo->query("SELECT mfg_date, expiry_date FROM products WHERE id=2")->fetch(PDO::FETCH_ASSOC);
    $p3 = $rootPdo->query("SELECT mfg_date, expiry_date FROM products WHERE id=3")->fetch(PDO::FETCH_ASSOC);
    $p4 = $rootPdo->query("SELECT mfg_date, expiry_date FROM products WHERE id=4")->fetch(PDO::FETCH_ASSOC);
    check('PO receive Case 1: dates given -> set', $p1['mfg_date'] === $newMfg && $p1['expiry_date'] === $newExp, json_encode($p1));
    check('PO receive Case 2: prev units=0, no dates -> cleared', $p2['mfg_date'] === null && $p2['expiry_date'] === null, json_encode($p2));
    check('PO receive Case 3: prev units>0, past exp -> kept', $p3['mfg_date'] === $pastMfg && $p3['expiry_date'] === $pastExp, json_encode($p3));
    check('PO receive Case 4: prev units>0, future exp -> kept', $p4['mfg_date'] === $futMfg && $p4['expiry_date'] === $futExp, json_encode($p4));

    // 2. import/execute.php ADD mode
    $tmpCsv = tempnam(sys_get_temp_dir(), 'rcvex_') . '.csv';
    $csvContent = "Name,SKU,Units,Price,Cost Price,Manufacturing Date,Expiry Date\n"
        . "Imp Given Dates,IMP-1,10,50,30,{$newMfg},{$newExp}\n"
        . "Imp Zero Clear,IMP-2,10,50,30,,\n"
        . "Imp Past Warn,IMP-3,10,50,30,,\n"
        . "Imp Future Keep,IMP-4,10,50,30,,\n";
    file_put_contents($tmpCsv, $csvContent);
    $upRes = httpMultipart("{$baseUrl}/import/upload.php", [], $tmpCsv, $token);
    $fileToken = $upRes['json']['data']['file_token'] ?? '';
    $impRes = httpReq('POST', "{$baseUrl}/import/execute.php", ['file_token' => $fileToken], $token);
    check('Import ADD mode returns 200', $impRes['code'] === 200, $impRes['body']);
    $impWarns = $impRes['json']['data']['warnings'] ?? [];
    check('Import ADD returns 1 warning for product 13 only',
        count($impWarns) === 1
        && (int)($impWarns[0]['product_id'] ?? 0) === 13
        && ($impWarns[0]['message'] ?? '') === 'Old stock is expired. Remove it first, or enter the new expiry date.',
        json_encode($impWarns)
    );
    $p11 = $rootPdo->query("SELECT mfg_date, expiry_date FROM products WHERE id=11")->fetch(PDO::FETCH_ASSOC);
    $p12 = $rootPdo->query("SELECT mfg_date, expiry_date FROM products WHERE id=12")->fetch(PDO::FETCH_ASSOC);
    $p13 = $rootPdo->query("SELECT mfg_date, expiry_date FROM products WHERE id=13")->fetch(PDO::FETCH_ASSOC);
    $p14 = $rootPdo->query("SELECT mfg_date, expiry_date FROM products WHERE id=14")->fetch(PDO::FETCH_ASSOC);
    check('Import ADD Case 1: dates given -> set', $p11['mfg_date'] === $newMfg && $p11['expiry_date'] === $newExp, json_encode($p11));
    check('Import ADD Case 2: prev units=0, no dates -> cleared', $p12['mfg_date'] === null && $p12['expiry_date'] === null, json_encode($p12));
    check('Import ADD Case 3: prev units>0, past exp -> kept', $p13['mfg_date'] === $pastMfg && $p13['expiry_date'] === $pastExp, json_encode($p13));
    check('Import ADD Case 4: prev units>0, future exp -> kept', $p14['mfg_date'] === $futMfg && $p14['expiry_date'] === $futExp, json_encode($p14));

    // 3. update_product units change
    $u21 = httpReq('POST', "{$baseUrl}/inventory/update_product.php", ['id' => 21, 'units' => 10], $token);
    $p21 = $rootPdo->query("SELECT mfg_date, expiry_date FROM products WHERE id=21")->fetch(PDO::FETCH_ASSOC);
    check('update_product units 0->10, no dates -> cleared', $u21['code'] === 200 && $p21['mfg_date'] === null && $p21['expiry_date'] === null, json_encode($p21));

    $u22 = httpReq('POST', "{$baseUrl}/inventory/update_product.php", ['id' => 22, 'units' => 16], $token);
    $p22 = $rootPdo->query("SELECT mfg_date, expiry_date FROM products WHERE id=22")->fetch(PDO::FETCH_ASSOC);
    $u22Warns = $u22['json']['data']['warnings'] ?? [];
    check('update_product units 6->16, past exp, no dates -> kept + warning',
        $u22['code'] === 200
        && $p22['mfg_date'] === $pastMfg
        && $p22['expiry_date'] === $pastExp
        && count($u22Warns) === 1
        && (int)($u22Warns[0]['product_id'] ?? 0) === 22,
        $u22['body']
    );

    // 4. write_off_expired clears both mfg_date and expiry_date
    $wo23 = httpReq('POST', "{$baseUrl}/inventory/write_off_expired.php", ['product_id' => 23], $token);
    $p23 = $rootPdo->query("SELECT units, mfg_date, expiry_date FROM products WHERE id=23")->fetch(PDO::FETCH_ASSOC);
    check('write_off_expired clears mfg_date and expiry_date',
        $wo23['code'] === 200
        && (int)$p23['units'] === 0
        && $p23['mfg_date'] === null
        && $p23['expiry_date'] === null,
        json_encode($p23)
    );
} finally {
    if ($tmpCsv && file_exists($tmpCsv)) {
        @unlink($tmpCsv);
    }
    $cleanupTestEnv();
}

echo "\nSUMMARY: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
