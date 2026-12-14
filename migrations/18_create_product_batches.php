<?php

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo "Forbidden: CLI execution only.\n";
    exit(1);
}

/**
 * Migration 18: Create product_batches table & backfill existing dated products (idempotent & self-healing).
 */

require_once __DIR__ . '/../includes/BatchHelper.php';

function runMigration18(PDO $pdo, bool $quiet = false): void {
    $dbName = (string)$pdo->query("SELECT DATABASE()")->fetchColumn();

    $tblStmt = $pdo->prepare("
        SELECT TABLE_NAME
        FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'product_batches'
        LIMIT 1
    ");
    $tblStmt->execute([$dbName]);

    if (!$tblStmt->fetch()) {
        $pdo->exec("
            CREATE TABLE `product_batches` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `shop_owner_id` INT UNSIGNED NOT NULL,
                `product_id` INT NOT NULL,
                `units` INT NOT NULL DEFAULT 0,
                `mfg_date` DATE NULL DEFAULT NULL,
                `expiry_date` DATE NULL DEFAULT NULL,
                `source` ENUM('migration','add','receive','import','manual') NOT NULL DEFAULT 'manual',
                `reorder_order_id` INT NULL DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_product_batches_owner_prod_exp` (`shop_owner_id`, `product_id`, `expiry_date`),
                KEY `idx_product_batches_product_id` (`product_id`),
                CONSTRAINT `fk_product_batches_owner`
                    FOREIGN KEY (`shop_owner_id`) REFERENCES `owner_account`(`id`)
                    ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        if (!$quiet) echo " - Created table 'product_batches'.\n";
    } else {
        if (!$quiet) echo " - Table 'product_batches' already exists.\n";

        $idxChecks = [
            'idx_product_batches_owner_prod_exp' => '(`shop_owner_id`, `product_id`, `expiry_date`)',
            'idx_product_batches_product_id' => '(`product_id`)',
        ];
        foreach ($idxChecks as $idxName => $cols) {
            $idxStmt = $pdo->prepare("
                SELECT INDEX_NAME
                FROM information_schema.STATISTICS
                WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'product_batches' AND INDEX_NAME = ?
                LIMIT 1
            ");
            $idxStmt->execute([$dbName, $idxName]);
            if (!$idxStmt->fetch()) {
                $pdo->exec("ALTER TABLE `product_batches` ADD KEY `{$idxName}` {$cols}");
                if (!$quiet) echo " - Added index '{$idxName}'.\n";
            }
        }
    }

    // Backfill: for every product with expiry_date NOT NULL and units > 0 and NO batch yet
    $insSql = "
        INSERT INTO product_batches (shop_owner_id, product_id, units, mfg_date, expiry_date, source, reorder_order_id)
        SELECT p.shop_owner_id, p.id, p.units, p.mfg_date, p.expiry_date, 'migration', NULL
        FROM products p
        WHERE p.expiry_date IS NOT NULL
          AND p.units > 0
          AND NOT EXISTS (
              SELECT 1 FROM product_batches pb WHERE pb.product_id = p.id
          )
    ";
    $inserted = $pdo->exec($insSql);
    if (!$quiet) echo " - Backfilled {$inserted} product batch(es).\n";

    // Sync all products
    $allProds = $pdo->query("SELECT id, shop_owner_id FROM products")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($allProds as $p) {
        BatchHelper::syncProduct($pdo, (int)$p['shop_owner_id'], (int)$p['id']);
    }
    if (!$quiet) echo " - Synced " . count($allProds) . " product(s).\n";
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    require_once __DIR__ . '/../config/db.php';
    echo "Running Migration 18: Create product_batches table...\n";
    try {
        runMigration18($pdo, false);
        echo "Migration 18 completed successfully.\n";
    } catch (Throwable $e) {
        fwrite(STDERR, "Migration 18 failed: " . $e->getMessage() . "\n");
        exit(1);
    }
}
