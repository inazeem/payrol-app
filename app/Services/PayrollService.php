<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Payroll;
use App\Models\TaxCode;
use App\Models\Deduction;
use Carbon\Carbon;

class PayrollService
{
    /**
     * Calculate payroll for an employee for a given period
     */
    public function calculatePayroll(Employee $employee, string $payPeriod, Carbon $payDate): Payroll
    {
        $grossPay = $this->calculateGrossPay($employee, $payPeriod);
        $taxCode = TaxCode::where('code', $employee->tax_code)
                         ->where('is_active', true)
                         ->first();
        
        if (!$taxCode) {
            throw new \Exception("Tax code {$employee->tax_code} not found");
        }

        // Calculate year-to-date figures
        $ytdFigures = $this->calculateYearToDateFigures($employee, $payPeriod);
        
        // Calculate income tax
        $incomeTax = $this->calculateIncomeTax($grossPay, $taxCode, $ytdFigures);
        
        // Calculate National Insurance
        $nationalInsurance = $this->calculateNationalInsurance($grossPay, $ytdFigures);
        
        // Calculate pension contributions
        $pensionContributions = $this->calculatePensionContributions($employee, $grossPay);
        
        // Calculate other deductions
        $otherDeductions = $this->calculateOtherDeductions($employee, $grossPay);
        
        // Calculate net pay
        $netPay = $grossPay - $incomeTax - $nationalInsurance['employee'] - 
                 $pensionContributions['employee'] - $otherDeductions;

        return new Payroll([
            'employee_id' => $employee->id,
            'pay_period' => $payPeriod,
            'pay_date' => $payDate,
            'period_start' => $this->getPeriodStart($payPeriod),
            'period_end' => $this->getPeriodEnd($payPeriod),
            'gross_pay' => $grossPay,
            'basic_pay' => $grossPay, // Simplified for now
            'income_tax' => $incomeTax,
            'employee_ni' => $nationalInsurance['employee'],
            'employer_ni' => $nationalInsurance['employer'],
            'employee_pension' => $pensionContributions['employee'],
            'employer_pension' => $pensionContributions['employer'],
            'other_deductions' => $otherDeductions,
            'net_pay' => $netPay,
            'tax_code_used' => $employee->tax_code,
            'tax_free_allowance' => $taxCode->personal_allowance,
            'taxable_pay_to_date' => $ytdFigures['taxable_pay'] + $grossPay,
            'tax_paid_to_date' => $ytdFigures['tax_paid'] + $incomeTax,
            'ni_paid_to_date' => $ytdFigures['ni_paid'] + $nationalInsurance['employee'],
            'calculation_details' => [
                'tax_calculation' => $this->getTaxCalculationDetails($grossPay, $taxCode),
                'ni_calculation' => $this->getNICalculationDetails($grossPay),
                'pension_calculation' => $pensionContributions
            ]
        ]);
    }

    /**
     * Calculate gross pay for the period
     */
    private function calculateGrossPay(Employee $employee, string $payPeriod): float
    {
        // For monthly salary
        if ($employee->employment_type === 'full_time') {
            return round($employee->annual_salary / 12, 2);
        }
        
        // For hourly workers - would need timesheet data
        // This is simplified for demonstration
        return round($employee->hourly_rate * 160, 2); // Assuming 160 hours per month
    }

    /**
     * Calculate UK income tax
     */
    private function calculateIncomeTax(float $grossPay, TaxCode $taxCode, array $ytdFigures): float
    {
        $annualGrossPay = $grossPay * 12; // Simplified monthly calculation
        $taxableIncome = max(0, $annualGrossPay - $taxCode->personal_allowance);
        
        $annualTax = 0;
        
        // Basic rate (20%)
        if ($taxableIncome > 0) {
            $basicRateTax = min($taxableIncome, $taxCode->basic_rate_threshold) * ($taxCode->basic_rate / 100);
            $annualTax += $basicRateTax;
        }
        
        // Higher rate (40%)
        if ($taxableIncome > $taxCode->basic_rate_threshold) {
            $higherRateIncome = min($taxableIncome - $taxCode->basic_rate_threshold, 
                                  $taxCode->higher_rate_threshold - $taxCode->basic_rate_threshold);
            $annualTax += $higherRateIncome * ($taxCode->higher_rate / 100);
        }
        
        // Additional rate (45%)
        if ($taxableIncome > $taxCode->higher_rate_threshold) {
            $additionalRateIncome = $taxableIncome - $taxCode->higher_rate_threshold;
            $annualTax += $additionalRateIncome * ($taxCode->additional_rate / 100);
        }
        
        return round($annualTax / 12, 2); // Monthly tax
    }

    /**
     * Calculate National Insurance contributions
     */
    private function calculateNationalInsurance(float $grossPay, array $ytdFigures): array
    {
        // 2024-25 NI thresholds (simplified)
        $primaryThreshold = 12570; // Annual
        $upperEarningsLimit = 50270; // Annual
        
        $annualGrossPay = $grossPay * 12;
        
        $employeeNI = 0;
        $employerNI = 0;
        
        if ($annualGrossPay > $primaryThreshold) {
            $niableIncome = min($annualGrossPay - $primaryThreshold, $upperEarningsLimit - $primaryThreshold);
            $employeeNI = $niableIncome * 0.12; // 12% employee rate
            $employerNI = $niableIncome * 0.138; // 13.8% employer rate
            
            // Additional rate above upper earnings limit
            if ($annualGrossPay > $upperEarningsLimit) {
                $additionalIncome = $annualGrossPay - $upperEarningsLimit;
                $employeeNI += $additionalIncome * 0.02; // 2% additional rate
                $employerNI += $additionalIncome * 0.138; // Employer rate continues
            }
        }
        
        return [
            'employee' => round($employeeNI / 12, 2),
            'employer' => round($employerNI / 12, 2)
        ];
    }

    /**
     * Calculate pension contributions
     */
    private function calculatePensionContributions(Employee $employee, float $grossPay): array
    {
        if ($employee->pension_opted_out) {
            return ['employee' => 0, 'employer' => 0];
        }
        
        $employeeContribution = $grossPay * ($employee->pension_contribution_percentage / 100);
        $employerContribution = $grossPay * 0.03; // 3% employer minimum
        
        return [
            'employee' => round($employeeContribution, 2),
            'employer' => round($employerContribution, 2)
        ];
    }

    /**
     * Calculate other deductions
     */
    private function calculateOtherDeductions(Employee $employee, float $grossPay): float
    {
        $totalDeductions = 0;
        
        $deductions = Deduction::where('employee_id', $employee->id)
                              ->where('is_active', true)
                              ->where('start_date', '<=', now())
                              ->where(function($query) {
                                  $query->whereNull('end_date')
                                        ->orWhere('end_date', '>=', now());
                              })
                              ->get();
        
        foreach ($deductions as $deduction) {
            if ($deduction->type === 'fixed') {
                $totalDeductions += $deduction->amount;
            } elseif ($deduction->type === 'percentage') {
                $totalDeductions += $grossPay * ($deduction->percentage / 100);
            }
        }
        
        return round($totalDeductions, 2);
    }

    /**
     * Calculate year-to-date figures
     */
    private function calculateYearToDateFigures(Employee $employee, string $payPeriod): array
    {
        $taxYear = $this->getTaxYear($payPeriod);
        
        $ytdPayrolls = Payroll::where('employee_id', $employee->id)
                             ->where('pay_period', 'like', $taxYear . '%')
                             ->where('pay_period', '<', $payPeriod)
                             ->get();
        
        return [
            'taxable_pay' => $ytdPayrolls->sum('gross_pay'),
            'tax_paid' => $ytdPayrolls->sum('income_tax'),
            'ni_paid' => $ytdPayrolls->sum('employee_ni')
        ];
    }

    /**
     * Get tax calculation details for audit trail
     */
    private function getTaxCalculationDetails(float $grossPay, TaxCode $taxCode): array
    {
        return [
            'gross_pay' => $grossPay,
            'tax_code' => $taxCode->code,
            'personal_allowance' => $taxCode->personal_allowance,
            'basic_rate' => $taxCode->basic_rate,
            'higher_rate' => $taxCode->higher_rate,
            'additional_rate' => $taxCode->additional_rate
        ];
    }

    /**
     * Get NI calculation details
     */
    private function getNICalculationDetails(float $grossPay): array
    {
        return [
            'gross_pay' => $grossPay,
            'primary_threshold' => 12570,
            'upper_earnings_limit' => 50270,
            'employee_rate' => 12,
            'employer_rate' => 13.8
        ];
    }

    /**
     * Get period start date
     */
    private function getPeriodStart(string $payPeriod): Carbon
    {
        // Assuming monthly periods like '2024-01'
        return Carbon::createFromFormat('Y-m', $payPeriod)->startOfMonth();
    }

    /**
     * Get period end date
     */
    private function getPeriodEnd(string $payPeriod): Carbon
    {
        return Carbon::createFromFormat('Y-m', $payPeriod)->endOfMonth();
    }

    /**
     * Get tax year from pay period
     */
    private function getTaxYear(string $payPeriod): string
    {
        $date = Carbon::createFromFormat('Y-m', $payPeriod);
        
        if ($date->month >= 4) {
            return $date->year . '-' . ($date->year + 1);
        } else {
            return ($date->year - 1) . '-' . $date->year;
        }
    }

    /**
     * Calculate net pay
     */
    public function calculateNetPay(float $grossPay, float $tax, float $nic, float $pension = 0, float $otherDeductions = 0): float
    {
        return round($grossPay - $tax - $nic - $pension - $otherDeductions, 2);
    }
} 