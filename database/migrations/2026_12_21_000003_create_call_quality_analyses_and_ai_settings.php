<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('call_quality_analyses')) {
            Schema::create('call_quality_analyses', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('call_recording_id')->unique();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->unsignedBigInteger('lead_id')->nullable();
                $table->unsignedBigInteger('customer_id')->nullable();
                $table->unsignedInteger('duration_seconds')->default(0);
                $table->string('status', 30)->default('pending'); // pending, completed, skipped, failed
                $table->boolean('is_quality_call')->default(false);
                $table->unsignedTinyInteger('quality_score')->nullable();
                $table->longText('transcript')->nullable();
                $table->text('ai_summary')->nullable();
                $table->text('recommended_action')->nullable();
                $table->text('error_message')->nullable();
                $table->timestamp('analyzed_at')->nullable();
                $table->timestamps();

                $table->foreign('call_recording_id')->references('call_id')->on('call_recordings')->onDelete('cascade');
                $table->index(['status', 'is_quality_call']);
                $table->index('analyzed_at');
            });
        }

        if (Schema::hasTable('general_settings')) {
            Schema::table('general_settings', function (Blueprint $table) {
                if (!Schema::hasColumn('general_settings', 'ai_quality_enabled')) {
                    $table->boolean('ai_quality_enabled')->default(false)->after('sms_auto_missed_call');
                }
                if (!Schema::hasColumn('general_settings', 'openai_api_key')) {
                    $table->text('openai_api_key')->nullable()->after('ai_quality_enabled');
                }
                if (!Schema::hasColumn('general_settings', 'openai_model')) {
                    $table->string('openai_model', 80)->default('gpt-4o-mini')->after('openai_api_key');
                }
                if (!Schema::hasColumn('general_settings', 'ai_min_call_duration')) {
                    $table->unsignedInteger('ai_min_call_duration')->default(15)->after('openai_model');
                }
                if (!Schema::hasColumn('general_settings', 'ai_quality_prompt')) {
                    $table->text('ai_quality_prompt')->nullable()->after('ai_min_call_duration');
                }
                if (!Schema::hasColumn('general_settings', 'ai_daily_report_time')) {
                    $table->string('ai_daily_report_time', 10)->default('18:30')->after('ai_quality_prompt');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('call_quality_analyses');

        if (Schema::hasTable('general_settings')) {
            Schema::table('general_settings', function (Blueprint $table) {
                foreach ([
                    'ai_daily_report_time',
                    'ai_quality_prompt',
                    'ai_min_call_duration',
                    'openai_model',
                    'openai_api_key',
                    'ai_quality_enabled',
                ] as $col) {
                    if (Schema::hasColumn('general_settings', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
