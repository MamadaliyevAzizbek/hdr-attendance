<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('work_schedules', function (Blueprint $table) {
            $table->time('lunch_break_start')->nullable()->after('work_end_time');
            $table->time('lunch_break_end')->nullable()->after('lunch_break_start');
        });
    }

    public function down(): void
    {
        Schema::table('work_schedules', function (Blueprint $table) {
            $table->dropColumn(['lunch_break_start', 'lunch_break_end']);
        });
    }
};
