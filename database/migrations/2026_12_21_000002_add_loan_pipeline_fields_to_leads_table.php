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
            if (!Schema::hasColumn('leads', 'finance_bank_name')) {
                $table->string('finance_bank_name', 150)->nullable()->after('debited_amount');
            }
            if (!Schema::hasColumn('leads', 'login_amount')) {
                $table->decimal('login_amount', 12, 2)->nullable()->after('finance_bank_name');
            }
            if (!Schema::hasColumn('leads', 'login_date')) {
                $table->date('login_date')->nullable()->after('login_amount');
            }
            if (!Schema::hasColumn('leads', 'approved_date')) {
                $table->date('approved_date')->nullable()->after('login_date');
            }
            if (!Schema::hasColumn('leads', 'dispatched_date')) {
                $table->date('dispatched_date')->nullable()->after('approved_date');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('leads')) {
            return;
        }

        Schema::table('leads', function (Blueprint $table) {
            foreach (['dispatched_date', 'approved_date', 'login_date', 'login_amount', 'finance_bank_name'] as $col) {
                if (Schema::hasColumn('leads', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
