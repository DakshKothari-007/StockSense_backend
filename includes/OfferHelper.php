<?php

date_default_timezone_set('Asia/Kolkata');

require_once __DIR__ . '/ExpiryHelper.php';
require_once __DIR__ . '/ExpiryPlanner.php';

class OfferHelper {
    public const ALLOWED_PLANS = ['gentle', 'balanced', 'aggressive'];

    public static function computeOfferPrice(float $currentPrice, ?float $costPrice, int $pct): float {
        $offerPrice = ($currentPrice > 0)
            ? (float)round($currentPrice * (1.0 - ($pct / 100.0)))
            : 0.0;
        $hasCost = ($costPrice !== null && $costPrice > 0.0);
        if ($hasCost && $currentPrice >= $costPrice && $offerPrice < $costPrice) {
            $offerPrice = $costPrice;
        }
        return round($offerPrice, 2);
    }

    public static function completeActiveOffersForProduct(PDO $pdo, int $shopOwnerId, int $productId): void {
        $stmt = $pdo->prepare("
            UPDATE product_offers
            SET status = 'completed'
            WHERE shop_owner_id = ? AND product_id = ? AND status = 'active'
        ");
        $stmt->execute([$shopOwnerId, $productId]);
    }

    public static function expectedEndDate(string $expiryDate, DateTimeImmutable $todayDt): string {
        $tz = new DateTimeZone('Asia/Kolkata');
        $expDt = DateTimeImmutable::createFromFormat('!Y-m-d', $expiryDate, $tz);
        if (!$expDt) {
            return $expiryDate;
        }
        $days = (int)$todayDt->diff($expDt)->format('%r%a');
        return ($days > 0) ? $expDt->modify('-1 day')->format('Y-m-d') : $expDt->format('Y-m-d');
    }

    /**
     * Evaluates whether a product has a currently valid active offer for $today.
     * Automatically marks stale/mismatched/expired offers as 'completed'.
     */
    public static function activeOfferFor(
        PDO $pdo,
        int $shopOwnerId,
        array $product,
        ?DateTimeImmutable $today = null
    ): ?array {
        $productId = (int)($product['id'] ?? 0);
        if ($productId <= 0) {
            return null;
        }

        try {
            $stmt = $pdo->prepare("
                SELECT id, batch_id, plan_type, start_date, end_date, schedule_json, status
                FROM product_offers
                WHERE shop_owner_id = ? AND product_id = ? AND status = 'active'
                ORDER BY id DESC
                LIMIT 1
            ");
            $stmt->execute([$shopOwnerId, $productId]);
            $offer = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return null;
        }
        if (!$offer) {
            return null;
        }

        $todayDt = $today ?? ExpiryHelper::todayInKolkata();
        $todayStr = $todayDt->format('Y-m-d');
        $tz = new DateTimeZone('Asia/Kolkata');

        $offerBatchId = $offer['batch_id'] !== null ? (int)$offer['batch_id'] : null;
        $batchUnits = (int)($product['units'] ?? 0);
        $expiryDate = isset($product['expiry_date']) ? trim((string)$product['expiry_date']) : '';

        if ($offerBatchId !== null) {
            try {
                $bStmt = $pdo->prepare("
                    SELECT id, units, expiry_date
                    FROM product_batches
                    WHERE id = ? AND shop_owner_id = ? AND product_id = ?
                    LIMIT 1
                ");
                $bStmt->execute([$offerBatchId, $shopOwnerId, $productId]);
                $bRow = $bStmt->fetch(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                $bRow = false;
            }
            if (!$bRow || (int)$bRow['units'] <= 0 || empty($bRow['expiry_date'])) {
                self::completeActiveOffersForProduct($pdo, $shopOwnerId, $productId);
                return null;
            }
            $batchUnits = (int)$bRow['units'];
            $expiryDate = trim((string)$bRow['expiry_date']);
        } else {
            if ($batchUnits <= 0) {
                return null;
            }
            if ($expiryDate === '') {
                self::completeActiveOffersForProduct($pdo, $shopOwnerId, $productId);
                return null;
            }
        }

        $expDt = DateTimeImmutable::createFromFormat('!Y-m-d', $expiryDate, $tz);
        if (!$expDt) {
            self::completeActiveOffersForProduct($pdo, $shopOwnerId, $productId);
            return null;
        }

        $daysToExpiry = (int)$todayDt->diff($expDt)->format('%r%a');
        if ($daysToExpiry < 0) {
            self::completeActiveOffersForProduct($pdo, $shopOwnerId, $productId);
            return null;
        }

        $expectedEnd = ($daysToExpiry > 0)
            ? $expDt->modify('-1 day')->format('Y-m-d')
            : $expDt->format('Y-m-d');

        if ((string)$offer['end_date'] !== $expectedEnd) {
            self::completeActiveOffersForProduct($pdo, $shopOwnerId, $productId);
            return null;
        }

        if ($todayStr > (string)$offer['end_date']) {
            self::completeActiveOffersForProduct($pdo, $shopOwnerId, $productId);
            return null;
        }

        if ($todayStr < (string)$offer['start_date']) {
            return null;
        }

        $schedule = json_decode((string)$offer['schedule_json'], true);
        if (!is_array($schedule)) {
            return null;
        }

        $todayPct = null;
        foreach ($schedule as $entry) {
            if (is_array($entry) && (string)($entry['date'] ?? '') === $todayStr) {
                $todayPct = (int)($entry['pct'] ?? 0);
                break;
            }
        }
        if ($todayPct === null) {
            return null;
        }

        $currentPrice = round((float)($product['price'] ?? 0.0), 2);
        $costPrice = isset($product['cost_price']) && $product['cost_price'] !== null
            ? (float)$product['cost_price']
            : null;
        $offerPrice = self::computeOfferPrice($currentPrice, $costPrice, $todayPct);
        if ($currentPrice <= 0.0 || $offerPrice >= $currentPrice) {
            return null;
        }
        $effectivePct = (int)round((($currentPrice - $offerPrice) / $currentPrice) * 100.0);

        return [
            'offer_id' => (int)$offer['id'],
            'batch_id' => $offerBatchId,
            'plan_type' => (string)$offer['plan_type'],
            'pct' => $effectivePct,
            'offer_price' => $offerPrice,
            'original_price' => $currentPrice,
            'ends_on' => (string)$offer['end_date'],
            'batch_units' => $batchUnits,
            'applies_to_units' => $batchUnits,
            'batch_expiry_date' => $expiryDate,
        ];
    }

    /**
     * Starts an offer plan for a product using ExpiryPlanner's schedule rules.
     *
     * @return array{ok:bool, code?:int, error?:string, offer?:array}
     */
    public static function startOffer(
        PDO $pdo,
        int $shopOwnerId,
        array $product,
        string $planType,
        ?DateTimeImmutable $today = null
    ): array {
        $planType = strtolower(trim($planType));
        if (!in_array($planType, self::ALLOWED_PLANS, true)) {
            return ['ok' => false, 'code' => 422, 'error' => 'plan_type must be gentle, balanced, or aggressive.'];
        }

        $productId = (int)($product['id'] ?? 0);
        $totalUnits = (int)($product['units'] ?? 0);
        if ($totalUnits <= 0) {
            return ['ok' => false, 'code' => 422, 'error' => 'Cannot start an offer on a product with 0 units in stock.'];
        }

        $todayDt = $today ?? ExpiryHelper::todayInKolkata();
        $todayStr = $todayDt->format('Y-m-d');
        $tz = new DateTimeZone('Asia/Kolkata');

        $offerBatchId = null;
        $batchUnits = $totalUnits;
        $batchMfgDate = $product['mfg_date'] ?? null;
        $expiryDate = isset($product['expiry_date']) ? trim((string)$product['expiry_date']) : '';

        // Check product_batches: tie to nearest non-expired dated batch; reject if nearest dated batch is expired or none
        $hasBatchTable = true;
        $anyBatchRow = false;
        $nearestBatch = null;
        try {
            $anyStmt = $pdo->prepare("SELECT 1 FROM product_batches WHERE shop_owner_id = ? AND product_id = ? LIMIT 1");
            $anyStmt->execute([$shopOwnerId, $productId]);
            $anyBatchRow = (bool)$anyStmt->fetchColumn();

            $nbStmt = $pdo->prepare("
                SELECT id, units, mfg_date, expiry_date
                FROM product_batches
                WHERE shop_owner_id = ? AND product_id = ? AND units > 0 AND expiry_date IS NOT NULL
                ORDER BY expiry_date ASC, id ASC
                LIMIT 1
            ");
            $nbStmt->execute([$shopOwnerId, $productId]);
            $nearestBatch = $nbStmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (PDOException $e) {
            $hasBatchTable = false;
        }

        if ($hasBatchTable) {
            if ($nearestBatch !== null) {
                $nbExp = trim((string)$nearestBatch['expiry_date']);
                if ($nbExp < $todayStr) {
                    return ['ok' => false, 'code' => 422, 'error' => 'Cannot start an offer when the nearest dated batch is expired.'];
                }
                $offerBatchId = (int)$nearestBatch['id'];
                $batchUnits = (int)$nearestBatch['units'];
                $batchMfgDate = $nearestBatch['mfg_date'] ?? $batchMfgDate;
                $expiryDate = $nbExp;
            } elseif ($anyBatchRow) {
                return ['ok' => false, 'code' => 422, 'error' => 'Product has no active dated batch.'];
            }
        }

        if ($expiryDate === '') {
            return ['ok' => false, 'code' => 422, 'error' => 'Product has no expiry date.'];
        }

        $expDt = DateTimeImmutable::createFromFormat('!Y-m-d', $expiryDate, $tz);
        if (!$expDt) {
            return ['ok' => false, 'code' => 422, 'error' => 'Invalid product expiry date.'];
        }

        $daysToExpiry = (int)$todayDt->diff($expDt)->format('%r%a');
        if ($daysToExpiry < 0) {
            return ['ok' => false, 'code' => 422, 'error' => 'Cannot start an offer on an expired product.'];
        }

        // Clean up any stale active offer first, and reject if one is genuinely active
        $existingActive = self::activeOfferFor($pdo, $shopOwnerId, $product, $todayDt);
        if ($existingActive !== null) {
            return ['ok' => false, 'code' => 409, 'error' => 'An offer plan is already active for this product.'];
        }

        $price = (float)($product['price'] ?? 0.0);
        $costRaw = $product['cost_price'] ?? null;
        $hasCost = ($costRaw !== null && (float)$costRaw > 0.0);
        $costPrice = $hasCost ? (float)$costRaw : 0.0;

        $batchProduct = array_merge($product, [
            'units' => $batchUnits,
            'total_units' => $totalUnits,
            'batch_units' => $batchUnits,
            'mfg_date' => $batchMfgDate,
            'expiry_date' => $expiryDate,
        ]);

        $avgDaily = ExpiryPlanner::getProductVelocity($pdo, $shopOwnerId, $productId);
        $planArray = ExpiryPlanner::buildForProductArray($batchProduct, $avgDaily, [], $todayDt);

        if (!empty($planArray['plans'][$planType]['rows'])) {
            $rawRows = $planArray['plans'][$planType]['rows'];
        } else {
            // Fallback for on_track products using the exact same ExpiryPlanner formula
            $marginCap = $hasCost && $price > 0
                ? max(0, (int)floor((($price - $costPrice) / $price) * 100.0) - 5)
                : 15;
            $basePeak = $planType === 'gentle' ? 10 : ($planType === 'balanced' ? 15 : 20);
            $peak = min($basePeak, $marginCap);
            $rawRows = ExpiryPlanner::buildPlanRows($todayDt, $daysToExpiry, $peak, $price, $costPrice, $hasCost);
        }

        $rowPrices = array_map(static fn(array $r): float => round((float)($r['offer_price'] ?? $price), 2), $rawRows);
        $endPrice = !empty($rowPrices) ? min($rowPrices) : round($price, 2);
        if ($price <= 0.0 || $endPrice >= round($price, 2)) {
            $fmtNum = static fn(float $v): string => rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
            return [
                'ok' => false,
                'code' => 422,
                'error_code' => 'no_margin',
                'error' => "No margin: cost ₹" . $fmtNum($costPrice) . " is at or near the selling price ₹" . $fmtNum($price),
            ];
        }

        $schedule = [];
        foreach ($rawRows as $r) {
            $pct = (int)($r['discount_pct'] ?? 0);
            if (!empty($r['is_summary']) && !empty($r['end_date'])) {
                $curDt = DateTimeImmutable::createFromFormat('!Y-m-d', (string)$r['date'], $tz);
                $sumEndDt = DateTimeImmutable::createFromFormat('!Y-m-d', (string)$r['end_date'], $tz);
                while ($curDt && $sumEndDt && $curDt <= $sumEndDt) {
                    $schedule[] = ['date' => $curDt->format('Y-m-d'), 'pct' => $pct];
                    $curDt = $curDt->modify('+1 day');
                }
            } else {
                $schedule[] = ['date' => (string)$r['date'], 'pct' => $pct];
            }
        }

        $startDate = $todayDt->format('Y-m-d');
        $endDate = ($daysToExpiry > 0)
            ? $expDt->modify('-1 day')->format('Y-m-d')
            : $todayDt->format('Y-m-d');

        $ins = $pdo->prepare("
            INSERT INTO product_offers (shop_owner_id, product_id, batch_id, plan_type, start_date, end_date, schedule_json, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'active')
        ");
        $ins->execute([
            $shopOwnerId,
            $productId,
            $offerBatchId,
            $planType,
            $startDate,
            $endDate,
            json_encode($schedule),
        ]);
        $offerId = (int)$pdo->lastInsertId();

        $todayPct = (int)($schedule[0]['pct'] ?? 0);
        $offerPrice = self::computeOfferPrice($price, $hasCost ? $costPrice : null, $todayPct);
        $effectiveTodayPct = ($price > 0.0 && $offerPrice < $price)
            ? (int)round((($price - $offerPrice) / $price) * 100.0)
            : 0;

        return [
            'ok' => true,
            'offer' => [
                'offer_id' => $offerId,
                'product_id' => $productId,
                'batch_id' => $offerBatchId,
                'applies_to_units' => $batchUnits,
                'batch_expiry_date' => $expiryDate,
                'plan_type' => $planType,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'ends_on' => $endDate,
                'pct' => $effectiveTodayPct,
                'offer_price' => $offerPrice,
                'original_price' => round($price, 2),
                'status' => 'active',
                'schedule' => $schedule,
            ],
        ];
    }

    /**
     * Lists all currently active offers for a shop with today's pct and price.
     */
    public static function activeOffersForShop(PDO $pdo, int $shopOwnerId, ?DateTimeImmutable $today = null): array {
        $todayDt = $today ?? ExpiryHelper::todayInKolkata();
        $stmt = $pdo->prepare("
            SELECT DISTINCT p.id, p.name, p.sku, p.category, p.price, p.cost_price, p.units, p.mfg_date, p.expiry_date
            FROM product_offers po
            INNER JOIN products p ON po.product_id = p.id AND po.shop_owner_id = p.shop_owner_id
            WHERE po.shop_owner_id = ? AND po.status = 'active'
            ORDER BY p.expiry_date ASC, p.name ASC
        ");
        $stmt->execute([$shopOwnerId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $out = [];
        foreach ($rows as $prod) {
            $active = self::activeOfferFor($pdo, $shopOwnerId, $prod, $todayDt);
            if ($active === null) {
                continue;
            }
            $out[] = array_merge($active, [
                'product_id' => (int)$prod['id'],
                'name' => $prod['name'],
                'sku' => $prod['sku'],
                'category' => $prod['category'],
                'units' => (int)$prod['units'],
                'expiry_date' => $prod['expiry_date'],
            ]);
        }
        return $out;
    }

    /**
     * Formats the daily offers notification summary (max 5 items, then "and N more").
     */
    public static function formatDailyOffersMessage(array $offers): string {
        if (empty($offers)) {
            return '';
        }
        $parts = [];
        $shown = array_slice($offers, 0, 5);
        foreach ($shown as $o) {
            $name = (string)($o['name'] ?? 'Product');
            $pct = (int)($o['pct'] ?? 0);
            $price = (int)round((float)($o['offer_price'] ?? 0));
            $parts[] = "{$name} {$pct}% off ₹{$price}";
        }
        $msg = "Today's offers: " . implode(', ', $parts);
        $extra = count($offers) - count($shown);
        if ($extra > 0) {
            $msg .= " and {$extra} more";
        }
        return $msg;
    }
}
