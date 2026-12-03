<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hikvision_settings', function (Blueprint $table) {
            $table->id();
            $table->string('host', 255)->nullable();
            $table->unsignedSmallInteger('port')->default(443);
            $table->boolean('use_https')->default(true);
            $table->string('username', 100)->nullable();
            $table->text('password')->nullable();
            $table->boolean('verify_ssl')->default(false);
            $table->unsignedSmallInteger('timeout')->default(15);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hikvision_settings');
    }
};
