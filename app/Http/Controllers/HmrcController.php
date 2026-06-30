<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\HmrcSubmission;
use App\Models\Payroll;
use Carbon\Carbon;
use App\Services\RtiSubmissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class HmrcController extends Controller
{
    private $rtiService;
    
    public function __construct()
    {
        $this->rtiService = new RtiSubmissionService();
    }

    private function sandboxMode(): bool
    {
        return (bool) config('services.hmrc.sandbox_mode', true);
    }

    private function hmrcEnvironment(): array
    {
        $sandboxMode = $this->sandboxMode();
        $gatewayTest = (int) config('services.hmrc.gateway_test', 1);

        if ($sandboxMode) {
            return [
                'mode' => 'local_demo',
                'label' => 'Local demo',
                'description' => 'Simulated submissions only — no calls to HMRC',
                'badge_class' => 'yellow',
            ];
        }

        if ($gatewayTest === 1) {
            return [
                'mode' => 'hmrc_test',
                'label' => 'HMRC test (ETS)',
                'description' => 'Real submissions to HMRC External Test Service',
                'badge_class' => 'blue',
            ];
        }

        return [
            'mode' => 'hmrc_live',
            'label' => 'HMRC live',
            'description' => 'Real submissions to HMRC production',
            'badge_class' => 'green',
        ];
    }

    private function submissionFieldsFromResult(array $result): array
    {
        $govTalkError = $result['govtalk_errors'][0] ?? null;

        return [
            'status' => $result['status'] ?? 'submitted',
            'correlation_id' => $result['correlation_id'] ?? null,
            'hmrc_response' => isset($result['response']) ? (string) $result['response'] : json_encode($result),
            'response_data' => $result,
            'error_code' => $govTalkError['number'] ?? null,
            'error_message' => $govTalkError['text']
                ?? ((! ($result['success'] ?? false)) ? ($result['message'] ?? null) : null),
        ];
    }

    /**
     * Get HMRC submissions with filtering
     */
    public function index(Request $request)
    {
        $query = HmrcSubmission::query();

        // Apply filters
        if ($request->has('type') && $request->type !== 'all') {
            $query->where('submission_type', $request->type);
        }

        if ($request->has('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->has('tax_year') && $request->tax_year !== 'all') {
            $query->where('tax_year', $request->tax_year);
        }

        $submissions = $query->orderBy('created_at', 'desc')->paginate(10);

        return response()->json([
            'submissions' => $submissions,
            'sandbox_mode' => $this->sandboxMode(),
            'gateway_test' => (int) config('services.hmrc.gateway_test', 1),
            'hmrc_environment' => $this->hmrcEnvironment(),
            'authorization_status' => $this->getAuthorizationStatus()
        ]);
    }

    /**
     * Get HMRC statistics
     */
    public function statistics()
    {
        $stats = [
            'total_submissions' => HmrcSubmission::count(),
            'fps_submissions' => HmrcSubmission::where('submission_type', 'FPS')->count(),
            'eps_submissions' => HmrcSubmission::where('submission_type', 'EPS')->count(),
            'successful_submissions' => HmrcSubmission::where('status', 'accepted')->count(),
            'pending_submissions' => HmrcSubmission::whereIn('status', ['pending', 'processing'])->count(),
            'failed_submissions' => HmrcSubmission::where('status', 'failed')->count(),
        ];

        return response()->json([
            'statistics' => $stats,
            'sandbox_mode' => $this->sandboxMode()
        ]);
    }

    /**
     * Submit FPS (Full Payment Submission)
     */
    public function submitFps(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'tax_year' => 'required|string',
            'pay_period' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 400);
        }

        try {
            // Get payroll data for the specified period
            $payrollData = $this->getPayrollDataForPeriod($request->tax_year, $request->pay_period);

            if (empty($payrollData['employees'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'No payroll data found for the specified period'
                ], 400);
            }

            // Submit to HMRC using RTI service
            $result = $this->rtiService->submitFps(
                $payrollData['employees'], 
                $payrollData['pay_period'] . '-01',
                $payrollData['tax_year']
            );

            // Create submission record
            $submission = HmrcSubmission::create(array_merge([
                'submission_type' => 'FPS',
                'tax_year' => $request->tax_year,
                'pay_period' => $request->pay_period,
                'submission_data' => $payrollData,
                'submitted_at' => now(),
                'employee_ids' => collect($payrollData['employees'])->pluck('employee_number')->toArray(),
            ], $this->submissionFieldsFromResult($result)));

            Log::info('FPS submission created', [
                'submission_id' => $submission->id,
                'result' => $result
            ]);

            return response()->json([
                'success' => $result['success'],
                'message' => $result['message'],
                'submission' => $submission,
                'sandbox_mode' => $this->sandboxMode()
            ]);
        } catch (\Exception $e) {
            Log::error('FPS submission failed', ['error' => $e->getMessage()]);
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
            'tax_year' => 'required|string',
            'pay_period' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 400);
        }

        try {
            // Get EPS summary data
            $epsData = $this->getEpsSummaryData($request->tax_year, $request->pay_period);

            // Submit to HMRC using RTI service
            $result = $this->rtiService->submitEps($epsData, $request->tax_year);

            // Create submission record
            $submission = HmrcSubmission::create(array_merge([
                'submission_type' => 'EPS',
                'tax_year' => $request->tax_year,
                'pay_period' => $request->pay_period,
                'submission_data' => $epsData,
                'submitted_at' => now(),
                'employee_ids' => [],
            ], $this->submissionFieldsFromResult($result)));

            Log::info('EPS submission created', [
                'submission_id' => $submission->id,
                'result' => $result
            ]);

            return response()->json([
                'success' => $result['success'],
                'message' => $result['message'],
                'submission' => $submission,
                'sandbox_mode' => $this->sandboxMode()
            ]);
        } catch (\Exception $e) {
            Log::error('EPS submission failed', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to submit EPS: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Test HMRC connection
     */
    public function testConnection(): JsonResponse
    {
        try {
            $metadata = $this->rtiService->getModeMetadata();

            return response()->json([
                'success' => true,
                'message' => 'RTI submission service is ready',
                'data' => [
                    'service' => 'RTI XML Submission',
                    'endpoint' => $metadata['submission_url'],
                    'poll_endpoint' => $metadata['poll_url'],
                    'method' => 'GovTalk XML with IRmark'
                ],
                'sandbox_mode' => $metadata['sandbox_mode'],
                'gateway_test' => $metadata['gateway_test'],
                'sender_id_configured' => $metadata['sender_id_configured'],
                'sender_password_configured' => $metadata['sender_password_configured']
            ]);
        } catch (\Exception $e) {
            Log::error('RTI connection test failed', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Connection test failed: ' . $e->getMessage(),
                'sandbox_mode' => $this->sandboxMode()
            ], 500);
        }
    }

    /**
     * Get authorization status
     */
    private function getAuthorizationStatus()
    {
        $sandboxMode = $this->sandboxMode();

        return [
            'required' => false,
            'authorized' => $sandboxMode || !empty(config('services.hmrc.sender_id')),
            'message' => $sandboxMode
                ? 'Local demo mode — submissions are simulated on this server'
                : 'RTI uses GovTalk XML with SenderID/Password (no OAuth)',
            'submission_url' => config('services.hmrc.submission_url'),
            'poll_url' => config('services.hmrc.poll_url'),
            'base_url' => config('services.hmrc.base_url'),
            'gateway_test' => (int) config('services.hmrc.gateway_test', 1),
            'hmrc_environment' => $this->hmrcEnvironment(),
        ];
    }

    /**
     * Get payroll data for a specific period
     */
    private function getPayrollDataForPeriod(string $taxYear, string $payPeriod): array
    {
        $query = Payroll::with('employee');
        
        // Use SQLite-compatible date formatting
        if (config('database.default') === 'sqlite') {
            $query->whereRaw("strftime('%Y-%m', pay_date) = ?", [$payPeriod]);
        } else {
            $query->whereRaw("DATE_FORMAT(pay_date, '%Y-%m') = ?", [$payPeriod]);
        }
            
        $payrolls = $query->get();
        
        $employees = [];
        
        foreach ($payrolls as $payroll) {
            $employees[] = [
                'first_name' => $payroll->employee->first_name,
                'last_name' => $payroll->employee->last_name,
                'national_insurance_number' => $payroll->employee->national_insurance_number,
                'employee_number' => $payroll->employee->employee_number,
                'tax_code' => $payroll->employee->tax_code ?? '1257L',
                'date_of_birth' => optional($payroll->employee->date_of_birth)?->format('Y-m-d'),
                'gender' => $payroll->employee->gender ?? 'M',
                'gross_pay' => $payroll->gross_pay,
                'tax_deducted' => $payroll->income_tax,
                'employee_ni' => $payroll->national_insurance,
                'employer_ni' => $payroll->employer_ni ?? ($payroll->national_insurance * 1.138),
            ];
        }
        
        return [
            'pay_period' => $payPeriod,
            'tax_year' => $taxYear,
            'employees' => $employees
        ];
    }

    /**
     * Get EPS summary data for a period
     */
    private function getEpsSummaryData(string $taxYear, string $payPeriod): array
    {
        return [
            'period_end' => $payPeriod . '-28', // End of month
            'no_payment_for_period' => false
        ];
    }

    /**
     * Test RTI submission with sample data
     */
    public function testRtiSubmission(Request $request)
    {
        try {
            // Sample employee data for testing
            $employees = [
                [
                    'first_name' => 'John',
                    'last_name' => 'Doe',
                    'national_insurance_number' => 'AB123456C',
                    'employee_number' => 'EMP001',
                    'date_of_birth' => '1990-01-15',
                    'gender' => 'M',
                    'tax_code' => '1257L',
                    'gross_pay' => 3000.00,
                    'tax_deducted' => 400.00,
                    'employee_ni' => 240.00,
                    'employer_ni' => 276.00
                ]
            ];
            
            $payDate = now()->format('Y-m-d');
            
            // Submit FPS using RTI service
            $result = $this->rtiService->submitFps($employees, $payDate);
            
            return response()->json([
                'message' => 'RTI test submission completed',
                'result' => $result,
                'xml_generated' => true,
                'irmark_added' => true,
                'submission_method' => 'RTI XML to Government Gateway'
            ]);
            
        } catch (\Exception $e) {
            Log::error('RTI test submission failed', ['error' => $e->getMessage()]);
            return response()->json([
                'error' => 'RTI submission failed',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    // Placeholder methods for compatibility
    public function checkStatus($id): JsonResponse
    {
        $submission = HmrcSubmission::find($id);
        if (!$submission) {
            return response()->json([
                'success' => false,
                'message' => 'Submission not found'
            ], 404);
        }

        if (empty($submission->correlation_id)) {
            return response()->json([
                'success' => false,
                'message' => 'Submission has no correlation ID to poll'
            ], 400);
        }

        $pollResult = $this->rtiService->pollSubmissionStatus(
            $submission->correlation_id,
            $submission->submission_type
        );

        $submission->status = $pollResult['status'] ?? $submission->status;
        $submission->response_data = $pollResult;
        $submission->hmrc_response = isset($pollResult['response']) ? (string) $pollResult['response'] : json_encode($pollResult);

        if (in_array($pollResult['status'] ?? null, ['accepted', 'rejected'], true)) {
            $submission->acknowledged_at = now();
        }

        $pollError = $pollResult['govtalk_errors'][0] ?? $pollResult['validation_errors'][0] ?? null;
        if ($pollError) {
            $submission->error_message = $pollError['text'] ?? 'HMRC poll returned errors';
            $submission->error_code = $pollError['number'] ?? null;
        } elseif (($pollResult['status'] ?? null) === 'accepted') {
            $submission->error_code = null;
            $submission->error_message = null;
        }

        $submission->save();

        return response()->json([
            'success' => (bool) ($pollResult['success'] ?? false),
            'message' => $pollResult['message'] ?? 'Status check complete',
            'submission' => $submission,
            'poll_result' => $pollResult
        ]);
    }

    public function retry($id): JsonResponse
    {
        $submission = HmrcSubmission::find($id);
        if (!$submission) {
            return response()->json([
                'success' => false,
                'message' => 'Submission not found'
            ], 404);
        }

        if ($submission->retry_count >= 3) {
            return response()->json([
                'success' => false,
                'message' => 'Retry limit reached for this submission'
            ], 400);
        }

        try {
            if ($submission->submission_type === 'FPS') {
                $payrollData = $this->getPayrollDataForPeriod($submission->tax_year, $submission->pay_period);
                if (empty($payrollData['employees'])) {
                    $payrollData['employees'] = $submission->submission_data['employees'] ?? [];
                }
                $employees = $payrollData['employees'];
                $payDate = ($submission->pay_period ?? now()->format('Y-m')) . '-01';
                $result = $this->rtiService->submitFps($employees, $payDate, $submission->tax_year);
            } elseif ($submission->submission_type === 'EPS') {
                $epsData = $submission->submission_data ?? [];
                $result = $this->rtiService->submitEps($epsData, $submission->tax_year);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unsupported submission type for retry'
                ], 400);
            }

            $submission->retry_count = (int) $submission->retry_count + 1;
            $fields = $this->submissionFieldsFromResult($result);
            $submission->status = $fields['status'];
            $submission->correlation_id = $fields['correlation_id'] ?? $submission->correlation_id;
            $submission->hmrc_response = $fields['hmrc_response'];
            $submission->response_data = $fields['response_data'];
            $submission->error_code = $fields['error_code'];
            $submission->error_message = $fields['error_message'];
            $submission->submitted_at = now();

            if (($fields['status'] ?? null) === 'accepted') {
                $submission->acknowledged_at = now();
            }

            $submission->save();

            return response()->json([
                'success' => (bool) ($result['success'] ?? false),
                'message' => $result['message'] ?? 'Retry complete',
                'submission' => $submission,
                'result' => $result
            ]);
        } catch (\Exception $e) {
            Log::error('Retry submission failed', [
                'submission_id' => $id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Retry failed: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getSubmissions(Request $request)
    {
        return $this->index($request);
    }

    public function retrySubmission($id): JsonResponse
    {
        return $this->retry($id);
    }

    public function handleOauthCallback(Request $request): JsonResponse
    {
        return $this->handleCallback($request);
    }

    public function clearAuthorization(): JsonResponse
    {
        return $this->clearAuth();
    }

    public function getAuthStatus(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'status' => $this->getAuthorizationStatus(),
        ]);
    }

    public function getStatistics(): JsonResponse
    {
        return $this->statistics();
    }

    public function createSubmission(Request $request): JsonResponse
    {
        $type = strtoupper((string) $request->input('submission_type', 'FPS'));

        if ($type === 'EPS') {
            return $this->submitEps($request);
        }

        return $this->submitFps($request);
    }

    public function testConnectionStatus(): JsonResponse
    {
        return $this->testConnection();
    }

    public function testRTI(): JsonResponse
    {
        return $this->testRtiSubmission(request());
    }

    public function getSubmissionDetails($id): JsonResponse
    {
        $submission = HmrcSubmission::find($id);
        if (!$submission) {
            return response()->json([
                'success' => false,
                'message' => 'Submission not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'submission' => $submission
        ]);
    }

    public function downloadSubmissionXml($id)
    {
        $submission = HmrcSubmission::find($id);

        if (!$submission) {
            return response()->json([
                'success' => false,
                'message' => 'Submission not found'
            ], 404);
        }

        try {
            $xml = $this->rtiService->generateFinalSubmissionXml(
                (string) $submission->submission_type,
                (array) ($submission->submission_data ?? []),
                (string) ($submission->pay_period ?? ''),
                (string) ($submission->tax_year ?? '')
            );

            $type = strtolower((string) $submission->submission_type);
            $filename = $type . '-submission-' . $submission->id . '.xml';

            return response($xml, 200, [
                'Content-Type' => 'application/xml; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'Cache-Control' => 'no-store, no-cache, must-revalidate'
            ]);
        } catch (\Throwable $e) {
            Log::error('Failed to generate submission XML download', [
                'submission_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Unable to generate XML for download: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function downloadSubmissionResponse($id)
    {
        $submission = HmrcSubmission::find($id);

        if (!$submission) {
            return response()->json([
                'success' => false,
                'message' => 'Submission not found'
            ], 404);
        }

        $hmrcResponse = $submission->hmrc_response;
        $decodedHmrcResponse = null;

        if (is_string($hmrcResponse) && trim($hmrcResponse) !== '') {
            $decodedHmrcResponse = json_decode($hmrcResponse, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $decodedHmrcResponse = null;
            }
        }

        $payload = [
            'submission' => [
                'id' => $submission->id,
                'submission_type' => $submission->submission_type,
                'status' => $submission->status,
                'tax_year' => $submission->tax_year,
                'pay_period' => $submission->pay_period,
                'correlation_id' => $submission->correlation_id,
                'error_code' => $submission->error_code,
                'error_message' => $submission->error_message,
                'submitted_at' => optional($submission->submitted_at)?->toIso8601String(),
                'acknowledged_at' => optional($submission->acknowledged_at)?->toIso8601String(),
                'retry_count' => $submission->retry_count,
            ],
            'response_data' => $submission->response_data,
            'hmrc_response' => [
                'raw' => $hmrcResponse,
                'decoded_json' => $decodedHmrcResponse,
            ],
            'generated_at' => now()->toIso8601String(),
        ];

        $type = strtolower((string) $submission->submission_type);
        $filename = $type . '-submission-' . $submission->id . '-full-response.json';

        return response(
            json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            200,
            [
                'Content-Type' => 'application/json; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'Cache-Control' => 'no-store, no-cache, must-revalidate',
            ]
        );
    }

    public function getAuthUrl(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'OAuth not required for RTI submissions'
        ]);
    }

    public function handleCallback(Request $request): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'OAuth callback not applicable for RTI'
        ]);
    }

    public function clearAuth()
    {
        return response()->json([
            'success' => false,
            'message' => 'No authorization to clear for RTI'
        ]);
    }
}
