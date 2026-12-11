<?php

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo "Forbidden: CLI execution only.\n";
    exit(1);
}

/**
 * Migration 17: Add original_price, offer_discount_pct, offer_id to sales_items (idempotent & self-healing).
 */

require_once __DIR__ . "/../config/db.php";

echo "Running Migration 17: Add offer columns to sales_items...\n";

function runMigration17(PDO $pdo, bool $quiet = false): void {
    $dbName = (string)$pdo->query("SELECT DATABASE()")->fetchColumn();

    $cols = [
        'original_price' => "DECIMAL(10,2) NULL DEFAULT NULL AFTER `unit_price`",
        'offer_discount_pct' => "DECIMAL(5,2) NULL DEFAULT NULL AFTER `original_price`",
        'offer_id' => "INT UNSIGNED NULL DEFAULT NULL AFTER `offer_discount_pct`",
    ];

    foreach ($cols as $colName => $colDef) {
        $colStmt = $pdo->prepare("
            SELECT COLUMN_NAME
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'sales_items' AND COLUMN_NAME = ?
            LIMIT 1
        ");
        $colStmt->execute([$dbName, $colName]);
        if (!$colStmt->fetch()) {
            $pdo->exec("ALTER TABLE `sales_items` ADD COLUMN `{$colName}` {$colDef}");
            if (!$quiet) echo " - Added column 'sales_items.{$colName}'.\n";
        } else {
            if (!$quiet) echo " - Column 'sales_items.{$colName}' already exists.\n";
        }
    }

    $idxStmt = $pdo->prepare("
        SELECT INDEX_NAME
        FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'sales_items' AND INDEX_NAME = 'idx_sales_items_offer_id'
        LIMIT 1
    ");
    $idxStmt->execute([$dbName]);
    if (!$idxStmt->fetch()) {
        $pdo->exec("ALTER TABLE `sales_items` ADD KEY `idx_sales_items_offer_id` (`offer_id`)");
        if (!$quiet) echo " - Added index 'idx_sales_items_offer_id'.\n";
    }
}

try {
    runMigration17($pdo, false);
    echo "Migration 17 completed successfully.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Migration 17 failed: " . $e->getMessage() . "\n");
    exit(1);
}
