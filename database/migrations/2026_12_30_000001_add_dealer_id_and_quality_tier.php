<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('call_logs') && !Schema::hasColumn('call_logs', 'dealer_id')) {
            Schema::table('call_logs', function (Blueprint $table) {
                $table->foreignId('dealer_id')->nullable()->after('lead_id')->constrained('dealers')->nullOnDelete();
            });
        }

        if (Schema::hasTable('call_recordings') && !Schema::hasColumn('call_recordings', 'dealer_id')) {
            Schema::table('call_recordings', function (Blueprint $table) {
                $table->foreignId('dealer_id')->nullable()->after('lead_id')->constrained('dealers')->nullOnDelete();
            });
        }

        if (Schema::hasTable('call_quality_analyses')) {
            Schema::table('call_quality_analyses', function (Blueprint $table) {
                if (!Schema::hasColumn('call_quality_analyses', 'dealer_id')) {
                    $table->foreignId('dealer_id')->nullable()->after('lead_id')->constrained('dealers')->nullOnDelete();
                }
                if (!Schema::hasColumn('call_quality_analyses', 'quality_tier')) {
                    $table->string('quality_tier', 20)->nullable()->after('is_quality_call');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('call_quality_analyses')) {
            Schema::table('call_quality_analyses', function (Blueprint $table) {
                if (Schema::hasColumn('call_quality_analyses', 'dealer_id')) {
                    $table->dropForeign(['dealer_id']);
                    $table->dropColumn('dealer_id');
                }
                if (Schema::hasColumn('call_quality_analyses', 'quality_tier')) {
                    $table->dropColumn('quality_tier');
                }
            });
        }

        if (Schema::hasTable('call_recordings') && Schema::hasColumn('call_recordings', 'dealer_id')) {
            Schema::table('call_recordings', function (Blueprint $table) {
                $table->dropForeign(['dealer_id']);
                $table->dropColumn('dealer_id');
            });
        }

        if (Schema::hasTable('call_logs') && Schema::hasColumn('call_logs', 'dealer_id')) {
            Schema::table('call_logs', function (Blueprint $table) {
                $table->dropForeign(['dealer_id']);
                $table->dropColumn('dealer_id');
            });
        }
    }
};
