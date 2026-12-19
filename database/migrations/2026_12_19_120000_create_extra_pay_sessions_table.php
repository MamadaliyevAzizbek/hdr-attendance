<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('extra_pay_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->dateTime('entry_time');
            $table->dateTime('exit_time')->nullable();
            $table->decimal('hourly_rate', 12, 2);
            $table->unsignedInteger('worked_minutes')->default(0);
            $table->decimal('amount', 14, 2)->nullable();
            $table->string('settlement', 20)->default('open'); // open | pending | cash | monthly
            $table->timestamp('settled_at')->nullable();
            $table->timestamps();

            $table->unique(['employee_id', 'entry_time']);
            $table->index(['employee_id', 'settlement']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('extra_pay_sessions');
    }
};
