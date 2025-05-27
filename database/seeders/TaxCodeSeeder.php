<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\TaxCode;

class TaxCodeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $taxCodes = [
            [
                'code' => '1257L',
                'description' => 'Standard tax code for 2024-25',
                'personal_allowance' => 12570.00,
                'basic_rate_threshold' => 37700.00,
                'higher_rate_threshold' => 125140.00,
                'additional_rate_threshold' => 125140.00,
                'basic_rate' => 20.00,
                'higher_rate' => 40.00,
                'additional_rate' => 45.00,
                'tax_year' => '2024-25',
                'is_active' => true
            ],
            [
                'code' => 'BR',
                'description' => 'Basic rate - all income taxed at 20%',
                'personal_allowance' => 0.00,
                'basic_rate_threshold' => 999999.00,
                'higher_rate_threshold' => 999999.00,
                'additional_rate_threshold' => 999999.00,
                'basic_rate' => 20.00,
                'higher_rate' => 20.00,
                'additional_rate' => 20.00,
                'tax_year' => '2024-25',
                'is_active' => true
            ],
            [
                'code' => 'D0',
                'description' => 'Higher rate - all income taxed at 40%',
                'personal_allowance' => 0.00,
                'basic_rate_threshold' => 0.00,
                'higher_rate_threshold' => 999999.00,
                'additional_rate_threshold' => 999999.00,
                'basic_rate' => 40.00,
                'higher_rate' => 40.00,
                'additional_rate' => 40.00,
                'tax_year' => '2024-25',
                'is_active' => true
            ],
            [
                'code' => 'D1',
                'description' => 'Additional rate - all income taxed at 45%',
                'personal_allowance' => 0.00,
                'basic_rate_threshold' => 0.00,
                'higher_rate_threshold' => 0.00,
                'additional_rate_threshold' => 999999.00,
                'basic_rate' => 45.00,
                'higher_rate' => 45.00,
                'additional_rate' => 45.00,
                'tax_year' => '2024-25',
                'is_active' => true
            ],
            [
                'code' => '0T',
                'description' => 'No tax-free personal allowance',
                'personal_allowance' => 0.00,
                'basic_rate_threshold' => 37700.00,
                'higher_rate_threshold' => 125140.00,
                'additional_rate_threshold' => 125140.00,
                'basic_rate' => 20.00,
                'higher_rate' => 40.00,
                'additional_rate' => 45.00,
                'tax_year' => '2024-25',
                'is_active' => true
            ],
            [
                'code' => 'NT',
                'description' => 'No tax to be deducted',
                'personal_allowance' => 999999.00,
                'basic_rate_threshold' => 999999.00,
                'higher_rate_threshold' => 999999.00,
                'additional_rate_threshold' => 999999.00,
                'basic_rate' => 0.00,
                'higher_rate' => 0.00,
                'additional_rate' => 0.00,
                'tax_year' => '2024-25',
                'is_active' => true
            ]
        ];

        foreach ($taxCodes as $taxCode) {
            TaxCode::updateOrCreate(
                ['code' => $taxCode['code'], 'tax_year' => $taxCode['tax_year']],
                $taxCode
            );
        }
    }
}
