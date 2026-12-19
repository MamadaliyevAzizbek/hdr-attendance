<?php

namespace App\Services;

use App\Models\AttendanceLog;
use App\Models\Employee;
use App\Support\AttendanceLate;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ManualAttendanceService
{
    /**
     * Oxirgi yozuvdan keyin qo'shiladigan kirish/chiqish (qo'lda).
     *
     * @return array{ok: bool, message: string}
     */
    public function record(Employee $employee, Carbon $entryAt, ?Carbon $exitAt): array
    {
        if ($exitAt !== null && $exitAt->lte($entryAt)) {
            return ['ok' => false, 'message' => 'Chiqish vaqti kirishdan keyin bo\'lishi kerak.'];
        }

        app(AutoExitAtWorkEndService::class)->closeEmployeeIfDue($employee);

        $last = AttendanceLog::query()
            ->where('employee_id', $employee->id)
            ->orderByDesc('event_time')
            ->orderByDesc('id')
            ->first();

        if ($exitAt === null) {
            if ($last && $entryAt->lte($last->event_time)) {
                return ['ok' => false, 'message' => 'Kirish vaqti oxirgi yozuvdan keyin bo\'lishi kerak.'];
            }
            if ($last && $last->event_type === 'entry') {
                return ['ok' => false, 'message' => 'Ochiq kirish bor. Avval chiqish yozing yoki chiqish vaqtini ham kiriting.'];
            }

            return $this->persistEntry($employee, $entryAt);
        }

        if ($last && $entryAt->lte($last->event_time)) {
            return ['ok' => false, 'message' => 'Kirish vaqti oxirgi yozuvdan keyin bo\'lishi kerak.'];
        }
        if ($last && $last->event_type === 'entry') {
            return ['ok' => false, 'message' => 'Ochiq kirish bor. Avval uni yoping (chiqish yozing).'];
        }

        try {
            DB::transaction(function () use ($employee, $entryAt, $exitAt) {
                $this->persistEntry($employee, $entryAt);
                $this->persistExit($employee, $exitAt);
            });
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }

        return ['ok' => true, 'message' => 'Kirish va chiqish qayd etildi.'];
    }

    /**
     * Faqat chiqish (ochiq kirish uchun).
     *
     * @return array{ok: bool, message: string}
     */
    public function recordExitOnly(Employee $employee, Carbon $exitAt): array
    {
        app(AutoExitAtWorkEndService::class)->closeEmployeeIfDue($employee);

        $last = AttendanceLog::query()
            ->where('employee_id', $employee->id)
            ->orderByDesc('event_time')
            ->orderByDesc('id')
            ->first();

        if (!$last || $last->event_type !== 'entry') {
            return ['ok' => false, 'message' => 'Chiqish mumkin emas: ochiq kirish yozuvi yo\'q.'];
        }
        if ($exitAt->lte($last->event_time)) {
            return ['ok' => false, 'message' => 'Chiqish vaqti kirishdan keyin bo\'lishi kerak.'];
        }

        return $this->persistExit($employee, $exitAt);
    }

    /**
     * @return array{ok: bool, message: string}
     */
    protected function persistEntry(Employee $employee, Carbon $eventTime): array
    {
        $scannedAt = $eventTime->copy();
        $storedTime = AttendanceLate::storedEntryTime($employee, $eventTime);
        $raw = [
            'source' => 'manual',
            'scanned_at' => $scannedAt->toIso8601String(),
        ];
        AttendanceLog::create([
            'employee_id' => $employee->id,
            'event_time' => $storedTime,
            'event_type' => 'entry',
            'door_name' => 'Qo\'lda',
            'hikvision_event_id' => 'manual_'.Str::uuid()->toString(),
            'raw_data' => json_encode($raw, JSON_UNESCAPED_UNICODE),
        ]);

        return ['ok' => true, 'message' => 'Kirish qayd etildi.'];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    protected function persistExit(Employee $employee, Carbon $eventTime): array
    {
        $scannedAt = $eventTime->copy();
        $openExtra = app(ExtraPayService::class)->openFor($employee);
        $storedTime = $openExtra
            ? $eventTime->copy()
            : AttendanceLate::storedExitTime($employee, $eventTime);
        $raw = [
            'source' => 'manual',
            'scanned_at' => $scannedAt->toIso8601String(),
        ];
        AttendanceLog::create([
            'employee_id' => $employee->id,
            'event_time' => $storedTime,
            'event_type' => 'exit',
            'door_name' => 'Qo\'lda',
            'hikvision_event_id' => 'manual_'.Str::uuid()->toString(),
            'raw_data' => json_encode($raw, JSON_UNESCAPED_UNICODE),
        ]);

        $closed = app(ExtraPayService::class)->closeIfOpen($employee, $storedTime);
        $result = ['ok' => true, 'message' => 'Chiqish qayd etildi.'];
        if ($closed) {
            $result['extra_pay'] = app(ExtraPayService::class)->payload($closed);
            $result['message'] = 'Qo‘shimcha haq chiqishi yozildi.';
        }

        return $result;
    }
}
