<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Payroll extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'pay_period',
        'pay_date',
        'period_start',
        'period_end',
        'gross_pay',
        'basic_pay',
        'overtime_pay',
        'bonus',
        'allowances',
        'income_tax',
        'employee_ni',
        'employer_ni',
        'employee_pension',
        'employer_pension',
        'student_loan',
        'other_deductions',
        'net_pay',
        'tax_code_used',
        'tax_free_allowance',
        'taxable_pay_to_date',
        'tax_paid_to_date',
        'ni_paid_to_date',
        'is_processed',
        'is_submitted_to_hmrc',
        'submitted_at',
        'calculation_details'
    ];

    protected $casts = [
        'pay_date' => 'date',
        'period_start' => 'date',
        'period_end' => 'date',
        'gross_pay' => 'decimal:2',
        'basic_pay' => 'decimal:2',
        'overtime_pay' => 'decimal:2',
        'bonus' => 'decimal:2',
        'allowances' => 'decimal:2',
        'income_tax' => 'decimal:2',
        'employee_ni' => 'decimal:2',
        'employer_ni' => 'decimal:2',
        'employee_pension' => 'decimal:2',
        'employer_pension' => 'decimal:2',
        'student_loan' => 'decimal:2',
        'other_deductions' => 'decimal:2',
        'net_pay' => 'decimal:2',
        'tax_free_allowance' => 'decimal:2',
        'taxable_pay_to_date' => 'decimal:2',
        'tax_paid_to_date' => 'decimal:2',
        'ni_paid_to_date' => 'decimal:2',
        'is_processed' => 'boolean',
        'is_submitted_to_hmrc' => 'boolean',
        'submitted_at' => 'datetime',
        'calculation_details' => 'array'
    ];

    /**
     * Get the employee that owns this payroll record
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * Get total deductions
     */
    public function getTotalDeductionsAttribute(): float
    {
        return $this->income_tax + 
               $this->employee_ni + 
               $this->employee_pension + 
               $this->student_loan + 
               $this->other_deductions;
    }

    /**
     * Get total employer costs
     */
    public function getTotalEmployerCostAttribute(): float
    {
        return $this->gross_pay + 
               $this->employer_ni + 
               $this->employer_pension;
    }

    /**
     * Check if payroll is ready for HMRC submission
     */
    public function isReadyForSubmission(): bool
    {
        return $this->is_processed && 
               !$this->is_submitted_to_hmrc && 
               $this->employee->hasValidBankDetails();
    }

    /**
     * Get formatted pay period
     */
    public function getFormattedPayPeriodAttribute(): string
    {
        return $this->period_start->format('d M Y') . ' - ' . $this->period_end->format('d M Y');
    }

    /**
     * Scope for processed payrolls
     */
    public function scopeProcessed($query)
    {
        return $query->where('is_processed', true);
    }

    /**
     * Scope for unsubmitted payrolls
     */
    public function scopeUnsubmitted($query)
    {
        return $query->where('is_submitted_to_hmrc', false);
    }

    /**
     * Scope for specific pay period
     */
    public function scopeForPeriod($query, string $period)
    {
        return $query->where('pay_period', $period);
    }

    /**
     * Scope for tax year
     */
    public function scopeForTaxYear($query, string $taxYear)
    {
        return $query->where('pay_period', 'like', $taxYear . '%');
    }
}
