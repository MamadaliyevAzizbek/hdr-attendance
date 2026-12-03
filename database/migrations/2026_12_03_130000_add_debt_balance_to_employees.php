<?php

use App\Models\Employee;
use App\Services\PeriodReportService;
use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->decimal('debt_balance', 14, 2)->default(0)->after('avans_sum');
        });

        Schema::table('employee_payments', function (Blueprint $table) {
            $table->decimal('debt_delta', 14, 2)->default(0)->after('amount');
        });

        // Mavjud ortiqcha to‘lovlarni qarz sifatida belgilash
        $svc = app(PeriodReportService::class);
        Employee::query()->each(function (Employee $employee) use ($svc) {
            $totals = $svc->totalsForPeriod(
                Carbon::create(2000, 1, 1)->startOfDay(),
                now()->endOfDay(),
                (int) $employee->id
            );
            $earned = (float) ($totals[0]['salary'] ?? 0);
            $paid = (float) $employee->payments()->sum('amount');
            $debt = max(0, round($paid - $earned, 2));
            if ($debt > 0) {
                $employee->update(['debt_balance' => $debt]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('employee_payments', function (Blueprint $table) {
            $table->dropColumn('debt_delta');
        });
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn('debt_balance');
        });
    }
};
