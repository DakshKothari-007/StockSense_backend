<?php

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo "Forbidden: CLI execution only.\n";
    exit(1);
}

date_default_timezone_set('Asia/Kolkata');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/ExpiryHelper.php';
require_once __DIR__ . '/../includes/BatchHelper.php';

$ownerId = 465;
$confirm = false;

foreach ($argv as $arg) {
    if (preg_match('/^--owner_id=(\d+)$/', $arg, $m)) {
        $ownerId = (int)$m[1];
    } elseif ($arg === '--confirm') {
        $confirm = true;
    }
}

echo "set_demo_expiry.php | owner_id={$ownerId} | mode=" . ($confirm ? "CONFIRM (WRITE)" : "DRY-RUN") . "\n";

$stmt = $pdo->prepare("
    SELECT id, name, sku, category, units, mfg_date, expiry_date
    FROM products
    WHERE shop_owner_id = ?
      AND LOWER(TRIM(category)) IN ('dairy', 'bakery', 'vegetables')
      AND (status IS NULL OR (status NOT LIKE '%Archived%' AND status NOT LIKE '%Inactive%'))
    ORDER BY id ASC
");
$stmt->execute([$ownerId]);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($products)) {
    echo "No Dairy, Bakery, or Vegetables products found for owner_id={$ownerId}.\n";
    exit(0);
}

$today = ExpiryHelper::todayInKolkata();

// Target distribution:
// 2 expired (-4, -1 days), 3 within 10 days (+1, +5, +9 days),
// 3 within 11..30 days (+14, +21, +28 days), others later (+45, +60, +90...)
$offsets = [-4, -1, 1, 5, 9, 14, 21, 28];
$laterOffsets = [45, 60, 75, 90, 120];

$updates = [];
foreach ($products as $idx => $p) {
    $expOffset = ($idx < count($offsets))
        ? $offsets[$idx]
        : $laterOffsets[($idx - count($offsets)) % count($laterOffsets)];

    $catLower = strtolower(trim((string)$p['category']));
    $shelfLifeDays = match ($catLower) {
        'dairy' => 14,
        'bakery' => 7,
        'vegetables' => 10,
        default => 30,
    };
    if ($expOffset > $shelfLifeDays) {
        $shelfLifeDays = max($shelfLifeDays, $expOffset + 7);
    }

    $expDt = $today->modify(($expOffset >= 0 ? '+' : '') . $expOffset . ' days');
    $mfgDt = $expDt->modify("-{$shelfLifeDays} days");
    // Ensure mfg_date is never in the future
    if ($mfgDt > $today) {
        $mfgDt = $today->modify('-2 days');
    }

    $mfgStr = $mfgDt->format('Y-m-d');
    $expStr = $expDt->format('Y-m-d');
    $meta = ExpiryHelper::compute($mfgStr, $expStr, $today);

    $updates[] = [
        'id' => (int)$p['id'],
        'name' => $p['name'],
        'category' => $p['category'],
        'units' => (int)$p['units'],
        'mfg_date' => $mfgStr,
        'expiry_date' => $expStr,
        'expiry_status' => $meta['expiry_status'],
        'days_to_expiry' => $meta['days_to_expiry'],
    ];
}

foreach ($updates as $u) {
    echo sprintf(
        " - [#%d] %-30s (%-10s) | mfg=%s | exp=%s | status=%-7s (%dd)\n",
        $u['id'],
        substr($u['name'], 0, 30),
        $u['category'],
        $u['mfg_date'],
        $u['expiry_date'],
        $u['expiry_status'],
        $u['days_to_expiry']
    );
}

if (!$confirm) {
    echo "\nDry-run complete. Re-run with --confirm to save these dates.\n";
    exit(0);
}

$updStmt = $pdo->prepare("UPDATE products SET mfg_date = ?, expiry_date = ? WHERE id = ? AND shop_owner_id = ?");
$pdo->beginTransaction();
try {
    foreach ($updates as $u) {
        $updStmt->execute([$u['mfg_date'], $u['expiry_date'], $u['id'], $ownerId]);
        if ($u['units'] > 0) {
            $nearest = BatchHelper::nearestBatch($pdo, $ownerId, $u['id']);
            if ($nearest !== null) {
                $pdo->prepare("UPDATE product_batches SET mfg_date = ?, expiry_date = ? WHERE id = ? AND shop_owner_id = ?")
                    ->execute([$u['mfg_date'], $u['expiry_date'], (int)$nearest['id'], $ownerId]);
                BatchHelper::syncProduct($pdo, $ownerId, $u['id']);
            } else {
                BatchHelper::addBatch($pdo, $ownerId, $u['id'], $u['units'], $u['mfg_date'], $u['expiry_date'], 'manual', null);
            }
        }
    }
    $pdo->commit();
    echo "\nUpdated " . count($updates) . " products for owner_id={$ownerId}.\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "Failed: " . $e->getMessage() . "\n");
    exit(1);
}
