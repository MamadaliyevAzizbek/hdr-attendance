<?php

namespace App\Support;

use Carbon\Carbon;

class AttendancePayableTime
{
    /**
     * Ish tugagach shu miqdordagi (tushlik chiqarilgan) daqiqagacha qimmat stavka qo‘llanmaydi;
     * undan oshsa tugashdan keyingi butun segment qimmat stavkada (shu jumladan bu 10 daqiqa).
     */
    public const AFTER_WORK_END_GRACE_MINUTES_FOR_PREMIUM = 10;

    /**
     * Maosh hisoblanadigan daqiqalar: kirish–chiqish oralig'idan tushlik (abed) bilan kesishadigan qism chiqariladi.
     * Sessiya bir necha kunni qamrab olsa, har kun uchun jadvaldagi abed oynasi alohida tekshiriladi.
     */
    public static function payableMinutes(Carbon $in, Carbon $out, ?string $lunchStart, ?string $lunchEnd): int
    {
        if ($out->lte($in)) {
            return 0;
        }

        $gross = (int) $in->diffInMinutes($out, false);
        if ($gross <= 0) {
            return 0;
        }

        $ls = self::normalizeTimeString($lunchStart);
        $le = self::normalizeTimeString($lunchEnd);
        if ($ls === null || $le === null) {
            return $gross;
        }

        $overlapTotal = 0;
        $cursor = $in->copy()->startOfDay();
        $endDay = $out->copy()->startOfDay();
        $tz = $in->getTimezone();

        while ($cursor->lte($endDay)) {
            $dayStr = $cursor->format('Y-m-d');
            $breakStart = Carbon::parse($dayStr.' '.$ls, $tz);
            $breakEnd = Carbon::parse($dayStr.' '.$le, $tz);
            if ($breakEnd->lte($breakStart)) {
                $breakEnd->addDay();
            }

            $segStart = $in->gt($breakStart) ? $in : $breakStart;
            $segEnd = $out->lt($breakEnd) ? $out : $breakEnd;
            if ($segEnd->gt($segStart)) {
                $overlapTotal += (int) $segStart->diffInMinutes($segEnd, false);
            }
            $cursor->addDay();
        }

        return max(0, $gross - $overlapTotal);
    }

    /**
     * Sessiyani jadval bo'yicha ish tugashi bo'yicha ikki qismga: gacha va tugashdan keyin.
     * Har ikkala qismda ham abed chiqariladi. Qimmat stavka qachon qo‘llanishi — salaryRateBucketsFromSplit.
     *
     * @return array{base_minutes: int, after_end_minutes: int}
     */
    public static function splitPayableByWorkEnd(
        Carbon $in,
        Carbon $out,
        Carbon $dayWorkEnd,
        ?string $lunchStart,
        ?string $lunchEnd
    ): array {
        if ($out->lte($in)) {
            return ['base_minutes' => 0, 'after_end_minutes' => 0];
        }

        $baseMinutes = 0;
        if ($in->lt($dayWorkEnd)) {
            $baseSegmentEnd = $out->lt($dayWorkEnd) ? $out : $dayWorkEnd;
            if ($baseSegmentEnd->gt($in)) {
                $baseMinutes = self::payableMinutes($in, $baseSegmentEnd, $lunchStart, $lunchEnd);
            }
        }

        $afterEndMinutes = 0;
        if ($out->gt($dayWorkEnd)) {
            $afterSegmentStart = $in->gt($dayWorkEnd) ? $in : $dayWorkEnd;
            if ($out->gt($afterSegmentStart)) {
                $afterEndMinutes = self::payableMinutes($afterSegmentStart, $out, $lunchStart, $lunchEnd);
            }
        }

        return [
            'base_minutes' => $baseMinutes,
            'after_end_minutes' => $afterEndMinutes,
        ];
    }

    /**
     * splitPayableByWorkEnd natijasidan soatbay stavkalar: oddiy va qimmat daqiqalar.
     *
     * @param array{base_minutes: int, after_end_minutes: int} $split
     * @return array{normal_rate_minutes: int, premium_rate_minutes: int}
     */
    public static function salaryRateBucketsFromSplit(array $split, ?int $graceMinutes = null): array
    {
        $g = $graceMinutes ?? self::AFTER_WORK_END_GRACE_MINUTES_FOR_PREMIUM;
        $base = max(0, (int) ($split['base_minutes'] ?? 0));
        $after = max(0, (int) ($split['after_end_minutes'] ?? 0));

        if ($after <= $g) {
            return [
                'normal_rate_minutes' => $base + $after,
                'premium_rate_minutes' => 0,
            ];
        }

        return [
            'normal_rate_minutes' => $base,
            'premium_rate_minutes' => $after,
        ];
    }

    /**
     * Soatbay sessiya summasi (oddiy stavka + qimmat stavka).
     *
     * @param array{base_minutes: int, after_end_minutes: int} $split
     */
    public static function hourlyRowSalaryFromSplit(
        array $split,
        float $hourlyRate,
        ?float $secondVisitHourlyRate,
        ?int $graceMinutes = null
    ): float {
        $buckets = self::salaryRateBucketsFromSplit($split, $graceMinutes);
        $premium = $secondVisitHourlyRate ?? $hourlyRate;

        return ($buckets['normal_rate_minutes'] / 60.0) * $hourlyRate
            + ($buckets['premium_rate_minutes'] / 60.0) * $premium;
    }

    /** Kunlik standart ish vaqtidan (ish tugash – ish boshlash) abed daqiqalarini ayiramiz */
    public static function standardDayWorkMinutes(int $workStartMinutes, int $workEndMinutes, bool $isOvernight, ?string $lunchStart, ?string $lunchEnd): int
    {
        if ($isOvernight) {
            $span = (24 * 60 - $workStartMinutes) + $workEndMinutes;
        } else {
            $span = max(0, $workEndMinutes - $workStartMinutes);
        }

        $ls = self::normalizeTimeString($lunchStart);
        $le = self::normalizeTimeString($lunchEnd);
        if ($ls === null || $le === null) {
            return $span;
        }

        $a = Carbon::parse('2000-01-01 '.$ls);
        $b = Carbon::parse('2000-01-01 '.$le);
        if ($b->lte($a)) {
            $b->addDay();
        }
        $lunch = max(0, (int) $a->diffInMinutes($b, false));

        return max(0, $span - $lunch);
    }

    private static function normalizeTimeString(?string $t): ?string
    {
        if ($t === null || trim((string) $t) === '') {
            return null;
        }
        try {
            return Carbon::parse(trim((string) $t))->format('H:i:s');
        } catch (\Throwable) {
            return null;
        }
    }
}
