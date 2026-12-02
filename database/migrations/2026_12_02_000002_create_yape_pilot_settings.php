<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pgm_yape_pilot_settings', function (Blueprint $table) {
            $table->unsignedInteger('id')->primary();
            $table->boolean('enabled')->default(false);
            $table->char('token_hash', 64);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pgm_yape_pilot_settings');
    }
};
