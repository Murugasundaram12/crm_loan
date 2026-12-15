<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('leads')) {
            return;
        }

        Schema::table('leads', function (Blueprint $table) {
            if (!Schema::hasColumn('leads', 'approved_amount')) {
                $table->decimal('approved_amount', 12, 2)->nullable()->after('expected_amount');
            }
            if (!Schema::hasColumn('leads', 'debited_amount')) {
                $table->decimal('debited_amount', 12, 2)->nullable()->after('approved_amount');
            }
            if (!Schema::hasColumn('leads', 'vehicle_model')) {
                $table->string('vehicle_model', 150)->nullable()->after('debited_amount');
            }
            if (!Schema::hasColumn('leads', 'vehicle_number')) {
                $table->string('vehicle_number', 50)->nullable()->after('vehicle_model');
            }
            if (!Schema::hasColumn('leads', 'vehicle_year')) {
                $table->unsignedSmallInteger('vehicle_year')->nullable()->after('vehicle_number');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('leads')) {
            return;
        }

        Schema::table('leads', function (Blueprint $table) {
            $drop = [];
            foreach (['approved_amount', 'debited_amount', 'vehicle_model', 'vehicle_number', 'vehicle_year'] as $col) {
                if (Schema::hasColumn('leads', $col)) {
                    $drop[] = $col;
                }
            }
            if (!empty($drop)) {
                $table->dropColumn($drop);
            }
        });
    }
};
