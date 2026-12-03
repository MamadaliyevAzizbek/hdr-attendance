<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->foreignId('work_schedule_id')->nullable()->after('hourly_rate')->constrained('work_schedules')->nullOnDelete();
        });
        Schema::table('employees', function (Blueprint $table) {
            $table->time('work_start_time')->nullable()->change();
            $table->time('work_end_time')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropForeign(['work_schedule_id']);
        });
        Schema::table('employees', function (Blueprint $table) {
            $table->time('work_start_time')->default('08:00')->change();
            $table->time('work_end_time')->default('18:00')->change();
        });
    }
};
