<?php

date_default_timezone_set('Asia/Kolkata');

class ExpiryHelper {

    public const EXPIRY_WATCH_DAYS = 30;
    public const EXPIRY_URGENT_DAYS = 10;

    public static function todayInKolkata(): DateTimeImmutable {
        return new DateTimeImmutable('today', new DateTimeZone('Asia/Kolkata'));
    }

    /**
     * Parses a date value in YYYY-MM-DD, DD/MM/YYYY, DD-MM-YYYY, DD-MMM-YYYY,
     * or Excel numeric serial format into YYYY-MM-DD.
     *
     * @return string|false|null Returns YYYY-MM-DD on valid date, null if empty, false if invalid.
     */
    public static function parseDate($raw) {
        if ($raw === null) {
            return null;
        }
        $str = trim((string)$raw);
        if ($str === '') {
            return null;
        }

        // Excel serial date number (numeric, e.g. 46000)
        if (is_numeric($str) && preg_match('/^\d+(\.\d+)?$/', $str)) {
            $serial = (int)floor((float)$str);
            if ($serial < 1 || $serial > 2958465) {
                return false;
            }
            // Excel epoch (1899-12-30 accounts for Excel's 1900 leap-year bug for serial >= 60)
            $epoch = new DateTimeImmutable('1899-12-30', new DateTimeZone('Asia/Kolkata'));
            $dt = $epoch->modify("+{$serial} days");
            if (!$dt) {
                return false;
            }
            $year = (int)$dt->format('Y');
            if ($year < 1900 || $year > 2100) {
                return false;
            }
            return $dt->format('Y-m-d');
        }

        // Strict calendar format checks
        $formats = [
            ['/^(\d{4})-(\d{2})-(\d{2})$/', 'Y-m-d'],
            ['/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', 'd/m/Y'],
            ['/^(\d{1,2})-(\d{1,2})-(\d{4})$/', 'd-m-Y'],
            ['/^(\d{1,2})-([A-Za-z]{3})-(\d{4})$/', 'd-M-Y'],
        ];

        $tz = new DateTimeZone('Asia/Kolkata');
        foreach ($formats as [$regex, $fmt]) {
            if (preg_match($regex, $str)) {
                $dt = DateTimeImmutable::createFromFormat('!' . $fmt, $str, $tz);
                $errors = DateTimeImmutable::getLastErrors();
                if ($dt !== false && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                    $year = (int)$dt->format('Y');
                    if ($year < 1900 || $year > 2100) {
                        return false;
                    }
                    return $dt->format('Y-m-d');
                }
                return false;
            }
        }

        return false;
    }

    /**
     * Validates optional mfg_date and expiry_date values (with optional existing values for partial updates).
     *
     * @return array{ok:bool, error:?string, mfg_date:?string, expiry_date:?string}
     */
    public static function validateDates(
        $rawMfg,
        $rawExpiry,
        ?string $existingMfg = null,
        ?string $existingExpiry = null,
        bool $hasMfg = true,
        bool $hasExpiry = true
    ): array {
        $parsedMfg = $existingMfg;
        if ($hasMfg) {
            $p = self::parseDate($rawMfg);
            if ($p === false) {
                return [
                    'ok' => false,
                    'error' => 'Invalid manufacturing date. Expected YYYY-MM-DD.',
                    'mfg_date' => null,
                    'expiry_date' => null,
                ];
            }
            $parsedMfg = $p;
        }

        $parsedExpiry = $existingExpiry;
        if ($hasExpiry) {
            $p = self::parseDate($rawExpiry);
            if ($p === false) {
                return [
                    'ok' => false,
                    'error' => 'Invalid expiry date. Expected YYYY-MM-DD.',
                    'mfg_date' => null,
                    'expiry_date' => null,
                ];
            }
            $parsedExpiry = $p;
        }

        $todayStr = self::todayInKolkata()->format('Y-m-d');

        if ($parsedMfg !== null && $parsedMfg > $todayStr) {
            return [
                'ok' => false,
                'error' => 'Manufacturing date cannot be in the future.',
                'mfg_date' => null,
                'expiry_date' => null,
            ];
        }

        if ($parsedMfg !== null && $parsedExpiry !== null && $parsedExpiry < $parsedMfg) {
            return [
                'ok' => false,
                'error' => 'Expiry date cannot be before manufacturing date.',
                'mfg_date' => null,
                'expiry_date' => null,
            ];
        }

        return [
            'ok' => true,
            'error' => null,
            'mfg_date' => $parsedMfg,
            'expiry_date' => $parsedExpiry,
        ];
    }

    /**
     * Computes read-time expiry fields in Asia/Kolkata timezone.
     *
     * @return array{
     *   mfg_date:?string,
     *   expiry_date:?string,
     *   days_to_expiry:?int,
     *   expiry_status:string,
     *   shelf_life_used_pct:?float
     * }
     */
    public static function compute(?string $mfgDate, ?string $expiryDate, ?DateTimeImmutable $today = null, ?int $units = null): array {
        $mfg = ($mfgDate !== null && trim($mfgDate) !== '') ? trim($mfgDate) : null;
        $exp = ($expiryDate !== null && trim($expiryDate) !== '') ? trim($expiryDate) : null;

        if ($units !== null && $units <= 0) {
            return [
                'mfg_date' => $mfg,
                'expiry_date' => $exp,
                'days_to_expiry' => null,
                'expiry_status' => 'none',
                'shelf_life_used_pct' => null,
            ];
        }

        if ($exp === null) {
            return [
                'mfg_date' => $mfg,
                'expiry_date' => null,
                'days_to_expiry' => null,
                'expiry_status' => 'none',
                'shelf_life_used_pct' => null,
            ];
        }

        $tz = new DateTimeZone('Asia/Kolkata');
        $todayDt = $today ?? self::todayInKolkata();
        $expDt = DateTimeImmutable::createFromFormat('!Y-m-d', $exp, $tz);
        if (!$expDt) {
            return [
                'mfg_date' => $mfg,
                'expiry_date' => null,
                'days_to_expiry' => null,
                'expiry_status' => 'none',
                'shelf_life_used_pct' => null,
            ];
        }

        $daysToExpiry = (int)$todayDt->diff($expDt)->format('%r%a');

        if ($daysToExpiry < 0) {
            $status = 'expired';
        } elseif ($daysToExpiry <= self::EXPIRY_URGENT_DAYS) {
            $status = 'urgent';
        } elseif ($daysToExpiry <= self::EXPIRY_WATCH_DAYS) {
            $status = 'watch';
        } else {
            $status = 'ok';
        }

        $shelfLifeUsedPct = null;
        if ($mfg !== null) {
            $mfgDt = DateTimeImmutable::createFromFormat('!Y-m-d', $mfg, $tz);
            if ($mfgDt && $expDt >= $mfgDt) {
                $totalDays = (int)$mfgDt->diff($expDt)->days;
                if ($totalDays <= 0) {
                    $shelfLifeUsedPct = ($daysToExpiry < 0) ? 100.0 : 0.0;
                } else {
                    $elapsedDays = (int)$mfgDt->diff($todayDt)->format('%r%a');
                    $pct = ($elapsedDays / $totalDays) * 100.0;
                    $shelfLifeUsedPct = round(max(0.0, min(100.0, $pct)), 1);
                }
            }
        }

        return [
            'mfg_date' => $mfg,
            'expiry_date' => $exp,
            'days_to_expiry' => $daysToExpiry,
            'expiry_status' => $status,
            'shelf_life_used_pct' => $shelfLifeUsedPct,
        ];
    }
}
