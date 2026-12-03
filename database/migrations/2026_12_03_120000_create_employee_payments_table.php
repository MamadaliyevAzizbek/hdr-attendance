<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 14, 2);
            $table->string('type', 20)->default('payout'); // payout | avans
            $table->string('note')->nullable();
            $table->timestamp('paid_at');
            $table->timestamps();

            $table->index(['employee_id', 'paid_at']);
        });

        // Eski avans_sum ni to‘lovlar tarixiga ko‘chirish
        $rows = DB::table('employees')
            ->whereNotNull('avans_sum')
            ->where('avans_sum', '>', 0)
            ->get(['id', 'avans_sum', 'avans_izoh', 'updated_at']);

        foreach ($rows as $row) {
            DB::table('employee_payments')->insert([
                'employee_id' => $row->id,
                'amount' => $row->avans_sum,
                'type' => 'avans',
                'note' => $row->avans_izoh ?: 'Eski avans yozuvi',
                'paid_at' => $row->updated_at ?? now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_payments');
    }
};
