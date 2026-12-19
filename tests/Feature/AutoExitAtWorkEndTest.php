<?php

namespace Tests\Feature;

use App\Models\AttendanceLog;
use App\Models\Employee;
use App\Models\WorkSchedule;
use App\Services\AutoExitAtWorkEndService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutoExitAtWorkEndTest extends TestCase
{
    use RefreshDatabase;

    public function test_open_session_is_closed_at_work_end(): void
    {
        $employee = $this->makeEmployee();
        AttendanceLog::create([
            'employee_id' => $employee->id,
            'event_time' => '2026-12-19 08:05:00',
            'event_type' => 'entry',
            'door_name' => 'Test',
            'hikvision_event_id' => 't-entry-1',
        ]);

        $closed = app(AutoExitAtWorkEndService::class)
            ->closeDueOpenSessions(Carbon::parse('2026-12-19 17:00:00'));

        $this->assertSame(1, $closed);
        $exit = AttendanceLog::query()
            ->where('employee_id', $employee->id)
            ->where('event_type', 'exit')
            ->first();
        $this->assertNotNull($exit);
        $this->assertSame('2026-12-19 17:00:00', $exit->event_time->format('Y-m-d H:i:s'));
        $this->assertSame('Avtomatik', $exit->door_name);
    }

    public function test_does_not_close_before_work_end(): void
    {
        $employee = $this->makeEmployee();
        AttendanceLog::create([
            'employee_id' => $employee->id,
            'event_time' => '2026-12-19 08:05:00',
            'event_type' => 'entry',
            'door_name' => 'Test',
            'hikvision_event_id' => 't-entry-2',
        ]);

        $closed = app(AutoExitAtWorkEndService::class)
            ->closeDueOpenSessions(Carbon::parse('2026-12-19 16:59:00'));

        $this->assertSame(0, $closed);
        $this->assertSame(0, AttendanceLog::query()->where('event_type', 'exit')->count());
    }

    public function test_second_visit_after_work_end_stays_open(): void
    {
        $employee = $this->makeEmployee();
        AttendanceLog::create([
            'employee_id' => $employee->id,
            'event_time' => '2026-12-19 17:20:00',
            'event_type' => 'entry',
            'door_name' => 'Test',
            'hikvision_event_id' => 't-entry-3',
        ]);

        $closed = app(AutoExitAtWorkEndService::class)
            ->closeDueOpenSessions(Carbon::parse('2026-12-19 18:00:00'));

        $this->assertSame(0, $closed);
        $this->assertSame(0, AttendanceLog::query()->where('event_type', 'exit')->count());
    }

    protected function makeEmployee(): Employee
    {
        $schedule = WorkSchedule::create([
            'name' => 'simena 1',
            'work_start_time' => '08:00:00',
            'work_end_time' => '17:00:00',
            'work_days' => [1, 2, 3, 4, 5],
            'late_grace_minutes' => 15,
        ]);

        return Employee::create([
            'full_name' => 'Test Hodim',
            'employee_code' => 'T'.uniqid(),
            'pay_type' => 'hourly',
            'hourly_rate' => 25000,
            'work_schedule_id' => $schedule->id,
            'is_active' => true,
        ]);
    }
}
