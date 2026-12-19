<?php

namespace App\Services;

use App\Models\AttendanceLog;
use App\Models\Employee;
use App\Support\AttendanceLate;
use App\Support\AttendancePayableTime;
use Carbon\Carbon;

class PeriodReportService
{
    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public function resolveDateRange(?string $dateFrom, ?string $dateTo): array
    {
        $from = $dateFrom
            ? Carbon::parse($dateFrom)->startOfDay()
            : now()->startOfMonth()->startOfDay();
        $to = $dateTo
            ? Carbon::parse($dateTo)->endOfDay()
            : now()->endOfMonth()->endOfDay();

        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }
        if ($from->diffInDays($to) > 366) {
            $to = $from->copy()->addYear()->endOfDay();
        }

        return [$from, $to];
    }

    public function totalsForPeriod(Carbon $dateFrom, Carbon $dateTo, ?int $employeeId = null): array
    {
        app(AutoExitAtWorkEndService::class)->closeDueOpenSessions();

        return $this->buildPeriodTotals(
            $this->buildDailyAttendance($dateFrom, $dateTo, $employeeId)
        );
    }

    public function buildPeriodTotals(array $dailyRows): array
    {
        $byEmployee = [];
        foreach ($dailyRows as $row) {
            $id = (int) $row['employee']->id;
            if (! isset($byEmployee[$id])) {
                $byEmployee[$id] = [
                    'employee' => $row['employee'],
                    'days' => [],
                    'worked_minutes' => 0,
                    'late_minutes' => 0,
                    'late_count' => 0,
                    'overtime_minutes' => 0,
                    'early_leave_count' => 0,
                    'salary' => 0.0,
                ];
            }
            $byEmployee[$id]['days'][$row['date']] = true;
            $byEmployee[$id]['worked_minutes'] += (int) ($row['worked_minutes'] ?? 0);
            $byEmployee[$id]['late_minutes'] += (int) ($row['late_minutes'] ?? 0);
            if (($row['late_minutes'] ?? 0) > 0) {
                $byEmployee[$id]['late_count']++;
            }
            if (($row['visit_index'] ?? 1) === 1) {
                $byEmployee[$id]['overtime_minutes'] += (int) ($row['overtime_minutes'] ?? 0);
            }
            if (! empty($row['early_leave'])) {
                $byEmployee[$id]['early_leave_count']++;
            }
            $byEmployee[$id]['salary'] += (float) ($row['row_salary'] ?? 0);
        }

        $totals = [];
        foreach ($byEmployee as $row) {
            $emp = $row['employee'];
            $totals[] = [
                'employee' => $emp,
                'present_days' => count($row['days']),
                'worked_minutes' => $row['worked_minutes'],
                'late_minutes' => $row['late_minutes'],
                'late_count' => $row['late_count'],
                'overtime_minutes' => $row['overtime_minutes'],
                'early_leave_count' => $row['early_leave_count'],
                'salary' => $emp->pay_type === 'hourly' ? round($row['salary'], 2) : null,
            ];
        }

        usort($totals, fn ($a, $b) => strcmp($a['employee']->full_name, $b['employee']->full_name));

        return $totals;
    }

    public function buildDailyAttendance(
        Carbon $dateFrom,
        Carbon $dateTo,
        ?int $employeeId = null
    ): array {
        $logsQuery = AttendanceLog::whereBetween('event_time', [$dateFrom, $dateTo])
            ->whereIn('event_type', ['entry', 'exit'])
            ->orderBy('event_time');
        if ($employeeId) {
            $logsQuery->where('employee_id', $employeeId);
        }
        app(AutoExitAtWorkEndService::class)->closeDueOpenSessions();

        $logs = $logsQuery->get(['employee_id', 'event_time', 'event_type']);

        $employeeIds = $logs->pluck('employee_id')->unique()->values();
        $employees = Employee::with('workSchedule')->whereIn('id', $employeeIds)->get()->keyBy('id');

        $rows = [];
        foreach ($logs->groupBy('employee_id') as $empId => $empLogs) {
            $employee = $employees->get((int) $empId);
            if (! $employee) {
                continue;
            }
            $sessions = [];
            $current = null;
            foreach ($empLogs as $log) {
                if ($log->event_type === 'entry') {
                    if ($current && $current['entry_time']) {
                        $sessions[] = $current;
                    }
                    $current = ['entry_time' => $log->event_time, 'exit_time' => null];
                } elseif ($log->event_type === 'exit' && $current && ! $current['exit_time']) {
                    $current['exit_time'] = $log->event_time;
                    $sessions[] = $current;
                    $current = null;
                }
            }
            if ($current && $current['entry_time']) {
                $sessions[] = $current;
            }

            $visitIndexByDay = [];
            foreach ($sessions as $session) {
                $entryTime = $session['entry_time'] instanceof Carbon
                    ? $session['entry_time']
                    : Carbon::parse($session['entry_time']);
                $exitTime = $session['exit_time']
                    ? ($session['exit_time'] instanceof Carbon
                        ? $session['exit_time']
                        : Carbon::parse($session['exit_time']))
                    : null;
                $dayRef = $entryTime->copy()->startOfDay();
                $workStart = $this->parseWorkTime($employee->work_start_time, $dayRef, '08:00:00');
                $workEnd = $this->parseWorkTime($employee->work_end_time, $dayRef, '18:00:00');
                $weEnd = $workEnd->hour * 60 + $workEnd->minute;
                $wsStart = $workStart->hour * 60 + $workStart->minute;
                if ($weEnd <= $wsStart) {
                    $workEnd = $workEnd->copy()->addDay();
                }

                $visitIndexByDay[$entryTime->format('Y-m-d')] = ($visitIndexByDay[$entryTime->format('Y-m-d')] ?? 0) + 1;
                $visitIndex = $visitIndexByDay[$entryTime->format('Y-m-d')];
                $isAfterSchedule = $entryTime->gte($workEnd);
                $isSecondOrLaterVisit = $visitIndex >= 2;

                $lateMinutes = 0;
                if (! $isSecondOrLaterVisit && ! $isAfterSchedule && $entryTime->gt($workStart)) {
                    $lateMinutes = AttendanceLate::lateMinutesAfterWorkStart($entryTime, $workStart, $employee);
                }
                $grace = AttendanceLate::graceMinutes($employee);
                $effectiveExit = $exitTime ?? Carbon::now($entryTime->getTimezone());
                if ($exitTime === null && $entryTime->lt($workEnd) && $effectiveExit->gt($workEnd)) {
                    $effectiveExit = $workEnd->copy();
                }
                $overtimeMinutes = 0;
                if (! $isSecondOrLaterVisit && ! $isAfterSchedule) {
                    $overtimeMinutes = AttendanceLate::overtimeMinutesAfterWorkEnd($effectiveExit, $workEnd, $employee);
                }
                $earlyLeave = false;
                if (! $isSecondOrLaterVisit && ! $isAfterSchedule && $exitTime && $exitTime->lt($workEnd)) {
                    $earlyLeave = (int) $exitTime->diffInMinutes($workEnd, false) >= 1;
                }
                $sched = $employee->workSchedule ?? $employee->workSchedule()->first();
                $workedMinutes = 0;
                $rowSalary = 0.0;
                if ($effectiveExit->gt($entryTime)) {
                    $split = AttendancePayableTime::splitPayableByWorkEnd(
                        $entryTime,
                        $effectiveExit,
                        $workEnd,
                        $sched?->lunch_break_start,
                        $sched?->lunch_break_end
                    );
                    $workedMinutes = $split['base_minutes'] + $split['after_end_minutes'];
                    if ($employee->pay_type === 'hourly' && $employee->hourly_rate) {
                        $rowSalary = AttendancePayableTime::hourlyRowSalaryFromSplit(
                            $split,
                            (float) $employee->hourly_rate,
                            null,
                            $grace
                        );
                    }
                    $extra = app(ExtraPayService::class)->findByEntry((int) $employee->id, $entryTime);
                    if ($extra) {
                        $workedMinutes = (int) $extra->worked_minutes;
                        if ($exitTime === null && $effectiveExit->gt($entryTime)) {
                            $workedMinutes = max(0, (int) $entryTime->diffInMinutes($effectiveExit, false));
                        }
                        $rowSalary = (float) (app(ExtraPayService::class)->salaryContribution($extra) ?? 0);
                    }
                }

                $rows[] = [
                    'date' => $entryTime->format('Y-m-d'),
                    'employee' => $employee,
                    'visit_index' => $visitIndex,
                    'entry_time' => $entryTime,
                    'exit_time' => $exitTime,
                    'late_minutes' => $lateMinutes,
                    'overtime_minutes' => $overtimeMinutes,
                    'worked_minutes' => $workedMinutes,
                    'early_leave' => $earlyLeave,
                    'row_salary' => $rowSalary,
                ];
            }
        }

        usort($rows, function ($a, $b) {
            $c = $a['date'] <=> $b['date'];

            return $c !== 0 ? $c : $a['entry_time']->getTimestamp() <=> $b['entry_time']->getTimestamp();
        });

        return $rows;
    }

    protected function parseWorkTime($time, Carbon $date, string $default = '08:00:00'): Carbon
    {
        if (! $time) {
            $str = $default;
        } else {
            $str = is_string($time) ? trim($time) : $time->format('H:i:s');
        }
        $parsed = Carbon::parse($str);

        return $date->copy()->setTime((int) $parsed->format('G'), (int) $parsed->format('i'), (int) $parsed->format('s'));
    }
}
