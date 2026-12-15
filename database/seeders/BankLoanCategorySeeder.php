<?php

namespace Database\Seeders;

use App\Models\LeadRequirement;
use Illuminate\Database\Seeder;

class BankLoanCategorySeeder extends Seeder
{
    /**
     * Idempotently ensure Bank Loan categories exist in lead_requirements
     * without modifying existing records or IDs.
     */
    public function run(): void
    {
        $categories = [
            '4-Wheeler Loan',
            'Used Vehicle Loan',
            'New Vehicle Loan',
            'Heavy Vehicle Loan',
        ];

        foreach ($categories as $name) {
            $exists = LeadRequirement::whereRaw('LOWER(TRIM(name)) = ?', [strtolower($name)])->exists();
            if (!$exists) {
                LeadRequirement::create([
                    'name'   => $name,
                    'status' => 1,
                ]);
            }
        }
    }
}
