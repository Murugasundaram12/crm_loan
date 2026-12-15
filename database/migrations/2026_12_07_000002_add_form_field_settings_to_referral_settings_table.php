<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('referral_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('referral_settings', 'form_fields_config')) {
                $table->json('form_fields_config')->nullable();
            }
            if (!Schema::hasColumn('referral_settings', 'proposal_list_columns')) {
                $table->json('proposal_list_columns')->nullable();
            }
            if (!Schema::hasColumn('referral_settings', 'payment_list_columns')) {
                $table->json('payment_list_columns')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('referral_settings', function (Blueprint $table) {
            foreach (['form_fields_config', 'proposal_list_columns', 'payment_list_columns'] as $col) {
                if (Schema::hasColumn('referral_settings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
