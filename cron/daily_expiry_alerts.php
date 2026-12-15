<?php

/**
 * StockSense Daily Expiry Alerts Runner.
 *
 * Iterates over EVERY shop owner in `owner_account`, computes expired / urgent / watch counts
 * via notifications_helper.php (`sync_and_trigger_expiry_alerts`), and fires PushNotifier::triggerExpiryAlerts()
 * for shops with expired or urgent products (deduped once per shop per bucket per day in push_log).
 *
 * CLI Flags:
 *   --test=1       Run in test mode (or with --owner_id=ID)
 *   --owner_id=ID  Process only the specified shop_owner_id
 *   --force=1      Clear today's expiry dedupe rows in push_log before sending
 *
 * Linux cron (8:00 AM IST):
 *   0 8 * * * php /path/cron/daily_expiry_alerts.php
 */

date_default_timezone_set('Asia/Kolkata');

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo "Forbidden: CLI execution only.\n";
    exit(1);
}

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../notifications/notifications_helper.php";

$cliParams = [];
if (isset($argv) && is_array($argv)) {
    foreach (array_slice($argv, 1) as $arg) {
        $arg = ltrim($arg, '-');
        if (strpos($arg, '?') !== false) {
            $arg = substr($arg, strpos($arg, '?') + 1);
        }
        parse_str($arg, $parsed);
        $cliParams = array_merge($cliParams, $parsed);
    }
}

$isTestMode = !empty($cliParams['test']) && ($cliParams['test'] == '1' || strtolower((string)$cliParams['test']) === 'true');
$filterOwnerId = !empty($cliParams['owner_id']) ? (int)$cliParams['owner_id'] : null;
$forceSend = !empty($cliParams['force']) && ($cliParams['force'] == '1' || strtolower((string)$cliParams['force']) === 'true');

$todayStr = ExpiryHelper::todayInKolkata()->format('Y-m-d');
echo "[" . date('Y-m-d H:i:s') . "] Starting StockSense Daily Expiry Alerts Runner" . ($isTestMode ? " (TEST MODE)" : "") . "...\n";

try {
    if ($filterOwnerId !== null && $filterOwnerId > 0) {
        $stmtOwners = $pdo->prepare("SELECT id, shop_name FROM owner_account WHERE id = ? LIMIT 1");
        $stmtOwners->execute([$filterOwnerId]);
    } else {
        $stmtOwners = $pdo->query("SELECT id, shop_name FROM owner_account ORDER BY id ASC");
    }
    $owners = $stmtOwners->fetchAll(PDO::FETCH_ASSOC);

    foreach ($owners as $owner) {
        $shopId = (int)$owner['id'];
        $shopName = (string)$owner['shop_name'];

        if ($forceSend) {
            $delStmt = $pdo->prepare("DELETE FROM push_log WHERE shop_id = ? AND dedupe_key IN (?, ?)");
            $delStmt->execute([$shopId, "expiry:expired:{$todayStr}", "expiry:urgent:{$todayStr}"]);
        }

        $res = sync_and_trigger_expiry_alerts($pdo, $shopId, $todayStr);
        $exp = (int)$res['expired_count'];
        $urg = (int)$res['urgent_count'];
        $wat = (int)$res['watch_count'];
        $pushResults = $res['push_results'] ?? [];

        $pushState = 'skipped (no expired/urgent)';
        if (!empty($pushResults)) {
            $parts = [];
            foreach ($pushResults as $bucket => $pRes) {
                if (!empty($pRes['sent'])) {
                    $parts[] = "{$bucket}=sent(" . (int)($pRes['tokens_count'] ?? 0) . ")";
                } else {
                    $parts[] = "{$bucket}=skipped(" . ($pRes['reason'] ?? 'unknown') . ")";
                }
            }
            $pushState = implode(', ', $parts);
        }

        echo "Shop #{$shopId} ('{$shopName}'): expired={$exp}, urgent={$urg}, watch={$wat} | push: {$pushState}\n";
    }

    echo "Done.\n";
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, "Daily expiry alerts failed: " . $e->getMessage() . "\n");
    exit(1);
}
