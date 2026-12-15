<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('extra_works', function (Blueprint $table) {
            $table->date('date')->nullable()->after('user_id');
        });

        // Update existing NULL dates
        DB::table('extra_works')
            ->whereNull('date')
            ->update([
                'date' => DB::raw('DATE(created_at)')
            ]);

        // Change to NOT NULL with no default
        Schema::table('extra_works', function (Blueprint $table) {
            $table->date('date')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('extra_works', function (Blueprint $table) {
            $table->dropColumn('date');
        });
    }
};
