<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('monthly_summaries', function (Blueprint $table) {
            $table->unsignedInteger('second_visit_minutes')->default(0)->after('overtime_total_minutes');
            $table->decimal('second_visit_salary', 14, 2)->nullable()->after('second_visit_minutes');
        });
    }

    public function down(): void
    {
        Schema::table('monthly_summaries', function (Blueprint $table) {
            $table->dropColumn(['second_visit_minutes', 'second_visit_salary']);
        });
    }
};

