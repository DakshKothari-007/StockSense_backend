<?php

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo "Forbidden: CLI execution only.\n";
    exit(1);
}

/**
 * Migration 12: Add staff_accounts table (self-healing if it already exists with
 * an older shape), staff_id & role on tokens, created_by_staff_id on sales,
 * and received_by_staff_id on purchase_orders.
 *
 * Idempotent: Safe to run multiple times on any database.
 */

require_once __DIR__ . "/../config/db.php";

echo "Running Migration 12: Add staff accounts and role tracking...\n";

try {
    // 1. Create staff_accounts table if it does not exist
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `staff_accounts` (
            `id` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
            `shop_owner_id` INT(10) UNSIGNED NOT NULL,
            `name` VARCHAR(100) NOT NULL,
            `username` VARCHAR(20) NOT NULL,
            `pin_hash` VARCHAR(255) NOT NULL,
            `status` ENUM('active', 'disabled') NOT NULL DEFAULT 'active',
            `failed_attempts` TINYINT(3) UNSIGNED NOT NULL DEFAULT 0,
            `locked_until` DATETIME NULL DEFAULT NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `last_login_at` DATETIME NULL DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `unique_staff_username` (`username`),
            KEY `idx_staff_owner_status` (`shop_owner_id`, `status`),
            CONSTRAINT `fk_staff_shop_owner` FOREIGN KEY (`shop_owner_id`) REFERENCES `owner_account` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    echo " - Ensured 'staff_accounts' table exists.\n";

    // 1b. Self-heal staff_accounts if it already existed with a different shape
    $existingCols = [];
    foreach ($pdo->query("SHOW COLUMNS FROM `staff_accounts`")->fetchAll(PDO::FETCH_ASSOC) as $col) {
        $existingCols[$col['Field']] = $col;
    }

    $rowCount = (int)$pdo->query("SELECT COUNT(*) FROM `staff_accounts`")->fetchColumn();

    $requiredCols = [
        'shop_owner_id'   => "INT(10) UNSIGNED NOT NULL AFTER `id`",
        'name'            => "VARCHAR(100) NOT NULL DEFAULT '' AFTER `shop_owner_id`",
        'username'        => "VARCHAR(20) NOT NULL DEFAULT '' AFTER `name`",
        'pin_hash'        => "VARCHAR(255) NOT NULL DEFAULT '' AFTER `username`",
        'status'          => "ENUM('active', 'disabled') NOT NULL DEFAULT 'active' AFTER `pin_hash`",
        'failed_attempts' => "TINYINT(3) UNSIGNED NOT NULL DEFAULT 0 AFTER `status`",
        'locked_until'    => "DATETIME NULL DEFAULT NULL AFTER `failed_attempts`",
        'created_at'      => "TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER `locked_until`",
        'last_login_at'   => "DATETIME NULL DEFAULT NULL AFTER `created_at`",
    ];

    foreach ($requiredCols as $colName => $colDef) {
        if (!isset($existingCols[$colName])) {
            $pdo->exec("ALTER TABLE `staff_accounts` ADD COLUMN `{$colName}` {$colDef}");
            echo " - Added missing column '{$colName}' to 'staff_accounts'.\n";
            if ($colName === 'username' && $rowCount > 0) {
                $pdo->exec("UPDATE `staff_accounts` SET `username` = CONCAT('staff_', `id`) WHERE `username` = ''");
                echo " - Backfilled empty 'username' values for {$rowCount} existing row(s).\n";
            }
        } else {
            echo " - Column '{$colName}' already exists in 'staff_accounts'.\n";
        }
    }

    // Ensure unique index on username
    $uniqueUsernameIdx = $pdo->query("SHOW INDEX FROM `staff_accounts` WHERE Column_name = 'username' AND Non_unique = 0");
    if (!$uniqueUsernameIdx->fetch()) {
        $pdo->exec("ALTER TABLE `staff_accounts` ADD UNIQUE KEY `unique_staff_username` (`username`)");
        echo " - Added UNIQUE KEY 'unique_staff_username' on 'staff_accounts(username)'.\n";
    } else {
        echo " - Unique index on 'staff_accounts(username)' already exists.\n";
    }

    // Ensure owner+status index exists
    $idxOwnerStatus = $pdo->query("SHOW INDEX FROM `staff_accounts` WHERE Key_name = 'idx_staff_owner_status'");
    if (!$idxOwnerStatus->fetch()) {
        $pdo->exec("ALTER TABLE `staff_accounts` ADD KEY `idx_staff_owner_status` (`shop_owner_id`, `status`)");
        echo " - Added index 'idx_staff_owner_status' on 'staff_accounts'.\n";
    } else {
        echo " - Index 'idx_staff_owner_status' already exists on 'staff_accounts'.\n";
    }

    // Ensure foreign key to owner_account exists
    $fkStaffOwner = $pdo->query("
        SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'staff_accounts' AND CONSTRAINT_NAME = 'fk_staff_shop_owner'
    ");
    if (!$fkStaffOwner->fetch()) {
        $pdo->exec("ALTER TABLE `staff_accounts` ADD CONSTRAINT `fk_staff_shop_owner` FOREIGN KEY (`shop_owner_id`) REFERENCES `owner_account` (`id`) ON DELETE CASCADE");
        echo " - Added foreign key 'fk_staff_shop_owner' on 'staff_accounts'.\n";
    } else {
        echo " - Foreign key 'fk_staff_shop_owner' already exists on 'staff_accounts'.\n";
    }

    // Handle legacy 'email' and 'password_hash' columns safely
    foreach (['email' => 'VARCHAR(255)', 'password_hash' => 'VARCHAR(255)'] as $legacyCol => $legacyType) {
        if (!isset($existingCols[$legacyCol])) {
            continue;
        }
        if ($rowCount === 0) {
            // Drop any indexes referencing this legacy column first
            $idxRows = $pdo->query("SHOW INDEX FROM `staff_accounts` WHERE Column_name = '{$legacyCol}'")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($idxRows as $idxRow) {
                $keyName = $idxRow['Key_name'];
                if ($keyName !== 'PRIMARY') {
                    $pdo->exec("ALTER TABLE `staff_accounts` DROP INDEX `{$keyName}`");
                    echo " - Dropped legacy index '{$keyName}' on '{$legacyCol}'.\n";
                }
            }
            $pdo->exec("ALTER TABLE `staff_accounts` DROP COLUMN `{$legacyCol}`");
            echo " - Dropped legacy column '{$legacyCol}' from empty 'staff_accounts' table.\n";
        } elseif (strtoupper((string)$existingCols[$legacyCol]['Null']) !== 'YES') {
            $pdo->exec("ALTER TABLE `staff_accounts` MODIFY COLUMN `{$legacyCol}` {$legacyType} NULL DEFAULT NULL");
            echo " - Made legacy column '{$legacyCol}' nullable in non-empty 'staff_accounts' table.\n";
        } else {
            echo " - Legacy column '{$legacyCol}' is already nullable in non-empty 'staff_accounts' table.\n";
        }
    }

    // 2. Add staff_id and role columns to tokens
    $colStaffId = $pdo->query("SHOW COLUMNS FROM `tokens` LIKE 'staff_id'");
    if (!$colStaffId->fetch()) {
        $pdo->exec("ALTER TABLE `tokens` ADD COLUMN `staff_id` INT(10) UNSIGNED NULL DEFAULT NULL AFTER `user_id`");
        echo " - Added column 'staff_id' to 'tokens'.\n";
    } else {
        echo " - Column 'staff_id' already exists in 'tokens'.\n";
    }

    $colRole = $pdo->query("SHOW COLUMNS FROM `tokens` LIKE 'role'");
    if (!$colRole->fetch()) {
        $pdo->exec("ALTER TABLE `tokens` ADD COLUMN `role` ENUM('owner', 'staff') NOT NULL DEFAULT 'owner' AFTER `staff_id`");
        echo " - Added column 'role' to 'tokens'.\n";
    } else {
        echo " - Column 'role' already exists in 'tokens'.\n";
    }

    $idxTokenStaff = $pdo->query("SHOW INDEX FROM `tokens` WHERE Key_name = 'idx_token_staff_id'");
    if (!$idxTokenStaff->fetch()) {
        $pdo->exec("ALTER TABLE `tokens` ADD KEY `idx_token_staff_id` (`staff_id`)");
        echo " - Added index 'idx_token_staff_id' on 'tokens'.\n";
    }

    $fkTokenStaff = $pdo->query("
        SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tokens' AND CONSTRAINT_NAME = 'fk_tokens_staff'
    ");
    if (!$fkTokenStaff->fetch()) {
        $pdo->exec("ALTER TABLE `tokens` ADD CONSTRAINT `fk_tokens_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff_accounts` (`id`) ON DELETE CASCADE");
        echo " - Added foreign key 'fk_tokens_staff' on 'tokens'.\n";
    }

    // 3. Add created_by_staff_id to sales
    $colSalesStaff = $pdo->query("SHOW COLUMNS FROM `sales` LIKE 'created_by_staff_id'");
    if (!$colSalesStaff->fetch()) {
        $pdo->exec("ALTER TABLE `sales` ADD COLUMN `created_by_staff_id` INT(10) UNSIGNED NULL DEFAULT NULL AFTER `source`");
        echo " - Added column 'created_by_staff_id' to 'sales'.\n";
    } else {
        echo " - Column 'created_by_staff_id' already exists in 'sales'.\n";
    }

    $idxSalesStaff = $pdo->query("SHOW INDEX FROM `sales` WHERE Key_name = 'idx_sales_staff_id'");
    if (!$idxSalesStaff->fetch()) {
        $pdo->exec("ALTER TABLE `sales` ADD KEY `idx_sales_staff_id` (`created_by_staff_id`)");
        echo " - Added index 'idx_sales_staff_id' on 'sales'.\n";
    }

    $fkSalesStaff = $pdo->query("
        SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sales' AND CONSTRAINT_NAME = 'fk_sales_staff'
    ");
    if (!$fkSalesStaff->fetch()) {
        $pdo->exec("ALTER TABLE `sales` ADD CONSTRAINT `fk_sales_staff` FOREIGN KEY (`created_by_staff_id`) REFERENCES `staff_accounts` (`id`) ON DELETE SET NULL");
        echo " - Added foreign key 'fk_sales_staff' on 'sales'.\n";
    }

    // 4. Add received_by_staff_id to purchase_orders
    $colPoStaff = $pdo->query("SHOW COLUMNS FROM `purchase_orders` LIKE 'received_by_staff_id'");
    if (!$colPoStaff->fetch()) {
        $pdo->exec("ALTER TABLE `purchase_orders` ADD COLUMN `received_by_staff_id` INT(10) UNSIGNED NULL DEFAULT NULL AFTER `received_at`");
        echo " - Added column 'received_by_staff_id' to 'purchase_orders'.\n";
    } else {
        echo " - Column 'received_by_staff_id' already exists in 'purchase_orders'.\n";
    }

    $idxPoStaff = $pdo->query("SHOW INDEX FROM `purchase_orders` WHERE Key_name = 'idx_po_received_staff_id'");
    if (!$idxPoStaff->fetch()) {
        $pdo->exec("ALTER TABLE `purchase_orders` ADD KEY `idx_po_received_staff_id` (`received_by_staff_id`)");
        echo " - Added index 'idx_po_received_staff_id' on 'purchase_orders'.\n";
    }

    $fkPoStaff = $pdo->query("
        SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'purchase_orders' AND CONSTRAINT_NAME = 'fk_po_received_staff'
    ");
    if (!$fkPoStaff->fetch()) {
        $pdo->exec("ALTER TABLE `purchase_orders` ADD CONSTRAINT `fk_po_received_staff` FOREIGN KEY (`received_by_staff_id`) REFERENCES `staff_accounts` (`id`) ON DELETE SET NULL");
        echo " - Added foreign key 'fk_po_received_staff' on 'purchase_orders'.\n";
    }

    echo "Migration 12 completed successfully.\n";
} catch (PDOException $e) {
    echo "Migration 12 failed: " . $e->getMessage() . "\n";
    exit(1);
}
