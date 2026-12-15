<?php

/**
 * Shared throwaway-database and php -S cleanup helper for backend test suites.
 * Ensures every test DB matches `stocksense_test_*`, never `stocksense`, and is
 * dropped on normal completion, exception, fatal error, or early exit.
 */

function testDbAssertValidName(string $dbName): void {
    if ($dbName === 'stocksense' || !preg_match('/^stocksense_test_[a-z0-9_]+$/i', $dbName)) {
        throw new InvalidArgumentException("Refusing to drop non-test database: '{$dbName}'");
    }
}

function testDbDropSafe(?PDO $pdo, string $dbName): void {
    testDbAssertValidName($dbName);
    if ($pdo === null) {
        return;
    }
    $pdo->exec("DROP DATABASE IF EXISTS `{$dbName}`");
}

function testDbRegisterCleanup(
    string $dbName,
    string $host,
    string $dbUser,
    string $dbPass,
    &$serverProcRef = null,
    array &$tempFilesRef = [],
    ?PDO &$rootPdoRef = null
): callable {
    testDbAssertValidName($dbName);
    $cleaned = false;

    $cleanup = static function () use (
        &$cleaned,
        $dbName,
        $host,
        $dbUser,
        $dbPass,
        &$serverProcRef,
        &$tempFilesRef,
        &$rootPdoRef
    ): void {
        if ($cleaned) {
            return;
        }
        $cleaned = true;

        if ($serverProcRef !== null && is_resource($serverProcRef)) {
            $status = @proc_get_status($serverProcRef);
            @proc_terminate($serverProcRef);
            if (PHP_OS_FAMILY === 'Windows' && !empty($status['pid'])) {
                @exec('taskkill /F /T /PID ' . (int)$status['pid'] . ' > NUL 2>&1');
            }
            @proc_close($serverProcRef);
            $serverProcRef = null;
        }

        foreach ($tempFilesRef as $tf) {
            if (is_string($tf) && $tf !== '' && file_exists($tf)) {
                @unlink($tf);
            }
        }
        $tempFilesRef = [];

        try {
            $pdo = $rootPdoRef;
            if ($pdo === null) {
                $pdo = new PDO("mysql:host={$host};charset=utf8mb4", $dbUser, $dbPass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                ]);
            }
            testDbDropSafe($pdo, $dbName);
        } catch (Throwable $e) {
            fwrite(STDERR, "[WARN] Failed to drop throwaway DB {$dbName}: " . $e->getMessage() . "\n");
        }
    };

    register_shutdown_function($cleanup);
    return $cleanup;
}
