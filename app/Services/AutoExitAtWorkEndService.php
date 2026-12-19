<?php

namespace App\Services;

use App\Models\AttendanceLog;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AutoExitAtWorkEndService
{
    /**
     * Ish vaqti tugagan ochiq sessiyalarni jadval tugash vaqtida avtomatik yopadi.
     *
     * @return int yopilgan sessiyalar soni
     */
    public function closeDueOpenSessions(?Carbon $now = null): int
    {
        $now = $now?->copy() ?? now();
        $closed = 0;

        $employees = Employee::with('workSchedule')->get();

        foreach ($employees as $employee) {
            if ($this->closeEmployeeIfDue($employee, $now)) {
                $closed++;
            }
        }

        return $closed;
    }

    public function closeEmployeeIfDue(Employee $employee, ?Carbon $now = null): bool
    {
        $now = $now?->copy() ?? now();
        $employee->loadMissing('workSchedule');

        return (bool) DB::transaction(function () use ($employee, $now) {
            $last = AttendanceLog::query()
                ->where('employee_id', $employee->id)
                ->whereIn('event_type', ['entry', 'exit'])
                ->orderByDesc('event_time')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if (! $last || $last->event_type !== 'entry') {
                return false;
            }

            $entryTime = $last->event_time instanceof Carbon
                ? $last->event_time->copy()
                : Carbon::parse($last->event_time);

            $workEnd = $this->workEndForEntry($employee, $entryTime);
            if ($entryTime->gte($workEnd)) {
                // Ish tugagandan keyin kirgan (2-bor) — avto-chiqish qo‘llanmaydi.
                return false;
            }
            if ($now->lt($workEnd)) {
                return false;
            }

            AttendanceLog::create([
                'employee_id' => $employee->id,
                'event_time' => $workEnd,
                'event_type' => 'exit',
                'door_name' => 'Avtomatik',
                'hikvision_event_id' => 'auto_exit_'.Str::uuid()->toString(),
                'raw_data' => json_encode([
                    'source' => 'auto_work_end',
                    'work_end' => $workEnd->toIso8601String(),
                    'closed_at' => $now->toIso8601String(),
                ], JSON_UNESCAPED_UNICODE),
            ]);

            return true;
        });
    }

    public function workEndForEntry(Employee $employee, Carbon $entryTime): Carbon
    {
        $dayRef = $entryTime->copy()->startOfDay();
        $endStr = $employee->work_end_time ?? '18:00:00';
        $startStr = $employee->work_start_time ?? '08:00:00';
        $workEnd = Carbon::parse($dayRef->format('Y-m-d').' '.$endStr, $entryTime->getTimezone());
        $workStart = Carbon::parse($dayRef->format('Y-m-d').' '.$startStr, $entryTime->getTimezone());
        if ($workEnd->lte($workStart)) {
            $workEnd->addDay();
        }

        return $workEnd;
    }
}
