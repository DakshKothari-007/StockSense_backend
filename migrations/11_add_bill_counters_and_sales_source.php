<?php

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo "Forbidden: CLI execution only.\n";
    exit(1);
}

/**
 * Migration 11: Add bill_counters table, unique (shop_owner_id, bill_no) index,
 * and source column on sales.
 *
 * Idempotent: Safe to run multiple times without modifying existing bill numbers.
 */

require_once __DIR__ . "/../config/db.php";

echo "Running Migration 11: Add bill_counters and sales.source...\n";

try {
    // 1. Create bill_counters table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `bill_counters` (
            `shop_owner_id` INT(10) UNSIGNED NOT NULL,
            `last_number` INT(10) UNSIGNED NOT NULL DEFAULT 0,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`shop_owner_id`),
            CONSTRAINT `fk_bill_counters_owner` FOREIGN KEY (`shop_owner_id`) REFERENCES `owner_account` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    echo " - Ensured 'bill_counters' table exists.\n";

    // 2. Ensure unique index on (shop_owner_id, bill_no)
    $idxStmt = $pdo->query("SHOW INDEX FROM `sales` WHERE Key_name = 'unique_shop_bill'");
    if (!$idxStmt->fetch()) {
        $pdo->exec("ALTER TABLE `sales` ADD UNIQUE KEY `unique_shop_bill` (`shop_owner_id`, `bill_no`)");
        echo " - Added UNIQUE KEY 'unique_shop_bill' on 'sales'.\n";
    } else {
        echo " - UNIQUE KEY 'unique_shop_bill' already exists on 'sales'.\n";
    }

    // 3. Add source column to sales if missing, and backfill existing rows by prefix
    $colStmt = $pdo->query("SHOW COLUMNS FROM `sales` LIKE 'source'");
    if (!$colStmt->fetch()) {
        $pdo->exec("ALTER TABLE `sales` ADD COLUMN `source` VARCHAR(20) NOT NULL DEFAULT 'app' AFTER `bill_no`");
        echo " - Column 'source' added to 'sales'.\n";

        $pdo->exec("UPDATE `sales` SET `source` = 'demo' WHERE `bill_no` LIKE 'DEMO-%'");
        $pdo->exec("UPDATE `sales` SET `source` = 'web' WHERE `bill_no` LIKE 'WEB-%'");
        $pdo->exec("UPDATE `sales` SET `source` = 'app' WHERE `bill_no` LIKE 'APP-%'");
        $pdo->exec("UPDATE `sales` SET `source` = 'import' WHERE `bill_no` NOT LIKE 'DEMO-%' AND `bill_no` NOT LIKE 'WEB-%' AND `bill_no` NOT LIKE 'APP-%' AND `bill_no` NOT LIKE 'INV-%'");
        echo " - Backfilled 'source' on existing 'sales' rows by bill_no prefix.\n";
    } else {
        echo " - Column 'source' already exists in 'sales'.\n";
    }

    // 4. Initialize bill_counters for all shops from highest existing INV-XXXXXX number (or 0)
    $owners = $pdo->query("SELECT id FROM owner_account")->fetchAll(PDO::FETCH_COLUMN);
    $maxStmt = $pdo->prepare("
        SELECT COALESCE(MAX(CAST(SUBSTRING(bill_no, 5) AS UNSIGNED)), 0)
        FROM sales
        WHERE shop_owner_id = ? AND bill_no REGEXP '^INV-[0-9]+$'
    ");
    $upsertStmt = $pdo->prepare("
        INSERT INTO bill_counters (shop_owner_id, last_number)
        VALUES (?, ?)
        ON DUPLICATE KEY UPDATE last_number = GREATEST(last_number, VALUES(last_number))
    ");

    foreach ($owners as $ownerId) {
        $maxStmt->execute([(int)$ownerId]);
        $highest = (int)$maxStmt->fetchColumn();
        $upsertStmt->execute([(int)$ownerId, $highest]);
    }
    echo " - Synchronized 'bill_counters' for " . count($owners) . " shop(s).\n";

    echo "Migration 11 completed successfully.\n";
} catch (PDOException $e) {
    echo "Migration 11 failed: " . $e->getMessage() . "\n";
    exit(1);
}
