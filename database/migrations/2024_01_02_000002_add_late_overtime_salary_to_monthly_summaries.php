<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('monthly_summaries', function (Blueprint $table) {
            $table->unsignedInteger('late_total_minutes')->default(0)->after('early_leave_count');
            $table->unsignedInteger('overtime_total_minutes')->default(0)->after('late_total_minutes');
            $table->decimal('calculated_salary', 14, 2)->nullable()->after('overtime_total_minutes')
                ->comment('Soatbay bo\'lsa: total_hours * hourly_rate');
        });
    }

    public function down(): void
    {
        Schema::table('monthly_summaries', function (Blueprint $table) {
            $table->dropColumn(['late_total_minutes', 'overtime_total_minutes', 'calculated_salary']);
        });
    }
};
