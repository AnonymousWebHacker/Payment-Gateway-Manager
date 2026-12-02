<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pgm_yape_pilot_settings', function (Blueprint $table) {
            $table->text('n8n_webhook_url')->nullable();
            $table->char('token_hash', 64)->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('pgm_yape_pilot_settings')->whereNull('token_hash')->delete();

        Schema::table('pgm_yape_pilot_settings', function (Blueprint $table) {
            $table->dropColumn('n8n_webhook_url');
            $table->char('token_hash', 64)->nullable(false)->change();
        });
    }
};
