<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'daily_call_target')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedInteger('daily_call_target')->default(25)->after('check_out_time');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'daily_call_target')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('daily_call_target');
            });
        }
    }
};
