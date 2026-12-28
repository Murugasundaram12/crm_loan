<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('finance_banks')) {
            Schema::create('finance_banks', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->tinyInteger('status')->default(1)->comment('1: Active, 0: Inactive');
                $table->timestamps();
                $table->softDeletes();
            });
        }

        $defaults = [
            'TVS Credit Services Ltd.',
            'M&M Finance',
            'HDFC Bank Ltd.',
            'IndusInd Finance Ltd.',
            'Tata Capital Finance',
            'Hero FinCorp Ltd.',
            'Cholamandalam Finance',
            'IDFC Bank Ltd.',
            'Indo-Star Finance',
            'IKF Finance Ltd.',
            'Jana Small Bank Ltd.',
            'Equitas Finance Ltd.',
            'Piramal Finance Ltd.',
            'Bajaj FinServ',
            'ESAF Bank Ltd.',
            'Bandhan Bank Ltd.',
            'Kotak Mahindra Finance Ltd.',
            'Hinduja Finance Ltd.',
            'RBL Bank Ltd.',
        ];

        $now = now();
        foreach ($defaults as $name) {
            $exists = DB::table('finance_banks')->where('name', $name)->exists();
            if (!$exists) {
                DB::table('finance_banks')->insert([
                    'name'       => $name,
                    'status'     => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_banks');
    }
};
