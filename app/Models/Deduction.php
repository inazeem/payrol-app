<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Deduction extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'name',
        'type',
        'amount',
        'percentage',
        'is_pre_tax',
        'is_recurring',
        'start_date',
        'end_date',
        'is_active',
        'description'
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'percentage' => 'decimal:2',
        'is_pre_tax' => 'boolean',
        'is_recurring' => 'boolean',
        'is_active' => 'boolean',
        'start_date' => 'date',
        'end_date' => 'date'
    ];

    /**
     * Get the employee that owns this deduction
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * Scope for active deductions
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for current deductions (within date range)
     */
    public function scopeCurrent($query)
    {
        return $query->where('start_date', '<=', now())
                    ->where(function($q) {
                        $q->whereNull('end_date')
                          ->orWhere('end_date', '>=', now());
                    });
    }

    /**
     * Scope for pre-tax deductions
     */
    public function scopePreTax($query)
    {
        return $query->where('is_pre_tax', true);
    }

    /**
     * Scope for post-tax deductions
     */
    public function scopePostTax($query)
    {
        return $query->where('is_pre_tax', false);
    }

    /**
     * Calculate deduction amount for given gross pay
     */
    public function calculateAmount(float $grossPay): float
    {
        if ($this->type === 'fixed') {
            return $this->amount;
        } elseif ($this->type === 'percentage') {
            return $grossPay * ($this->percentage / 100);
        }
        
        return 0;
    }
}
