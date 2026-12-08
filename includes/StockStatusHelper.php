<?php

/**
 * Shared stock status calculation and synchronization helper.
 *
 * Ensures every read endpoint computes the live stock status from (units, min_stock_threshold)
 * while preserving 'Archived' and 'Inactive' statuses, and every write endpoint keeps
 * products.status in sync when units or min_stock_threshold change.
 */
class StockStatusHelper {

    public static function isArchivedOrInactive(?string $storedStatus): bool {
        if ($storedStatus === null || trim($storedStatus) === '') {
            return false;
        }
        return stripos($storedStatus, 'Archived') !== false
            || stripos($storedStatus, 'Inactive') !== false;
    }

    public static function computeStatus(int $units, int $minStockThreshold, ?string $storedStatus = null): string {
        if (self::isArchivedOrInactive($storedStatus)) {
            return trim((string)$storedStatus);
        }
        if ($units <= 0) {
            return 'Out of stock';
        }
        if ($minStockThreshold > 0 && $units <= $minStockThreshold) {
            return 'Low stock · Minimum ' . $minStockThreshold;
        }
        return 'In stock';
    }

    public static function statusColorHex(string $status): int {
        if (stripos($status, 'Out of stock') !== false) {
            return 0xFFDC2626;
        }
        if (stripos($status, 'Low stock') !== false) {
            return 0xFF98621A;
        }
        if (self::isArchivedOrInactive($status)) {
            return 0xFF6B7280;
        }
        return 0x00000000;
    }

    /**
     * Synchronizes products.status in the database for the given product IDs,
     * never overwriting Archived or Inactive rows.
     *
     * @param PDO   $pdo
     * @param int[] $productIds
     */
    public static function syncProductStatuses(PDO $pdo, array $productIds): void {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $productIds), fn($id) => $id > 0)));
        if (empty($cleanIds)) {
            return;
        }

        foreach (array_chunk($cleanIds, 200) as $chunk) {
            $placeholders = implode(',', array_fill(0, count($chunk), '?'));
            $sql = "
                UPDATE products
                SET status = CASE
                    WHEN units <= 0 THEN 'Out of stock'
                    WHEN min_stock_threshold > 0 AND units <= min_stock_threshold THEN CONCAT('Low stock · Minimum ', min_stock_threshold)
                    ELSE 'In stock'
                END
                WHERE id IN ({$placeholders})
                  AND (status IS NULL OR (status NOT LIKE '%Archived%' AND status NOT LIKE '%Inactive%'))
            ";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($chunk);
        }
    }
}
