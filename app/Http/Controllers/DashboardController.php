<?php

namespace App\Http\Controllers;

use App\Models\AttendanceLog;
use App\Models\AttendanceSessionSummary;
use App\Models\Employee;
use App\Support\AttendanceLate;
use App\Support\AttendancePayableTime;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        app(\App\Services\AutoExitAtWorkEndService::class)->closeDueOpenSessions();

        $today = Carbon::today();
        $totalEmployees = Employee::active()->count();

        $todayEntries = AttendanceLog::whereDate('event_time', $today)
            ->where('event_type', 'entry')
            ->pluck('employee_id')
            ->unique()
            ->count();

        $todayResult = $this->buildTodayTable($today);
        $todayRows = $todayResult['rows'];
        $todayLateCount = count($todayResult['late_employee_ids']);
        $todayTotalSalary = (float) collect($todayRows)->sum('row_salary');
        $employeesWithFace = Employee::query()->active()->whereNotNull('face_embedding')->count();
        $employeesForManual = Employee::query()->active()->orderBy('full_name')->get(['id', 'full_name', 'employee_code']);

        return view('dashboard', compact(
            'todayEntries',
            'totalEmployees',
            'todayLateCount',
            'todayRows',
            'today',
            'todayTotalSalary',
            'employeesWithFace',
            'employeesForManual'
        ));
    }

    /**
     * «Bugungi davomat» jadvali tbody — AJAX yangilash uchun.
     */
    public function todayAttendanceTbody()
    {
        app(\App\Services\AutoExitAtWorkEndService::class)->closeDueOpenSessions();

        $today = Carbon::today();
        $result = $this->buildTodayTable($today);

        return response()->view('partials.dashboard_attendance_tbody', [
            'todayRows' => $result['rows'],
            'today' => $today,
        ])->header('Content-Type', 'text/html; charset=UTF-8');
    }

    /**
     * Bugun uchun har bir "bor" (kirish->chiqish) bo'yicha: kirish, chiqish, kechikish, qo'shimcha ish.
     * Kechadan qolgan ochiq kirish (chiqishsiz) ham bugungi jadvalda ko'rinadi; bugun chiqish kechaki kirish bilan juftlanadi.
     */
    protected function buildTodayTable(Carbon $today): array
    {
        $latestByEmployee = $this->latestAttendanceLogByEmployeeId();

        $todayIds = AttendanceLog::query()
            ->whereDate('event_time', $today)
            ->whereIn('event_type', ['entry', 'exit'])
            ->distinct()
            ->pluck('employee_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $openIds = [];
        foreach ($latestByEmployee as $empId => $last) {
            if ($last->event_type === 'entry') {
                $openIds[] = $empId;
            }
        }

        $employeeIds = array_values(array_unique(array_merge($todayIds, $openIds)));
        if ($employeeIds === []) {
            return ['rows' => [], 'late_employee_ids' => []];
        }

        $employees = Employee::with('workSchedule')->whereIn('id', $employeeIds)->get()->keyBy('id');

        $rows = [];
        $lateEmployeeIds = [];

        foreach ($employeeIds as $employeeId) {
            $last = $latestByEmployee[$employeeId] ?? null;
            $empLogs = $this->logsForEmployeeDashboardDay($employeeId, $today, $last);
            if ($empLogs->isEmpty()) {
                continue;
            }
            /** @var \App\Models\Employee|null $employee */
            $employee = $employees->get((int) $employeeId);
            if (!$employee) {
                continue;
            }

            // Sessionlar: entry -> exit; exit exit bo'lsa yoki entry'siz exit bo'lsa tashlab ketamiz.
            $sessions = [];
            $current = null;
            foreach ($empLogs as $log) {
                if ($log->event_type === 'entry') {
                    if ($current && $current['entry_time']) {
                        // oldingi entry yopilmagan bo'lsa, uni ochiq holatda qoldirib yakunlaymiz
                        $sessions[] = $current;
                    }
                    $current = ['entry_time' => $log->event_time, 'exit_time' => null];
                    continue;
                }
                if ($log->event_type === 'exit') {
                    if ($current && !$current['exit_time']) {
                        $current['exit_time'] = $log->event_time;
                        $sessions[] = $current;
                        $current = null;
                    }
                    continue;
                }
            }
            if ($current && $current['entry_time']) {
                $sessions[] = $current;
            }

            $visitIndexByDay = [];
            foreach ($sessions as $session) {
                $entryTime = $session['entry_time'] instanceof \Carbon\Carbon ? $session['entry_time'] : Carbon::parse($session['entry_time']);
                $exitTime = $session['exit_time']
                    ? ($session['exit_time'] instanceof \Carbon\Carbon ? $session['exit_time'] : Carbon::parse($session['exit_time']))
                    : null;

                $relevantToday = $exitTime === null
                    || $exitTime->isSameDay($today)
                    || $entryTime->isSameDay($today);
                if (!$relevantToday) {
                    continue;
                }

                $dayKey = $entryTime->format('Y-m-d');
                $visitIndexByDay[$dayKey] = ($visitIndexByDay[$dayKey] ?? 0) + 1;
                $visitIndex = $visitIndexByDay[$dayKey];

                $dayRef = $entryTime->copy()->startOfDay();
                $workStart = $this->parseWorkTime($employee->work_start_time, $dayRef, '08:00:00');
                $workEnd = $this->parseWorkTime($employee->work_end_time, $dayRef, '18:00:00');
                $weEnd = $workEnd->hour * 60 + $workEnd->minute;
                $wsStart = $workStart->hour * 60 + $workStart->minute;
                if ($weEnd <= $wsStart) {
                    $workEnd = $workEnd->copy()->addDay();
                }

                // Kechikish va qo'shimcha ish: faqat birinchi sessiya, ish tugashidan oldin kirgan bo'lsa.
                // Keyingi kirishlar yoki ish tugashidan keyin kirish — kechikish yozilmaydi.
                $isAfterSchedule = $entryTime->gte($workEnd);
                $isSecondOrLaterVisit = $visitIndex >= 2;
                $lateMinutes = 0;
                if (!$isSecondOrLaterVisit && !$isAfterSchedule && $entryTime->gt($workStart)) {
                    $lateMinutes = AttendanceLate::lateMinutesAfterWorkStart($entryTime, $workStart, $employee);
                }
                if ($visitIndex === 1 && $lateMinutes > 0 && $entryTime->isSameDay($today)) {
                    $lateEmployeeIds[(int) $employeeId] = true;
                }

                $grace = AttendanceLate::graceMinutes($employee);
                $effectiveExit = $exitTime ?? Carbon::now($entryTime->getTimezone());
                if ($exitTime === null && $entryTime->lt($workEnd) && $effectiveExit->gt($workEnd)) {
                    $effectiveExit = $workEnd->copy();
                }
                $overtimeMinutes = 0;
                if (!$isSecondOrLaterVisit && !$isAfterSchedule) {
                    $overtimeMinutes = AttendanceLate::overtimeMinutesAfterWorkEnd($effectiveExit, $workEnd, $employee);
                }

                $schedule = $employee->workSchedule ?? $employee->workSchedule()->first();
                $lunchStart = $schedule?->lunch_break_start;
                $lunchEnd = $schedule?->lunch_break_end;

                $workedMinutes = 0;
                $split = ['base_minutes' => 0, 'after_end_minutes' => 0];
                if ($effectiveExit->gt($entryTime)) {
                    $split = AttendancePayableTime::splitPayableByWorkEnd($entryTime, $effectiveExit, $workEnd, $lunchStart, $lunchEnd);
                    $workedMinutes = $split['base_minutes'] + $split['after_end_minutes'];
                }

                $rowSalary = 0.0;
                if ($employee->pay_type === 'hourly' && $employee->hourly_rate && $workedMinutes > 0) {
                    $h = (float) $employee->hourly_rate;
                    $rowSalary = AttendancePayableTime::hourlyRowSalaryFromSplit($split, $h, null, $grace);
                }
                $extraPay = app(\App\Services\ExtraPayService::class);
                $extraSession = $extraPay->findByEntry((int) $employee->id, $entryTime);
                if ($extraSession) {
                    $workedMinutes = $exitTime
                        ? (int) $extraSession->worked_minutes
                        : max(0, (int) $entryTime->diffInMinutes($effectiveExit, false));
                    $rowSalary = (float) ($extraPay->salaryContribution($extraSession) ?? 0);
                }

                $sessionSummary = AttendanceSessionSummary::where('employee_id', $employee->id)
                    ->where('entry_time', $entryTime->format('Y-m-d H:i:s'))
                    ->first();
                if ($sessionSummary) {
                    $overtimeMinutes = (int) $sessionSummary->overtime_minutes;
                    if ($exitTime && $exitTime->gt($entryTime)) {
                        $split = AttendancePayableTime::splitPayableByWorkEnd($entryTime, $exitTime, $workEnd, $lunchStart, $lunchEnd);
                        $workedMinutes = $split['base_minutes'] + $split['after_end_minutes'];
                        if ($employee->pay_type === 'hourly' && $employee->hourly_rate) {
                            $h = (float) $employee->hourly_rate;
                            $rowSalary = $workedMinutes > 0
                                ? AttendancePayableTime::hourlyRowSalaryFromSplit($split, $h, null, $grace)
                                : 0.0;
                        } else {
                            $rowSalary = (float) $sessionSummary->row_salary;
                        }
                        if ($extraSession) {
                            $workedMinutes = (int) $extraSession->worked_minutes;
                            $rowSalary = (float) ($extraPay->salaryContribution($extraSession) ?? 0);
                        }
                        if ((int) $sessionSummary->worked_minutes !== $workedMinutes
                            || abs((float) $sessionSummary->row_salary - $rowSalary) > 0.009) {
                            $sessionSummary->update([
                                'worked_minutes' => $workedMinutes,
                                'row_salary' => $rowSalary,
                            ]);
                        }
                    } else {
                        $workedMinutes = (int) $sessionSummary->worked_minutes;
                        $rowSalary = (float) $sessionSummary->row_salary;
                    }
                } else {
                    if ($exitTime) {
                        AttendanceSessionSummary::create([
                            'employee_id' => $employee->id,
                            'entry_time' => $entryTime,
                            'exit_time' => $exitTime,
                            'late_minutes' => $lateMinutes,
                            'overtime_minutes' => $overtimeMinutes,
                            'worked_minutes' => $workedMinutes,
                            'row_salary' => $rowSalary,
                        ]);
                    }
                }

                $rows[] = [
                    'employee' => $employee,
                    'visit_index' => $visitIndex, // 1-bor, 2-bor, ...
                    'entry_time' => $entryTime,
                    'exit_time' => $exitTime,
                    'late_minutes' => $lateMinutes,
                    'overtime_minutes' => $overtimeMinutes,
                    'worked_minutes' => $workedMinutes,
                    'row_salary' => $rowSalary,
                    'open_overnight' => $exitTime === null && !$entryTime->isSameDay($today),
                ];
            }
        }

        usort($rows, function ($a, $b) {
            return $a['entry_time']->getTimestamp() <=> $b['entry_time']->getTimestamp();
        });

        return [
            'rows' => $rows,
            'late_employee_ids' => array_keys($lateEmployeeIds),
        ];
    }

    /**
     * @return array<int, \App\Models\AttendanceLog>
     */
    protected function latestAttendanceLogByEmployeeId(): array
    {
        $latestByEmployee = [];
        foreach (
            AttendanceLog::query()
                ->whereIn('event_type', ['entry', 'exit'])
                ->orderBy('event_time')
                ->orderBy('id')
                ->cursor() as $log
        ) {
            $latestByEmployee[(int) $log->employee_id] = $log;
        }

        return $latestByEmployee;
    }

    /**
     * Bugungi jadval uchun hodim loglari: bugungi barcha kirish/chiqishlar.
     * Kechadan ochiq kirish bo'lsa — shu kirishdan boshlab; bugungi birinchi yozuv chiqish bo'lsa — oldingi kirish qo'shiladi.
     *
     * @param  \App\Models\AttendanceLog|null  $lastLogForEmployee  oxirgi davomat yozuvi
     */
    protected function logsForEmployeeDashboardDay(int $employeeId, Carbon $today, $lastLogForEmployee): Collection
    {
        $start = $today->copy()->startOfDay();
        $end = $today->copy()->endOfDay();

        // Ochiq sessiya kechadan qolgan bo'lsa — faqat shu ochiq kirish (bugungi yozuvlar hali yo'q).
        // Bugun ochiq kirish bo'lsa ham oldingi 1-bor/2-bor sessiyalar ko'rinishi kerak.
        if ($lastLogForEmployee
            && $lastLogForEmployee->event_type === 'entry'
            && $lastLogForEmployee->event_time->lt($start)
        ) {
            return AttendanceLog::query()
                ->where('employee_id', $employeeId)
                ->where('event_time', '>=', $lastLogForEmployee->event_time)
                ->whereIn('event_type', ['entry', 'exit'])
                ->orderBy('event_time')
                ->orderBy('id')
                ->get(['employee_id', 'event_time', 'event_type']);
        }

        $empLogs = AttendanceLog::query()
            ->where('employee_id', $employeeId)
            ->whereBetween('event_time', [$start, $end])
            ->whereIn('event_type', ['entry', 'exit'])
            ->orderBy('event_time')
            ->orderBy('id')
            ->get(['employee_id', 'event_time', 'event_type']);

        if ($empLogs->isNotEmpty() && $empLogs->first()->event_type === 'exit') {
            $entryBefore = AttendanceLog::query()
                ->where('employee_id', $employeeId)
                ->where('event_type', 'entry')
                ->where('event_time', '<', $empLogs->first()->event_time)
                ->orderByDesc('event_time')
                ->orderByDesc('id')
                ->first(['id', 'employee_id', 'event_time', 'event_type']);
            if ($entryBefore) {
                return collect([$entryBefore])->concat($empLogs)->sortBy(function ($l) {
                    return sprintf('%015d-%010d', $l->event_time->getTimestamp(), (int) $l->id);
                })->values();
            }
        }

        return $empLogs;
    }

    /**
     * Bugungi kun uchun barcha soatbay hodimlarning maosh yig'indisi.
     * Barcha ishlagan daqiqalar oddiy soatbay stavkada hisoblanadi.
     */
    protected function calculateTodayTotalSalary(Carbon $today): float
    {
        $employees = Employee::active()
            ->where('pay_type', 'hourly')
            ->with('workSchedule')
            ->get()
            ->keyBy('id');

        if ($employees->isEmpty()) {
            return 0.0;
        }

        $latestByEmployee = $this->latestAttendanceLogByEmployeeId();
        $todayIds = AttendanceLog::query()
            ->whereDate('event_time', $today)
            ->whereIn('event_type', ['entry', 'exit'])
            ->whereIn('employee_id', $employees->keys())
            ->distinct()
            ->pluck('employee_id')
            ->map(fn ($id) => (int) $id)
            ->all();
        $openIds = [];
        foreach ($latestByEmployee as $empId => $last) {
            if ($last->event_type === 'entry' && $employees->has($empId)) {
                $openIds[] = $empId;
            }
        }
        $candidateIds = array_values(array_unique(array_merge($todayIds, $openIds)));
        if ($candidateIds === []) {
            return 0.0;
        }

        $total = 0.0;

        foreach ($candidateIds as $employeeId) {
            /** @var \App\Models\Employee|null $employee */
            $employee = $employees->get((int) $employeeId);
            if (!$employee || !$employee->hourly_rate) {
                continue;
            }

            $last = $latestByEmployee[$employeeId] ?? null;
            $empLogs = $this->logsForEmployeeDashboardDay($employeeId, $today, $last);
            if ($empLogs->isEmpty()) {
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
                } elseif ($log->event_type === 'exit') {
                    if ($current && !$current['exit_time']) {
                        $current['exit_time'] = $log->event_time;
                        $sessions[] = $current;
                        $current = null;
                    }
                }
            }
            if ($current && $current['entry_time']) {
                $sessions[] = $current;
            }

            if ($sessions === []) {
                continue;
            }

            $visitIndex = 0;
            foreach ($sessions as $session) {
                $visitIndex++;
                $entryTime = $session['entry_time'] instanceof Carbon ? $session['entry_time'] : Carbon::parse($session['entry_time']);
                $exitTime = $session['exit_time']
                    ? ($session['exit_time'] instanceof Carbon ? $session['exit_time'] : Carbon::parse($session['exit_time']))
                    : null;
                if (!$exitTime || $exitTime->lte($entryTime)) {
                    continue;
                }

                if (!$exitTime->isSameDay($today) && !$entryTime->isSameDay($today)) {
                    continue;
                }

                $dayRef = $entryTime->copy()->startOfDay();
                $workStart = $this->parseWorkTime($employee->work_start_time, $dayRef, '08:00:00');
                $workEnd = $this->parseWorkTime($employee->work_end_time, $dayRef, '18:00:00');
                $weEnd = $workEnd->hour * 60 + $workEnd->minute;
                $wsStart = $workStart->hour * 60 + $workStart->minute;
                if ($weEnd <= $wsStart) {
                    $workEnd = $workEnd->copy()->addDay();
                }

                $sched = $employee->workSchedule ?? $employee->workSchedule()->first();
                $lunchStart = $sched?->lunch_break_start;
                $lunchEnd = $sched?->lunch_break_end;
                $split = AttendancePayableTime::splitPayableByWorkEnd($entryTime, $exitTime, $workEnd, $lunchStart, $lunchEnd);
                $minutes = $split['base_minutes'] + $split['after_end_minutes'];
                if ($minutes <= 0) {
                    continue;
                }

                $h = (float) $employee->hourly_rate;
                $extraSession = app(\App\Services\ExtraPayService::class)->findByEntry((int) $employee->id, $entryTime);
                if ($extraSession) {
                    $total += (float) (app(\App\Services\ExtraPayService::class)->salaryContribution($extraSession) ?? 0);
                } else {
                    $total += AttendancePayableTime::hourlyRowSalaryFromSplit(
                        $split,
                        $h,
                        null,
                        AttendanceLate::graceMinutes($employee)
                    );
                }
            }
        }

        return round($total, 2);
    }

    protected function parseWorkTime($time, Carbon $date, string $default = '08:00:00'): Carbon
    {
        if (!$time) {
            $str = $default;
        } else {
            $str = is_string($time) ? trim($time) : $time->format('H:i:s');
        }
        $parsed = Carbon::parse($str);
        return $date->copy()->setTime((int) $parsed->format('G'), (int) $parsed->format('i'), (int) $parsed->format('s'));
    }
}
