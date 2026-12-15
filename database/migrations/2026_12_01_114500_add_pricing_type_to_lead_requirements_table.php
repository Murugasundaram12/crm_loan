<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('lead_requirements', 'pricing_type')) {
            Schema::table('lead_requirements', function (Blueprint $table) {
                $table->string('pricing_type', 30)->default('slab')->after('name');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('lead_requirements', 'pricing_type')) {
            Schema::table('lead_requirements', function (Blueprint $table) {
                $table->dropColumn('pricing_type');
            });
        }
    }
};
