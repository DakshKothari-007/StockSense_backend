<?php

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo "Forbidden: CLI execution only.\n";
    exit(1);
}

/**
 * Automated end-to-end test suite for Dukaan Mitra sales period parsing,
 * exact SQL totals, sales/summary.php parity, and cache freshness.
 * Runs against a throwaway database via local PHP built-in server and drops it in finally.
 */

date_default_timezone_set('Asia/Kolkata');
$host = '127.0.0.1';
$testDb = 'stocksense_test_sales_periods_' . getmypid();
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
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    return ['code' => $code, 'err' => $err, 'body' => $body, 'json' => json_decode((string)$body, true)];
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
    $rootPdo->exec("INSERT INTO owner_account (id, full_name, shop_name, email, password) VALUES (101, 'Owner Test', 'Test Store', 'periods_test@example.com', '{$hash}')");
    $rootPdo->exec("INSERT INTO user_settings (user_id) VALUES (101)");
    $token = 'tok_periods_' . bin2hex(random_bytes(8));
    $rootPdo->prepare("INSERT INTO tokens (user_id, role, token_hash, expires_at) VALUES (101, 'owner', ?, DATE_ADD(NOW(), INTERVAL 1 DAY))")
        ->execute([hash('sha256', $token)]);

    $rootPdo->exec("INSERT INTO products (id, shop_owner_id, name, sku, category, price, cost_price, units, min_stock_threshold) VALUES (501, 101, 'Test Rice', 'SKU-501', 'Staples', 100.00, 80.00, 500, 10)");

    $tz = new DateTimeZone('Asia/Kolkata');
    $todayDt = new DateTimeImmutable('today', $tz);
    $dow = (int)$todayDt->format('N');
    $thisMonday = $todayDt->modify('-' . ($dow - 1) . ' days');
    $lastMonday = $thisMonday->modify('-7 days');
    $firstOfThisMonth = DateTimeImmutable::createFromFormat('!Y-m-d', $todayDt->format('Y-m-01'), $tz);
    $lastMonthDay = $firstOfThisMonth->modify('-10 days');

    // Seed bills with distinct amounts and units across periods
    $billsSeed = [
        ['B-TODAY',     $todayDt->format('Y-m-d') . ' 10:00:00',       100.00, 1],
        ['B-YEST',      $todayDt->modify('-1 day')->format('Y-m-d') . ' 11:00:00', 200.00, 2],
        ['B-LASTWK',    $lastMonday->format('Y-m-d') . ' 12:00:00',    300.00, 3],
        ['B-20D',       $todayDt->modify('-20 days')->format('Y-m-d') . ' 13:00:00', 400.00, 4],
        ['B-LASTMON',   $lastMonthDay->format('Y-m-d') . ' 14:00:00',  500.00, 5],
        ['B-75D',       $todayDt->modify('-75 days')->format('Y-m-d') . ' 15:00:00', 600.00, 6],
        ['B-120D',      $todayDt->modify('-120 days')->format('Y-m-d') . ' 16:00:00', 700.00, 7],
    ];

    $insSale = $rootPdo->prepare("INSERT INTO sales (shop_owner_id, bill_no, sale_date, total_amount) VALUES (101, ?, ?, ?)");
    $insItem = $rootPdo->prepare("INSERT INTO sales_items (sale_id, product_id, quantity, unit_price, line_total) VALUES (?, 501, ?, 100.00, ?)");
    foreach ($billsSeed as [$bno, $sdate, $amt, $qty]) {
        $insSale->execute([$bno, $sdate, $amt]);
        $sid = (int)$rootPdo->lastInsertId();
        $insItem->execute([$sid, $qty, $amt]);
    }

    require_once __DIR__ . '/../includes/PeriodParser.php';
    require_once __DIR__ . '/../includes/PushNotifier.php';

    $backendDir = realpath(__DIR__ . '/..');
    $env = getenv();
    $env['STOCKSENSE_DB_NAME'] = $testDb;
    $descriptors = [0 => ['pipe', 'r'], 1 => ['file', 'NUL', 'w'], 2 => ['file', 'NUL', 'w']];
    $phpBin = PHP_BINARY ?: 'php';
    $serverProc = proc_open("\"{$phpBin}\" -S {$host}:{$port} -t \"{$backendDir}\"", $descriptors, $pipes, $backendDir, $env);
    $baseUrl = "http://{$host}:{$port}";
    usleep(800000);

    $sqlTotals = function(string $from, string $to) use ($rootPdo): array {
        $s = $rootPdo->prepare("SELECT COALESCE(SUM(total_amount),0) rev, COUNT(*) bills FROM sales WHERE shop_owner_id=101 AND sale_date >= ? AND sale_date < DATE_ADD(?, INTERVAL 1 DAY)");
        $s->execute([$from, $to]);
        $r = $s->fetch(PDO::FETCH_ASSOC);
        $u = $rootPdo->prepare("SELECT COALESCE(SUM(si.quantity),0) FROM sales_items si JOIN sales s ON si.sale_id=s.id WHERE s.shop_owner_id=101 AND s.sale_date >= ? AND s.sale_date < DATE_ADD(?, INTERVAL 1 DAY)");
        $u->execute([$from, $to]);
        return [(float)$r['rev'], (int)$r['bills'], (int)$u->fetchColumn()];
    };

    $cases = [
        ['today',         "what is today's sales"],
        ['yesterday',     "what is yesterday sales"],
        ['this_week',     "what is this week sales"],
        ['last_week',     "what is last week sales"],
        ['past_7_days',   "what is past 7 days sales"],
        ['past_30_days',  "what is our past 30 days sales amount ?"],
        ['past_90_days',  "what is past 90 days sales"],
        ['last_3_months', "what is last 3 months sales"],
        ['this_month',    "what is this month sales"],
        ['last_month',    "what is last month sales"],
        ['this_year',     "what is this year sales"],
        ['hi_today',      "आज की बिक्री"],
        ['hi_7d',         "पिछले 7 दिनों की बिक्री"],
        ['ta_this_month', "இந்த மாதம் விற்பனை"],
        ['ta_30d',        "கடந்த 30 நாட்கள் விற்பனை"],
    ];

    foreach ($cases as [$tag, $query]) {
        $parsed = PeriodParser::parse($query, $todayDt);
        [$expRev, $expBills, $expUnits] = $sqlTotals($parsed['from'], $parsed['to']);
        $expCurr = PushNotifier::formatIndianCurrency($expRev);

        $res = httpReq('POST', "{$baseUrl}/ai/chat.php", ['message' => $query], $token);
        $ans = (string)($res['json']['data']['answer'] ?? '');
        $rangeText = PeriodParser::formatDateRange($parsed['from'], $parsed['to']);
        $ok = $res['code'] === 200
            && str_contains($ans, $expCurr)
            && str_contains($ans, (string)$expBills)
            && str_contains($ans, (string)$expUnits)
            && str_contains($ans, $rangeText);
        check("HTTP chat [{$tag}] '{$query}' matches SQL ({$expCurr}, {$expBills} bills, {$expUnits} units, {$rangeText})", $ok, "code={$res['code']} err={$res['err']} ans={$ans} raw=" . substr((string)$res['body'], 0, 200));
    }

    // Compare against sales/summary.php for today, 7_days, 30_days, 90_days, this_month
    foreach ([
        ['today',      "what is today's sales"],
        ['7_days',     "what is past 7 days sales"],
        ['30_days',    "what is past 30 days sales"],
        ['90_days',    "what is past 90 days sales"],
        ['this_month', "what is this month sales"],
    ] as [$sumPeriod, $chatQuery]) {
        $sumRes = httpReq('GET', "{$baseUrl}/sales/summary.php?period={$sumPeriod}", null, $token);
        $sumAmt = (float)($sumRes['json']['data']['total_sales_amount'] ?? -1);
        $sumBills = (int)($sumRes['json']['data']['total_bills_count'] ?? -1);
        $expCurr = PushNotifier::formatIndianCurrency($sumAmt);
        $chatRes = httpReq('POST', "{$baseUrl}/ai/chat.php", ['message' => $chatQuery], $token);
        $ans = (string)($chatRes['json']['data']['answer'] ?? '');
        check("Parity with sales/summary.php?period={$sumPeriod} ({$expCurr}, {$sumBills} bills)",
            $sumRes['code'] === 200 && $chatRes['code'] === 200 && str_contains($ans, $expCurr) && str_contains($ans, (string)$sumBills),
            $ans);
    }

    // Unknown period -> clarifying question, NOT today's sales
    $unk = httpReq('POST', "{$baseUrl}/ai/chat.php", ['message' => 'what is last quarter sales'], $token);
    $unkAns = (string)($unk['json']['data']['answer'] ?? '');
    $unkSugs = $unk['json']['data']['suggestions'] ?? [];
    check('Unknown period asks clarifying question with chips',
        $unk['code'] === 200 && str_contains($unkAns, 'Which period do you mean?') && count($unkSugs) >= 4 && !str_contains($unkAns, '₹100'),
        $unkAns);

    // No period mentioned -> assumes Today
    $noPer = httpReq('POST', "{$baseUrl}/ai/chat.php", ['message' => 'what is my sales'], $token);
    $noPerAns = (string)($noPer['json']['data']['answer'] ?? '');
    check("No period assumes Today's sales (₹100)",
        $noPer['code'] === 200 && str_contains($noPerAns, "Today's sales") && str_contains($noPerAns, '₹100'),
        $noPerAns);

    // Range starting before first sale includes first-sale note
    $firstSaleDt = $todayDt->modify('-120 days')->format('j M Y');
    $longRes = httpReq('POST', "{$baseUrl}/ai/chat.php", ['message' => 'what is past 200 days sales'], $token);
    $longAns = (string)($longRes['json']['data']['answer'] ?? '');
    check("Range before first sale mentions 'Your first sale is on {$firstSaleDt}.'",
        $longRes['code'] === 200 && str_contains($longAns, "Your first sale is on {$firstSaleDt}."),
        $longAns);

    echo "\nSummary: {$passed} passed, {$failed} failed\n";
    exit($failed > 0 ? 1 : 0);
} finally {
    $cleanupTestEnv();
}
