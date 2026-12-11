<?php

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo "Forbidden: CLI execution only.\n";
    exit(1);
}

/**
 * Migration 16: Create product_offers table (idempotent & self-healing).
 */

require_once __DIR__ . "/../config/db.php";

echo "Running Migration 16: Create product_offers table...\n";

function runMigration16(PDO $pdo, bool $quiet = false): void {
    $dbName = (string)$pdo->query("SELECT DATABASE()")->fetchColumn();

    $tblStmt = $pdo->prepare("
        SELECT TABLE_NAME
        FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'product_offers'
        LIMIT 1
    ");
    $tblStmt->execute([$dbName]);

    if (!$tblStmt->fetch()) {
        $pdo->exec("
            CREATE TABLE `product_offers` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `shop_owner_id` INT UNSIGNED NOT NULL,
                `product_id` INT NOT NULL,
                `plan_type` ENUM('gentle','balanced','aggressive') NOT NULL,
                `start_date` DATE NOT NULL,
                `end_date` DATE NOT NULL,
                `schedule_json` LONGTEXT NOT NULL,
                `status` ENUM('active','stopped','completed') NOT NULL DEFAULT 'active',
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `stopped_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_product_offers_owner_status` (`shop_owner_id`, `status`),
                KEY `idx_product_offers_product_status` (`product_id`, `status`),
                CONSTRAINT `fk_product_offers_owner`
                    FOREIGN KEY (`shop_owner_id`) REFERENCES `owner_account`(`id`)
                    ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        if (!$quiet) echo " - Created table 'product_offers'.\n";
    } else {
        if (!$quiet) echo " - Table 'product_offers' already exists.\n";

        $idxChecks = [
            'idx_product_offers_owner_status' => '(`shop_owner_id`, `status`)',
            'idx_product_offers_product_status' => '(`product_id`, `status`)',
        ];
        foreach ($idxChecks as $idxName => $cols) {
            $idxStmt = $pdo->prepare("
                SELECT INDEX_NAME
                FROM information_schema.STATISTICS
                WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'product_offers' AND INDEX_NAME = ?
                LIMIT 1
            ");
            $idxStmt->execute([$dbName, $idxName]);
            if (!$idxStmt->fetch()) {
                $pdo->exec("ALTER TABLE `product_offers` ADD KEY `{$idxName}` {$cols}");
                if (!$quiet) echo " - Added index '{$idxName}'.\n";
            }
        }
    }
}

try {
    runMigration16($pdo, false);
    echo "Migration 16 completed successfully.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Migration 16 failed: " . $e->getMessage() . "\n");
    exit(1);
}
