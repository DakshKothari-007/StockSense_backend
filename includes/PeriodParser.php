<?php

date_default_timezone_set('Asia/Kolkata');

/**
 * Unified natural-language sales period parser (Asia/Kolkata).
 * Used across AiEngine, IntentEngine, and AiTools so every sales query
 * resolves the exact same {from, to, label, kind, assumed} structure.
 */
class PeriodParser {

    /**
     * Parses a user query for a time period relative to $today (Asia/Kolkata).
     *
     * @return array{
     *   from: ?string,
     *   to: ?string,
     *   label: string,
     *   kind: string,
     *   assumed: bool
     * }
     */
    public static function parse(string $text, ?DateTimeImmutable $today = null): array {
        $tz = new DateTimeZone('Asia/Kolkata');
        $todayDt = $today ? $today->setTimezone($tz) : new DateTimeImmutable('today', $tz);
        $todayStr = $todayDt->format('Y-m-d');

        $normalized = self::normalizeDigits(mb_strtolower(trim($text), 'UTF-8'));

        // 1. Explicit YYYY-MM-DD date
        if (preg_match('/\b(\d{4}-\d{2}-\d{2})\b/', $normalized, $mDate)) {
            $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $mDate[1], $tz);
            if ($dt && $dt->format('Y-m-d') === $mDate[1]) {
                return [
                    'from' => $mDate[1],
                    'to' => $mDate[1],
                    'label' => $dt->format('j M Y'),
                    'kind' => 'specific_date',
                    'assumed' => false,
                ];
            }
        }

        // 2. Best / highest sales day
        if (preg_match('/\b(best\s+(?:sales\s+)?day|highest\s+(?:sales|revenue|collection)(?:\s+day)?|peak\s+(?:sales\s+)?day|record\s+(?:sales\s+)?day|sabse\s+(?:accha|zyada)\s+(?:din|bikri\s+wala\s+din))\b|(सबसे\s+ज्यादा\s+बिक्री\s+वाला\s+दिन|सबसे\s+अच्छा\s+दिन|रिकॉर्ड\s+दिन|அதிக\s+விற்பனை(?:\s+நாள்|\s+வந்த\s+நாள்)|சிறந்த\s+(?:விற்பனை\s+)?நாள்)/iu', $normalized)) {
            return [
                'from' => null,
                'to' => null,
                'label' => 'Best sales day',
                'kind' => 'best_day',
                'assumed' => false,
            ];
        }

        // 3. Past / Last N days (or "N days" alone) — rolling, includes today
        if (preg_match('/(?:^|\b)(?:(?:past|last|previous|prev|pichle|kadantha)\s+)?(\d+)\s*(?:days?|din|dino|naatkal)\b|(?:पिछले\s+)?(\d+)\s*(?:दिन|दिनों)|(?:கடந்த\s+)?(\d+)\s*(?:நாட்கள்|நாள்)/iu', $normalized, $mDays)) {
            $n = (int)(($mDays[1] ?? '') !== '' ? $mDays[1] : (($mDays[2] ?? '') !== '' ? $mDays[2] : ($mDays[3] ?? 0)));
            if ($n >= 1 && $n <= 3650) {
                $fromStr = $todayDt->modify('-' . ($n - 1) . ' days')->format('Y-m-d');
                return [
                    'from' => $fromStr,
                    'to' => $todayStr,
                    'label' => $n === 1 ? 'Today' : "Last {$n} days",
                    'kind' => $n === 1 ? 'today' : 'rolling_days',
                    'assumed' => false,
                ];
            }
        }

        // 4. Past / Last N weeks — rolling, includes today
        if (preg_match('/(?:^|\b)(?:past|last|previous|prev|pichle|kadantha)\s+(\d+)\s*(?:weeks?|hafte|hafta)\b|(?:पिछले\s+)(\d+)\s*(?:सप्ताह|हफ्ते|हफ्ता)|(?:கடந்த\s+)(\d+)\s*(?:வாரங்கள்|வாரம்)/iu', $normalized, $mWeeks)) {
            $n = (int)(($mWeeks[1] ?? '') !== '' ? $mWeeks[1] : (($mWeeks[2] ?? '') !== '' ? $mWeeks[2] : ($mWeeks[3] ?? 0)));
            if ($n >= 1 && $n <= 520) {
                $days = $n * 7;
                $fromStr = $todayDt->modify('-' . ($days - 1) . ' days')->format('Y-m-d');
                return [
                    'from' => $fromStr,
                    'to' => $todayStr,
                    'label' => "Last {$n} week" . ($n === 1 ? '' : 's'),
                    'kind' => 'rolling_weeks',
                    'assumed' => false,
                ];
            }
        }

        // 5. Past / Last N months — rolling N months to today
        if (preg_match('/(?:^|\b)(?:past|last|previous|prev|pichle|kadantha)\s+(\d+)\s*(?:months?|mahine|mahina)\b|(?:पिछले\s+)(\d+)\s*(?:महीने|महीना|माह)|(?:கடந்த\s+)(\d+)\s*(?:மாதங்கள்|மாதம்)/iu', $normalized, $mMonths)) {
            $n = (int)(($mMonths[1] ?? '') !== '' ? $mMonths[1] : (($mMonths[2] ?? '') !== '' ? $mMonths[2] : ($mMonths[3] ?? 0)));
            if ($n >= 1 && $n <= 120) {
                $fromStr = $todayDt->modify("-{$n} months")->format('Y-m-d');
                return [
                    'from' => $fromStr,
                    'to' => $todayStr,
                    'label' => "Last {$n} month" . ($n === 1 ? '' : 's'),
                    'kind' => 'rolling_months',
                    'assumed' => false,
                ];
            }
        }

        // 6. Yesterday
        if (preg_match('/\b(yesterday(?:\'s|s)?|yestarday|yest|prev(?:ious)?\s+day|beeta\s+kal|kal|netru|netraya|nethu)\b|(बीता\s+कल|कल\s+की|कल\s+का|कल|நேற்று|நேற்றைய|நேத்து)/iu', $normalized)) {
            $yStr = $todayDt->modify('-1 day')->format('Y-m-d');
            return [
                'from' => $yStr,
                'to' => $yStr,
                'label' => 'Yesterday',
                'kind' => 'yesterday',
                'assumed' => false,
            ];
        }

        // 7. Today
        if (preg_match('/\b(today(?:\'s|s)?|current\s+day|this\s+day|aaj(?:\s*ka|\s*ki)?|indru|indraya|innaiku|inniku)\b|(आज\s+की|आज\s+का|आजका|आजकी|आज|இன்று|இன்றைய|இன்னைக்கு|இன்னிக்கி)/iu', $normalized)) {
            return [
                'from' => $todayStr,
                'to' => $todayStr,
                'label' => 'Today',
                'kind' => 'today',
                'assumed' => false,
            ];
        }

        // 8. Last week (previous full Mon-Sun week) vs Past week (rolling 7d) vs This week (Monday to today)
        if (preg_match('/\b(last\s+week|previous\s+week|prev\s+week|pichle\s+hafte)\b|(पिछले\s+हफ्ते|पिछले\s+सप्ताह|கடந்த\s+வாரம்|kadantha\s+vaaram)/iu', $normalized)) {
            $dow = (int)$todayDt->format('N'); // 1=Mon..7=Sun
            $thisMonday = $todayDt->modify('-' . ($dow - 1) . ' days');
            $lastMonday = $thisMonday->modify('-7 days');
            $lastSunday = $thisMonday->modify('-1 day');
            return [
                'from' => $lastMonday->format('Y-m-d'),
                'to' => $lastSunday->format('Y-m-d'),
                'label' => 'Last week',
                'kind' => 'last_week',
                'assumed' => false,
            ];
        }
        if (preg_match('/\bpast\s+week\b/i', $normalized)) {
            return [
                'from' => $todayDt->modify('-6 days')->format('Y-m-d'),
                'to' => $todayStr,
                'label' => 'Last 7 days',
                'kind' => 'rolling_days',
                'assumed' => false,
            ];
        }
        if (preg_match('/\b(this\s+week|current\s+week|weekly|week|is\s+hafte|is\s+week|hafte\s+bhar|hafta|haftha|vaaram|intha\s+vaaram|vaarathoda)\b|(इस\s+हफ्ते|इस\s+सप्ताह|साप्ताहिक|हफ्ते\s+भर|हफ्ता|सप्ताह|இந்த\s+வாரம்|வாராந்திர|இந்த\s+வார|வாரம்)/iu', $normalized)) {
            $dow = (int)$todayDt->format('N');
            $thisMonday = $todayDt->modify('-' . ($dow - 1) . ' days');
            return [
                'from' => $thisMonday->format('Y-m-d'),
                'to' => $todayStr,
                'label' => 'This week',
                'kind' => 'this_week',
                'assumed' => false,
            ];
        }

        // 9. Last month (full previous calendar month) vs Past month (rolling 30d) vs This month (calendar month to date)
        if (preg_match('/\b(last\s+month|previous\s+month|prev\s+month|pichle\s+mahine)\b|(पिछले\s+महीने|पिछले\s+माह|கடந்த\s+மாதம்|kadantha\s+maatham)/iu', $normalized)) {
            $firstOfThisMonth = DateTimeImmutable::createFromFormat('!Y-m-d', $todayDt->format('Y-m-01'), $tz);
            $firstOfLastMonth = $firstOfThisMonth->modify('-1 month');
            $lastOfLastMonth = $firstOfThisMonth->modify('-1 day');
            return [
                'from' => $firstOfLastMonth->format('Y-m-d'),
                'to' => $lastOfLastMonth->format('Y-m-d'),
                'label' => 'Last month',
                'kind' => 'last_month',
                'assumed' => false,
            ];
        }
        if (preg_match('/\bpast\s+month\b/i', $normalized)) {
            return [
                'from' => $todayDt->modify('-29 days')->format('Y-m-d'),
                'to' => $todayStr,
                'label' => 'Last 30 days',
                'kind' => 'rolling_days',
                'assumed' => false,
            ];
        }
        if (preg_match('/\b(this\s+month|current\s+month|monthly|month|is\s+mahine|mahine\s+ki|mahine\s+bhar|mahina|intha\s+maatham|intha\s+maasam|maatham)\b|(इस\s+महीने|इस\s+माह|महीने\s+भर|मासिक|महीना|मास|இந்த\s+மாதம்|இந்த\s+மாத|மாதாந்திர|மாதம்|மாத)/iu', $normalized)) {
            return [
                'from' => $todayDt->format('Y-m-01'),
                'to' => $todayStr,
                'label' => 'This month so far',
                'kind' => 'this_month',
                'assumed' => false,
            ];
        }

        // 10. This year
        if (preg_match('/\b(this\s+year|current\s+year|year\s+to\s+date|ytd|is\s+saal)\b|(इस\s+साल|இந்த\s+வருடம்|இந்த\s+ஆண்டு)/iu', $normalized)) {
            return [
                'from' => $todayDt->format('Y-01-01'),
                'to' => $todayStr,
                'label' => 'This year',
                'kind' => 'this_year',
                'assumed' => false,
            ];
        }

        // 11. Detect unrecognized explicit period / time reference (do NOT silently fall back to today)
        if (self::hasUnrecognizedPeriod($normalized)) {
            return [
                'from' => null,
                'to' => null,
                'label' => '',
                'kind' => 'unknown_period',
                'assumed' => false,
            ];
        }

        // 12. No period mentioned at all -> assume today
        return [
            'from' => $todayStr,
            'to' => $todayStr,
            'label' => 'Today',
            'kind' => 'today',
            'assumed' => true,
        ];
    }

    /**
     * Formats a date range cleanly, e.g.:
     *  - same day: "15 Dec 2026"
     *  - same month/year: "1 to 15 Dec 2026"
     *  - same year: "17 Sep to 15 Dec 2026"
     *  - different years: "1 Dec 2025 to 15 Jan 2026"
     */
    public static function formatDateRange(string $from, string $to): string {
        $tz = new DateTimeZone('Asia/Kolkata');
        $f = DateTimeImmutable::createFromFormat('!Y-m-d', $from, $tz);
        $t = DateTimeImmutable::createFromFormat('!Y-m-d', $to, $tz);
        if (!$f || !$t) {
            return $from === $to ? $from : "{$from} to {$to}";
        }
        if ($from === $to) {
            return $f->format('j M Y');
        }
        if ($f->format('Y-m') === $t->format('Y-m')) {
            return $f->format('j') . ' to ' . $t->format('j M Y');
        }
        if ($f->format('Y') === $t->format('Y')) {
            return $f->format('j M') . ' to ' . $t->format('j M Y');
        }
        return $f->format('j M Y') . ' to ' . $t->format('j M Y');
    }

    private static function normalizeDigits(string $text): string {
        $dev = ['०','१','२','३','४','५','६','७','८','९'];
        $tam = ['௦','௧','௨','௩','௪','௫','௬','௭','௮','௯'];
        $asc = ['0','1','2','3','4','5','6','7','8','9'];
        $text = str_replace($dev, $asc, $text);
        return str_replace($tam, $asc, $text);
    }

    private static function hasUnrecognizedPeriod(string $normalized): bool {
        if (preg_match('/\b(quarter|q[1-4]|fiscal|financial\s+year|fy\b|half\s+year|all\s+time|lifetime|ever|since\s+beginning|last\s+year|past\s+year|previous\s+year|weekend|fortnight|decade|january|february|march|april|may|june|july|august|september|october|november|december|jan|feb|mar|apr|jun|jul|aug|sep|sept|oct|nov|dec)\b/i', $normalized)) {
            return true;
        }
        if (preg_match('/\b\d+\s*(?:quarters?|years?|hrs?|hours?|mins?|minutes?)\b/i', $normalized)) {
            return true;
        }
        if (preg_match('/\b20\d{2}\b/', $normalized)) {
            return true;
        }
        if (preg_match('/\b(?:past|last|previous)\s+[a-z0-9]+\b/i', $normalized)) {
            return true;
        }
        if (preg_match('/\bthis\s+(?!(?:shop|store|app|product|item|bill|page|screen)\b)[a-z]+\b/i', $normalized)) {
            return true;
        }
        return false;
    }
}
