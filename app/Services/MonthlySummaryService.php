<?php

namespace App\Services;

use App\Models\AttendanceLog;
use App\Models\AttendanceSessionSummary;
use App\Models\Employee;
use App\Models\MonthlySummary;
use App\Support\AttendanceLate;
use App\Support\AttendancePayableTime;
use Carbon\Carbon;

class MonthlySummaryService
{
    protected int $lateThresholdMinutes = 1;

    /**
     * Bitta hodim uchun bitta oy hisobini hisoblash
     */
    public function calculateForEmployee(Employee $employee, int $year, int $month): MonthlySummary
    {
        app(AutoExitAtWorkEndService::class)->closeDueOpenSessions();

        // Oy bo'yicha yozuvlarni whereYear/whereMonth bilan olamiz (vaqt zona muammosiz)
        $logs = AttendanceLog::where('employee_id', $employee->id)
            ->whereYear('event_time', $year)
            ->whereMonth('event_time', $month)
            ->orderBy('event_time')
            ->get();

        $pairs = $this->pairEntryExit($logs);
        $workDays = $this->countWorkDays($employee, $year, $month);
        // Kelgan kunlar: kamida bitta kirish bo'lgan kunlar (chiqish bo'lmasa ham kun sanaladi)
        $presentDays = $logs->where('event_type', 'entry')->pluck('event_time')->map(fn ($t) => $t->format('Y-m-d'))->unique()->count();
        $totalMinutesWorked = 0;
        $normalRateMinutesWorked = 0;
        $premiumRateMinutesWorked = 0;
        $extraMonthlySalary = 0.0;
        $extraPay = app(ExtraPayService::class);
        $lateCount = 0;
        $earlyLeaveCount = 0;
        $lateTotalMinutes = 0;
        $overtimeTotalMinutes = 0;

        $ws = $employee->work_start_time ? Carbon::parse($employee->work_start_time) : Carbon::createFromTime(8, 0);
        $we = $employee->work_end_time ? Carbon::parse($employee->work_end_time) : Carbon::createFromTime(18, 0);
        $weEndMinutes = $we->hour * 60 + $we->minute;
        $wsStartMinutes = $ws->hour * 60 + $ws->minute;
        $isOvernight = $weEndMinutes <= $wsStartMinutes;

        $schedule = $employee->workSchedule ?? $employee->workSchedule()->first();
        $lunchStart = $schedule?->lunch_break_start;
        $lunchEnd = $schedule?->lunch_break_end;
        $standardMinutesPerDay = AttendancePayableTime::standardDayWorkMinutes(
            $wsStartMinutes,
            $weEndMinutes,
            $isOvernight,
            $lunchStart,
            $lunchEnd
        );

        // Kechikish: har bir kundagi birinchi kirish bo'yicha. Agar birinchi kirish ish tugagandan keyin bo'lsa — 2-bor hisoblanadi, kechikish yozilmaydi
        $entryLogs = $logs->where('event_type', 'entry');
        foreach ($entryLogs->groupBy(fn ($log) => $log->event_time->format('Y-m-d')) as $dayStr => $dayEntries) {
            $firstEntry = $dayEntries->sortBy('event_time')->first();
            $in = $firstEntry->event_time;
            $dayStart = $in->copy()->startOfDay();
            $dayWorkEnd = $dayStart->copy()->setTime($we->hour, $we->minute, $we->second);
            if ($isOvernight) {
                $dayWorkEnd->addDay();
            }
            if ($in->gte($dayWorkEnd)) {
                continue; // birinchi kirish ish vaqtidan keyin — 2-bor, kechikish emas
            }
            $dayWorkStart = $dayStart->copy()->setTime($ws->hour, $ws->minute, $ws->second);
            if ($in->gt($dayWorkStart)) {
                $lateMinutes = AttendanceLate::lateMinutesAfterWorkStart($in, $dayWorkStart, $employee);
                if ($lateMinutes >= $this->lateThresholdMinutes) {
                    $lateCount++;
                    $lateTotalMinutes += $lateMinutes;
                }
            }
        }

        $secondVisitRate = null;

        $visitIndexByDay = [];
        foreach ($pairs as $pair) {
            $in = $pair['entry']->event_time;
            $out = $pair['exit']->event_time;
            $dayStart = $in->copy()->startOfDay();
            $dayWorkStart = $dayStart->copy()->setTime($ws->hour, $ws->minute, $ws->second);
            $dayWorkEnd = $dayStart->copy()->setTime($we->hour, $we->minute, $we->second);
            if ($isOvernight) {
                $dayWorkEnd->addDay();
            }

            // Maosh: barcha ishlagan daqiqalar oddiy soatbay stavkada.
            $split = AttendancePayableTime::splitPayableByWorkEnd($in, $out, $dayWorkEnd, $lunchStart, $lunchEnd);
            $workedMinutes = $split['base_minutes'] + $split['after_end_minutes'];
            $extraSession = $extraPay->findByEntry((int) $employee->id, $in instanceof Carbon ? $in : Carbon::parse($in));
            if ($extraSession) {
                $workedMinutes = (int) $extraSession->worked_minutes;
                $extraMonthlySalary += (float) ($extraPay->salaryContribution($extraSession) ?? 0);
                $totalMinutesWorked += $workedMinutes;
            } else {
                $totalMinutesWorked += $workedMinutes;
            }

            $dayKey = $in->format('Y-m-d');
            $visitIndexByDay[$dayKey] = ($visitIndexByDay[$dayKey] ?? 0) + 1;
            $visitIndex = $visitIndexByDay[$dayKey];
            $isAfterShiftEnd = $in->gte($dayWorkEnd);
            $isSecondOrLaterVisit = $visitIndex >= 2;
            $skipSessionPenalties = $isSecondOrLaterVisit || $isAfterShiftEnd;
            if (! $extraSession) {
                $buckets = AttendancePayableTime::salaryRateBucketsFromSplit($split);
                $normalRateMinutesWorked += $buckets['normal_rate_minutes'];
                $premiumRateMinutesWorked += $buckets['premium_rate_minutes'];
            }

            // Jarimalar: faqat birinchi kirish–chiqish sessiyasi, ish vaqti ichida
            if (!$skipSessionPenalties && $out->lt($dayWorkEnd)) {
                // out → workEnd oralig'i (musbat); Carbon signed diff tartibiga bog'liq
                $earlyMinutes = (int) $out->diffInMinutes($dayWorkEnd, false);
                if ($earlyMinutes >= $this->lateThresholdMinutes) {
                    $earlyLeaveCount++;
                }
            }

            // Qo'shimcha ish: faqat birinchi sessiya (tun smenadan tashqari oddiy holat)
            if (!$skipSessionPenalties && $out->gt($dayWorkEnd)) {
                $afterStart = $in->gt($dayWorkEnd) ? $in : $dayWorkEnd;
                $afterMinutes = (int) $afterStart->diffInMinutes($out, false);
                if ($afterMinutes > 0) {
                    $overtimeTotalMinutes += $afterMinutes;
                }
            }
        }

        $standardHours = $presentDays * ($standardMinutesPerDay / 60);
        $overtimeHours = round($overtimeTotalMinutes / 60, 2);

        $totalHours = max(0, round($totalMinutesWorked / 60, 2));
        $calculatedSalary = null;
        if ($employee->pay_type === 'hourly' && $employee->hourly_rate) {
            $h = (float) $employee->hourly_rate;
            $allMinutes = $normalRateMinutesWorked + $premiumRateMinutesWorked;
            $calculatedSalary = max(0, round(($allMinutes / 60) * $h + $extraMonthlySalary, 2));
        } elseif ($extraMonthlySalary > 0) {
            $calculatedSalary = round($extraMonthlySalary, 2);
        }

        $isCurrentMonth = ($year === (int) date('Y')) && ($month === (int) date('n'));
        // Joriy oy: yetishmayotgan sessiya yozuvlarini yaratamiz, keyin yig'indini sessiyalardan olamiz (hodim bo'limida umumiy ko'rinishi uchun).
        if ($isCurrentMonth) {
            $this->ensureSessionSummariesForMonth($employee, $year, $month, $pairs, $ws, $we, $isOvernight, $secondVisitRate, $lunchStart, $lunchEnd);
            $sessions = AttendanceSessionSummary::where('employee_id', $employee->id)
                ->whereYear('entry_time', $year)
                ->whereMonth('entry_time', $month)
                ->get(['row_salary', 'late_minutes', 'overtime_minutes', 'worked_minutes']);
            if ($sessions->isNotEmpty()) {
                $sessionTotal = (float) $sessions->sum('row_salary');
                $sessionLateTotal = (int) $sessions->sum('late_minutes');
                $sessionOvertimeTotal = (int) $sessions->sum('overtime_minutes');
                // Umumiy ish vaqti: worked_minutes ichida sessiyaning umumiy vaqti (overtime ham ichida) turadi
                $sessionWorkedTotal = (int) $sessions->sum('worked_minutes');
                if ($sessionTotal > 0 && $employee->pay_type === 'hourly') {
                    $calculatedSalary = round($sessionTotal, 2);
                }
                $lateTotalMinutes = $sessionLateTotal;
                $overtimeTotalMinutes = $sessionOvertimeTotal;
                $overtimeHours = round($sessionOvertimeTotal / 60, 2);
                $totalHours = max(0, round($sessionWorkedTotal / 60, 2));
                if ($sessionLateTotal > 0) {
                    $lateCount = $sessions->where('late_minutes', '>', 0)->count();
                }
            }
        }
        $summary = MonthlySummary::firstOrNew([
            'employee_id' => $employee->id,
            'year'        => $year,
            'month'       => $month,
        ]);
        // Joriy oy: har safar qayta hisoblaymiz (2-bor va boshqa yangi davomat qo'shiladi). O'tgan oylar: saqlangan ma'lumot o'zgarmaydi.
        if ($summary->exists && !$isCurrentMonth) {
            return $summary;
        }
        $summary->work_days = $workDays;
        $summary->present_days = $presentDays;
        $summary->total_hours = $totalHours;
        $summary->overtime_hours = $overtimeHours;
        $summary->late_count = $lateCount;
        $summary->early_leave_count = $earlyLeaveCount;
        $summary->late_total_minutes = $lateTotalMinutes;
        $summary->overtime_total_minutes = $overtimeTotalMinutes;
        $summary->second_visit_minutes = 0;
        $summary->second_visit_salary = null;
        $summary->calculated_salary = $calculatedSalary;
        $summary->save();
        return $summary;
    }

    /**
     * Joriy oy uchun yetishmayotgan sessiya yozuvlarini yaratadi (hodim bo'limida umumiy yig'indi to'g'ri chiqishi uchun).
     */
    protected function ensureSessionSummariesForMonth(
        Employee $employee,
        int $year,
        int $month,
        array $pairs,
        Carbon $ws,
        Carbon $we,
        bool $isOvernight,
        ?float $secondVisitRate,
        ?string $lunchStart,
        ?string $lunchEnd
    ): void {
        $visitIndexByDay = [];
        foreach ($pairs as $pair) {
            $in = $pair['entry']->event_time instanceof Carbon ? $pair['entry']->event_time : Carbon::parse($pair['entry']->event_time);
            $outRaw = $pair['exit']->event_time ?? null;
            if (!$outRaw) {
                continue;
            }
            $out = $outRaw instanceof Carbon ? $outRaw : Carbon::parse($outRaw);
            if ($out->lte($in)) {
                continue;
            }
            $dayStart = $in->copy()->startOfDay();
            $dayWorkEnd = $dayStart->copy()->setTime($we->hour, $we->minute, $we->second);
            if ($isOvernight) {
                $dayWorkEnd->addDay();
            }
            $dayWorkStart = $dayStart->copy()->setTime($ws->hour, $ws->minute, $ws->second);

            $visitIndexByDay[$in->format('Y-m-d')] = ($visitIndexByDay[$in->format('Y-m-d')] ?? 0) + 1;
            $visitIndex = $visitIndexByDay[$in->format('Y-m-d')];
            // Ish tugagandan keyin kirgan (birinchi bor ham) — 2-bor hisoblanadi, kechikish yo'q
            $isAfterSchedule = $in->gte($dayWorkEnd);
            $isSecondOrLaterVisit = $visitIndex >= 2;

            $lateMinutes = 0;
            // Jarimalar faqat 1-bor sessiya uchun; 2-bor/3-bor/... da kechikish yozilmaydi.
            if (!$isSecondOrLaterVisit && !$isAfterSchedule && $in->gt($dayWorkStart)) {
                $lateMinutes = AttendanceLate::lateMinutesAfterWorkStart($in, $dayWorkStart, $employee);
            }
            $overtimeMinutes = 0;
            // Qo'shimcha ish ham faqat 1-bor sessiya uchun (chiqish kechirimi bilan).
            if (!$isSecondOrLaterVisit && !$isAfterSchedule) {
                $overtimeMinutes = AttendanceLate::overtimeMinutesAfterWorkEnd($out, $dayWorkEnd, $employee);
            }
            $split = AttendancePayableTime::splitPayableByWorkEnd($in, $out, $dayWorkEnd, $lunchStart, $lunchEnd);
            $workedMinutes = $split['base_minutes'] + $split['after_end_minutes'];
            if ($workedMinutes <= 0) {
                continue;
            }

            $rowSalary = 0.0;
            if ($employee->pay_type === 'hourly' && $employee->hourly_rate) {
                $h = (float) $employee->hourly_rate;
                $rowSalary = AttendancePayableTime::hourlyRowSalaryFromSplit(
                    $split,
                    $h,
                    $secondVisitRate,
                    AttendanceLate::graceMinutes($employee)
                );
            }
            $extraSession = app(ExtraPayService::class)->findByEntry((int) $employee->id, $in);
            if ($extraSession) {
                $workedMinutes = (int) $extraSession->worked_minutes;
                $rowSalary = (float) (app(ExtraPayService::class)->salaryContribution($extraSession) ?? 0);
            }

            AttendanceSessionSummary::updateOrCreate(
                [
                    'employee_id' => $employee->id,
                    'entry_time' => $in->format('Y-m-d H:i:s'),
                ],
                [
                    'exit_time' => $out,
                    'late_minutes' => $lateMinutes,
                    'overtime_minutes' => $overtimeMinutes,
                    'worked_minutes' => $workedMinutes,
                    'row_salary' => $rowSalary,
                ]
            );
        }
    }

    protected function pairEntryExit($logs): array
    {
        $pairs = [];
        $entry = null;
        foreach ($logs as $log) {
            if ($log->event_type === 'entry') {
                $entry = $log;
            } elseif ($log->event_type === 'exit' && $entry) {
                $pairs[] = ['entry' => $entry, 'exit' => $log];
                $entry = null;
            }
        }
        return $pairs;
    }

    protected function countWorkDays(Employee $employee, int $year, int $month): int
    {
        if ($employee->work_schedule_id) {
            $schedule = $employee->workSchedule ?? $employee->workSchedule()->first();
            if ($schedule) {
                return $schedule->countWorkDaysInMonth($year, $month);
            }
        }
        $start = Carbon::create($year, $month, 1);
        $end = $start->copy()->endOfMonth();
        $count = 0;
        while ($start <= $end) {
            if ($start->isWeekday()) {
                $count++;
            }
            $start->addDay();
        }
        return $count;
    }

    /**
     * Barcha hodimlar uchun berilgan oy hisobini hisoblash
     */
    public function calculateForMonth(int $year, int $month): void
    {
        Employee::active()->each(function (Employee $employee) use ($year, $month) {
            $this->calculateForEmployee($employee, $year, $month);
        });
    }
}
