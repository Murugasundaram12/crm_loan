<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('templates')) {
            Schema::table('templates', function (Blueprint $table) {
                if (!Schema::hasColumn('templates', 'template_name')) {
                    $table->string('template_name', 100)->nullable()->after('type');
                }
                if (!Schema::hasColumn('templates', 'dlt_template_id')) {
                    $table->string('dlt_template_id', 100)->nullable()->after('template_name');
                }
            });
        }

        if (Schema::hasTable('general_settings')) {
            Schema::table('general_settings', function (Blueprint $table) {
                if (!Schema::hasColumn('general_settings', 'company_helpline')) {
                    $table->string('company_helpline', 50)->nullable()->after('whatsapp_no');
                }
                if (!Schema::hasColumn('general_settings', 'instantalerts_api_key')) {
                    $table->string('instantalerts_api_key', 255)->nullable()->after('company_helpline');
                }
                if (!Schema::hasColumn('general_settings', 'instantalerts_sender_id')) {
                    $table->string('instantalerts_sender_id', 50)->nullable()->after('instantalerts_api_key');
                }
                if (!Schema::hasColumn('general_settings', 'instantalerts_entity_id')) {
                    $table->string('instantalerts_entity_id', 100)->nullable()->after('instantalerts_sender_id');
                }
                if (!Schema::hasColumn('general_settings', 'sms_auto_missed_call')) {
                    $table->boolean('sms_auto_missed_call')->default(true)->after('instantalerts_entity_id');
                }
            });
        }

        if (!Schema::hasTable('sms_logs')) {
            Schema::create('sms_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('template_id')->nullable();
                $table->string('template_name', 100)->nullable();
                $table->string('dlt_template_id', 100)->nullable();
                $table->unsignedBigInteger('call_id')->nullable();
                $table->string('phone', 30);
                $table->text('message');
                $table->string('provider', 50)->default('instantalerts');
                $table->string('status', 30)->default('sent');
                $table->text('response')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_logs');
        if (Schema::hasTable('general_settings')) {
            Schema::table('general_settings', function (Blueprint $table) {
                foreach (['company_helpline', 'instantalerts_api_key', 'instantalerts_sender_id', 'instantalerts_entity_id', 'sms_auto_missed_call'] as $col) {
                    if (Schema::hasColumn('general_settings', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
        if (Schema::hasTable('templates')) {
            Schema::table('templates', function (Blueprint $table) {
                foreach (['template_name', 'dlt_template_id'] as $col) {
                    if (Schema::hasColumn('templates', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
