<?php

date_default_timezone_set('Asia/Kolkata');

require_once __DIR__ . '/ExpiryHelper.php';
require_once __DIR__ . '/OfferHelper.php';

class BatchHelper {

    /**
     * Returns the nearest dated batch with units > 0 (earliest expiry_date, ties by lowest id).
     * Already-expired batches with units > 0 count as nearest until written off.
     */
    public static function nearestBatch(PDO $pdo, int $ownerId, int $productId): ?array {
        try {
            $stmt = $pdo->prepare("
                SELECT id, shop_owner_id, product_id, units, mfg_date, expiry_date, source, reorder_order_id, created_at
                FROM product_batches
                WHERE shop_owner_id = ?
                  AND product_id = ?
                  AND units > 0
                  AND expiry_date IS NOT NULL
                ORDER BY expiry_date ASC, id ASC
                LIMIT 1
            ");
            $stmt->execute([$ownerId, $productId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (PDOException $e) {
            return null;
        }
    }

    /**
     * Recomputes products.expiry_date / mfg_date from the nearest dated batch (or NULL if none).
     * Also closes any active offer whose end_date does not match nearest expiry - 1 (or if no nearest batch / expired).
     */
    public static function syncProduct(PDO $pdo, int $ownerId, int $productId): ?array {
        try {
            $hasAnyStmt = $pdo->prepare("SELECT 1 FROM product_batches WHERE shop_owner_id = ? AND product_id = ? LIMIT 1");
            $hasAnyStmt->execute([$ownerId, $productId]);
            $hasAnyBatch = (bool)$hasAnyStmt->fetchColumn();
        } catch (PDOException $e) {
            return null;
        }

        if (!$hasAnyBatch) {
            // Product has never had batch rows (e.g. legacy/unmigrated test row): do not wipe products.expiry_date
            return null;
        }

        $nearest = self::nearestBatch($pdo, $ownerId, $productId);

        if ($nearest !== null) {
            $newMfg = $nearest['mfg_date'] ?? null;
            $newExp = $nearest['expiry_date'];
            $upd = $pdo->prepare("
                UPDATE products
                SET mfg_date = ?, expiry_date = ?
                WHERE id = ? AND shop_owner_id = ?
            ");
            $upd->execute([$newMfg, $newExp, $productId, $ownerId]);

            // Close any active offer whose end_date != expectedEndDate(nearest expiry) or if nearest is expired
            $todayDt = ExpiryHelper::todayInKolkata();
            $todayStr = $todayDt->format('Y-m-d');

            // Complete any batch-tied active offers whose batch is gone, 0 units, expired, or date changed
            $actStmt = $pdo->prepare("
                SELECT po.id, po.batch_id, po.end_date
                FROM product_offers po
                WHERE po.shop_owner_id = ? AND po.product_id = ? AND po.status = 'active'
            ");
            $actStmt->execute([$ownerId, $productId]);
            foreach ($actStmt->fetchAll(PDO::FETCH_ASSOC) as $ao) {
                if ($ao['batch_id'] !== null) {
                    $bChk = $pdo->prepare("SELECT units, expiry_date FROM product_batches WHERE id = ? AND shop_owner_id = ? LIMIT 1");
                    $bChk->execute([(int)$ao['batch_id'], $ownerId]);
                    $bRow = $bChk->fetch(PDO::FETCH_ASSOC);
                    $bUnits = $bRow ? (int)$bRow['units'] : 0;
                    $bExp = $bRow ? ($bRow['expiry_date'] ?? null) : null;
                    $isExpiredOrGone = !$bRow || $bUnits <= 0 || !$bExp || $bExp < $todayStr;
                    $dateChanged = !$isExpiredOrGone && (OfferHelper::expectedEndDate($bExp, $todayDt) !== (string)$ao['end_date']);
                    if ($isExpiredOrGone || $dateChanged) {
                        $pdo->prepare("UPDATE product_offers SET status = 'completed' WHERE id = ?")->execute([(int)$ao['id']]);
                    }
                } else {
                    $expDt = DateTimeImmutable::createFromFormat('!Y-m-d', $newExp, new DateTimeZone('Asia/Kolkata'));
                    if (!$expDt || (int)$todayDt->diff($expDt)->format('%r%a') < 0) {
                        $pdo->prepare("UPDATE product_offers SET status = 'completed' WHERE id = ?")->execute([(int)$ao['id']]);
                    } else {
                        $expectedEnd = OfferHelper::expectedEndDate($newExp, $todayDt);
                        if ((string)$ao['end_date'] !== $expectedEnd) {
                            $pdo->prepare("UPDATE product_offers SET status = 'completed' WHERE id = ?")->execute([(int)$ao['id']]);
                        }
                    }
                }
            }
        } else {
            $upd = $pdo->prepare("
                UPDATE products
                SET mfg_date = NULL, expiry_date = NULL
                WHERE id = ? AND shop_owner_id = ?
            ");
            $upd->execute([$productId, $ownerId]);
            OfferHelper::completeActiveOffersForProduct($pdo, $ownerId, $productId);
        }

        return $nearest;
    }

    /**
     * Adds a dated batch (or merges units into an existing batch with the same expiry_date).
     * Batches track dated stock only; if $expiry is empty/null, no batch row is created.
     */
    public static function addBatch(
        PDO $pdo,
        int $ownerId,
        int $productId,
        int $units,
        ?string $mfg,
        ?string $expiry,
        string $source = 'manual',
        ?int $orderId = null
    ): ?array {
        if ($units <= 0) {
            return null;
        }

        $hasMfg = ($mfg !== null && trim($mfg) !== '');
        $hasExp = ($expiry !== null && trim($expiry) !== '');
        $v = ExpiryHelper::validateDates($mfg, $expiry, null, null, $hasMfg, $hasExp);
        if (!$v['ok']) {
            throw new InvalidArgumentException($v['error'] ?? 'Invalid batch dates.');
        }

        $cleanMfg = $v['mfg_date'];
        $cleanExp = $v['expiry_date'];
        if ($cleanExp === null) {
            // Undated stock is not stored in product_batches
            return null;
        }

        $allowedSources = ['migration', 'add', 'receive', 'import', 'manual'];
        if (!in_array($source, $allowedSources, true)) {
            $source = 'manual';
        }

        $findStmt = $pdo->prepare("
            SELECT id, units, mfg_date, expiry_date, source, reorder_order_id, created_at
            FROM product_batches
            WHERE shop_owner_id = ? AND product_id = ? AND expiry_date = ?
            ORDER BY id ASC
            LIMIT 1
            FOR UPDATE
        ");
        $findStmt->execute([$ownerId, $productId, $cleanExp]);
        $existing = $findStmt->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            $batchId = (int)$existing['id'];
            $mergedMfg = $cleanMfg ?? ($existing['mfg_date'] ?? null);
            $updStmt = $pdo->prepare("
                UPDATE product_batches
                SET units = units + ?, mfg_date = ?
                WHERE id = ? AND shop_owner_id = ?
            ");
            $updStmt->execute([$units, $mergedMfg, $batchId, $ownerId]);
        } else {
            $insStmt = $pdo->prepare("
                INSERT INTO product_batches (shop_owner_id, product_id, units, mfg_date, expiry_date, source, reorder_order_id)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $insStmt->execute([$ownerId, $productId, $units, $cleanMfg, $cleanExp, $source, $orderId]);
            $batchId = (int)$pdo->lastInsertId();
        }

        self::syncProduct($pdo, $ownerId, $productId);

        $outStmt = $pdo->prepare("SELECT * FROM product_batches WHERE id = ? LIMIT 1");
        $outStmt->execute([$batchId]);
        return $outStmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Deducts $qty from batches in priority order:
     *   (a) dated NON-expired batches (expiry_date >= today), earliest expiry_date first (ties lowest id)
     *   (b) undated stock (no batch row change)
     *   (c) EXPIRED batches last, only if qty exceeds non-expired + undated stock.
     * Must be called inside the caller's transaction after products.units has been reduced by $qty.
     */
    public static function deductFifo(PDO $pdo, int $ownerId, int $productId, int $qty, ?DateTimeImmutable $today = null): array {
        if ($qty <= 0) {
            return [];
        }

        $todayStr = ($today ?? ExpiryHelper::todayInKolkata())->format('Y-m-d');

        try {
            $stmt = $pdo->prepare("
                SELECT id, units, expiry_date
                FROM product_batches
                WHERE shop_owner_id = ?
                  AND product_id = ?
                  AND units > 0
                  AND expiry_date IS NOT NULL
                ORDER BY expiry_date ASC, id ASC
                FOR UPDATE
            ");
            $stmt->execute([$ownerId, $productId]);
            $batches = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }

        $freshBatches = [];
        $expiredBatches = [];
        $sumAllDated = 0;
        foreach ($batches as $b) {
            $sumAllDated += (int)$b['units'];
            if ((string)$b['expiry_date'] >= $todayStr) {
                $freshBatches[] = $b;
            } else {
                $expiredBatches[] = $b;
            }
        }

        $remaining = $qty;
        $allocations = [];
        $upd = $pdo->prepare("UPDATE product_batches SET units = units - ? WHERE id = ? AND shop_owner_id = ?");

        // (a) Non-expired batches, nearest expiry first
        foreach ($freshBatches as $b) {
            if ($remaining <= 0) {
                break;
            }
            $bUnits = (int)$b['units'];
            if ($bUnits <= 0) {
                continue;
            }
            $take = min($remaining, $bUnits);
            $upd->execute([$take, (int)$b['id'], $ownerId]);
            $allocations[] = [
                'batch_id' => (int)$b['id'],
                'qty' => $take,
                'quantity' => $take,
                'expiry_date' => $b['expiry_date'],
                'expired' => false,
            ];
            $remaining -= $take;
            $sumAllDated -= $take;
        }

        // (b) Undated stock is absorbed implicitly by products.units having already been reduced;
        // (c) Only deduct from expired batches if remaining dated batches exceed products.units
        $needFromExpired = 0;
        if ($remaining > 0 && !empty($expiredBatches)) {
            $pStmt = $pdo->prepare("SELECT units FROM products WHERE id = ? AND shop_owner_id = ? LIMIT 1");
            $pStmt->execute([$productId, $ownerId]);
            $currentProductUnits = max(0, (int)$pStmt->fetchColumn());
            $needFromExpired = min($remaining, max(0, $sumAllDated - $currentProductUnits));
        }

        $undatedQty = max(0, $remaining - $needFromExpired);
        if ($undatedQty > 0) {
            $allocations[] = [
                'batch_id' => null,
                'qty' => $undatedQty,
                'quantity' => $undatedQty,
                'expiry_date' => null,
                'expired' => false,
            ];
        }

        if ($needFromExpired > 0) {
            $expRem = $needFromExpired;
            foreach ($expiredBatches as $b) {
                if ($expRem <= 0) {
                    break;
                }
                $bUnits = (int)$b['units'];
                if ($bUnits <= 0) {
                    continue;
                }
                $take = min($expRem, $bUnits);
                $upd->execute([$take, (int)$b['id'], $ownerId]);
                $allocations[] = [
                    'batch_id' => (int)$b['id'],
                    'qty' => $take,
                    'quantity' => $take,
                    'expiry_date' => $b['expiry_date'],
                    'expired' => true,
                ];
                $expRem -= $take;
            }
        }

        self::syncProduct($pdo, $ownerId, $productId);
        return $allocations;
    }

    /**
     * Read-only FIFO allocation preview matching deductFifo order:
     *   (a) dated non-expired batches, nearest expiry first
     *   (b) undated stock
     *   (c) expired batches last
     *
     * @return array<int, array{batch_id:?int, qty:int, quantity:int, expiry_date:?string, expired:bool}>
     */
    public static function previewFifo(PDO $pdo, int $ownerId, int $productId, int $qty, ?DateTimeImmutable $today = null): array {
        if ($qty <= 0) {
            return [];
        }

        $todayStr = ($today ?? ExpiryHelper::todayInKolkata())->format('Y-m-d');

        $pStmt = $pdo->prepare("SELECT units FROM products WHERE id = ? AND shop_owner_id = ? LIMIT 1");
        $pStmt->execute([$productId, $ownerId]);
        $productUnits = max(0, (int)$pStmt->fetchColumn());

        try {
            $stmt = $pdo->prepare("
                SELECT id, units, expiry_date
                FROM product_batches
                WHERE shop_owner_id = ?
                  AND product_id = ?
                  AND units > 0
                  AND expiry_date IS NOT NULL
                ORDER BY expiry_date ASC, id ASC
            ");
            $stmt->execute([$ownerId, $productId]);
            $batches = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [[
                'batch_id' => null,
                'qty' => $qty,
                'quantity' => $qty,
                'expiry_date' => null,
                'expired' => false,
            ]];
        }

        $freshBatches = [];
        $expiredBatches = [];
        $sumAllDated = 0;
        foreach ($batches as $b) {
            $sumAllDated += (int)$b['units'];
            if ((string)$b['expiry_date'] >= $todayStr) {
                $freshBatches[] = $b;
            } else {
                $expiredBatches[] = $b;
            }
        }

        $undatedStock = max(0, $productUnits - $sumAllDated);
        $remaining = $qty;
        $allocations = [];

        // (a) Non-expired batches
        foreach ($freshBatches as $b) {
            if ($remaining <= 0) break;
            $bUnits = (int)$b['units'];
            if ($bUnits <= 0) continue;
            $take = min($remaining, $bUnits);
            $allocations[] = [
                'batch_id' => (int)$b['id'],
                'qty' => $take,
                'quantity' => $take,
                'expiry_date' => $b['expiry_date'],
                'expired' => false,
            ];
            $remaining -= $take;
        }

        // (b) Undated stock
        if ($remaining > 0 && $undatedStock > 0) {
            $takeUndated = min($remaining, $undatedStock);
            $allocations[] = [
                'batch_id' => null,
                'qty' => $takeUndated,
                'quantity' => $takeUndated,
                'expiry_date' => null,
                'expired' => false,
            ];
            $remaining -= $takeUndated;
        }

        // (c) Expired batches last
        if ($remaining > 0) {
            foreach ($expiredBatches as $b) {
                if ($remaining <= 0) break;
                $bUnits = (int)$b['units'];
                if ($bUnits <= 0) continue;
                $take = min($remaining, $bUnits);
                $allocations[] = [
                    'batch_id' => (int)$b['id'],
                    'qty' => $take,
                    'quantity' => $take,
                    'expiry_date' => $b['expiry_date'],
                    'expired' => true,
                ];
                $remaining -= $take;
            }
        }

        // Any excess beyond physical stock in preview is treated as normal undated
        if ($remaining > 0) {
            $allocations[] = [
                'batch_id' => null,
                'qty' => $remaining,
                'quantity' => $remaining,
                'expiry_date' => null,
                'expired' => false,
            ];
        }

        return $allocations;
    }

    /**
     * Reduces stock for manual decreases: undated stock first, then dated batches oldest first.
     * Pass $newProductUnits (the product's new total units after the decrease) to enforce the
     * invariant SUM(batch units) <= products.units.
     */
    public static function reduceManual(PDO $pdo, int $ownerId, int $productId, int $delta, ?int $newProductUnits = null): array {
        if ($delta <= 0) {
            return [];
        }

        if ($newProductUnits === null) {
            $pStmt = $pdo->prepare("SELECT units FROM products WHERE id = ? AND shop_owner_id = ? LIMIT 1");
            $pStmt->execute([$productId, $ownerId]);
            $newProductUnits = max(0, (int)$pStmt->fetchColumn());
        } else {
            $newProductUnits = max(0, $newProductUnits);
        }

        try {
            $stmt = $pdo->prepare("
                SELECT id, units, expiry_date
                FROM product_batches
                WHERE shop_owner_id = ?
                  AND product_id = ?
                  AND units > 0
                  AND expiry_date IS NOT NULL
                ORDER BY expiry_date ASC, id ASC
                FOR UPDATE
            ");
            $stmt->execute([$ownerId, $productId]);
            $batches = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }

        $sumDated = 0;
        foreach ($batches as $b) {
            $sumDated += (int)$b['units'];
        }

        // Only the portion that exceeds newProductUnits (equivalently delta minus undated stock) comes from dated batches
        $toDeductFromBatches = max(0, $sumDated - $newProductUnits);
        $toDeductFromBatches = min($toDeductFromBatches, $delta);
        if ($sumDated > $newProductUnits && $toDeductFromBatches < ($sumDated - $newProductUnits)) {
            $toDeductFromBatches = $sumDated - $newProductUnits;
        }

        $allocations = [];
        $remaining = $toDeductFromBatches;
        $upd = $pdo->prepare("UPDATE product_batches SET units = units - ? WHERE id = ? AND shop_owner_id = ?");

        foreach ($batches as $b) {
            if ($remaining <= 0) {
                break;
            }
            $bUnits = (int)$b['units'];
            if ($bUnits <= 0) {
                continue;
            }
            $take = min($remaining, $bUnits);
            $upd->execute([$take, (int)$b['id'], $ownerId]);
            $allocations[] = [
                'batch_id' => (int)$b['id'],
                'quantity' => $take,
                'expiry_date' => $b['expiry_date'],
            ];
            $remaining -= $take;
        }

        self::syncProduct($pdo, $ownerId, $productId);
        return $allocations;
    }

    /**
     * Returns all expired batches with units > 0 for a product, ordered oldest first.
     */
    public static function expiredBatches(PDO $pdo, int $ownerId, int $productId, ?DateTimeImmutable $today = null): array {
        try {
            $todayStr = ($today ?? ExpiryHelper::todayInKolkata())->format('Y-m-d');
            $stmt = $pdo->prepare("
                SELECT id, shop_owner_id, product_id, units, mfg_date, expiry_date, source, reorder_order_id, created_at
                FROM product_batches
                WHERE shop_owner_id = ?
                  AND product_id = ?
                  AND units > 0
                  AND expiry_date IS NOT NULL
                  AND expiry_date < ?
                ORDER BY expiry_date ASC, id ASC
            ");
            $stmt->execute([$ownerId, $productId, $todayStr]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Returns active dated batches (units > 0) formatted for get_product_detail.php.
     */
    public static function getBatchesForProduct(PDO $pdo, int $ownerId, int $productId, ?DateTimeImmutable $today = null): array {
        try {
            $todayDt = $today ?? ExpiryHelper::todayInKolkata();
            $stmt = $pdo->prepare("
                SELECT id, units, mfg_date, expiry_date
                FROM product_batches
                WHERE shop_owner_id = ?
                  AND product_id = ?
                  AND units > 0
                  AND expiry_date IS NOT NULL
                ORDER BY expiry_date ASC, id ASC
            ");
            $stmt->execute([$ownerId, $productId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }

        $out = [];
        foreach ($rows as $r) {
            $u = (int)$r['units'];
            $meta = ExpiryHelper::compute($r['mfg_date'] ?? null, $r['expiry_date'] ?? null, $todayDt, $u);
            $out[] = [
                'id' => (int)$r['id'],
                'units' => $u,
                'mfg_date' => $meta['mfg_date'],
                'expiry_date' => $meta['expiry_date'],
                'expiry_status' => $meta['expiry_status'],
                'days_left' => $meta['days_to_expiry'],
            ];
        }
        return $out;
    }

    /**
     * Returns a map of product_id => nearest_batch_units for products that have dated batches with units > 0.
     */
    public static function getNearestBatchUnitsMap(PDO $pdo, int $ownerId, array $productIds = []): array {
        try {
            if (!empty($productIds)) {
                $ids = array_values(array_unique(array_map('intval', $productIds)));
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $sql = "
                    SELECT product_id, units
                    FROM product_batches
                    WHERE shop_owner_id = ?
                      AND product_id IN ({$placeholders})
                      AND units > 0
                      AND expiry_date IS NOT NULL
                    ORDER BY product_id ASC, expiry_date ASC, id ASC
                ";
                $stmt = $pdo->prepare($sql);
                $stmt->execute(array_merge([$ownerId], $ids));
            } else {
                $stmt = $pdo->prepare("
                    SELECT product_id, units
                    FROM product_batches
                    WHERE shop_owner_id = ?
                      AND units > 0
                      AND expiry_date IS NOT NULL
                    ORDER BY product_id ASC, expiry_date ASC, id ASC
                ");
                $stmt->execute([$ownerId]);
            }
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }

        $map = [];
        foreach ($rows as $r) {
            $pid = (int)$r['product_id'];
            if (!isset($map[$pid])) {
                $map[$pid] = (int)$r['units'];
            }
        }
        return $map;
    }

    /**
     * Returns a map of product_id => total expired batch units for products with expired batches (units > 0).
     */
    public static function getExpiredBatchUnitsMap(PDO $pdo, int $ownerId, ?DateTimeImmutable $today = null): array {
        try {
            $todayStr = ($today ?? ExpiryHelper::todayInKolkata())->format('Y-m-d');
            $stmt = $pdo->prepare("
                SELECT product_id, COALESCE(SUM(units), 0) AS expired_units
                FROM product_batches
                WHERE shop_owner_id = ?
                  AND units > 0
                  AND expiry_date IS NOT NULL
                  AND expiry_date < ?
                GROUP BY product_id
            ");
            $stmt->execute([$ownerId, $todayStr]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r['product_id']] = (int)$r['expired_units'];
        }
        return $map;
    }

    /**
     * Returns usable_units, expired_units, and total_units per product_id.
     * usable_units = MAX(0, products.units - SUM(expired batch units)).
     *
     * @return array<int, array{usable_units:int, expired_units:int, total_units:int}>
     */
    public static function usableUnitsMap(PDO $pdo, int $ownerId, array $productIds = [], ?DateTimeImmutable $today = null): array {
        $todayDt = $today ?? ExpiryHelper::todayInKolkata();
        $expiredMap = self::getExpiredBatchUnitsMap($pdo, $ownerId, $todayDt);

        if (!empty($productIds)) {
            $ids = array_values(array_unique(array_filter(array_map('intval', $productIds), fn($id) => $id > 0)));
            if (empty($ids)) {
                return [];
            }
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("SELECT id, units FROM products WHERE shop_owner_id = ? AND id IN ({$placeholders})");
            $stmt->execute(array_merge([$ownerId], $ids));
        } else {
            $stmt = $pdo->prepare("SELECT id, units FROM products WHERE shop_owner_id = ?");
            $stmt->execute([$ownerId]);
        }

        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $pid = (int)$r['id'];
            $total = max(0, (int)$r['units']);
            $exp = min($total, max(0, (int)($expiredMap[$pid] ?? 0)));
            $usable = max(0, $total - $exp);
            $out[$pid] = [
                'usable_units' => $usable,
                'expired_units' => $exp,
                'total_units' => $total,
            ];
        }
        return $out;
    }

    /**
     * Returns usable_units, expired_units, and total_units for a single product.
     *
     * @return array{usable_units:int, expired_units:int, total_units:int}
     */
    public static function usableUnitsForProduct(PDO $pdo, int $ownerId, int $productId, ?DateTimeImmutable $today = null): array {
        $map = self::usableUnitsMap($pdo, $ownerId, [$productId], $today);
        return $map[$productId] ?? ['usable_units' => 0, 'expired_units' => 0, 'total_units' => 0];
    }
}
