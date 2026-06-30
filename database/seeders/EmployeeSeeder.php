<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Employee;

class EmployeeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $employees = [
            [
                'employee_number' => 'EMP001',
                'title' => 'Mr',
                'first_name' => 'John',
                'last_name' => 'Smith',
                'email' => 'john.smith@company.com',
                'phone' => '07700 900123',
                'address' => '123 High Street, London',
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
                'pension_contribution_percentage' => 5.00,
                'emergency_contact' => [
                    'name' => 'Jane Smith',
                    'relationship' => 'Spouse',
                    'phone' => '07700 900124'
                ]
            ],
            [
                'employee_number' => 'EMP002',
                'title' => 'Ms',
                'first_name' => 'Sarah',
                'last_name' => 'Johnson',
                'email' => 'sarah.johnson@company.com',
                'phone' => '07700 900125',
                'address' => '456 Oak Avenue, Manchester',
                'postcode' => 'M1 1AA',
                'date_of_birth' => '1990-03-22',
                'national_insurance_number' => 'JL123456C',
                'tax_code' => '1257L',
                'annual_salary' => 42000.00,
                'employment_type' => 'full_time',
                'start_date' => '2022-09-01',
                'bank_name' => 'HSBC',
                'bank_account_number' => '87654321',
                'bank_sort_code' => '40-00-00',
                'is_active' => true,
                'pension_opted_out' => false,
                'pension_contribution_percentage' => 6.00,
                'emergency_contact' => [
                    'name' => 'Michael Johnson',
                    'relationship' => 'Brother',
                    'phone' => '07700 900126'
                ]
            ],
            [
                'employee_number' => 'EMP003',
                'title' => 'Dr',
                'first_name' => 'David',
                'last_name' => 'Williams',
                'email' => 'david.williams@company.com',
                'phone' => '07700 900127',
                'address' => '789 Park Road, Birmingham',
                'postcode' => 'B1 1AA',
                'date_of_birth' => '1978-11-08',
                'national_insurance_number' => 'WM123456D',
                'tax_code' => '1257L',
                'annual_salary' => 65000.00,
                'employment_type' => 'full_time',
                'start_date' => '2020-04-01',
                'bank_name' => 'Lloyds Bank',
                'bank_account_number' => '11223344',
                'bank_sort_code' => '30-00-00',
                'is_active' => true,
                'pension_opted_out' => false,
                'pension_contribution_percentage' => 8.00,
                'emergency_contact' => [
                    'name' => 'Emma Williams',
                    'relationship' => 'Wife',
                    'phone' => '07700 900128'
                ]
            ],
            [
                'employee_number' => 'EMP004',
                'title' => 'Mrs',
                'first_name' => 'Lisa',
                'last_name' => 'Brown',
                'email' => 'lisa.brown@company.com',
                'phone' => '07700 900129',
                'address' => '321 Church Lane, Leeds',
                'postcode' => 'LS1 1AA',
                'date_of_birth' => '1992-07-14',
                'national_insurance_number' => 'GH901234D',
                'tax_code' => '1257L',
                'annual_salary' => 28000.00,
                'hourly_rate' => 15.50,
                'employment_type' => 'part_time',
                'start_date' => '2024-01-08',
                'bank_name' => 'NatWest',
                'bank_account_number' => '55667788',
                'bank_sort_code' => '60-00-00',
                'is_active' => true,
                'pension_opted_out' => true,
                'pension_contribution_percentage' => 0.00,
                'emergency_contact' => [
                    'name' => 'Robert Brown',
                    'relationship' => 'Husband',
                    'phone' => '07700 900130'
                ]
            ]
        ];

        foreach ($employees as $employee) {
            Employee::updateOrCreate(
                ['employee_number' => $employee['employee_number']],
                $employee
            );
        }
    }
}
