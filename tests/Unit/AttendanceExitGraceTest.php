<?php

namespace Tests\Unit;

use App\Models\Employee;
use App\Models\WorkSchedule;
use App\Support\AttendanceLate;
use App\Support\AttendancePayableTime;
use Carbon\Carbon;
use Tests\TestCase;

class AttendanceExitGraceTest extends TestCase
{
    public function test_stored_exit_snaps_within_grace_to_work_end(): void
    {
        $schedule = new WorkSchedule(['late_grace_minutes' => 10]);
        $employee = new Employee([
            'work_start_time' => '08:00:00',
            'work_end_time' => '18:00:00',
        ]);
        $employee->setRelation('workSchedule', $schedule);

        $stored = AttendanceLate::storedExitTime(
            $employee,
            Carbon::parse('2026-12-01 18:10:00')
        );
        $this->assertSame('18:00:00', $stored->format('H:i:s'));
    }

    public function test_stored_exit_keeps_actual_when_over_grace(): void
    {
        $schedule = new WorkSchedule(['late_grace_minutes' => 10]);
        $employee = new Employee([
            'work_start_time' => '08:00:00',
            'work_end_time' => '18:00:00',
        ]);
        $employee->setRelation('workSchedule', $schedule);

        $stored = AttendanceLate::storedExitTime(
            $employee,
            Carbon::parse('2026-12-01 18:11:00')
        );
        $this->assertSame('18:11:00', $stored->format('H:i:s'));
    }

    public function test_overtime_zero_within_grace_full_when_over(): void
    {
        $schedule = new WorkSchedule(['late_grace_minutes' => 10]);
        $employee = new Employee([
            'work_start_time' => '08:00:00',
            'work_end_time' => '18:00:00',
        ]);
        $employee->setRelation('workSchedule', $schedule);
        $workEnd = Carbon::parse('2026-12-01 18:00:00');

        $this->assertSame(
            0,
            AttendanceLate::overtimeMinutesAfterWorkEnd(Carbon::parse('2026-12-01 18:10:00'), $workEnd, $employee)
        );
        $this->assertSame(
            11,
            AttendanceLate::overtimeMinutesAfterWorkEnd(Carbon::parse('2026-12-01 18:11:00'), $workEnd, $employee)
        );
    }

    public function test_salary_switches_to_premium_after_grace(): void
    {
        $within = AttendancePayableTime::salaryRateBucketsFromSplit([
            'base_minutes' => 540,
            'after_end_minutes' => 10,
        ], 10);
        $this->assertSame(550, $within['normal_rate_minutes']);
        $this->assertSame(0, $within['premium_rate_minutes']);

        $over = AttendancePayableTime::salaryRateBucketsFromSplit([
            'base_minutes' => 540,
            'after_end_minutes' => 11,
        ], 10);
        $this->assertSame(540, $over['normal_rate_minutes']);
        $this->assertSame(11, $over['premium_rate_minutes']);

        $salary = AttendancePayableTime::hourlyRowSalaryFromSplit(
            ['base_minutes' => 540, 'after_end_minutes' => 11],
            50000.0,
            75000.0,
            10
        );
        $expected = (540 / 60.0) * 50000.0 + (11 / 60.0) * 75000.0;
        $this->assertEqualsWithDelta($expected, $salary, 0.001);
    }
}
