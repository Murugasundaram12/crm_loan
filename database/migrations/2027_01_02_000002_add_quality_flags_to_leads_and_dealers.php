<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            if (!Schema::hasColumn('leads', 'is_quality_lead')) {
                $table->boolean('is_quality_lead')->default(false)->after('status');
            }
        });

        Schema::table('dealers', function (Blueprint $table) {
            if (!Schema::hasColumn('dealers', 'is_quality_dealer')) {
                $table->boolean('is_quality_dealer')->default(false)->after('dealer_type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            if (Schema::hasColumn('leads', 'is_quality_lead')) {
                $table->dropColumn('is_quality_lead');
            }
        });

        Schema::table('dealers', function (Blueprint $table) {
            if (Schema::hasColumn('dealers', 'is_quality_dealer')) {
                $table->dropColumn('is_quality_dealer');
            }
        });
    }
};
