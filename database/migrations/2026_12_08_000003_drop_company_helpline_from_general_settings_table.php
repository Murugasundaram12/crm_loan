<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('general_settings') && Schema::hasColumn('general_settings', 'company_helpline')) {
            Schema::table('general_settings', function (Blueprint $table) {
                $table->dropColumn('company_helpline');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('general_settings') && !Schema::hasColumn('general_settings', 'company_helpline')) {
            Schema::table('general_settings', function (Blueprint $table) {
                $table->string('company_helpline', 50)->nullable()->after('whatsapp_no');
            });
        }
    }
};
