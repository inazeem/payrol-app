<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Employee;
use App\Models\User;

class TestEmployeeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create a test user first
        User::firstOrCreate(
            ['email' => 'admin@payroll.com'],
            [
                'name' => 'Payroll Admin',
                'password' => bcrypt('password'),
                'email_verified_at' => now(),
            ]
        );

        // Create test employees
        $employees = [
            [
                'employee_number' => 'EMP001',
                'title' => 'Mr',
                'first_name' => 'John',
                'last_name' => 'Smith',
                'email' => 'john.smith@company.com',
                'phone' => '07123456789',
                'address' => '123 Main Street, London',
                'postcode' => 'SW1A 1AA',
                'date_of_birth' => '1985-06-15',
                'national_insurance_number' => 'AB123456C',
                'tax_code' => '1257L',
                'annual_salary' => 35000.00,
                'employment_type' => 'full_time',
                'start_date' => '2023-01-15',
                'bank_name' => 'Barclays Bank',
                'bank_account_number' => '12345678',
                'bank_sort_code' => '20-00-00',
                'is_active' => true,
                'pension_opted_out' => false,
                'pension_contribution_percentage' => 5.0,
            ],
            [
                'employee_number' => 'EMP002',
                'title' => 'Ms',
                'first_name' => 'Sarah',
                'last_name' => 'Johnson',
                'email' => 'sarah.johnson@company.com',
                'phone' => '07987654321',
                'address' => '456 Oak Avenue, Manchester',
                'postcode' => 'M1 1AA',
                'date_of_birth' => '1990-03-22',
                'national_insurance_number' => 'CD789012E',
                'tax_code' => '1257L',
                'annual_salary' => 42000.00,
                'employment_type' => 'full_time',
                'start_date' => '2022-09-01',
                'bank_name' => 'HSBC',
                'bank_account_number' => '87654321',
                'bank_sort_code' => '40-00-00',
                'is_active' => true,
                'pension_opted_out' => false,
                'pension_contribution_percentage' => 3.0,
            ],
            [
                'employee_number' => 'EMP003',
                'title' => 'Dr',
                'first_name' => 'Michael',
                'last_name' => 'Brown',
                'email' => 'michael.brown@company.com',
                'phone' => '07555123456',
                'address' => '789 High Street, Birmingham',
                'postcode' => 'B1 1AA',
                'date_of_birth' => '1982-11-08',
                'national_insurance_number' => 'EF345678G',
                'tax_code' => '1257L',
                'annual_salary' => 55000.00,
                'employment_type' => 'full_time',
                'start_date' => '2021-03-10',
                'bank_name' => 'Lloyds Bank',
                'bank_account_number' => '11223344',
                'bank_sort_code' => '30-00-00',
                'is_active' => true,
                'pension_opted_out' => false,
                'pension_contribution_percentage' => 6.0,
            ],
            [
                'employee_number' => 'EMP004',
                'title' => 'Mrs',
                'first_name' => 'Emma',
                'last_name' => 'Wilson',
                'email' => 'emma.wilson@company.com',
                'phone' => '07444987654',
                'address' => '321 Church Lane, Leeds',
                'postcode' => 'LS1 1AA',
                'date_of_birth' => '1988-07-14',
                'national_insurance_number' => 'GH901234I',
                'tax_code' => '1257L',
                'annual_salary' => 28000.00,
                'employment_type' => 'part_time',
                'start_date' => '2023-06-01',
                'bank_name' => 'NatWest',
                'bank_account_number' => '55667788',
                'bank_sort_code' => '60-00-00',
                'is_active' => true,
                'pension_opted_out' => true,
                'pension_contribution_percentage' => 0.0,
            ],
            [
                'employee_number' => 'EMP005',
                'title' => 'Mr',
                'first_name' => 'David',
                'last_name' => 'Taylor',
                'email' => 'david.taylor@company.com',
                'phone' => '07333456789',
                'address' => '654 Victoria Road, Liverpool',
                'postcode' => 'L1 1AA',
                'date_of_birth' => '1975-12-03',
                'national_insurance_number' => 'IJ567890K',
                'tax_code' => '1257L',
                'annual_salary' => 48000.00,
                'employment_type' => 'full_time',
                'start_date' => '2020-11-15',
                'end_date' => '2024-01-31',
                'bank_name' => 'Santander',
                'bank_account_number' => '99887766',
                'bank_sort_code' => '09-00-00',
                'is_active' => false,
                'pension_opted_out' => false,
                'pension_contribution_percentage' => 4.0,
            ],
        ];

        foreach ($employees as $employeeData) {
            Employee::firstOrCreate(
                ['employee_number' => $employeeData['employee_number']],
                $employeeData
            );
        }

        $this->command->info('Test employees created successfully!');
    }
}
