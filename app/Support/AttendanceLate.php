<?php

namespace App\Support;

use App\Models\Employee;
use Carbon\Carbon;

class AttendanceLate
{
    /**
     * Kechirim daqiqasi: avvalo hodim ish jadvalidan, bo'lmasa umumiy config.
     * Masalan 10: 08:00 ish, 08:10 gacha kelsa kechikish yo'q.
     */
    public static function graceMinutes(?Employee $employee = null): int
    {
        if ($employee) {
            $schedule = $employee->relationLoaded('workSchedule')
                ? $employee->workSchedule
                : ($employee->work_schedule_id ? $employee->workSchedule()->first() : null);

            if ($schedule !== null && $schedule->late_grace_minutes !== null) {
                return max(0, (int) $schedule->late_grace_minutes);
            }
        }

        return max(0, (int) config('attendance.late_grace_minutes', 10));
    }

    /**
     * Ish boshlanish vaqtidan keyin kelgan daqiqalar.
     * Grace oralig'ida (masalan 10 daqiqa) kechikish 0; undan oshsa ish boshidan to'liq kechikish.
     */
    public static function lateMinutesAfterWorkStart(
        Carbon $entryTime,
        Carbon $workStartOnDay,
        ?Employee $employee = null
    ): int {
        if ($entryTime->lte($workStartOnDay)) {
            return 0;
        }
        $rawLate = (int) $workStartOnDay->diffInMinutes($entryTime, false);
        $grace = self::graceMinutes($employee);
        if ($rawLate <= $grace) {
            return 0;
        }

        return $rawLate;
    }

    /**
     * Bazaga yoziladigan kirish vaqti: ish boshlanishidan keyin lekin grace ichida bo'lsa — shu kun uchun ish boshlanishi.
     * Masalan 08:07 da kelsa → 08:00 deb saqlanadi (jadvaldagi kechirim ichida).
     */
    public static function storedEntryTime(Employee $employee, Carbon $actual): Carbon
    {
        $timeStr = $employee->work_start_time ?? '08:00:00';
        $dayRef = $actual->copy()->startOfDay();
        $workStart = Carbon::parse(
            $dayRef->format('Y-m-d').' '.$timeStr,
            $actual->getTimezone()
        );

        if ($actual->lte($workStart)) {
            return $actual->copy();
        }

        $graceEnd = $workStart->copy()->addMinutes(self::graceMinutes($employee));
        if ($actual->lte($graceEnd)) {
            return $workStart->copy();
        }

        return $actual->copy();
    }

    /**
     * Bazaga yoziladigan chiqish: ish tugashidan keyin lekin grace ichida bo'lsa — ish tugashi.
     * Masalan 18:07 da chiqsa → 18:00. 18:11 da → 18:11 (qimmat stavka).
     */
    public static function storedExitTime(Employee $employee, Carbon $actual): Carbon
    {
        $timeStr = $employee->work_end_time ?? '18:00:00';
        $dayRef = $actual->copy()->startOfDay();
        $workEnd = Carbon::parse(
            $dayRef->format('Y-m-d').' '.$timeStr,
            $actual->getTimezone()
        );

        $startStr = $employee->work_start_time ?? '08:00:00';
        $workStart = Carbon::parse(
            $dayRef->format('Y-m-d').' '.$startStr,
            $actual->getTimezone()
        );
        if ($workEnd->lte($workStart)) {
            $workEnd->addDay();
        }

        if ($actual->lte($workEnd)) {
            return $actual->copy();
        }

        $graceEnd = $workEnd->copy()->addMinutes(self::graceMinutes($employee));
        if ($actual->lte($graceEnd)) {
            return $workEnd->copy();
        }

        return $actual->copy();
    }

    /**
     * Qo'shimcha ish daqiqalari: grace ichida 0; undan oshsa ish tugashidan to'liq (grace ham ichida).
     * Masalan grace=10, 18:11 → 11 daqiqa (hammasi qimmat stavka).
     */
    public static function overtimeMinutesAfterWorkEnd(
        Carbon $exitTime,
        Carbon $workEndOnDay,
        ?Employee $employee = null
    ): int {
        if ($exitTime->lte($workEndOnDay)) {
            return 0;
        }
        $raw = (int) $workEndOnDay->diffInMinutes($exitTime, false);
        $grace = self::graceMinutes($employee);
        if ($raw <= $grace) {
            return 0;
        }

        return max(0, $raw);
    }
}
