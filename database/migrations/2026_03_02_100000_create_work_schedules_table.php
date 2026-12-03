<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // masalan: "Standart 8-18", "Yarim kunlik"
            $table->time('work_start_time')->default('08:00');
            $table->time('work_end_time')->default('18:00');
            $table->json('work_days')->nullable(); // [1,2,3,4,5] = Dushanba-Juma (1=Mon .. 7=Sun)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_schedules');
    }
};
