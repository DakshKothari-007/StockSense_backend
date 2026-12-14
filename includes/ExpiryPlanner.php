<?php

require_once __DIR__ . '/ExpiryHelper.php';
require_once __DIR__ . '/BatchHelper.php';

class ExpiryPlanner {

    public static function getProductVelocity(PDO $pdo, int $shopId, int $productId): float {
        $thirtyDaysAgo = date('Y-m-d H:i:s', strtotime('-30 days'));
        $salesStmt = $pdo->prepare("
            SELECT COALESCE(SUM(si.quantity), 0)
            FROM sales_items si
            INNER JOIN sales s ON si.sale_id = s.id
            WHERE si.product_id = ? AND s.shop_owner_id = ? AND s.sale_date >= ?
        ");
        $salesStmt->execute([$productId, $shopId, $thirtyDaysAgo]);
        $sold30 = (int)$salesStmt->fetchColumn();

        if ($sold30 <= 0) {
            return 0.0;
        }

        $historyStmt = $pdo->prepare("SELECT MIN(sale_date) FROM sales WHERE shop_owner_id = ?");
        $historyStmt->execute([$shopId]);
        $firstSaleDate = $historyStmt->fetchColumn();
        if (!$firstSaleDate) {
            return 0.0;
        }

        $historyDays = max(0.0, (time() - strtotime((string)$firstSaleDate)) / 86400.0);
        $divisor = ($historyDays >= 7.0) ? min(30.0, $historyDays) : 0.0;
        return ($divisor > 0.0) ? round($sold30 / $divisor, 2) : 0.0;
    }

    public static function getTopPairCandidates(
        PDO $pdo,
        int $shopId,
        int $productId,
        ?DateTimeImmutable $today = null
    ): array {
        $todayStr = ($today ?? ExpiryHelper::todayInKolkata())->format('Y-m-d');
        $startDate = date('Y-m-d H:i:s', strtotime('-90 days'));

        $stmt = $pdo->prepare("
            SELECT
                p.id AS product_id,
                p.name,
                p.sku,
                p.price,
                COUNT(DISTINCT si1.sale_id) AS bills_together
            FROM sales_items si1
            INNER JOIN sales_items si2 ON si1.sale_id = si2.sale_id AND si1.product_id <> si2.product_id
            INNER JOIN sales s ON si1.sale_id = s.id
            INNER JOIN products p ON si2.product_id = p.id
            WHERE s.shop_owner_id = ?
              AND s.sale_date >= ?
              AND si1.product_id = ?
              AND p.shop_owner_id = ?
              AND p.units > 0
              AND (p.status IS NULL OR (p.status NOT LIKE '%Archived%' AND p.status NOT LIKE '%Inactive%'))
              AND (p.expiry_date IS NULL OR p.expiry_date >= ?)
            GROUP BY p.id, p.name, p.sku, p.price
            ORDER BY bills_together DESC, p.id ASC
            LIMIT 3
        ");
        $stmt->execute([$shopId, $startDate, $productId, $shopId, $todayStr]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $candidates = [];
        foreach ($rows as $r) {
            $candidates[] = [
                'product_id' => (int)$r['product_id'],
                'name' => $r['name'],
                'sku' => $r['sku'],
                'price' => round((float)$r['price'], 2),
                'bills_together' => (int)$r['bills_together'],
            ];
        }
        return $candidates;
    }

    public static function buildForProduct(
        PDO $pdo,
        int $shopId,
        int $productId,
        ?DateTimeImmutable $today = null
    ): ?array {
        $stmt = $pdo->prepare("
            SELECT id, shop_owner_id, name, sku, category, price, cost_price, units, min_stock_threshold, mfg_date, expiry_date, status, icon_key
            FROM products
            WHERE id = ? AND shop_owner_id = ?
            LIMIT 1
        ");
        $stmt->execute([$productId, $shopId]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$product) {
            return null;
        }

        $todayDt = $today ?? ExpiryHelper::todayInKolkata();
        $nearest = BatchHelper::nearestBatch($pdo, $shopId, $productId);
        $product['total_units'] = max(0, (int)($product['units'] ?? 0));
        if ($nearest !== null) {
            $product['batch_units'] = max(0, (int)$nearest['units']);
            $product['mfg_date'] = $nearest['mfg_date'] ?? null;
            $product['expiry_date'] = $nearest['expiry_date'];
        } else {
            $product['batch_units'] = $product['total_units'];
        }
        $velocity = self::getProductVelocity($pdo, $shopId, $productId);
        $pairs = self::getTopPairCandidates($pdo, $shopId, $productId, $todayDt);

        return self::buildForProductArray($product, $velocity, $pairs, $todayDt);
    }

    public static function buildShopPlan(
        PDO $pdo,
        int $shopId,
        ?DateTimeImmutable $today = null
    ): array {
        $todayDt = $today ?? ExpiryHelper::todayInKolkata();
        $watchEndStr = $todayDt->modify('+' . ExpiryHelper::EXPIRY_WATCH_DAYS . ' days')->format('Y-m-d');

        $stmt = $pdo->prepare("
            SELECT id, shop_owner_id, name, sku, category, price, cost_price, units, min_stock_threshold, mfg_date, expiry_date, status, icon_key
            FROM products
            WHERE shop_owner_id = ?
              AND expiry_date IS NOT NULL
              AND expiry_date <= ?
              AND (status IS NULL OR (status NOT LIKE '%Archived%' AND status NOT LIKE '%Inactive%'))
            ORDER BY expiry_date ASC, id ASC
        ");
        $stmt->execute([$shopId, $watchEndStr]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $offerPlans = [];
        $expiredItems = [];
        $onTrackItems = [];

        $nearestUnitsMap = BatchHelper::getNearestBatchUnitsMap($pdo, $shopId);
        $expiredUnitsMap = BatchHelper::getExpiredBatchUnitsMap($pdo, $shopId, $todayDt);

        foreach ($rows as $row) {
            $totalUnits = (int)$row['units'];
            if ($totalUnits <= 0) {
                continue;
            }
            $pid = (int)$row['id'];
            $velocity = self::getProductVelocity($pdo, $shopId, $pid);
            $expMeta = ExpiryHelper::compute($row['mfg_date'] ?? null, $row['expiry_date'] ?? null, $todayDt);

            if ($expMeta['expiry_status'] === 'expired') {
                $expBatchUnits = $expiredUnitsMap[$pid] ?? ($nearestUnitsMap[$pid] ?? $totalUnits);
                $row['total_units'] = $totalUnits;
                $row['batch_units'] = $expBatchUnits;
                $planData = self::buildForProductArray($row, $velocity, [], $todayDt);
                $expiredItems[] = [
                    'product_id' => $pid,
                    'name' => (string)$planData['facts']['name'],
                    'units' => (int)$planData['facts']['units'],
                    'total_units' => $totalUnits,
                    'batch_units' => $expBatchUnits,
                    'days_left' => (int)$planData['facts']['days_to_expiry'],
                    'expiry_status' => 'expired',
                    'loss_at_cost' => round((float)$planData['loss'], 2),
                    'action' => 'Remove from shelf',
                ];
                continue;
            }

            $row['total_units'] = $totalUnits;
            $row['batch_units'] = $nearestUnitsMap[$pid] ?? $totalUnits;
            $pairs = self::getTopPairCandidates($pdo, $shopId, $pid, $todayDt);
            $planData = self::buildForProductArray($row, $velocity, $pairs, $todayDt);

            if ($planData['status'] === 'on_track') {
                $onTrackItems[] = [
                    'product_id' => $pid,
                    'name' => (string)$planData['facts']['name'],
                    'days_left' => (int)$planData['facts']['days_to_expiry'],
                    'note' => 'no plan',
                ];
                continue;
            }

            $offerPlans[] = $planData;
        }

        // Sort offer plans: urgent first, then value_at_risk desc, then days_left asc
        usort($offerPlans, function (array $a, array $b): int {
            $aUrg = (($a['facts']['expiry_status'] ?? '') === 'urgent') ? 0 : 1;
            $bUrg = (($b['facts']['expiry_status'] ?? '') === 'urgent') ? 0 : 1;
            if ($aUrg !== $bUrg) {
                return $aUrg <=> $bUrg;
            }
            $cmp = ($b['value_at_risk'] <=> $a['value_at_risk']);
            if ($cmp !== 0) {
                return $cmp;
            }
            return ($a['facts']['days_to_expiry'] ?? 9999) <=> ($b['facts']['days_to_expiry'] ?? 9999);
        });

        usort($expiredItems, fn(array $a, array $b): int => ($b['loss_at_cost'] <=> $a['loss_at_cost']) ?: ($a['days_left'] <=> $b['days_left']));

        return [
            'offer_plans' => $offerPlans,
            'expired_items' => $expiredItems,
            'on_track_items' => $onTrackItems,
        ];
    }

    public static function buildForProductArray(
        array $product,
        float $avgDailySales,
        array $pairCandidates = [],
        ?DateTimeImmutable $today = null
    ): array {
        $todayDt = $today ?? ExpiryHelper::todayInKolkata();
        $totalUnits = max(0, (int)($product['total_units'] ?? $product['units'] ?? 0));
        $batchUnits = isset($product['batch_units']) ? max(0, (int)$product['batch_units']) : $totalUnits;
        $units = $batchUnits;
        $price = round((float)($product['price'] ?? 0), 2);
        $costPrice = round((float)($product['cost_price'] ?? 0), 2);
        $hasCost = ($costPrice > 0.0);

        $expMeta = ExpiryHelper::compute(
            $product['mfg_date'] ?? null,
            $product['expiry_date'] ?? null,
            $todayDt
        );
        $daysToExpiry = $expMeta['days_to_expiry'];

        $facts = [
            'product_id' => (int)($product['id'] ?? 0),
            'name' => (string)($product['name'] ?? ''),
            'sku' => (string)($product['sku'] ?? ''),
            'category' => (string)($product['category'] ?? 'General'),
            'units' => $units,
            'total_units' => $totalUnits,
            'batch_units' => $batchUnits,
            'price' => $price,
            'cost_price' => $costPrice,
            'has_cost_price' => $hasCost,
            'mfg_date' => $expMeta['mfg_date'],
            'expiry_date' => $expMeta['expiry_date'],
            'days_to_expiry' => $daysToExpiry,
            'expiry_status' => $expMeta['expiry_status'],
            'shelf_life_used_pct' => $expMeta['shelf_life_used_pct'],
            'avg_daily_sales' => round($avgDailySales, 2),
        ];

        // No expiry date
        if ($daysToExpiry === null) {
            return [
                'facts' => $facts,
                'status' => 'none',
                'action' => null,
                'note' => 'No expiry date set for this product.',
                'expected_sold' => null,
                'at_risk_units' => 0,
                'urgency' => 0.0,
                'value_at_risk' => 0.0,
                'loss' => 0.0,
                'margin_pct' => $hasCost && $price > 0 ? round((($price - $costPrice) / $price) * 100, 1) : null,
                'margin_cap_pct' => null,
                'rule_choice' => null,
                'pair_candidates' => $pairCandidates,
                'plans' => [],
                'needs_ai' => false,
            ];
        }

        // Already expired (D < 0)
        if ($daysToExpiry < 0) {
            $loss = $hasCost ? round($units * $costPrice, 2) : 0.0;
            return [
                'facts' => $facts,
                'status' => 'expired',
                'action' => 'Remove from shelf',
                'note' => 'Product has expired. Remove from shelf immediately.',
                'expected_sold' => 0.0,
                'at_risk_units' => $units,
                'urgency' => ($units > 0 ? 1.0 : 0.0),
                'value_at_risk' => $loss,
                'loss' => $loss,
                'margin_pct' => $hasCost && $price > 0 ? round((($price - $costPrice) / $price) * 100, 1) : null,
                'margin_cap_pct' => null,
                'rule_choice' => null,
                'pair_candidates' => $pairCandidates,
                'plans' => [],
                'needs_ai' => false,
            ];
        }

        $expectedSold = round($avgDailySales * $daysToExpiry, 2);
        $atRiskUnits = ($units > 0) ? max(0, (int)ceil($units - ($avgDailySales * $daysToExpiry))) : 0;
        $urgency = ($units > 0) ? round($atRiskUnits / $units, 4) : 0.0;
        $valueAtRisk = $hasCost ? round($atRiskUnits * $costPrice, 2) : 0.0;

        // Fast seller / zero at-risk units
        if ($atRiskUnits === 0) {
            return [
                'facts' => $facts,
                'status' => 'on_track',
                'action' => null,
                'note' => 'Will sell in time, no offer needed',
                'expected_sold' => $expectedSold,
                'at_risk_units' => 0,
                'urgency' => 0.0,
                'value_at_risk' => 0.0,
                'loss' => 0.0,
                'margin_pct' => $hasCost && $price > 0 ? round((($price - $costPrice) / $price) * 100, 1) : null,
                'margin_cap_pct' => null,
                'rule_choice' => null,
                'pair_candidates' => $pairCandidates,
                'plans' => [],
                'needs_ai' => false,
            ];
        }

        // Margin cap calculation
        $notes = [];
        if ($hasCost && $price > 0) {
            $marginPct = round((($price - $costPrice) / $price) * 100, 1);
            $marginCap = max(0, (int)floor((($price - $costPrice) / $price) * 100) - 5);
        } else {
            $marginPct = null;
            $marginCap = 15;
            $notes[] = 'Add cost price for a safer plan';
        }

        $basePeaks = [
            'gentle' => 10,
            'balanced' => 15,
            'aggressive' => 20,
        ];

        $fmtNum = function (float $v): string {
            $s = number_format($v, 2, '.', '');
            return rtrim(rtrim($s, '0'), '.');
        };

        $plans = [];
        $offerPossible = false;
        foreach ($basePeaks as $planKey => $basePeak) {
            $peak = max(0, min($basePeak, $marginCap));
            $rows = self::buildPlanRows($todayDt, $daysToExpiry, $peak, $price, $costPrice, $hasCost);
            $rowPrices = array_map(static fn(array $r): float => round((float)($r['offer_price'] ?? $price), 2), $rows);
            $endPrice = !empty($rowPrices) ? min($rowPrices) : round($price, 2);
            $effectivePct = ($price > 0.0) ? (int)round((($price - $endPrice) / $price) * 100.0) : 0;
            $canStart = ($price > 0.0 && $endPrice < round($price, 2));
            if ($canStart) {
                $offerPossible = true;
            }
            $noOfferReason = $canStart
                ? null
                : ("No margin: cost ₹" . $fmtNum($costPrice) . " is at or near the selling price ₹" . $fmtNum($price));

            $plans[$planKey] = [
                'key' => $planKey,
                'label' => ucfirst($planKey),
                'base_peak_pct' => $basePeak,
                'peak_discount_pct' => $peak,
                'end_price' => $endPrice,
                'effective_pct' => $effectivePct,
                'can_start' => $canStart,
                'no_offer_reason' => $noOfferReason,
                'was_clamped' => ($hasCost && $peak < $basePeak),
                'stop_selling_date' => $expMeta['expiry_date'],
                'stop_selling_label' => 'Stop selling',
                'rows' => $rows,
            ];
        }

        // Rule choice: urgency < 0.4 gentle, 0.4..0.7 balanced, >= 0.7 aggressive
        if ($urgency < 0.4) {
            $ruleChoice = 'gentle';
        } elseif ($urgency < 0.7) {
            $ruleChoice = 'balanced';
        } else {
            $ruleChoice = 'aggressive';
        }

        return [
            'facts' => $facts,
            'status' => 'offer_needed',
            'action' => null,
            'note' => !empty($notes) ? implode(' ', $notes) : null,
            'expected_sold' => $expectedSold,
            'at_risk_units' => $atRiskUnits,
            'urgency' => $urgency,
            'value_at_risk' => $valueAtRisk,
            'loss' => 0.0,
            'margin_pct' => $marginPct,
            'margin_cap_pct' => $marginCap,
            'rule_choice' => $ruleChoice,
            'pair_candidates' => $pairCandidates,
            'plans' => $plans,
            'offer_possible' => $offerPossible,
            'needs_ai' => true,
        ];
    }

    public static function buildPlanRows(
        DateTimeImmutable $todayDt,
        int $daysToExpiry,
        int $peak,
        float $price,
        float $costPrice,
        bool $hasCost
    ): array {
        $rows = [];

        $makePrice = function (int $discountPct) use ($price, $costPrice, $hasCost): array {
            $offerPrice = ($price > 0) ? (float)round($price * (1.0 - ($discountPct / 100.0))) : 0.0;
            if ($hasCost && $price >= $costPrice && $offerPrice < $costPrice) {
                $offerPrice = $costPrice;
            }
            $profitPerUnit = $hasCost ? round($offerPrice - $costPrice, 2) : null;
            return [round($offerPrice, 2), $profitPerUnit];
        };

        if ($daysToExpiry === 0) {
            [$offerPrice, $profitPerUnit] = $makePrice($peak);
            $rows[] = [
                'is_summary' => false,
                'date' => $todayDt->format('Y-m-d'),
                'days_left' => 0,
                'label' => $todayDt->format('Y-m-d') . ' (final clearance)',
                'discount_pct' => $peak,
                'offer_price' => $offerPrice,
                'profit_per_unit' => $profitPerUnit,
            ];
            return $rows;
        }

        $dailyStartOffset = 0;
        $dailyCount = $daysToExpiry;

        if ($daysToExpiry > 10) {
            $earlyEndOffset = $daysToExpiry - 11;
            $earlyEndDate = $todayDt->modify("+{$earlyEndOffset} days")->format('Y-m-d');
            $earlyDiscount = min(5, $peak);
            [$earlyPrice, $earlyProfit] = $makePrice($earlyDiscount);
            $rows[] = [
                'is_summary' => true,
                'date' => $todayDt->format('Y-m-d'),
                'end_date' => $earlyEndDate,
                'days_left' => $daysToExpiry,
                'label' => "Today to {$earlyEndDate}: {$earlyDiscount}% (early phase)",
                'discount_pct' => $earlyDiscount,
                'offer_price' => $earlyPrice,
                'profit_per_unit' => $earlyProfit,
            ];
            $dailyStartOffset = $daysToExpiry - 10;
            $dailyCount = 10;
        }

        $startDiscount = ($peak < 5) ? $peak : 5;
        $prevDiscount = 0;
        for ($i = 1; $i <= $dailyCount; $i++) {
            if ($dailyCount === 1) {
                $disc = $peak;
            } else {
                $disc = (int)round($startDiscount + (($peak - $startDiscount) * ($i - 1) / ($dailyCount - 1)));
            }
            if ($i > 1 && $disc < $prevDiscount) {
                $disc = $prevDiscount;
            }
            $prevDiscount = $disc;

            $dayOffset = $dailyStartOffset + ($i - 1);
            $dayStr = $todayDt->modify("+{$dayOffset} days")->format('Y-m-d');
            [$offerPrice, $profitPerUnit] = $makePrice($disc);

            $rows[] = [
                'is_summary' => false,
                'date' => $dayStr,
                'days_left' => max(0, $daysToExpiry - $dayOffset),
                'label' => $dayStr,
                'discount_pct' => $disc,
                'offer_price' => $offerPrice,
                'profit_per_unit' => $profitPerUnit,
            ];
        }

        return $rows;
    }
}
