<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\EmployeePayment;
use Carbon\Carbon;

class EmployeeWalletService
{
    public function __construct(
        protected PeriodReportService $periodReport
    ) {}

    public function earnedTotal(Employee $employee): float
    {
        $totals = $this->periodReport->totalsForPeriod(
            Carbon::create(2000, 1, 1)->startOfDay(),
            now()->endOfDay(),
            (int) $employee->id
        );

        return round((float) ($totals[0]['salary'] ?? 0), 2);
    }

    public function paidTotal(Employee $employee): float
    {
        return round((float) $employee->payments()->sum('amount'), 2);
    }

    /**
     * Avtomatik hisob: qoldiq = yig‘ilgan − to‘langan (minusga ham tushadi).
     *
     * @return array{earned: float, paid: float, balance: float}
     */
    public function summary(Employee $employee): array
    {
        $earned = $this->earnedTotal($employee);
        $paid = $this->paidTotal($employee);

        return [
            'earned' => $earned,
            'paid' => $paid,
            'balance' => round($earned - $paid, 2),
        ];
    }

    public function storeCashPayment(
        Employee $employee,
        float $amount,
        string $type,
        Carbon $paidAt,
        ?string $note = null
    ): EmployeePayment {
        return EmployeePayment::create([
            'employee_id' => $employee->id,
            'amount' => $amount,
            'debt_delta' => 0,
            'type' => $type,
            'note' => $note,
            'paid_at' => $paidAt,
        ]);
    }

    public function deletePayment(Employee $employee, EmployeePayment $payment): void
    {
        if ((int) $payment->employee_id !== (int) $employee->id) {
            abort(404);
        }
        $payment->delete();
    }
}
