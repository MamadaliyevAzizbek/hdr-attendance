<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->dateTime('event_time');
            $table->string('event_type', 20)->comment('entry|exit');
            $table->string('door_name')->nullable();
            $table->string('hikvision_event_id')->nullable()->unique();
            $table->string('raw_data')->nullable()->comment('Hikvision dan kelgan to\'liq event');
            $table->timestamps();

            $table->index(['employee_id', 'event_time']);
            $table->index('event_time');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_logs');
    }
};
