<?php

/**
 * LOCAL USE ONLY — NEVER UPLOAD TO THE LIVE SERVER.
 *
 * Lists or drops leftover throwaway databases matching `stocksense_test_*`.
 * Usage:
 *   php cli/drop_test_databases.php          # List only (dry run)
 *   php cli/drop_test_databases.php --yes    # Drop all stocksense_test_* DBs
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo "Forbidden: CLI execution only.\n";
    exit(1);
}

$yes = in_array('--yes', $argv ?? [], true);

$host = getenv('DB_HOST') ?: '127.0.0.1';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS');
if ($pass === false) {
    $pass = '';
}

$isSafeTestDb = static function (string $name): bool {
    return $name !== 'stocksense' && (bool)preg_match('/^stocksense_test_[a-z0-9_]+$/i', $name);
};

$pdo = new PDO("mysql:host={$host};charset=utf8mb4", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

$rows = $pdo->query("SHOW DATABASES LIKE 'stocksense_test_%'")->fetchAll(PDO::FETCH_COLUMN);
$dbs = array_values(array_filter($rows, $isSafeTestDb));

if (empty($dbs)) {
    echo "No stocksense_test_* databases found.\n";
    exit(0);
}

echo "Found " . count($dbs) . " stocksense_test_* database(s):\n";
foreach ($dbs as $db) {
    echo "  - {$db}\n";
}

if (!$yes) {
    echo "\nDry run only. Pass --yes to drop these databases.\n";
    exit(0);
}

$dropped = 0;
foreach ($dbs as $db) {
    if (!$isSafeTestDb($db)) {
        fwrite(STDERR, "Skipping unsafe DB name: {$db}\n");
        continue;
    }
    $pdo->exec("DROP DATABASE IF EXISTS `{$db}`");
    echo "Dropped {$db}\n";
    $dropped++;
}

echo "Done. Dropped {$dropped} database(s).\n";
