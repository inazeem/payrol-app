<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\HmrcSubmission;
use App\Models\Payroll;
use Carbon\Carbon;

class HmrcController extends Controller
{
    /**
     * Get HMRC authentication URL
     */
    public function getAuthUrl()
    {
        // This would typically generate an OAuth URL for HMRC
        // For now, return a placeholder
        return response()->json([
            'success' => true,
            'auth_url' => 'https://test-api.service.hmrc.gov.uk/oauth/authorize',
            'message' => 'HMRC authentication URL generated'
        ]);
    }

    /**
     * Handle HMRC OAuth callback
     */
    public function handleCallback(Request $request)
    {
        $request->validate([
            'code' => 'required|string',
            'state' => 'required|string'
        ]);

        // This would typically exchange the code for an access token
        // For now, return a success response
        return response()->json([
            'success' => true,
            'message' => 'HMRC authentication successful'
        ]);
    }

    /**
     * Submit Full Payment Submission (FPS) to HMRC
     */
    public function submitFPS(Request $request)
    {
        $request->validate([
            'pay_period' => 'nullable|string',
            'payroll_ids' => 'nullable|array',
            'payroll_ids.*' => 'exists:payrolls,id'
        ]);

        try {
            // Get payrolls to submit
            if ($request->has('payroll_ids')) {
                $payrolls = Payroll::whereIn('id', $request->payroll_ids)
                                  ->where('is_processed', true)
                                  ->where('is_submitted_to_hmrc', false)
                                  ->with('employee')
                                  ->get();
            } else {
                $payPeriod = $request->pay_period ?? Carbon::now()->format('Y-m');
                $payrolls = Payroll::where('pay_period', 'like', $payPeriod . '%')
                                  ->where('is_processed', true)
                                  ->where('is_submitted_to_hmrc', false)
                                  ->with('employee')
                                  ->get();
            }

            if ($payrolls->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No eligible payrolls found for FPS submission'
                ], 400);
            }

            // Create submission record
            $submission = HmrcSubmission::create([
                'submission_type' => 'FPS',
                'tax_year' => $this->getCurrentTaxYear(),
                'pay_period' => $request->pay_period ?? Carbon::now()->format('Y-m'),
                'employee_ids' => $payrolls->pluck('employee_id')->toArray(),
                'submission_data' => $this->prepareFPSData($payrolls),
                'correlation_id' => 'FPS-' . uniqid(),
                'status' => 'pending',
                'submitted_at' => now(),
                'retry_count' => 0
            ]);

            // Simulate HMRC submission (in real implementation, this would call HMRC API)
            $this->simulateHmrcSubmission($submission);

            // Mark payrolls as submitted
            $payrolls->each(function($payroll) {
                $payroll->update([
                    'is_submitted_to_hmrc' => true,
                    'submitted_at' => now()
                ]);
            });

            return response()->json([
                'success' => true,
                'submission' => $submission,
                'payrolls_count' => $payrolls->count(),
                'message' => 'FPS submitted successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error submitting FPS: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Submit Employer Payment Summary (EPS) to HMRC
     */
    public function submitEPS(Request $request)
    {
        $request->validate([
            'pay_period' => 'required|string',
            'no_payment_for_period' => 'boolean'
        ]);

        try {
            $payPeriod = $request->pay_period;
            
            // Get payroll summary for the period
            $payrolls = Payroll::where('pay_period', 'like', $payPeriod . '%')
                              ->where('is_processed', true)
                              ->get();

            // Create EPS submission
            $submission = HmrcSubmission::create([
                'submission_type' => 'EPS',
                'tax_year' => $this->getCurrentTaxYear(),
                'pay_period' => $payPeriod,
                'employee_ids' => [],
                'submission_data' => $this->prepareEPSData($payrolls, $request->no_payment_for_period ?? false),
                'correlation_id' => 'EPS-' . uniqid(),
                'status' => 'pending',
                'submitted_at' => now(),
                'retry_count' => 0
            ]);

            // Simulate HMRC submission
            $this->simulateHmrcSubmission($submission);

            return response()->json([
                'success' => true,
                'submission' => $submission,
                'message' => 'EPS submitted successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error submitting EPS: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Get all HMRC submissions
     */
    public function getSubmissions(Request $request)
    {
        $query = HmrcSubmission::query();

        // Filter by type
        if ($request->has('type')) {
            $query->where('submission_type', $request->type);
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by tax year
        if ($request->has('tax_year')) {
            $query->where('tax_year', $request->tax_year);
        }

        $submissions = $query->orderBy('submitted_at', 'desc')->get();

        return response()->json([
            'success' => true,
            'data' => $submissions
        ]);
    }

    /**
     * Check submission status
     */
    public function checkStatus(string $id)
    {
        try {
            $submission = HmrcSubmission::findOrFail($id);

            // In real implementation, this would check with HMRC API
            // For now, simulate status check
            if ($submission->status === 'pending' && $submission->submitted_at->diffInMinutes(now()) > 5) {
                $submission->update([
                    'status' => 'accepted',
                    'acknowledged_at' => now()
                ]);
            }

            return response()->json([
                'success' => true,
                'submission' => $submission
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Submission not found'
            ], 404);
        }
    }

    /**
     * Retry failed submission
     */
    public function retrySubmission(string $id)
    {
        try {
            $submission = HmrcSubmission::findOrFail($id);

            if ($submission->status !== 'failed') {
                return response()->json([
                    'success' => false,
                    'message' => 'Only failed submissions can be retried'
                ], 400);
            }

            if ($submission->retry_count >= 3) {
                return response()->json([
                    'success' => false,
                    'message' => 'Maximum retry attempts reached'
                ], 400);
            }

            $submission->update([
                'status' => 'pending',
                'retry_count' => $submission->retry_count + 1,
                'submitted_at' => now()
            ]);

            // Simulate retry
            $this->simulateHmrcSubmission($submission);

            return response()->json([
                'success' => true,
                'submission' => $submission,
                'message' => 'Submission retry initiated'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrying submission: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Prepare FPS data for submission
     */
    private function prepareFPSData($payrolls)
    {
        return [
            'employer_reference' => config('app.employer_reference', 'EMP123'),
            'tax_year' => $this->getCurrentTaxYear(),
            'employees' => $payrolls->map(function($payroll) {
                return [
                    'employee_number' => $payroll->employee->employee_number,
                    'nino' => $payroll->employee->national_insurance_number,
                    'first_name' => $payroll->employee->first_name,
                    'last_name' => $payroll->employee->last_name,
                    'pay_period' => $payroll->pay_period,
                    'pay_date' => $payroll->pay_date->format('Y-m-d'),
                    'gross_pay' => $payroll->gross_pay,
                    'income_tax' => $payroll->income_tax,
                    'employee_ni' => $payroll->employee_ni,
                    'employer_ni' => $payroll->employer_ni,
                    'employee_pension' => $payroll->employee_pension,
                    'employer_pension' => $payroll->employer_pension,
                    'tax_code' => $payroll->tax_code_used
                ];
            })->toArray()
        ];
    }

    /**
     * Prepare EPS data for submission
     */
    private function prepareEPSData($payrolls, $noPaymentForPeriod = false)
    {
        if ($noPaymentForPeriod) {
            return [
                'employer_reference' => config('app.employer_reference', 'EMP123'),
                'tax_year' => $this->getCurrentTaxYear(),
                'no_payment_for_period' => true
            ];
        }

        return [
            'employer_reference' => config('app.employer_reference', 'EMP123'),
            'tax_year' => $this->getCurrentTaxYear(),
            'total_employer_ni' => $payrolls->sum('employer_ni'),
            'total_employer_pension' => $payrolls->sum('employer_pension'),
            'apprenticeship_levy' => $payrolls->sum('gross_pay') * 0.005, // 0.5% of gross pay
            'total_employees' => $payrolls->count()
        ];
    }

    /**
     * Simulate HMRC submission (for testing purposes)
     */
    private function simulateHmrcSubmission($submission)
    {
        // Simulate random success/failure for testing
        $success = rand(1, 10) > 2; // 80% success rate

        if ($success) {
            $submission->update([
                'status' => 'submitted',
                'hmrc_response' => 'Submission accepted'
            ]);
        } else {
            $submission->update([
                'status' => 'failed',
                'error_code' => 'VALIDATION_ERROR',
                'error_message' => 'Invalid data format'
            ]);
        }
    }

    /**
     * Get current tax year
     */
    private function getCurrentTaxYear()
    {
        $now = Carbon::now();
        
        if ($now->month >= 4) {
            return $now->year . '-' . ($now->year + 1);
        } else {
            return ($now->year - 1) . '-' . $now->year;
        }
    }
}
