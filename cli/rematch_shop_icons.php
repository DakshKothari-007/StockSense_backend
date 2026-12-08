<?php

/**
 * One-time (idempotent) CLI Script to Re-match Auto-Classified Product Icons for One Shop
 *
 * Re-runs IconClassifier::matchByKeywords() on all products with icon_is_manual = 0
 * for a single shop_owner_id. Safe to run twice: only rows whose icon_key changes
 * are updated, and manual icons (icon_is_manual = 1) are never touched.
 *
 * Usage:
 *   php cli/rematch_shop_icons.php --shop_id=2 [--dry-run]
 *   php cli/rematch_shop_icons.php 2 [--dry-run]
 */

if (!defined('STOCKSENSE_REMATCH_LIB_ONLY')) {
    if (php_sapi_name() !== 'cli') {
        http_response_code(403);
        echo "This script can only be run from the command line.\n";
        exit(1);
    }

    require_once __DIR__ . '/../config/db.php';
    require_once __DIR__ . '/../includes/IconClassifier.php';

    $options = getopt('', ['shop_id:', 'shop-id:', 'dry-run']);
    $shopId = null;
    if (isset($options['shop_id'])) {
        $shopId = (int)$options['shop_id'];
    } elseif (isset($options['shop-id'])) {
        $shopId = (int)$options['shop-id'];
    } else {
        foreach (array_slice($argv, 1) as $arg) {
            if (ctype_digit($arg)) {
                $shopId = (int)$arg;
                break;
            }
        }
    }

    $dryRun = isset($options['dry-run']);

    if ($shopId === null || $shopId <= 0) {
        fwrite(STDERR, "Usage: php cli/rematch_shop_icons.php --shop_id=<id> [--dry-run]\n");
        exit(1);
    }
}

function rematchShopIcons(PDO $pdo, int $shopId, bool $dryRun = false): array {
    $stmt = $pdo->prepare("
        SELECT id, name, category, icon_key
        FROM products
        WHERE shop_owner_id = ? AND icon_is_manual = 0
        ORDER BY id ASC
    ");
    $stmt->execute([$shopId]);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $updateStmt = $pdo->prepare("
        UPDATE products
        SET icon_key = :icon_key, updated_at = updated_at
        WHERE id = :id AND shop_owner_id = :shop_owner_id AND icon_is_manual = 0
    ");

    $changes = [];
    foreach ($products as $row) {
        $oldIcon = $row['icon_key'] ?? null;
        $match = IconClassifier::matchByKeywords((string)$row['name'], $row['category'] ?? null);
        $newIcon = $match['icon_key'] ?? null;

        if ($newIcon !== null && $newIcon !== $oldIcon) {
            if (!$dryRun) {
                $updateStmt->execute([
                    ':icon_key' => $newIcon,
                    ':id' => (int)$row['id'],
                    ':shop_owner_id' => $shopId,
                ]);
            }
            $changes[] = [
                'id' => (int)$row['id'],
                'name' => (string)$row['name'],
                'old_icon' => $oldIcon === null || $oldIcon === '' ? '(none)' : (string)$oldIcon,
                'new_icon' => $newIcon,
            ];
        }
    }

    return [
        'total_auto' => count($products),
        'changed' => count($changes),
        'changes' => $changes,
    ];
}

// Allow unit tests to require this file with STOCKSENSE_REMATCH_LIB_ONLY defined
if (!defined('STOCKSENSE_REMATCH_LIB_ONLY')) {
    $result = rematchShopIcons($pdo, $shopId, $dryRun);
    echo "Shop ID: {$shopId} | Auto-icon products scanned: {$result['total_auto']} | Changed: {$result['changed']}" . ($dryRun ? " [DRY-RUN]" : "") . "\n";
    foreach ($result['changes'] as $c) {
        echo "{$c['name']}, {$c['old_icon']}, {$c['new_icon']}\n";
    }
}
