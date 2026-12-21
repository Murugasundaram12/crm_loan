<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('dealers')) {
            Schema::create('dealers', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('owner_name')->nullable();
                $table->string('mobile', 25)->nullable();
                $table->string('email', 191)->nullable();
                $table->string('city', 120)->nullable();
                $table->text('address')->nullable();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->string('dealer_type', 30)->default('dealer'); // 'dealer' | 'prime_dealer'
                $table->unsignedInteger('monthly_case_target')->default(0);
                $table->tinyInteger('status')->default(1);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['dealer_type', 'status']);
                $table->index('name');
                $table->index('mobile');
            });
        }

        if (Schema::hasTable('leads') && !Schema::hasColumn('leads', 'dealer_id')) {
            Schema::table('leads', function (Blueprint $table) {
                $table->foreignId('dealer_id')->nullable()->after('customer_id')->constrained('dealers')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('leads') && Schema::hasColumn('leads', 'dealer_id')) {
            Schema::table('leads', function (Blueprint $table) {
                $table->dropConstrainedForeignId('dealer_id');
            });
        }

        Schema::dropIfExists('dealers');
    }
};
