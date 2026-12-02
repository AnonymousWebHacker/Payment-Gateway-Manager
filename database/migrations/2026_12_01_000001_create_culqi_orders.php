<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pgm_culqi_orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedInteger('invoice_id')->index();
            $table->unsignedInteger('company_id');
            $table->unsignedBigInteger('customer_id');
            $table->unsignedInteger('amount');
            $table->unsignedBigInteger('expires_at');
            $table->string('provider_id')->nullable()->unique();
            $table->string('status');
            $table->unsignedBigInteger('payment_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pgm_culqi_orders');
    }
};
