<?php

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo "Forbidden: CLI execution only.\n";
    exit(1);
}

/**
 * Migration 13: Add staff_stock_requests table (idempotent & self-healing).
 */

require_once __DIR__ . "/../config/db.php";

echo "Running Migration 13: Add staff_stock_requests table...\n";

try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `staff_stock_requests` (
            `id` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
            `shop_owner_id` INT(10) UNSIGNED NOT NULL,
            `staff_id` INT(10) UNSIGNED NOT NULL,
            `product_id` INT(10) UNSIGNED NOT NULL,
            `note` VARCHAR(100) NULL DEFAULT NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_ssr_owner_product_created` (`shop_owner_id`, `product_id`, `created_at`),
            KEY `idx_ssr_staff_product_created` (`staff_id`, `product_id`, `created_at`),
            CONSTRAINT `fk_ssr_shop_owner` FOREIGN KEY (`shop_owner_id`) REFERENCES `owner_account` (`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_ssr_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff_accounts` (`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_ssr_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    echo " - Ensured 'staff_stock_requests' table exists.\n";

    // Self-heal missing columns if table already existed with a different shape
    $existingCols = [];
    foreach ($pdo->query("SHOW COLUMNS FROM `staff_stock_requests`")->fetchAll(PDO::FETCH_ASSOC) as $col) {
        $existingCols[$col['Field']] = $col;
    }

    $requiredCols = [
        'shop_owner_id' => "INT(10) UNSIGNED NOT NULL AFTER `id`",
        'staff_id'      => "INT(10) UNSIGNED NOT NULL AFTER `shop_owner_id`",
        'product_id'    => "INT(10) UNSIGNED NOT NULL AFTER `staff_id`",
        'note'          => "VARCHAR(100) NULL DEFAULT NULL AFTER `product_id`",
        'created_at'    => "TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER `note`",
    ];
    foreach ($requiredCols as $colName => $colDef) {
        if (!isset($existingCols[$colName])) {
            $pdo->exec("ALTER TABLE `staff_stock_requests` ADD COLUMN `{$colName}` {$colDef}");
            echo " - Added missing column '{$colName}' to 'staff_stock_requests'.\n";
        } else {
            echo " - Column '{$colName}' already exists in 'staff_stock_requests'.\n";
        }
    }

    $idx1 = $pdo->query("SHOW INDEX FROM `staff_stock_requests` WHERE Key_name = 'idx_ssr_owner_product_created'");
    if (!$idx1->fetch()) {
        $pdo->exec("ALTER TABLE `staff_stock_requests` ADD KEY `idx_ssr_owner_product_created` (`shop_owner_id`, `product_id`, `created_at`)");
        echo " - Added index 'idx_ssr_owner_product_created' on 'staff_stock_requests'.\n";
    } else {
        echo " - Index 'idx_ssr_owner_product_created' already exists on 'staff_stock_requests'.\n";
    }

    $idx2 = $pdo->query("SHOW INDEX FROM `staff_stock_requests` WHERE Key_name = 'idx_ssr_staff_product_created'");
    if (!$idx2->fetch()) {
        $pdo->exec("ALTER TABLE `staff_stock_requests` ADD KEY `idx_ssr_staff_product_created` (`staff_id`, `product_id`, `created_at`)");
        echo " - Added index 'idx_ssr_staff_product_created' on 'staff_stock_requests'.\n";
    } else {
        echo " - Index 'idx_ssr_staff_product_created' already exists on 'staff_stock_requests'.\n";
    }

    $fks = [
        'fk_ssr_shop_owner' => "FOREIGN KEY (`shop_owner_id`) REFERENCES `owner_account` (`id`) ON DELETE CASCADE",
        'fk_ssr_staff'      => "FOREIGN KEY (`staff_id`) REFERENCES `staff_accounts` (`id`) ON DELETE CASCADE",
        'fk_ssr_product'    => "FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE",
    ];
    foreach ($fks as $fkName => $fkDef) {
        $fkStmt = $pdo->prepare("
            SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'staff_stock_requests' AND CONSTRAINT_NAME = ?
        ");
        $fkStmt->execute([$fkName]);
        if (!$fkStmt->fetch()) {
            $pdo->exec("ALTER TABLE `staff_stock_requests` ADD CONSTRAINT `{$fkName}` {$fkDef}");
            echo " - Added foreign key '{$fkName}' on 'staff_stock_requests'.\n";
        } else {
            echo " - Foreign key '{$fkName}' already exists on 'staff_stock_requests'.\n";
        }
    }

    echo "Migration 13 completed successfully.\n";
} catch (PDOException $e) {
    echo "Migration 13 failed: " . $e->getMessage() . "\n";
    exit(1);
}
