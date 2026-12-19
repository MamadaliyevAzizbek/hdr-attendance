<?php

namespace Tests\Feature;

use App\Models\AttendanceLog;
use App\Models\Employee;
use App\Models\EmployeePayment;
use App\Models\ExtraPaySession;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Services\AutoExitAtWorkEndService;
use App\Services\EmployeeWalletService;
use App\Services\ExtraPayService;
use App\Services\FaceAttendanceService;
use App\Services\ManualAttendanceService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExtraPayFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_cannot_start_before_work_end_or_if_still_inside(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 16:00:00'));
        $employee = $this->makeReadyEmployee();

        $beforeEnd = app(ExtraPayService::class)->start($employee, Carbon::parse('2026-12-19 16:00:00'), 30000);
        $this->assertFalse($beforeEnd['ok']);

        Carbon::setTestNow(Carbon::parse('2026-12-19 17:10:00'));
        AttendanceLog::create([
            'employee_id' => $employee->id,
            'event_time' => '2026-12-19 17:05:00',
            'event_type' => 'entry',
            'door_name' => 'Test',
            'hikvision_event_id' => 'still-in',
        ]);

        $inside = app(ExtraPayService::class)->start($employee->fresh(), Carbon::parse('2026-12-19 17:10:00'), 30000);
        $this->assertFalse($inside['ok']);
    }

    public function test_cannot_start_if_left_before_work_end(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 17:10:00'));
        $employee = $this->makeEmployee();
        AttendanceLog::create([
            'employee_id' => $employee->id,
            'event_time' => '2026-12-19 08:00:00',
            'event_type' => 'entry',
            'door_name' => 'Test',
            'hikvision_event_id' => 'early-in',
        ]);
        AttendanceLog::create([
            'employee_id' => $employee->id,
            'event_time' => '2026-12-19 16:00:00',
            'event_type' => 'exit',
            'door_name' => 'Test',
            'hikvision_event_id' => 'early-out',
        ]);

        $result = app(ExtraPayService::class)->start($employee, Carbon::parse('2026-12-19 17:10:00'), 30000);
        $this->assertFalse($result['ok']);
    }

    public function test_start_writes_entry_and_exit_calculates_amount_from_hourly_sum(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 17:10:00'));
        $employee = $this->makeReadyEmployee();

        $start = app(ExtraPayService::class)->start($employee, Carbon::parse('2026-12-19 17:10:00'), 30000);
        $this->assertTrue($start['ok']);
        $this->assertSame('entry', AttendanceLog::query()->where('employee_id', $employee->id)->orderByDesc('id')->value('event_type'));

        $exit = app(ManualAttendanceService::class)->recordExitOnly($employee, Carbon::parse('2026-12-19 18:10:00'));
        $this->assertTrue($exit['ok']);
        $this->assertSame(60, $exit['extra_pay']['worked_minutes']);
        $this->assertEqualsWithDelta(30000.0, $exit['extra_pay']['amount'], 0.01);
        $this->assertSame('pending', $exit['extra_pay']['settlement']);
        $this->assertSame('2026-12-19 18:10:00', $exit['extra_pay']['exit_time']);
    }

    public function test_face_exit_closes_extra_pay_and_returns_amount(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 17:10:00'));
        $employee = $this->makeReadyEmployee();
        app(ExtraPayService::class)->start($employee, Carbon::parse('2026-12-19 17:10:00'), 40000);

        Carbon::setTestNow(Carbon::parse('2026-12-19 17:40:00'));
        $exit = app(FaceAttendanceService::class)->recordExplicit($employee->fresh(), 'exit', Carbon::parse('2026-12-19 17:40:00'));
        $this->assertTrue($exit['ok']);
        $this->assertSame(30, $exit['extra_pay']['worked_minutes']);
        $this->assertEqualsWithDelta(20000.0, $exit['extra_pay']['amount'], 0.01);
    }

    public function test_cash_does_not_add_to_earned_or_payments_monthly_does(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 17:10:00'));
        $cashEmployee = $this->makeReadyEmployee('Cash Hodim');
        app(ExtraPayService::class)->start($cashEmployee, Carbon::parse('2026-12-19 17:10:00'), 30000);
        app(ManualAttendanceService::class)->recordExitOnly($cashEmployee, Carbon::parse('2026-12-19 18:10:00'));
        $cashSession = ExtraPaySession::query()->where('employee_id', $cashEmployee->id)->first();
        $earnedBeforeCash = app(EmployeeWalletService::class)->earnedTotal($cashEmployee->fresh());
        app(ExtraPayService::class)->settle($cashSession, ExtraPaySession::SETTLEMENT_CASH);

        $this->assertSame(0, EmployeePayment::query()->where('employee_id', $cashEmployee->id)->count());
        $this->assertEqualsWithDelta(
            $earnedBeforeCash,
            app(EmployeeWalletService::class)->earnedTotal($cashEmployee->fresh()),
            0.01
        );
        $this->assertEqualsWithDelta(
            $this->regularDaySalary(),
            app(EmployeeWalletService::class)->earnedTotal($cashEmployee->fresh()),
            1
        );

        $monthEmployee = $this->makeReadyEmployee('Month Hodim');
        app(ExtraPayService::class)->start($monthEmployee, Carbon::parse('2026-12-19 17:10:00'), 30000);
        app(ManualAttendanceService::class)->recordExitOnly($monthEmployee, Carbon::parse('2026-12-19 18:10:00'));
        $monthSession = ExtraPaySession::query()->where('employee_id', $monthEmployee->id)->first();
        $earnedBeforeMonth = app(EmployeeWalletService::class)->earnedTotal($monthEmployee->fresh());
        app(ExtraPayService::class)->settle($monthSession, ExtraPaySession::SETTLEMENT_MONTHLY);
        $earnedAfterMonth = app(EmployeeWalletService::class)->earnedTotal($monthEmployee->fresh());

        $this->assertEqualsWithDelta($earnedBeforeMonth + 30000, $earnedAfterMonth, 1);
        $this->assertSame(0, EmployeePayment::query()->where('employee_id', $monthEmployee->id)->count());
    }

    public function test_http_start_and_settle_require_auth_and_work(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 17:10:00'));
        $user = User::factory()->create();
        $employee = $this->makeReadyEmployee();

        $this->postJson(route('attendance.extra-pay.start'), [
            'employee_id' => $employee->id,
            'started_at' => '2026-12-19 17:10:00',
            'hourly_rate' => '30 000',
        ])->assertUnauthorized();

        $this->actingAs($user)
            ->getJson(route('attendance.extra-pay.eligible'))
            ->assertOk()
            ->assertJsonFragment(['id' => $employee->id]);

        $this->actingAs($user)
            ->postJson(route('attendance.extra-pay.start'), [
                'employee_id' => $employee->id,
                'started_at' => '2026-12-19 17:10:00',
                'hourly_rate' => '30 000',
            ])
            ->assertOk()
            ->assertJson(['ok' => true]);

        app(ManualAttendanceService::class)->recordExitOnly($employee->fresh(), Carbon::parse('2026-12-19 17:40:00'));
        $session = ExtraPaySession::query()->where('employee_id', $employee->id)->first();

        $this->actingAs($user)
            ->postJson(route('attendance.extra-pay.settle', $session), ['choice' => 'monthly'])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertSame('monthly', $session->fresh()->settlement);
    }

    public function test_auto_exit_does_not_close_extra_pay_session(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 17:10:00'));
        $employee = $this->makeReadyEmployee();
        app(ExtraPayService::class)->start($employee, Carbon::parse('2026-12-19 17:10:00'), 30000);

        $closed = app(AutoExitAtWorkEndService::class)->closeDueOpenSessions(Carbon::parse('2026-12-19 18:00:00'));
        $this->assertSame(0, $closed);
        $this->assertTrue(app(ExtraPayService::class)->openFor($employee->fresh()) !== null);
    }

    protected function regularDaySalary(): float
    {
        // 08:00–17:00 = 9 soat, lunch yo‘q, stavka 25000
        return 9 * 25000;
    }

    protected function makeReadyEmployee(string $name = 'Test Hodim'): Employee
    {
        $employee = $this->makeEmployee($name);
        AttendanceLog::create([
            'employee_id' => $employee->id,
            'event_time' => '2026-12-19 08:00:00',
            'event_type' => 'entry',
            'door_name' => 'Test',
            'hikvision_event_id' => 'in-'.$employee->id,
        ]);
        app(AutoExitAtWorkEndService::class)->closeDueOpenSessions(Carbon::parse('2026-12-19 17:00:00'));

        return $employee->fresh();
    }

    protected function makeEmployee(string $name = 'Test Hodim'): Employee
    {
        $schedule = WorkSchedule::create([
            'name' => 'simena '.$name,
            'work_start_time' => '08:00:00',
            'work_end_time' => '17:00:00',
            'work_days' => [1, 2, 3, 4, 5],
            'late_grace_minutes' => 15,
        ]);

        return Employee::create([
            'full_name' => $name,
            'employee_code' => 'T'.uniqid(),
            'pay_type' => 'hourly',
            'hourly_rate' => 25000,
            'work_schedule_id' => $schedule->id,
            'is_active' => true,
        ]);
    }
}
