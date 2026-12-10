<?php

require_once __DIR__ . '/GeminiClient.php';
require_once __DIR__ . '/AiEngine.php';

class AiOfferAdvisor {

    private static function templateReason(string $plan, string $lang): string {
        if ($lang === 'hi') {
            return match ($plan) {
                'aggressive' => 'स्टॉक समाप्त होने से पहले तेज़ बिक्री के लिए आक्रामक छूट योजना चुनी गई है।',
                'balanced' => 'मार्जिन और तेज़ बिक्री के बीच संतुलन रखने के लिए संतुलित योजना चुनी गई है।',
                default => 'अच्छा मार्जिन बचाए रखते हुए स्टॉक निकालने के लिए हल्की छूट योजना चुनी गई है।',
            };
        }
        if ($lang === 'ta') {
            return match ($plan) {
                'aggressive' => 'காலாவதியாகும் முன் இருப்பு வேகமாக விற்க தீவிர தள்ளுபடி திட்டம் தேர்வு செய்யப்பட்டது.',
                'balanced' => 'லாப வரம்பையும் விற்பனை வேகத்தையும் சமநிலைப்படுத்த சமநிலைத் திட்டம் தேர்வு செய்யப்பட்டது.',
                default => 'லாபத்தைக் காத்து பொருளை விற்க மென்மையான தள்ளுபடி திட்டம் தேர்வு செய்யப்பட்டது.',
            };
        }
        return match ($plan) {
            'aggressive' => 'Aggressive clearance plan chosen to move at-risk stock quickly before expiry.',
            'balanced' => 'Balanced plan chosen to clear at-risk units while protecting store margin.',
            default => 'Gentle plan chosen because current sales speed can clear most stock with minimal discount.',
        };
    }

    private static function templateTip(bool $hasPair, ?string $pairName, string $lang): string {
        if ($lang === 'hi') {
            return ($hasPair && $pairName)
                ? "{$pairName} के साथ बेचें और काउंटर के पास रखें।"
                : 'जल्दी खत्म होने वाले सामान को आगे की शेल्फ पर रखें।';
        }
        if ($lang === 'ta') {
            return ($hasPair && $pairName)
                ? "{$pairName} உடன் சேர்த்து விற்பனை செய்யுங்கள்."
                : 'விரைவில் காலாவதியாகும் பொருட்களை முன் வரிசையில் வைக்கவும்.';
        }
        return ($hasPair && $pairName)
            ? "Sell it with {$pairName} near the billing counter."
            : 'Place this stock at eye level near the billing counter.';
    }

    private static function containsPriceOrPercent(string $text): bool {
        if (preg_match('/[₹$€£%]/u', $text)) {
            return true;
        }
        if (preg_match('/\b(rs\.?|inr|percent|percentage)\b/i', $text)) {
            return true;
        }
        return false;
    }

    private static function containsDiscountClaim(string $text): bool {
        return (bool)preg_match('/\b(maximum|highest\s+possible|max\s+discount|biggest\s+discount|largest\s+discount|deepest\s+discount|steepest\s+discount|heavy\s+discount|huge\s+discount)\b/i', $text);
    }

    private static function normalizeTip(string $tip, ?string $pairName, string $lang): string {
        if ($pairName !== null && $pairName !== '') {
            if (stripos($tip, $pairName) === false) {
                $prefix = match ($lang) {
                    'hi' => "{$pairName} के साथ बेचें। ",
                    'ta' => "{$pairName} உடன் சேர்த்து விற்கவும். ",
                    default => "Sell it with {$pairName}. ",
                };
                $tip = $prefix . $tip;
            }
            return self::limitText($tip, 120);
        }

        // No partner: strip any accompaniment/partner placeholder phrase
        $cleaned = preg_replace('/\b(a\s+|the\s+|your\s+)?(suggested\s+accompaniment|accompanying\s+item|companion\s+product|bundle\s+partner|pair\s+product|paired\s+item)\b[,;:\s]*/i', '', $tip);
        $cleaned = trim(preg_replace('/\s+/', ' ', (string)$cleaned), " \t\n\r\0\x0B.,;:");
        if (mb_strlen($cleaned, 'UTF-8') < 10) {
            return self::limitText(self::templateTip(false, null, $lang), 120);
        }
        return self::limitText($cleaned, 120);
    }

    private static function limitText(string $text, int $maxChars): string {
        $clean = trim(preg_replace('/\s+/', ' ', $text));
        if (mb_strlen($clean, 'UTF-8') > $maxChars) {
            return mb_substr($clean, 0, $maxChars, 'UTF-8');
        }
        return $clean;
    }

    public static function choosePlan(
        PDO $pdo,
        int $shopId,
        array $planData,
        string $lang = 'en',
        bool $allowAi = true
    ): array {
        $ruleChoice = $planData['rule_choice'] ?? 'balanced';
        if (empty($planData['needs_ai']) || empty($planData['plans'])) {
            return [
                'chosen_plan' => $ruleChoice,
                'reason' => $planData['note'] ?? '',
                'tip' => '',
                'pair_product_id' => null,
                'pair_product_name' => null,
                'source' => 'rules',
            ];
        }

        $facts = $planData['facts'];
        $pairs = $planData['pair_candidates'] ?? [];
        $todayStr = ExpiryHelper::todayInKolkata()->format('Y-m-d');
        $productId = (int)($facts['product_id'] ?? 0);
        $units = (int)($facts['units'] ?? 0);
        $priceKey = number_format((float)($facts['price'] ?? 0), 2, '.', '');
        $cacheKey = "expiry_plan:{$shopId}:{$productId}:{$todayStr}:{$units}:{$priceKey}:{$lang}";

        // Check ai_cache
        $cached = AiEngine::getCachedResponse($pdo, $shopId, $cacheKey);
        if ($cached !== null && isset($cached['chosen_plan'])) {
            return $cached;
        }

        $pairIds = array_column($pairs, 'product_id');
        $pairNamesById = [];
        foreach ($pairs as $p) {
            $pairNamesById[(int)$p['product_id']] = $p['name'];
        }

        $defaultPairId = !empty($pairs) ? (int)$pairs[0]['product_id'] : null;
        $defaultPairName = $defaultPairId ? ($pairNamesById[$defaultPairId] ?? null) : null;

        $fallback = [
            'chosen_plan' => $ruleChoice,
            'reason' => self::limitText(self::templateReason($ruleChoice, $lang), 200),
            'tip' => self::limitText(self::templateTip($defaultPairId !== null, $defaultPairName, $lang), 120),
            'pair_product_id' => $defaultPairId,
            'pair_product_name' => $defaultPairName,
            'source' => 'rules',
        ];

        if (!$allowAi) {
            return $fallback;
        }

        $rateCheck = AiEngine::checkRateLimits($pdo, $shopId);
        if (!$rateCheck['allowed']) {
            return $fallback;
        }

        $langName = ($lang === 'hi') ? 'Hindi' : (($lang === 'ta') ? 'Tamil' : 'English');
        $planSummaries = [];
        foreach ($planData['plans'] as $k => $p) {
            $planSummaries[] = "{$k} (peak {$p['peak_discount_pct']}%, " . count($p['rows']) . " steps)";
        }
        $pairSummaries = empty($pairs)
            ? 'none'
            : implode('; ', array_map(fn($p) => "id={$p['product_id']} {$p['name']}", $pairs));

        $prompt = "Choose the best clearance plan for a retail shop product.\n"
            . "Product: {$facts['name']}, Units: {$facts['units']}, AvgDailySales: {$facts['avg_daily_sales']}, "
            . "DaysToExpiry: {$facts['days_to_expiry']}, AtRiskUnits: {$planData['at_risk_units']}, "
            . "Urgency: {$planData['urgency']}, MarginPct: " . ($planData['margin_pct'] ?? 'unknown') . ".\n"
            . "Plans: " . implode(', ', $planSummaries) . ".\n"
            . "PairCandidates: {$pairSummaries}.\n"
            . "Rules: Reply in {$langName}. Do NOT mention any prices, currency symbols, or percentages. "
            . "Do NOT use words like \"maximum\", \"highest possible\", or make any claim about the size of the discount. "
            . "The reason must ONLY explain the choice of plan (gentle, balanced, or aggressive) based on sales speed and urgency. "
            . "Respond with STRICT JSON ONLY (no markdown): "
            . '{"plan":"gentle|balanced|aggressive","reason":"max 200 chars","tip":"max 120 chars","pair_product_id":null}';

        $contents = [['role' => 'user', 'parts' => [['text' => $prompt]]]];

        $chosen = null;
        for ($attempt = 1; $attempt <= 2; $attempt++) {
            $res = GeminiClient::generateContent($contents, 'You are a retail clearance advisor. Output strict JSON only.', [], $shopId, ['timeout' => 15]);
            if (empty($res['success']) || empty($res['text'])) {
                break; // Gemini failed -> fallback immediately
            }

            $raw = trim((string)$res['text']);
            $raw = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $raw);
            $decoded = json_decode($raw, true);

            if (!is_array($decoded) || !in_array($decoded['plan'] ?? '', ['gentle', 'balanced', 'aggressive'], true)) {
                continue; // Retry once on invalid JSON or invalid plan name
            }

            $plan = (string)$decoded['plan'];
            $pairId = isset($decoded['pair_product_id']) && is_numeric($decoded['pair_product_id'])
                ? (int)$decoded['pair_product_id']
                : null;
            if ($pairId !== null && !in_array($pairId, $pairIds, true)) {
                $pairId = null;
            }
            $pairName = $pairId !== null ? ($pairNamesById[$pairId] ?? null) : null;

            $reason = trim((string)($decoded['reason'] ?? ''));
            if ($reason === '' || self::containsPriceOrPercent($reason) || self::containsDiscountClaim($reason)) {
                $reason = self::templateReason($plan, $lang);
            }
            $reason = self::limitText($reason, 200);

            $tip = trim((string)($decoded['tip'] ?? ''));
            if ($tip === '' || self::containsPriceOrPercent($tip)) {
                $tip = self::templateTip($pairId !== null, $pairName, $lang);
            } else {
                $tip = self::normalizeTip($tip, $pairName, $lang);
            }
            $tip = self::limitText($tip, 120);

            $chosen = [
                'chosen_plan' => $plan,
                'reason' => $reason,
                'tip' => $tip,
                'pair_product_id' => $pairId,
                'pair_product_name' => $pairName,
                'source' => 'ai',
            ];
            break;
        }

        if ($chosen === null) {
            $chosen = $fallback;
        } else {
            AiEngine::incrementUsage($pdo, $shopId);
        }

        AiEngine::setCachedResponse($pdo, $shopId, $cacheKey, 'expiry_plan', $chosen, 86400);
        return $chosen;
    }

    private static function buildRuleFallback(array $planData, string $lang): array {
        $ruleChoice = $planData['rule_choice'] ?? 'balanced';
        $pairs = $planData['pair_candidates'] ?? [];
        $defaultPairId = !empty($pairs) ? (int)$pairs[0]['product_id'] : null;
        $defaultPairName = $defaultPairId ? ($pairs[0]['name'] ?? null) : null;

        return [
            'chosen_plan' => $ruleChoice,
            'reason' => self::limitText(self::templateReason($ruleChoice, $lang), 200),
            'tip' => self::limitText(self::templateTip($defaultPairId !== null, $defaultPairName, $lang), 120),
            'pair_product_id' => $defaultPairId,
            'pair_product_name' => $defaultPairName,
            'source' => 'rules',
        ];
    }

    private static function validateAiItem(array $decoded, array $planData, string $lang): ?array {
        $plan = (string)($decoded['plan'] ?? '');
        if (!in_array($plan, ['gentle', 'balanced', 'aggressive'], true)) {
            return null;
        }

        $pairs = $planData['pair_candidates'] ?? [];
        $pairIds = array_map('intval', array_column($pairs, 'product_id'));
        $pairNamesById = [];
        foreach ($pairs as $p) {
            $pairNamesById[(int)$p['product_id']] = $p['name'];
        }

        $pairId = isset($decoded['pair_product_id']) && is_numeric($decoded['pair_product_id'])
            ? (int)$decoded['pair_product_id']
            : null;
        if ($pairId !== null && !in_array($pairId, $pairIds, true)) {
            $pairId = null;
        }
        $pairName = $pairId !== null ? ($pairNamesById[$pairId] ?? null) : null;

        $reason = trim((string)($decoded['reason'] ?? ''));
        if ($reason === '' || self::containsPriceOrPercent($reason) || self::containsDiscountClaim($reason)) {
            $reason = self::templateReason($plan, $lang);
        }
        $reason = self::limitText($reason, 200);

        $tip = trim((string)($decoded['tip'] ?? ''));
        if ($tip === '' || self::containsPriceOrPercent($tip)) {
            $tip = self::templateTip($pairId !== null, $pairName, $lang);
        } else {
            $tip = self::normalizeTip($tip, $pairName, $lang);
        }
        $tip = self::limitText($tip, 120);

        return [
            'chosen_plan' => $plan,
            'reason' => $reason,
            'tip' => $tip,
            'pair_product_id' => $pairId,
            'pair_product_name' => $pairName,
            'source' => 'ai',
        ];
    }

    public static function choosePlansBatch(
        PDO $pdo,
        int $shopId,
        array $planDataList,
        string $lang = 'en',
        bool $allowAi = true
    ): array {
        if (empty($planDataList)) {
            return ['advice_by_id' => [], 'source' => 'rules'];
        }

        $adviceById = [];
        $sigItems = [];
        foreach ($planDataList as $pd) {
            $f = $pd['facts'];
            $pid = (int)$f['product_id'];
            $adviceById[$pid] = self::buildRuleFallback($pd, $lang);
            $sigItems[] = [
                'id' => $pid,
                'u' => (int)$f['units'],
                'p' => number_format((float)$f['price'], 2, '.', ''),
            ];
        }

        if (!$allowAi) {
            return ['advice_by_id' => $adviceById, 'source' => 'rules'];
        }

        usort($sigItems, fn($a, $b) => $a['id'] <=> $b['id']);
        $todayStr = ExpiryHelper::todayInKolkata()->format('Y-m-d');
        $cacheKey = "expiry_plan_all:{$shopId}:{$todayStr}:{$lang}:" . md5(json_encode($sigItems));

        $cached = AiEngine::getCachedResponse($pdo, $shopId, $cacheKey);
        if ($cached !== null && isset($cached['advice_by_id']) && is_array($cached['advice_by_id'])) {
            return $cached;
        }

        $rateCheck = AiEngine::checkRateLimits($pdo, $shopId);
        if (!$rateCheck['allowed']) {
            return ['advice_by_id' => $adviceById, 'source' => 'rules'];
        }

        $ranked = $planDataList;
        usort($ranked, fn($a, $b) => ($b['value_at_risk'] <=> $a['value_at_risk']) ?: ((int)$a['facts']['product_id'] <=> (int)$b['facts']['product_id']));
        $batch = array_slice($ranked, 0, 15);
        $batchById = [];
        $productBlocks = [];

        foreach ($batch as $pd) {
            $f = $pd['facts'];
            $pid = (int)$f['product_id'];
            $batchById[$pid] = $pd;
            $planSummaries = [];
            foreach ($pd['plans'] as $k => $p) {
                $planSummaries[] = "{$k}(peak {$p['peak_discount_pct']}%," . count($p['rows']) . "d)";
            }
            $pairs = $pd['pair_candidates'] ?? [];
            $pairSummaries = empty($pairs)
                ? 'none'
                : implode('; ', array_map(fn($p) => "id={$p['product_id']} {$p['name']}", $pairs));
            $productBlocks[] = "product_id={$pid} | {$f['name']} | units={$f['units']} | avg_daily={$f['avg_daily_sales']} | days_left={$f['days_to_expiry']} | at_risk={$pd['at_risk_units']} | urgency={$pd['urgency']} | margin=" . ($pd['margin_pct'] ?? 'unknown') . " | plans=" . implode(',', $planSummaries) . " | pairs={$pairSummaries}";
        }

        $langName = ($lang === 'hi') ? 'Hindi' : (($lang === 'ta') ? 'Tamil' : 'English');
        $prompt = "Choose the best clearance plan for each expiring retail product below.\n"
            . implode("\n", $productBlocks) . "\n"
            . "Rules: Reply in {$langName}. Do NOT mention any prices, currency symbols, or percentages. "
            . "Do NOT use words like \"maximum\", \"highest possible\", or make any claim about the size of the discount. "
            . "The reason must ONLY explain the choice of plan (gentle, balanced, or aggressive) based on sales speed and urgency.\n"
            . "Respond with STRICT JSON ARRAY ONLY (no markdown): "
            . '[{"product_id":123,"plan":"gentle|balanced|aggressive","reason":"max 200 chars","tip":"max 120 chars","pair_product_id":null}]';

        $contents = [['role' => 'user', 'parts' => [['text' => $prompt]]]];
        $anyAiSuccess = false;

        for ($attempt = 1; $attempt <= 2; $attempt++) {
            $res = GeminiClient::generateContent($contents, 'You are a retail clearance advisor. Output strict JSON array only.', [], $shopId, ['timeout' => 25]);
            if (empty($res['success']) || empty($res['text'])) {
                break;
            }

            $raw = trim((string)$res['text']);
            $raw = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $raw);
            $decoded = json_decode($raw, true);

            if (!is_array($decoded) || (!empty($decoded) && !isset($decoded[0]))) {
                continue;
            }

            $byPid = [];
            foreach ($decoded as $item) {
                if (is_array($item) && isset($item['product_id']) && is_numeric($item['product_id'])) {
                    $byPid[(int)$item['product_id']] = $item;
                }
            }

            foreach ($batchById as $pid => $pd) {
                if (!isset($byPid[$pid])) {
                    continue;
                }
                $validated = self::validateAiItem($byPid[$pid], $pd, $lang);
                if ($validated !== null) {
                    $adviceById[$pid] = $validated;
                    $anyAiSuccess = true;
                }
            }
            break;
        }

        $result = [
            'advice_by_id' => $adviceById,
            'source' => $anyAiSuccess ? 'ai' : 'rules',
        ];

        if ($anyAiSuccess) {
            AiEngine::incrementUsage($pdo, $shopId);
            AiEngine::setCachedResponse($pdo, $shopId, $cacheKey, 'expiry_plan_all', $result, 86400);
        }

        return $result;
    }
}
