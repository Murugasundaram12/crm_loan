<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('general_settings') && Schema::hasColumn('general_settings', 'instantalerts_entity_id')) {
            Schema::table('general_settings', function (Blueprint $table) {
                $table->dropColumn('instantalerts_entity_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('general_settings') && !Schema::hasColumn('general_settings', 'instantalerts_entity_id')) {
            Schema::table('general_settings', function (Blueprint $table) {
                $table->string('instantalerts_entity_id', 100)->nullable()->after('instantalerts_sender_id');
            });
        }
    }
};
