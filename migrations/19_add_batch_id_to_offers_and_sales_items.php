<?php

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo "Forbidden: CLI execution only.\n";
    exit(1);
}

/**
 * Migration 19: Add batch_id to product_offers and sales_items, and backfill active offers (idempotent & self-healing).
 */

require_once __DIR__ . '/../includes/ExpiryHelper.php';
require_once __DIR__ . '/../includes/OfferHelper.php';

function runMigration19(PDO $pdo, bool $quiet = false): void {
    $dbName = (string)$pdo->query("SELECT DATABASE()")->fetchColumn();

    // 1. product_offers.batch_id + index
    $colStmt = $pdo->prepare("
        SELECT COLUMN_NAME
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'product_offers' AND COLUMN_NAME = 'batch_id'
        LIMIT 1
    ");
    $colStmt->execute([$dbName]);
    if (!$colStmt->fetch()) {
        $pdo->exec("ALTER TABLE `product_offers` ADD COLUMN `batch_id` INT NULL DEFAULT NULL AFTER `product_id`");
        if (!$quiet) echo " - Added column 'product_offers.batch_id'.\n";
    } else {
        if (!$quiet) echo " - Column 'product_offers.batch_id' already exists.\n";
    }

    $idxStmt = $pdo->prepare("
        SELECT INDEX_NAME
        FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'product_offers' AND INDEX_NAME = 'idx_product_offers_batch_id'
        LIMIT 1
    ");
    $idxStmt->execute([$dbName]);
    if (!$idxStmt->fetch()) {
        $pdo->exec("ALTER TABLE `product_offers` ADD KEY `idx_product_offers_batch_id` (`batch_id`)");
        if (!$quiet) echo " - Added index 'idx_product_offers_batch_id'.\n";
    }

    // 2. sales_items.batch_id
    $siColStmt = $pdo->prepare("
        SELECT COLUMN_NAME
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'sales_items' AND COLUMN_NAME = 'batch_id'
        LIMIT 1
    ");
    $siColStmt->execute([$dbName]);
    if (!$siColStmt->fetch()) {
        $pdo->exec("ALTER TABLE `sales_items` ADD COLUMN `batch_id` INT NULL DEFAULT NULL AFTER `offer_id`");
        if (!$quiet) echo " - Added column 'sales_items.batch_id'.\n";
    } else {
        if (!$quiet) echo " - Column 'sales_items.batch_id' already exists.\n";
    }

    // 3. Backfill every ACTIVE offer with batch_id IS NULL
    $todayDt = ExpiryHelper::todayInKolkata();
    $todayStr = $todayDt->format('Y-m-d');
    $activeOffers = $pdo->query("
        SELECT id, shop_owner_id, product_id, end_date
        FROM product_offers
        WHERE status = 'active' AND batch_id IS NULL
    ")->fetchAll(PDO::FETCH_ASSOC);

    $batchQuery = $pdo->prepare("
        SELECT id, expiry_date
        FROM product_batches
        WHERE shop_owner_id = ? AND product_id = ? AND units > 0 AND expiry_date IS NOT NULL AND expiry_date >= ?
        ORDER BY expiry_date ASC, id ASC
    ");
    $updOfferBatch = $pdo->prepare("UPDATE product_offers SET batch_id = ? WHERE id = ?");
    $completeOffer = $pdo->prepare("UPDATE product_offers SET status = 'completed' WHERE id = ?");

    $linked = 0;
    $completed = 0;
    foreach ($activeOffers as $off) {
        $batchQuery->execute([(int)$off['shop_owner_id'], (int)$off['product_id'], $todayStr]);
        $batches = $batchQuery->fetchAll(PDO::FETCH_ASSOC);

        $matchedBatchId = null;
        foreach ($batches as $b) {
            $expectedEnd = OfferHelper::expectedEndDate((string)$b['expiry_date'], $todayDt);
            if ($expectedEnd === (string)$off['end_date']) {
                $matchedBatchId = (int)$b['id'];
                break;
            }
        }

        if ($matchedBatchId !== null) {
            $updOfferBatch->execute([$matchedBatchId, (int)$off['id']]);
            $linked++;
        } else {
            $completeOffer->execute([(int)$off['id']]);
            $completed++;
        }
    }
    if (!$quiet) echo " - Backfilled active offers: {$linked} linked to batch, {$completed} marked completed.\n";
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    require_once __DIR__ . '/../config/db.php';
    echo "Running Migration 19: Add batch_id to product_offers and sales_items...\n";
    try {
        runMigration19($pdo, false);
        echo "Migration 19 completed successfully.\n";
    } catch (Throwable $e) {
        fwrite(STDERR, "Migration 19 failed: " . $e->getMessage() . "\n");
        exit(1);
    }
}
