<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\HmrcSubmission;
use App\Models\Payroll;
use Carbon\Carbon;
use App\Services\HmrcSandboxService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class HmrcController extends Controller
{
    protected $sandboxService;
    
    public function __construct(HmrcSandboxService $sandboxService)
    {
        $this->sandboxService = $sandboxService;
    }

    /**
     * Get HMRC authorization URL
     */
    public function getAuthUrl(): JsonResponse
    {
        try {
            $authUrl = $this->sandboxService->getAuthorizationUrl();
            
            return response()->json([
                'success' => true,
                'auth_url' => $authUrl,
                'sandbox_mode' => $this->sandboxService->isSandboxMode()
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting HMRC auth URL: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to get authorization URL'
            ], 500);
        }
    }

    /**
     * Handle OAuth callback
     */
    public function handleCallback(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'code' => 'required|string',
            'state' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid callback parameters',
                'errors' => $validator->errors()
            ], 400);
        }

        try {
            $tokenData = $this->sandboxService->exchangeCodeForToken($request->code);
            
            // In a real implementation, you would store these tokens securely
            Log::info('HMRC OAuth tokens received', ['sandbox' => true]);
            
            return response()->json([
                'success' => true,
                'message' => 'Successfully authenticated with HMRC',
                'sandbox_mode' => true
            ]);
        } catch (\Exception $e) {
            Log::error('Error handling HMRC callback: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to complete authentication'
            ], 500);
        }
    }

    /**
     * Submit FPS (Full Payment Submission)
     */
    public function submitFps(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'pay_period' => 'required|string|regex:/^\d{4}-\d{2}$/',
            'employee_ids' => 'array',
            'employee_ids.*' => 'exists:employees,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 400);
        }

        try {
            $payPeriod = $request->pay_period;
            $employeeIds = $request->employee_ids ?? [];
            
            // Get payroll data for the period
            $payrollData = $this->getPayrollDataForPeriod($payPeriod, $employeeIds);
            
            if (empty($payrollData['employees'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'No payroll data found for the specified period'
                ], 400);
            }
            
            // Submit to HMRC sandbox
            $response = $this->sandboxService->submitFps($payrollData);
            
            // Create submission record
            $submission = HmrcSubmission::create([
                'submission_type' => 'FPS',
                'tax_year' => $this->getTaxYearFromPeriod($payPeriod),
                'pay_period' => $payPeriod,
                'employee_ids' => $employeeIds,
                'status' => $response['status'],
                'correlation_id' => $response['correlation_id'] ?? null,
                'submission_data' => $payrollData,
                'response_data' => $response,
                'submitted_at' => now(),
                'error_message' => $response['message'] ?? null
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'FPS submitted successfully',
                'submission' => $submission,
                'sandbox_mode' => true
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error submitting FPS: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to submit FPS: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Submit EPS (Employer Payment Summary)
     */
    public function submitEps(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'pay_period' => 'required|string|regex:/^\d{4}-\d{2}$/',
            'no_payment_for_period' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 400);
        }

        try {
            $payPeriod = $request->pay_period;
            $noPayment = $request->boolean('no_payment_for_period', false);
            
            // Prepare EPS data
            $epsData = [
                'employer' => [
                    'paye_reference' => '123/AB12345',
                    'accounts_office_reference' => '123PA00012345'
                ],
                'pay_period' => $payPeriod,
                'tax_year' => $this->getTaxYearFromPeriod($payPeriod),
                'no_payment_for_period' => $noPayment
            ];
            
            if (!$noPayment) {
                // Get summary data for the period
                $epsData['summary'] = $this->getEpsSummaryData($payPeriod);
            }
            
            // Submit to HMRC sandbox
            $response = $this->sandboxService->submitEps($epsData);
            
            // Create submission record
            $submission = HmrcSubmission::create([
                'submission_type' => 'EPS',
                'tax_year' => $this->getTaxYearFromPeriod($payPeriod),
                'pay_period' => $payPeriod,
                'employee_ids' => [],
                'status' => $response['status'],
                'correlation_id' => $response['correlation_id'] ?? null,
                'submission_data' => $epsData,
                'response_data' => $response,
                'submitted_at' => now(),
                'error_message' => $response['message'] ?? null
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'EPS submitted successfully',
                'submission' => $submission,
                'sandbox_mode' => true
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error submitting EPS: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to submit EPS: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all submissions with filtering
     */
    public function getSubmissions(Request $request): JsonResponse
    {
        try {
            $query = HmrcSubmission::query();
            
            // Apply filters
            if ($request->has('type') && $request->type) {
                $query->where('submission_type', $request->type);
            }
            
            if ($request->has('status') && $request->status) {
                $query->where('status', $request->status);
            }
            
            if ($request->has('tax_year') && $request->tax_year) {
                $query->where('tax_year', $request->tax_year);
            }
            
            $submissions = $query->orderBy('submitted_at', 'desc')->get();
            
            return response()->json([
                'success' => true,
                'data' => $submissions,
                'sandbox_mode' => true
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error getting submissions: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to get submissions'
            ], 500);
        }
    }

    /**
     * Check submission status
     */
    public function checkStatus(Request $request, $submissionId): JsonResponse
    {
        try {
            $submission = HmrcSubmission::findOrFail($submissionId);
            
            if (!$submission->correlation_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'No correlation ID found for this submission'
                ], 400);
            }
            
            // Check status with HMRC sandbox
            $statusResponse = $this->sandboxService->checkSubmissionStatus($submission->correlation_id);
            
            // Update submission status
            $submission->update([
                'status' => $statusResponse['status'],
                'response_data' => array_merge($submission->response_data ?? [], $statusResponse)
            ]);
            
            return response()->json([
                'success' => true,
                'submission' => $submission,
                'status_response' => $statusResponse,
                'sandbox_mode' => true
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error checking submission status: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to check submission status'
            ], 500);
        }
    }

    /**
     * Retry failed submission
     */
    public function retrySubmission(Request $request, $submissionId): JsonResponse
    {
        try {
            $submission = HmrcSubmission::findOrFail($submissionId);
            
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
            
            // Retry submission based on type
            if ($submission->submission_type === 'FPS') {
                $response = $this->sandboxService->submitFps($submission->submission_data);
            } else {
                $response = $this->sandboxService->submitEps($submission->submission_data);
            }
            
            // Update submission
            $submission->update([
                'status' => $response['status'],
                'correlation_id' => $response['correlation_id'] ?? $submission->correlation_id,
                'response_data' => $response,
                'retry_count' => $submission->retry_count + 1,
                'error_message' => $response['message'] ?? null
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Submission retry initiated',
                'submission' => $submission,
                'sandbox_mode' => true
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error retrying submission: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to retry submission'
            ], 500);
        }
    }

    /**
     * Test HMRC connection
     */
    public function testConnection(): JsonResponse
    {
        try {
            $result = $this->sandboxService->testConnection();
            
            return response()->json([
                'success' => $result['status'] === 'success',
                'message' => $result['message'],
                'data' => $result,
                'sandbox_mode' => true
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error testing HMRC connection: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Connection test failed'
            ], 500);
        }
    }

    /**
     * Get payroll data for a specific period
     */
    private function getPayrollDataForPeriod(string $payPeriod, array $employeeIds = []): array
    {
        $query = Payroll::with('employee');
        
        // Use SQLite-compatible date formatting
        if (config('database.default') === 'sqlite') {
            $query->whereRaw("strftime('%Y-%m', pay_date) = ?", [$payPeriod]);
        } else {
            $query->whereRaw("DATE_FORMAT(pay_date, '%Y-%m') = ?", [$payPeriod]);
        }
            
        if (!empty($employeeIds)) {
            $query->whereIn('employee_id', $employeeIds);
        }
        
        $payrolls = $query->get();
        
        if ($payrolls->isEmpty()) {
            // Generate sample data for sandbox testing
            return $this->sandboxService->generateSamplePayrollData($payPeriod);
        }
        
        $employees = [];
        $totals = [
            'gross_pay' => 0,
            'tax_deducted' => 0,
            'ni_deducted' => 0,
            'pension_contributions' => 0,
            'net_pay' => 0
        ];
        
        foreach ($payrolls as $payroll) {
            $employee = [
                'employee_id' => $payroll->employee->employee_number,
                'nino' => $payroll->employee->national_insurance_number,
                'first_name' => $payroll->employee->first_name,
                'last_name' => $payroll->employee->last_name,
                'gross_pay' => $payroll->gross_pay,
                'tax_deducted' => $payroll->income_tax,
                'ni_deducted' => $payroll->national_insurance,
                'pension_contributions' => $payroll->pension_contribution ?? 0,
                'net_pay' => $payroll->net_pay
            ];
            
            $employees[] = $employee;
            
            $totals['gross_pay'] += $payroll->gross_pay;
            $totals['tax_deducted'] += $payroll->income_tax;
            $totals['ni_deducted'] += $payroll->national_insurance;
            $totals['pension_contributions'] += $payroll->pension_contribution ?? 0;
            $totals['net_pay'] += $payroll->net_pay;
        }
        
        return [
            'employer' => [
                'paye_reference' => '123/AB12345',
                'accounts_office_reference' => '123PA00012345'
            ],
            'pay_period' => $payPeriod,
            'tax_year' => $this->getTaxYearFromPeriod($payPeriod),
            'employees' => $employees,
            'totals' => $totals
        ];
    }

    /**
     * Get EPS summary data for a period
     */
    private function getEpsSummaryData(string $payPeriod): array
    {
        $query = Payroll::query();
        
        // Use SQLite-compatible date formatting
        if (config('database.default') === 'sqlite') {
            $payrolls = $query->whereRaw("strftime('%Y-%m', pay_date) = ?", [$payPeriod])->get();
        } else {
            $payrolls = $query->whereRaw("DATE_FORMAT(pay_date, '%Y-%m') = ?", [$payPeriod])->get();
        }
        
        return [
            'total_gross_pay' => $payrolls->sum('gross_pay'),
            'total_tax' => $payrolls->sum('income_tax'),
            'total_ni' => $payrolls->sum('national_insurance'),
            'total_pension' => $payrolls->sum('pension_contribution'),
            'employee_count' => $payrolls->count()
        ];
    }

    /**
     * Get tax year from pay period
     */
    private function getTaxYearFromPeriod(string $payPeriod): string
    {
        $date = \DateTime::createFromFormat('Y-m', $payPeriod);
        $year = (int) $date->format('Y');
        $month = (int) $date->format('m');
        
        // UK tax year runs from April to March
        if ($month >= 4) {
            return $year . '-' . ($year + 1);
        } else {
            return ($year - 1) . '-' . $year;
        }
    }
}
