<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TaxCode extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'description',
        'personal_allowance',
        'basic_rate_threshold',
        'higher_rate_threshold',
        'additional_rate_threshold',
        'basic_rate',
        'higher_rate',
        'additional_rate',
        'tax_year',
        'is_active'
    ];

    protected $casts = [
        'personal_allowance' => 'decimal:2',
        'basic_rate_threshold' => 'decimal:2',
        'higher_rate_threshold' => 'decimal:2',
        'additional_rate_threshold' => 'decimal:2',
        'basic_rate' => 'decimal:2',
        'higher_rate' => 'decimal:2',
        'additional_rate' => 'decimal:2',
        'is_active' => 'boolean'
    ];

    /**
     * Scope for active tax codes
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for specific tax year
     */
    public function scopeForTaxYear($query, string $taxYear)
    {
        return $query->where('tax_year', $taxYear);
    }

    /**
     * Get current tax year tax codes
     */
    public function scopeCurrent($query)
    {
        $currentTaxYear = $this->getCurrentTaxYear();
        return $query->forTaxYear($currentTaxYear)->active();
    }

    /**
     * Get current tax year
     */
    private function getCurrentTaxYear(): string
    {
        $now = now();
        
        if ($now->month >= 4) {
            return $now->year . '-' . ($now->year + 1);
        } else {
            return ($now->year - 1) . '-' . $now->year;
        }
    }
}
