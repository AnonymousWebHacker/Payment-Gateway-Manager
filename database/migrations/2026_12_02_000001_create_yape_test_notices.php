<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pgm_yape_test_notices', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('amount_minor');
            $table->string('occurred_at', 32);
            $table->char('code_digest', 64);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pgm_yape_test_notices');
    }
};
