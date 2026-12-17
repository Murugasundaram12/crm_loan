<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('customers') && !Schema::hasColumn('customers', 'remarks')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->text('remarks')->nullable()->after('pincode');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('customers') && Schema::hasColumn('customers', 'remarks')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->dropColumn('remarks');
            });
        }
    }
};
