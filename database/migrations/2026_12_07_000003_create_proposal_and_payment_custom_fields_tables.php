<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('proposal_custom_fields')) {
            Schema::create('proposal_custom_fields', function (Blueprint $table) {
                $table->id();
                $table->string('field_label');
                $table->string('field_name')->unique();
                $table->string('field_type')->default('text');
                $table->text('field_options')->nullable();
                $table->string('is_required')->default('No');
                $table->integer('sort_order')->default(0);
                $table->tinyInteger('status')->default(1);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('payment_custom_fields')) {
            Schema::create('payment_custom_fields', function (Blueprint $table) {
                $table->id();
                $table->string('field_label');
                $table->string('field_name')->unique();
                $table->string('field_type')->default('text');
                $table->text('field_options')->nullable();
                $table->string('is_required')->default('No');
                $table->integer('sort_order')->default(0);
                $table->tinyInteger('status')->default(1);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (Schema::hasTable('proposals') && !Schema::hasColumn('proposals', 'custom_fields')) {
            Schema::table('proposals', function (Blueprint $table) {
                $table->json('custom_fields')->nullable()->after('notes');
            });
        }

        if (Schema::hasTable('payments') && !Schema::hasColumn('payments', 'custom_fields')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->json('custom_fields')->nullable()->after('remarks');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('proposals', 'custom_fields')) {
            Schema::table('proposals', fn (Blueprint $t) => $t->dropColumn('custom_fields'));
        }
        if (Schema::hasColumn('payments', 'custom_fields')) {
            Schema::table('payments', fn (Blueprint $t) => $t->dropColumn('custom_fields'));
        }
        Schema::dropIfExists('proposal_custom_fields');
        Schema::dropIfExists('payment_custom_fields');
    }
};
