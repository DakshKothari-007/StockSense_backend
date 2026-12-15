<?php

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo "Forbidden: CLI execution only.\n";
    exit(1);
}

/**
 * Automated test suite for cron/daily_expiry_alerts.php.
 * Runs against a throwaway database via test_db_helper.php and drops it in finally/shutdown.
 */

date_default_timezone_set('Asia/Kolkata');
$host = '127.0.0.1';
$testDb = 'stocksense_test_daily_expiry_' . getmypid();
$dbUser = 'root';
$dbPass = '';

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
    foreach ($rootPdo->query("SHOW TABLES FROM stocksense")->fetchAll(PDO::FETCH_COLUMN) as $t) {
        $rootPdo->exec("CREATE TABLE `{$testDb}`.`{$t}` LIKE `stocksense`.`{$t}`");
    }
    $rootPdo->exec("USE `{$testDb}`");

    $hash = password_hash('TestPass123!', PASSWORD_BCRYPT);
    // Shop 101: has urgent product + device token
    // Shop 102: has nothing expiring
    // Shop 103: has ONLY watch (15 days) + device token
    $rootPdo->exec("INSERT INTO owner_account (id, full_name, shop_name, email, password) VALUES
        (101, 'Owner Urgent', 'Urgent Shop', 'urgent_cron@example.com', '{$hash}'),
        (102, 'Owner Empty', 'Empty Shop', 'empty_cron@example.com', '{$hash}'),
        (103, 'Owner Watch', 'Watch Shop', 'watch_cron@example.com', '{$hash}')
    ");
    $rootPdo->exec("INSERT INTO user_settings (user_id) VALUES (101), (102), (103)");

    // Staff on Shop 101 (must not affect owner device_tokens or receive pushes)
    $rootPdo->prepare("INSERT INTO staff_accounts (id, shop_owner_id, name, username, pin_hash, status) VALUES (201, 101, 'Staff One', 'staff_exp_cron', ?, 'active')")
        ->execute([password_hash('123456', PASSWORD_BCRYPT)]);

    $rootPdo->exec("INSERT INTO device_tokens (shop_id, fcm_token) VALUES
        (101, 'dummy_fcm_urgent_101'),
        (103, 'dummy_fcm_watch_103')
    ");

    $urgentDate = date('Y-m-d', strtotime('+3 days'));
    $watchDate = date('Y-m-d', strtotime('+15 days'));
    $rootPdo->prepare("INSERT INTO products (shop_owner_id, name, sku, category, price, cost_price, units, min_stock_threshold, expiry_date) VALUES
        (101, 'Urgent Milk', 'SKU-U1', 'Dairy', 50, 40, 10, 5, ?),
        (103, 'Watch Jam', 'SKU-W1', 'Food', 90, 70, 8, 5, ?)
    ")->execute([$urgentDate, $watchDate]);

    $cronScript = realpath(__DIR__ . '/../cron/daily_expiry_alerts.php');
    $phpBin = PHP_BINARY ?: 'php';

    $runCron = static function (string $args = '') use ($phpBin, $cronScript, $testDb): string {
        $prev = getenv('STOCKSENSE_DB_NAME');
        putenv("STOCKSENSE_DB_NAME={$testDb}");
        $out = [];
        exec("\"{$phpBin}\" \"{$cronScript}\" {$args} 2>&1", $out);
        if ($prev !== false) {
            putenv("STOCKSENSE_DB_NAME={$prev}");
        } else {
            putenv('STOCKSENSE_DB_NAME');
        }
        return implode("\n", $out);
    };

    $todayStr = date('Y-m-d');

    // Run 1: Shop 101 logs urgent push, Shop 102 skipped, Shop 103 watch=1 & no push
    $out1 = $runCron('--test=1');
    $logs101 = (int)$rootPdo->query("SELECT COUNT(*) FROM push_log WHERE shop_id = 101 AND dedupe_key = 'expiry:urgent:{$todayStr}'")->fetchColumn();
    $logs102 = (int)$rootPdo->query("SELECT COUNT(*) FROM push_log WHERE shop_id = 102")->fetchColumn();
    $logs103 = (int)$rootPdo->query("SELECT COUNT(*) FROM push_log WHERE shop_id = 103")->fetchColumn();

    check('Run 1 logs exactly 1 urgent push for Shop 101', $logs101 === 1, "got {$logs101}\n{$out1}");
    check('Shop 102 (nothing expiring) has 0 push_log rows and skipped output', $logs102 === 0 && str_contains($out1, "Shop #102 ('Empty Shop'): expired=0, urgent=0, watch=0 | push: skipped"), $out1);
    check('Shop 103 (watch only) has watch=1 and 0 push_log rows', $logs103 === 0 && str_contains($out1, "Shop #103 ('Watch Shop'): expired=0, urgent=1, watch=0") === false && str_contains($out1, "Shop #103 ('Watch Shop'): expired=0, urgent=0, watch=1 | push: skipped"), $out1);

    // Run 2: deduped (skipped), still 1 row
    $out2 = $runCron('--test=1 --owner_id=101');
    $logs101After = (int)$rootPdo->query("SELECT COUNT(*) FROM push_log WHERE shop_id = 101 AND dedupe_key = 'expiry:urgent:{$todayStr}'")->fetchColumn();
    check('Run 2 is deduplicated (skipped) and keeps 1 push_log row', $logs101After === 1 && str_contains($out2, 'urgent=skipped(deduplicated)'), $out2);

    // Run 3 with --force=1: clears today's dedupe row and re-sends
    $out3 = $runCron('--test=1 --owner_id=101 --force=1');
    $logs101Force = (int)$rootPdo->query("SELECT COUNT(*) FROM push_log WHERE shop_id = 101 AND dedupe_key = 'expiry:urgent:{$todayStr}'")->fetchColumn();
    check('Run 3 with --force=1 clears dedupe and logs fresh push', $logs101Force === 1 && !str_contains($out3, 'deduplicated'), $out3);

    echo "\nSummary: {$passed} passed, {$failed} failed\n";
    exit($failed > 0 ? 1 : 0);
} finally {
    $cleanupTestEnv();
}
