<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('call_logs')) {
            Schema::table('call_logs', function (Blueprint $table) {
                if (!Schema::hasColumn('call_logs', 'to_user_id')) {
                    $table->unsignedBigInteger('to_user_id')->nullable()->after('user_id');
                }
                if (!Schema::hasColumn('call_logs', 'call_category')) {
                    $table->string('call_category', 20)->default('customer')->after('call_type');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('call_logs')) {
            Schema::table('call_logs', function (Blueprint $table) {
                foreach (['to_user_id', 'call_category'] as $col) {
                    if (Schema::hasColumn('call_logs', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
