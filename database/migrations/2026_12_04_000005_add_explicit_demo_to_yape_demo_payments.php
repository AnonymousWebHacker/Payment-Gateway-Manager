<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pgm_yape_demo_payments', function (Blueprint $table): void {
            $table->boolean('explicit_demo')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('pgm_yape_demo_payments', function (Blueprint $table): void {
            $table->dropColumn('explicit_demo');
        });
    }
};
