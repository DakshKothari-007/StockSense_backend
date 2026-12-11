<?php

/**
 * StockSense Daily Active Offers Cron Script.
 *
 * For each shop owner with active product offers today, triggers:
 *  - In-app daily offer notification (via notifications_helper.php)
 *  - Push notification (via PushNotifier::send), deduped once per shop per day
 *
 * CLI Flags:
 *   --test=1       Run in test mode (or with --owner_id=ID)
 *   --owner_id=ID  Process only the specified shop_owner_id
 *   --force=1      Bypass daily push_log dedupe
 *
 * Linux cron (8:00 AM IST):
 *   0 8 * * * php /path/to/StockSense_backend/cron/daily_offers.php
 */

date_default_timezone_set('Asia/Kolkata');

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo "Forbidden: CLI execution only.\n";
    exit(1);
}

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../includes/OfferHelper.php";
require_once __DIR__ . "/../includes/PushNotifier.php";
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

$todayStr = date('Y-m-d');
echo "[" . date('Y-m-d H:i:s') . "] Starting StockSense Daily Offers Runner" . ($isTestMode ? " (TEST MODE)" : "") . "...\n";

try {
    if ($filterOwnerId !== null && $filterOwnerId > 0) {
        $stmtOwners = $pdo->prepare("SELECT id, shop_name FROM owner_account WHERE id = ? LIMIT 1");
        $stmtOwners->execute([$filterOwnerId]);
    } else {
        $stmtOwners = $pdo->query("SELECT id, shop_name FROM owner_account ORDER BY id ASC");
    }
    $owners = $stmtOwners->fetchAll(PDO::FETCH_ASSOC);

    $totalSent = 0;
    $totalSkipped = 0;

    foreach ($owners as $owner) {
        $shopId = (int)$owner['id'];
        $shopName = (string)$owner['shop_name'];

        $offers = array_values(array_filter(
            OfferHelper::activeOffersForShop($pdo, $shopId),
            static fn(array $o): bool => (float)($o['offer_price'] ?? 0) < (float)($o['original_price'] ?? 0)
        ));
        if (empty($offers)) {
            $totalSkipped++;
            continue;
        }

        // Refresh/ensure in-app notification state
        get_shop_notifications($pdo, $shopId, ['type' => 'offer']);

        $title = "Today's offers";
        $body = OfferHelper::formatDailyOffersMessage($offers);
        $dedupeKey = $forceSend ? null : "offer:daily:{$shopId}:{$todayStr}";
        $data = [
            'type' => 'offer',
            'date' => $todayStr,
            'count' => (string)count($offers),
        ];

        $res = PushNotifier::send($pdo, $shopId, 'offer', $title, $body, $data, $dedupeKey);
        if (!empty($res['sent'])) {
            echo " + Shop #{$shopId} ('{$shopName}'): {$body} (sent to {$res['tokens_count']} device(s))\n";
            $totalSent++;
        } else {
            $reason = $res['reason'] ?? 'skipped';
            echo " ~ Shop #{$shopId} ('{$shopName}'): {$body} ({$reason})\n";
            $totalSkipped++;
        }
    }

    echo "[" . date('Y-m-d H:i:s') . "] Done. Sent: {$totalSent}, Skipped: {$totalSkipped}\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Daily offers cron failed: " . $e->getMessage() . "\n");
    exit(1);
}
