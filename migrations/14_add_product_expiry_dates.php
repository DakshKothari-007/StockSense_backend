<?php

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo "Forbidden: CLI execution only.\n";
    exit(1);
}

/**
 * Migration 14: Add mfg_date and expiry_date to products table (idempotent & self-healing).
 */

require_once __DIR__ . "/../config/db.php";

echo "Running Migration 14: Add product manufacturing and expiry dates...\n";

function runMigration14(PDO $pdo, bool $quiet = false): void {
    $dbName = (string)$pdo->query("SELECT DATABASE()")->fetchColumn();

    $colStmt = $pdo->prepare("
        SELECT COLUMN_NAME
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'products' AND COLUMN_NAME = ?
        LIMIT 1
    ");

    $colStmt->execute([$dbName, 'mfg_date']);
    if (!$colStmt->fetch()) {
        $pdo->exec("ALTER TABLE `products` ADD COLUMN `mfg_date` DATE NULL DEFAULT NULL AFTER `min_stock_threshold`");
        if (!$quiet) echo " - Added column 'mfg_date' to 'products'.\n";
    } else {
        if (!$quiet) echo " - Column 'mfg_date' already exists in 'products'.\n";
    }

    $colStmt->execute([$dbName, 'expiry_date']);
    if (!$colStmt->fetch()) {
        $pdo->exec("ALTER TABLE `products` ADD COLUMN `expiry_date` DATE NULL DEFAULT NULL AFTER `mfg_date`");
        if (!$quiet) echo " - Added column 'expiry_date' to 'products'.\n";
    } else {
        if (!$quiet) echo " - Column 'expiry_date' already exists in 'products'.\n";
    }

    $idxStmt = $pdo->prepare("
        SELECT INDEX_NAME
        FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'products' AND INDEX_NAME = 'idx_products_owner_expiry'
        LIMIT 1
    ");
    $idxStmt->execute([$dbName,]);
    if (!$idxStmt->fetch()) {
        $pdo->exec("ALTER TABLE `products` ADD KEY `idx_products_owner_expiry` (`shop_owner_id`, `expiry_date`)");
        if (!$quiet) echo " - Added index 'idx_products_owner_expiry' on 'products' (shop_owner_id, expiry_date).\n";
    } else {
        if (!$quiet) echo " - Index 'idx_products_owner_expiry' already exists on 'products'.\n";
    }
}

try {
    runMigration14($pdo, false);
    echo "Migration 14 completed successfully.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Migration 14 failed: " . $e->getMessage() . "\n");
    exit(1);
}
