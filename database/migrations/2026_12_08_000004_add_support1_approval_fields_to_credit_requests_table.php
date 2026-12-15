<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('credit_requests')) {
            Schema::table('credit_requests', function (Blueprint $table) {
                if (!Schema::hasColumn('credit_requests', 'support1_approved_by')) {
                    $table->unsignedBigInteger('support1_approved_by')->nullable()->after('support_remarks');
                }
                if (!Schema::hasColumn('credit_requests', 'support1_approved_at')) {
                    $table->timestamp('support1_approved_at')->nullable()->after('support1_approved_by');
                }
                if (!Schema::hasColumn('credit_requests', 'support1_remarks')) {
                    $table->text('support1_remarks')->nullable()->after('support1_approved_at');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('credit_requests')) {
            Schema::table('credit_requests', function (Blueprint $table) {
                foreach (['support1_approved_by', 'support1_approved_at', 'support1_remarks'] as $col) {
                    if (Schema::hasColumn('credit_requests', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
