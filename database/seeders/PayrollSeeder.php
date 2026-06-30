<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\Payroll;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class PayrollSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $employees = Employee::where('is_active', true)->get();

        if ($employees->isEmpty()) {
            return;
        }

        $periodStart = Carbon::create(2024, 11, 1);
        $periodEnd = $periodStart->copy()->endOfMonth();
        $payDate = $periodEnd->copy();
        $payPeriod = $periodStart->format('Y-m');

        foreach ($employees as $employee) {
            $basicPay = round(((float) $employee->annual_salary) / 12, 2);
            $overtimePay = $employee->employment_type === 'part_time' ? 120.00 : 250.00;
            $bonus = $employee->employment_type === 'full_time' ? 150.00 : 0.00;
            $allowances = 75.00;
            $grossPay = round($basicPay + $overtimePay + $bonus + $allowances, 2);

            $incomeTax = round($grossPay * 0.16, 2);
            $employeeNi = round($grossPay * 0.08, 2);
            $employerNi = round($grossPay * 0.11, 2);
            $employeePension = $employee->pension_opted_out
                ? 0.00
                : round($grossPay * (((float) $employee->pension_contribution_percentage) / 100), 2);
            $employerPension = $employee->pension_opted_out ? 0.00 : round($grossPay * 0.03, 2);

            $studentLoan = 0.00;
            $otherDeductions = 0.00;

            $netPay = round(
                $grossPay - $incomeTax - $employeeNi - $employeePension - $studentLoan - $otherDeductions,
                2
            );

            Payroll::updateOrCreate(
                [
                    'employee_id' => $employee->id,
                    'pay_period' => $payPeriod,
                ],
                [
                    'pay_date' => $payDate,
                    'period_start' => $periodStart,
                    'period_end' => $periodEnd,
                    'gross_pay' => $grossPay,
                    'basic_pay' => $basicPay,
                    'overtime_pay' => $overtimePay,
                    'bonus' => $bonus,
                    'allowances' => $allowances,
                    'income_tax' => $incomeTax,
                    'employee_ni' => $employeeNi,
                    'employer_ni' => $employerNi,
                    'employee_pension' => $employeePension,
                    'employer_pension' => $employerPension,
                    'student_loan' => $studentLoan,
                    'other_deductions' => $otherDeductions,
                    'net_pay' => $netPay,
                    'tax_code_used' => $employee->tax_code ?? '1257L',
                    'tax_free_allowance' => 12570.00,
                    'taxable_pay_to_date' => $grossPay,
                    'tax_paid_to_date' => $incomeTax,
                    'ni_paid_to_date' => $employeeNi,
                    'is_processed' => true,
                    'is_submitted_to_hmrc' => false,
                    'submitted_at' => null,
                    'calculation_details' => [
                        'seeded' => true,
                        'source' => 'PayrollSeeder',
                    ],
                ]
            );
        }
    }
}
