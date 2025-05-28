<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class HmrcSubmission extends Model
{
    use HasFactory;

    protected $fillable = [
        'submission_type',
        'tax_year',
        'pay_period',
        'employee_ids',
        'submission_data',
        'response_data',
        'correlation_id',
        'status',
        'hmrc_response',
        'error_code',
        'error_message',
        'submitted_at',
        'acknowledged_at',
        'retry_count'
    ];

    protected $casts = [
        'employee_ids' => 'array',
        'submission_data' => 'array',
        'response_data' => 'array',
        'submitted_at' => 'datetime',
        'acknowledged_at' => 'datetime',
        'retry_count' => 'integer'
    ];

    /**
     * Get the employees associated with this submission
     */
    public function employees()
    {
        return $this->belongsToMany(Employee::class, 'employee_ids');
    }

    /**
     * Scope for filtering by submission type
     */
    public function scopeOfType($query, $type)
    {
        return $query->where('submission_type', $type);
    }

    /**
     * Scope for filtering by status
     */
    public function scopeWithStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope for filtering by tax year
     */
    public function scopeForTaxYear($query, $taxYear)
    {
        return $query->where('tax_year', $taxYear);
    }

    /**
     * Scope for pending submissions
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope for submitted submissions
     */
    public function scopeSubmitted($query)
    {
        return $query->where('status', 'submitted');
    }

    /**
     * Scope for failed submissions
     */
    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    /**
     * Scope for accepted submissions
     */
    public function scopeAccepted($query)
    {
        return $query->where('status', 'accepted');
    }

    /**
     * Scope for FPS submissions
     */
    public function scopeFPS($query)
    {
        return $query->where('submission_type', 'FPS');
    }

    /**
     * Scope for EPS submissions
     */
    public function scopeEPS($query)
    {
        return $query->where('submission_type', 'EPS');
    }

    /**
     * Check if submission can be retried
     */
    public function canRetry(): bool
    {
        return $this->status === 'failed' && $this->retry_count < 3;
    }

    /**
     * Check if submission is pending
     */
    public function isSuccessful(): bool
    {
        return in_array($this->status, ['submitted', 'accepted']);
    }

    /**
     * Get formatted submission type
     */
    public function getFormattedTypeAttribute(): string
    {
        return match($this->submission_type) {
            'FPS' => 'Full Payment Submission',
            'EPS' => 'Employer Payment Summary',
            'EYU' => 'Earlier Year Update',
            default => $this->submission_type
        };
    }
}
