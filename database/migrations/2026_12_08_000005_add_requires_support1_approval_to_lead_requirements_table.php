<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('lead_requirements') && !Schema::hasColumn('lead_requirements', 'requires_support1_approval')) {
            Schema::table('lead_requirements', function (Blueprint $table) {
                $table->boolean('requires_support1_approval')->default(false)->after('pricing_type');
            });

            DB::table('lead_requirements')
                ->whereRaw('LOWER(TRIM(name)) IN (?, ?)', ['database', 'web'])
                ->update(['requires_support1_approval' => true]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('lead_requirements') && Schema::hasColumn('lead_requirements', 'requires_support1_approval')) {
            Schema::table('lead_requirements', function (Blueprint $table) {
                $table->dropColumn('requires_support1_approval');
            });
        }
    }
};
