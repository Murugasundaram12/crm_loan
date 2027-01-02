<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('general_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('general_settings', 'ai_dealer_quality_prompt')) {
                $table->text('ai_dealer_quality_prompt')->nullable()->after('ai_quality_prompt');
            }
        });
    }

    public function down(): void
    {
        Schema::table('general_settings', function (Blueprint $table) {
            if (Schema::hasColumn('general_settings', 'ai_dealer_quality_prompt')) {
                $table->dropColumn('ai_dealer_quality_prompt');
            }
        });
    }
};
