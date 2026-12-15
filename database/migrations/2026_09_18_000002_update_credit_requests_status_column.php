<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('credit_requests')) {
            // Modify status column to VARCHAR(100) to safely allow 'Forwarded to Product Manager'
            Schema::table('credit_requests', function (Blueprint $table) {
                $table->string('status', 100)
                    ->default('Pending Accountant / HR Approval')
                    ->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('credit_requests')) {
            if (DB::connection()->getDriverName() === 'mysql') {
                DB::statement("ALTER TABLE `credit_requests` MODIFY COLUMN `status` ENUM('Pending Admin Approval','Approved by Admin','Forwarded to Support','Credit Added','Rejected') NOT NULL DEFAULT 'Pending Admin Approval'");
            } else {
                Schema::table('credit_requests', function (Blueprint $table) {
                    $table->string('status', 100)
                        ->default('Pending Admin Approval')
                        ->change();
                });
            }
        }
    }
};
