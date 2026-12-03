<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->decimal('second_visit_hourly_rate', 12, 2)->nullable()->after('hourly_rate');
        });

        if (Schema::hasColumn('work_schedules', 'second_visit_hourly_rate')) {
            $employees = DB::table('employees')->whereNotNull('work_schedule_id')->get(['id', 'work_schedule_id']);
            foreach ($employees as $row) {
                $rate = DB::table('work_schedules')->where('id', $row->work_schedule_id)->value('second_visit_hourly_rate');
                if ($rate !== null && $rate !== '') {
                    DB::table('employees')->where('id', $row->id)->update(['second_visit_hourly_rate' => $rate]);
                }
            }
            Schema::table('work_schedules', function (Blueprint $table) {
                $table->dropColumn('second_visit_hourly_rate');
            });
        }
    }

    public function down(): void
    {
        Schema::table('work_schedules', function (Blueprint $table) {
            $table->decimal('second_visit_hourly_rate', 12, 2)->nullable()->after('work_end_time');
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn('second_visit_hourly_rate');
        });
    }
};
