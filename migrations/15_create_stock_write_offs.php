<?php

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo "Forbidden: CLI execution only.\n";
    exit(1);
}

/**
 * Migration 15: Create stock_write_offs table (idempotent & self-healing).
 */

require_once __DIR__ . "/../config/db.php";

echo "Running Migration 15: Create stock_write_offs table...\n";

function runMigration15(PDO $pdo, bool $quiet = false): void {
    $dbName = (string)$pdo->query("SELECT DATABASE()")->fetchColumn();

    $tblStmt = $pdo->prepare("
        SELECT TABLE_NAME
        FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'stock_write_offs'
        LIMIT 1
    ");
    $tblStmt->execute([$dbName]);

    if (!$tblStmt->fetch()) {
        $pdo->exec("
            CREATE TABLE `stock_write_offs` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `shop_owner_id` INT UNSIGNED NOT NULL,
                `product_id` INT NOT NULL,
                `units` INT NOT NULL DEFAULT 0,
                `cost_value` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                `reason` VARCHAR(64) NOT NULL DEFAULT 'expired',
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_write_offs_owner_created` (`shop_owner_id`, `created_at`),
                CONSTRAINT `fk_write_offs_owner`
                    FOREIGN KEY (`shop_owner_id`) REFERENCES `owner_account`(`id`)
                    ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        if (!$quiet) echo " - Created table 'stock_write_offs'.\n";
    } else {
        if (!$quiet) echo " - Table 'stock_write_offs' already exists.\n";

        $idxStmt = $pdo->prepare("
            SELECT INDEX_NAME
            FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'stock_write_offs' AND INDEX_NAME = 'idx_write_offs_owner_created'
            LIMIT 1
        ");
        $idxStmt->execute([$dbName]);
        if (!$idxStmt->fetch()) {
            $pdo->exec("ALTER TABLE `stock_write_offs` ADD KEY `idx_write_offs_owner_created` (`shop_owner_id`, `created_at`)");
            if (!$quiet) echo " - Added index 'idx_write_offs_owner_created'.\n";
        }
    }
}

try {
    runMigration15($pdo, false);
    echo "Migration 15 completed successfully.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Migration 15 failed: " . $e->getMessage() . "\n");
    exit(1);
}
