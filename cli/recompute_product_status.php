<?php

/**
 * CLI Script to Recompute Stale Product Stock Status Labels
 *
 * Compares each active product's stored products.status against the computed
 * label from (units, min_stock_threshold), skipping Archived and Inactive rows.
 *
 * Usage:
 *   php cli/recompute_product_status.php --shop_id=2 --dry-run
 *   php cli/recompute_product_status.php --shop_id=2
 *   php cli/recompute_product_status.php --all --dry-run
 *   php cli/recompute_product_status.php --all
 */

require_once __DIR__ . '/../includes/StockStatusHelper.php';

function recomputeProductStatuses(PDO $pdo, ?int $shopId, bool $allShops, bool $dryRun): array {
    $where = ["1=1"];
    $params = [];
    if (!$allShops && $shopId !== null && $shopId > 0) {
        $where[] = "shop_owner_id = ?";
        $params[] = $shopId;
    }

    $stmt = $pdo->prepare("
        SELECT id, shop_owner_id, name, units, min_stock_threshold, status
        FROM products
        WHERE " . implode(' AND ', $where) . "
        ORDER BY id ASC
    ");
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $updateStmt = $pdo->prepare("UPDATE products SET status = :status WHERE id = :id");
    $changes = [];

    foreach ($rows as $row) {
        $stored = $row['status'] ?? null;
        if (StockStatusHelper::isArchivedOrInactive($stored)) {
            continue;
        }
        $units = (int)$row['units'];
        $threshold = (int)$row['min_stock_threshold'];
        $computed = StockStatusHelper::computeStatus($units, $threshold, $stored);
        $oldDisplay = ($stored === null || trim((string)$stored) === '') ? '(empty)' : (string)$stored;

        if ($stored !== $computed) {
            if (!$dryRun) {
                $updateStmt->execute([
                    ':status' => $computed,
                    ':id' => (int)$row['id'],
                ]);
            }
            $changes[] = [
                'id' => (int)$row['id'],
                'name' => (string)$row['name'],
                'units' => $units,
                'old_status' => $oldDisplay,
                'new_status' => $computed,
            ];
        }
    }

    return [
        'scanned' => count($rows),
        'changed' => count($changes),
        'changes' => $changes,
    ];
}

if (!defined('STOCKSENSE_RECOMPUTE_STATUS_LIB_ONLY')) {
    if (php_sapi_name() !== 'cli') {
        http_response_code(403);
        echo "This script can only be run from the command line.\n";
        exit(1);
    }

    require_once __DIR__ . '/../config/db.php';

    $options = getopt('', ['shop_id:', 'all', 'dry-run']);
    $allShops = isset($options['all']);
    $shopId = isset($options['shop_id']) ? (int)$options['shop_id'] : null;
    $dryRun = isset($options['dry-run']);

    if (!$allShops && ($shopId === null || $shopId <= 0)) {
        fwrite(STDERR, "Usage: php cli/recompute_product_status.php (--shop_id=N | --all) [--dry-run]\n");
        exit(1);
    }

    $preview = recomputeProductStatuses($pdo, $shopId, $allShops, true);
    echo "Scope: " . ($allShops ? "ALL SHOPS" : "Shop ID {$shopId}") . " | Scanned: {$preview['scanned']} | Disagreements: {$preview['changed']}\n";
    foreach ($preview['changes'] as $c) {
        echo "{$c['name']}, {$c['units']}, {$c['old_status']}, {$c['new_status']}\n";
    }

    if ($dryRun || $preview['changed'] === 0) {
        echo $dryRun ? "[DRY-RUN] No database changes made.\n" : "Nothing to update.\n";
        exit(0);
    }

    echo "\nType 'yes' to apply {$preview['changed']} status updates: ";
    $answer = trim((string)fgets(STDIN));
    if (strtolower($answer) !== 'yes') {
        echo "Aborted. No database changes made.\n";
        exit(0);
    }

    $applied = recomputeProductStatuses($pdo, $shopId, $allShops, false);
    echo "Updated {$applied['changed']} product statuses.\n";
}
