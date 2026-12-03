<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pgm_yape_demo_payments', function (Blueprint $table) {
            $table->string('token', 64)->primary();
            $table->unsignedInteger('invoice_id')->unique();
            $table->unsignedBigInteger('amount_minor');
            $table->string('code_digest', 64)->nullable();
            $table->uuid('notice_id')->nullable()->unique();
            $table->unsignedInteger('payment_id')->nullable();
            $table->timestamp('expires_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pgm_yape_demo_payments');
    }
};
