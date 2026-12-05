<?php

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo "Forbidden: CLI execution only.\n";
    exit(1);
}

require_once __DIR__ . '/../config/db.php';

$baseUrl = 'http://localhost/StockSense_backend';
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

function httpPost(string $url, array $payload, string $token): array {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        "Authorization: Bearer {$token}",
    ]);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['code' => $code, 'body' => $body, 'json' => json_decode((string)$body, true)];
}

$uniq = time() . '_' . random_int(100, 999);
$shopAId = 0;
$shopBId = 0;

try {
    // Create two isolated test shops, tokens, and products
    $createOwner = $pdo->prepare("INSERT INTO owner_account (full_name, shop_name, email, password) VALUES (?, ?, ?, ?)");
    $pwdHash = password_hash('TestPass123!', PASSWORD_DEFAULT);

    $createOwner->execute(['Shop A Owner', "Shop A {$uniq}", "billtest_a_{$uniq}@example.com", $pwdHash]);
    $shopAId = (int)$pdo->lastInsertId();
    $createOwner->execute(['Shop B Owner', "Shop B {$uniq}", "billtest_b_{$uniq}@example.com", $pwdHash]);
    $shopBId = (int)$pdo->lastInsertId();

    $tokenA = bin2hex(random_bytes(24));
    $tokenB = bin2hex(random_bytes(24));
    $insTok = $pdo->prepare("INSERT INTO tokens (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 DAY))");
    $insTok->execute([$shopAId, hash('sha256', $tokenA)]);
    $insTok->execute([$shopBId, hash('sha256', $tokenB)]);

    $insProd = $pdo->prepare("INSERT INTO products (shop_owner_id, name, sku, category, price, cost_price, units, min_stock_threshold) VALUES (?, ?, ?, 'General', 50.00, 30.00, 20, 2)");
    $insProd->execute([$shopAId, 'Test Item A', "SKU-A-{$uniq}"]);
    $prodAId = (int)$pdo->lastInsertId();
    $insProd->execute([$shopBId, 'Test Item B', "SKU-B-{$uniq}"]);
    $prodBId = (int)$pdo->lastInsertId();

    // Seed one legacy APP- bill on Shop A to verify old formats stay untouched
    $pdo->prepare("INSERT INTO sales (shop_owner_id, bill_no, source, sale_date, total_amount) VALUES (?, ?, 'app', NOW(), 50.00)")
        ->execute([$shopAId, "APP-LEGACY-{$uniq}"]);

    // (a) First bill is INV-000001, second is INV-000002
    $r1 = httpPost("{$baseUrl}/sales/create.php", ['items' => [['product_id' => $prodAId, 'quantity' => 1]]], $tokenA);
    $r2 = httpPost("{$baseUrl}/sales/create.php", ['source' => 'web', 'items' => [['product_id' => $prodAId, 'quantity' => 1]]], $tokenA);
    $b1 = $r1['json']['data']['bill_no'] ?? '';
    $b2 = $r2['json']['data']['bill_no'] ?? '';
    check('a1. First bill is INV-000001', $r1['code'] === 201 && $b1 === 'INV-000001', "Got: {$b1}");
    check('a2. Second bill is INV-000002', $r2['code'] === 201 && $b2 === 'INV-000002', "Got: {$b2}");

    // (b) Two shops count separately
    $rb1 = httpPost("{$baseUrl}/sales/create.php", ['items' => [['product_id' => $prodBId, 'quantity' => 1]]], $tokenB);
    $bb1 = $rb1['json']['data']['bill_no'] ?? '';
    check('b. Shop B starts independently at INV-000001', $rb1['code'] === 201 && $bb1 === 'INV-000001', "Got: {$bb1}");

    // (c) Concurrent sales on Shop A never share a number
    $mh = curl_multi_init();
    $handles = [];
    for ($i = 0; $i < 2; $i++) {
        $ch = curl_init("{$baseUrl}/sales/create.php");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['items' => [['product_id' => $prodAId, 'quantity' => 1]]]));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', "Authorization: Bearer {$tokenA}"]);
        curl_multi_add_handle($mh, $ch);
        $handles[] = $ch;
    }
    do {
        $status = curl_multi_exec($mh, $active);
        if ($active) curl_multi_select($mh);
    } while ($active && $status === CURLM_OK);

    $concBills = [];
    $concCodes = [];
    foreach ($handles as $ch) {
        $concCodes[] = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $j = json_decode((string)curl_multi_getcontent($ch), true);
        $concBills[] = $j['data']['bill_no'] ?? '';
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);
    }
    curl_multi_close($mh);
    sort($concBills);
    check(
        'c. Concurrent sales get distinct consecutive numbers INV-000003 & INV-000004',
        $concCodes === [201, 201] && $concBills === ['INV-000003', 'INV-000004'],
        'Got: ' . implode(', ', $concBills)
    );

    // (d) Failed sale (insufficient stock) does not burn a number
    $rFail = httpPost("{$baseUrl}/sales/create.php", ['items' => [['product_id' => $prodAId, 'quantity' => 999]]], $tokenA);
    $rAfterFail = httpPost("{$baseUrl}/sales/create.php", ['items' => [['product_id' => $prodAId, 'quantity' => 1]]], $tokenA);
    $bAfterFail = $rAfterFail['json']['data']['bill_no'] ?? '';
    check(
        'd. Failed sale rolls back and does not burn a number (next is INV-000005)',
        $rFail['code'] === 400 && $rAfterFail['code'] === 201 && $bAfterFail === 'INV-000005',
        "Fail code={$rFail['code']}, Next={$bAfterFail}"
    );

    // (e) Old format untouched
    $legacyExists = (int)$pdo->query("SELECT COUNT(*) FROM sales WHERE shop_owner_id = {$shopAId} AND bill_no = 'APP-LEGACY-{$uniq}'")->fetchColumn();
    check('e. Legacy bill_no untouched', $legacyExists === 1);

    // (f) Imported bill_no kept and does not advance bill_counters
    $impBill = "IMP-{$uniq}";
    $rImp = httpPost("{$baseUrl}/sales/import.php", [
        'rows' => [['bill_no' => $impBill, 'sku' => "SKU-A-{$uniq}", 'quantity' => 1, 'sale_date' => date('Y-m-d H:i:s')]]
    ], $tokenA);
    $impStored = (int)$pdo->query("SELECT COUNT(*) FROM sales WHERE shop_owner_id = {$shopAId} AND bill_no = '{$impBill}' AND source = 'import'")->fetchColumn();
    $counterVal = (int)$pdo->query("SELECT last_number FROM bill_counters WHERE shop_owner_id = {$shopAId}")->fetchColumn();
    check(
        'f. Imported bill_no kept and counter unchanged (still 5)',
        $rImp['code'] === 201 && $impStored === 1 && $counterVal === 5,
        "code={$rImp['code']}, stored={$impStored}, counter={$counterVal}"
    );

    // (g) Length at most 16 characters
    check('g. All generated bill numbers <= 16 chars', strlen($b1) <= 16 && strlen($bAfterFail) <= 16, "len=" . strlen($b1));
} finally {
    foreach ([$shopAId, $shopBId] as $sid) {
        if ($sid > 0) {
            $pdo->prepare("DELETE si FROM sales_items si JOIN sales s ON si.sale_id = s.id WHERE s.shop_owner_id = ?")->execute([$sid]);
            $pdo->prepare("DELETE FROM sales WHERE shop_owner_id = ?")->execute([$sid]);
            $pdo->prepare("DELETE FROM bill_counters WHERE shop_owner_id = ?")->execute([$sid]);
            $pdo->prepare("DELETE FROM products WHERE shop_owner_id = ?")->execute([$sid]);
            $pdo->prepare("DELETE FROM tokens WHERE user_id = ?")->execute([$sid]);
            $pdo->prepare("DELETE FROM owner_account WHERE id = ?")->execute([$sid]);
        }
    }
}

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
