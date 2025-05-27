<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Carbon\Carbon;

class Employee extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_number',
        'title',
        'first_name',
        'last_name',
        'email',
        'phone',
        'address',
        'postcode',
        'date_of_birth',
        'national_insurance_number',
        'tax_code',
        'annual_salary',
        'hourly_rate',
        'employment_type',
        'start_date',
        'end_date',
        'bank_name',
        'bank_account_number',
        'bank_sort_code',
        'is_active',
        'pension_opted_out',
        'pension_contribution_percentage',
        'emergency_contact'
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'start_date' => 'date',
        'end_date' => 'date',
        'annual_salary' => 'decimal:2',
        'hourly_rate' => 'decimal:2',
        'pension_contribution_percentage' => 'decimal:2',
        'is_active' => 'boolean',
        'pension_opted_out' => 'boolean',
        'emergency_contact' => 'array'
    ];

    /**
     * Get all payroll records for this employee
     */
    public function payrolls(): HasMany
    {
        return $this->hasMany(Payroll::class);
    }

    /**
     * Get all deductions for this employee
     */
    public function deductions(): HasMany
    {
        return $this->hasMany(Deduction::class);
    }

    /**
     * Get the employee's full name
     */
    public function getFullNameAttribute(): string
    {
        return trim($this->title . ' ' . $this->first_name . ' ' . $this->last_name);
    }

    /**
     * Get the employee's age
     */
    public function getAgeAttribute(): int
    {
        return $this->date_of_birth->age;
    }

    /**
     * Check if employee is eligible for auto-enrollment
     */
    public function isEligibleForAutoEnrollment(): bool
    {
        return $this->age >= 22 && 
               $this->age < 75 && 
               $this->annual_salary >= 10000 && // 2024-25 threshold
               !$this->pension_opted_out;
    }

    /**
     * Get monthly salary
     */
    public function getMonthlySalaryAttribute(): float
    {
        return round($this->annual_salary / 12, 2);
    }

    /**
     * Get current tax year payrolls
     */
    public function getCurrentTaxYearPayrolls()
    {
        $taxYearStart = $this->getCurrentTaxYearStart();
        
        return $this->payrolls()
                   ->where('pay_date', '>=', $taxYearStart)
                   ->orderBy('pay_date');
    }

    /**
     * Get current tax year start date
     */
    private function getCurrentTaxYearStart(): Carbon
    {
        $now = Carbon::now();
        
        if ($now->month >= 4) {
            return Carbon::create($now->year, 4, 6);
        } else {
            return Carbon::create($now->year - 1, 4, 6);
        }
    }

    /**
     * Check if employee has valid bank details
     */
    public function hasValidBankDetails(): bool
    {
        return !empty($this->bank_account_number) && 
               !empty($this->bank_sort_code) && 
               !empty($this->bank_name);
    }

    /**
     * Format National Insurance number
     */
    public function getFormattedNiNumberAttribute(): string
    {
        $ni = strtoupper($this->national_insurance_number);
        return substr($ni, 0, 2) . ' ' . 
               substr($ni, 2, 2) . ' ' . 
               substr($ni, 4, 2) . ' ' . 
               substr($ni, 6, 2) . ' ' . 
               substr($ni, 8, 1);
    }

    /**
     * Scope for active employees
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for employees eligible for payroll
     */
    public function scopeEligibleForPayroll($query)
    {
        return $query->active()
                    ->where('start_date', '<=', now())
                    ->where(function($q) {
                        $q->whereNull('end_date')
                          ->orWhere('end_date', '>=', now());
                    });
    }
}
