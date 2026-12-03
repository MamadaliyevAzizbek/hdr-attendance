<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('pay_type', 20)->default('monthly')->after('position')
                ->comment('monthly|daily|weekly|hourly');
            $table->decimal('hourly_rate', 12, 2)->nullable()->after('pay_type');
            $table->time('work_start_time')->default('08:00')->after('hourly_rate');
            $table->time('work_end_time')->default('18:00')->after('work_start_time');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn(['pay_type', 'hourly_rate', 'work_start_time', 'work_end_time']);
        });
    }
};
