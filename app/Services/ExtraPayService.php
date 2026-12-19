<?php

namespace App\Services;

use App\Models\AttendanceLog;
use App\Models\Employee;
use App\Models\ExtraPaySession;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ExtraPayService
{
    public function workEndFor(Employee $employee, Carbon $at): Carbon
    {
        $employee->loadMissing('workSchedule');
        $dayRef = $at->copy()->startOfDay();
        $endStr = $employee->work_end_time ?? '18:00:00';
        $startStr = $employee->work_start_time ?? '08:00:00';
        $workEnd = Carbon::parse($dayRef->format('Y-m-d').' '.$endStr, $at->getTimezone());
        $workStart = Carbon::parse($dayRef->format('Y-m-d').' '.$startStr, $at->getTimezone());
        if ($workEnd->lte($workStart)) {
            $workEnd->addDay();
        }

        return $workEnd;
    }

    /**
     * @return array{ok: bool, message?: string}
     */
    public function eligibility(Employee $employee, Carbon $at): array
    {
        $employee->loadMissing('workSchedule');

        if ($this->pendingFor($employee)) {
            return ['ok' => false, 'message' => 'Avvalgi qo‘shimcha haq hali tanlanmagan. Pulni olish yoki oylikka qo‘shishni tanlang.'];
        }
        if ($this->openFor($employee)) {
            return ['ok' => false, 'message' => 'Bu hodimda ochiq qo‘shimcha haq sessiyasi bor.'];
        }

        $workEnd = $this->workEndFor($employee, $at);
        if ($at->lt($workEnd)) {
            return ['ok' => false, 'message' => 'Qo‘shimcha haq faqat ish vaqti tugagandan keyin ishlaydi.'];
        }

        $last = $this->lastLog($employee);
        if (! $last || $last->event_type !== 'exit') {
            return ['ok' => false, 'message' => 'Qo‘shimcha haq faqat ish tugagach chiqqan hodimlar uchun.'];
        }

        $exitTime = $last->event_time instanceof Carbon
            ? $last->event_time->copy()
            : Carbon::parse($last->event_time);
        $exitWorkEnd = $this->workEndFor($employee, $exitTime);
        if ($exitTime->lt($exitWorkEnd)) {
            return ['ok' => false, 'message' => 'Hodim ish vaqti tugamasdan chiqqan. Qo‘shimcha haq yozilmaydi.'];
        }

        return ['ok' => true];
    }

    /**
     * @return list<array{id: int, full_name: string}>
     */
    public function eligibleEmployees(?Carbon $at = null): array
    {
        $at = $at?->copy() ?? now();
        $out = [];
        foreach (Employee::query()->active()->with('workSchedule')->orderBy('full_name')->get() as $employee) {
            if ($this->eligibility($employee, $at)['ok']) {
                $out[] = [
                    'id' => (int) $employee->id,
                    'full_name' => (string) $employee->full_name,
                ];
            }
        }

        return $out;
    }

    /**
     * @return array{ok: bool, message: string, session?: ExtraPaySession}
     */
    public function start(Employee $employee, Carbon $startedAt, float $hourlyRate): array
    {
        if ($hourlyRate <= 0) {
            return ['ok' => false, 'message' => 'Soatbay summa 0 dan katta bo‘lishi kerak.'];
        }

        $check = $this->eligibility($employee, $startedAt);
        if (! $check['ok']) {
            return ['ok' => false, 'message' => $check['message'] ?? 'Qo‘shimcha haq yozilmadi.'];
        }

        $last = $this->lastLog($employee);
        if ($last && $startedAt->lte($last->event_time)) {
            return ['ok' => false, 'message' => 'Boshlanish vaqti oxirgi chiqishdan keyin bo‘lishi kerak.'];
        }

        $session = DB::transaction(function () use ($employee, $startedAt, $hourlyRate) {
            AttendanceLog::create([
                'employee_id' => $employee->id,
                'event_time' => $startedAt,
                'event_type' => 'entry',
                'door_name' => 'Qo‘shimcha haq',
                'hikvision_event_id' => 'extra_pay_'.Str::uuid()->toString(),
                'raw_data' => json_encode([
                    'source' => 'extra_pay',
                    'hourly_rate' => $hourlyRate,
                    'started_at' => $startedAt->toIso8601String(),
                ], JSON_UNESCAPED_UNICODE),
            ]);

            return ExtraPaySession::create([
                'employee_id' => $employee->id,
                'entry_time' => $startedAt,
                'hourly_rate' => $hourlyRate,
                'worked_minutes' => 0,
                'settlement' => ExtraPaySession::SETTLEMENT_OPEN,
            ]);
        });

        return [
            'ok' => true,
            'message' => 'Qo‘shimcha haq kirishi yozildi.',
            'session' => $session,
        ];
    }

    public function closeIfOpen(Employee $employee, Carbon $exitAt): ?ExtraPaySession
    {
        $session = $this->openFor($employee);
        if (! $session) {
            return null;
        }

        $entry = $session->entry_time instanceof Carbon
            ? $session->entry_time->copy()
            : Carbon::parse($session->entry_time);
        if ($exitAt->lte($entry)) {
            return null;
        }

        $minutes = max(0, (int) $entry->diffInMinutes($exitAt, false));
        $amount = round(($minutes / 60) * (float) $session->hourly_rate, 2);

        $session->update([
            'exit_time' => $exitAt,
            'worked_minutes' => $minutes,
            'amount' => $amount,
            'settlement' => ExtraPaySession::SETTLEMENT_PENDING,
        ]);

        return $session->fresh();
    }

    /**
     * @return array{ok: bool, message: string, session?: ExtraPaySession}
     */
    public function settle(ExtraPaySession $session, string $choice): array
    {
        if (! in_array($choice, [ExtraPaySession::SETTLEMENT_CASH, ExtraPaySession::SETTLEMENT_MONTHLY], true)) {
            return ['ok' => false, 'message' => 'Noto‘g‘ri tanlov.'];
        }
        if (! $session->isPending()) {
            return ['ok' => false, 'message' => 'Bu qo‘shimcha haq allaqachon yopilgan yoki hali chiqilmagan.'];
        }

        $session->update([
            'settlement' => $choice,
            'settled_at' => now(),
        ]);

        $message = $choice === ExtraPaySession::SETTLEMENT_CASH
            ? 'Naqd olindi. Summa ish haqiga qo‘shilmadi.'
            : 'Summa oylikka qo‘shildi.';

        return ['ok' => true, 'message' => $message, 'session' => $session->fresh()];
    }

    public function findByEntry(int $employeeId, Carbon $entryTime): ?ExtraPaySession
    {
        return ExtraPaySession::query()
            ->where('employee_id', $employeeId)
            ->where('entry_time', $entryTime->format('Y-m-d H:i:s'))
            ->first();
    }

    public function salaryContribution(?ExtraPaySession $session): ?float
    {
        if (! $session) {
            return null;
        }
        if ($session->settlement === ExtraPaySession::SETTLEMENT_MONTHLY) {
            return round((float) $session->amount, 2);
        }

        return 0.0;
    }

    public function openFor(Employee $employee): ?ExtraPaySession
    {
        return ExtraPaySession::query()
            ->where('employee_id', $employee->id)
            ->where('settlement', ExtraPaySession::SETTLEMENT_OPEN)
            ->whereNull('exit_time')
            ->orderByDesc('id')
            ->first();
    }

    public function pendingFor(Employee $employee): ?ExtraPaySession
    {
        return ExtraPaySession::query()
            ->where('employee_id', $employee->id)
            ->where('settlement', ExtraPaySession::SETTLEMENT_PENDING)
            ->orderByDesc('id')
            ->first();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function pendingPayloads(): array
    {
        return ExtraPaySession::query()
            ->with('employee')
            ->where('settlement', ExtraPaySession::SETTLEMENT_PENDING)
            ->orderByDesc('id')
            ->get()
            ->map(fn (ExtraPaySession $session) => $this->payload($session))
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(ExtraPaySession $session): array
    {
        $session->loadMissing('employee');

        return [
            'id' => (int) $session->id,
            'employee_id' => (int) $session->employee_id,
            'employee_name' => $session->employee?->full_name,
            'entry_time' => optional($session->entry_time)->format('Y-m-d H:i:s'),
            'exit_time' => optional($session->exit_time)->format('Y-m-d H:i:s'),
            'worked_minutes' => (int) $session->worked_minutes,
            'hourly_rate' => (float) $session->hourly_rate,
            'amount' => (float) $session->amount,
            'settlement' => $session->settlement,
        ];
    }

    protected function lastLog(Employee $employee): ?AttendanceLog
    {
        return AttendanceLog::query()
            ->where('employee_id', $employee->id)
            ->whereIn('event_type', ['entry', 'exit'])
            ->orderByDesc('event_time')
            ->orderByDesc('id')
            ->first();
    }
}
