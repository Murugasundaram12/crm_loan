<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            if (!Schema::hasColumn('leads', 'rejected_date')) {
                $table->date('rejected_date')->nullable()->after('dispatched_date');
            }
            if (!Schema::hasColumn('leads', 'login_by')) {
                $table->unsignedBigInteger('login_by')->nullable()->after('rejected_date');
            }
            if (!Schema::hasColumn('leads', 'approved_by')) {
                $table->unsignedBigInteger('approved_by')->nullable()->after('login_by');
            }
            if (!Schema::hasColumn('leads', 'dispatched_by')) {
                $table->unsignedBigInteger('dispatched_by')->nullable()->after('approved_by');
            }
            if (!Schema::hasColumn('leads', 'rejected_by')) {
                $table->unsignedBigInteger('rejected_by')->nullable()->after('dispatched_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            foreach (['rejected_by', 'dispatched_by', 'approved_by', 'login_by', 'rejected_date'] as $col) {
                if (Schema::hasColumn('leads', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
