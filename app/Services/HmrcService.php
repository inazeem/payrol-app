<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Payroll;
use App\Models\HmrcSubmission;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class HmrcService
{
    private string $baseUrl;
    private string $clientId;
    private string $clientSecret;
    private string $accessToken;
    private bool $isSandbox;

    public function __construct()
    {
        $this->isSandbox = config('hmrc.sandbox', true);
        $this->baseUrl = $this->isSandbox 
            ? 'https://test-api.service.hmrc.gov.uk'
            : 'https://api.service.hmrc.gov.uk';
        
        $this->clientId = config('hmrc.client_id');
        $this->clientSecret = config('hmrc.client_secret');
        $this->accessToken = config('hmrc.access_token');
    }

    /**
     * Submit Full Payment Submission (FPS) to HMRC
     */
    public function submitFPS(array $payrolls, string $taxYear): HmrcSubmission
    {
        $submissionData = $this->buildFPSPayload($payrolls, $taxYear);
        
        $submission = HmrcSubmission::create([
            'submission_type' => 'FPS',
            'tax_year' => $taxYear,
            'pay_period' => $payrolls[0]->pay_period,
            'employee_ids' => collect($payrolls)->pluck('employee_id')->toArray(),
            'submission_data' => $submissionData,
            'status' => 'pending'
        ]);

        try {
            $response = $this->makeHmrcRequest('/rti/fps', $submissionData);
            
            $submission->update([
                'status' => 'submitted',
                'correlation_id' => $response['correlationId'] ?? null,
                'hmrc_response' => json_encode($response),
                'submitted_at' => now()
            ]);

            // Mark payrolls as submitted
            foreach ($payrolls as $payroll) {
                $payroll->update([
                    'is_submitted_to_hmrc' => true,
                    'submitted_at' => now()
                ]);
            }

            Log::info('FPS submitted successfully', ['submission_id' => $submission->id]);

        } catch (\Exception $e) {
            $submission->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'retry_count' => $submission->retry_count + 1
            ]);

            Log::error('FPS submission failed', [
                'submission_id' => $submission->id,
                'error' => $e->getMessage()
            ]);

            throw $e;
        }

        return $submission;
    }

    /**
     * Submit Employer Payment Summary (EPS) to HMRC
     */
    public function submitEPS(string $taxYear, string $payPeriod, array $data): HmrcSubmission
    {
        $submissionData = $this->buildEPSPayload($taxYear, $payPeriod, $data);
        
        $submission = HmrcSubmission::create([
            'submission_type' => 'EPS',
            'tax_year' => $taxYear,
            'pay_period' => $payPeriod,
            'employee_ids' => [],
            'submission_data' => $submissionData,
            'status' => 'pending'
        ]);

        try {
            $response = $this->makeHmrcRequest('/rti/eps', $submissionData);
            
            $submission->update([
                'status' => 'submitted',
                'correlation_id' => $response['correlationId'] ?? null,
                'hmrc_response' => json_encode($response),
                'submitted_at' => now()
            ]);

            Log::info('EPS submitted successfully', ['submission_id' => $submission->id]);

        } catch (\Exception $e) {
            $submission->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'retry_count' => $submission->retry_count + 1
            ]);

            Log::error('EPS submission failed', [
                'submission_id' => $submission->id,
                'error' => $e->getMessage()
            ]);

            throw $e;
        }

        return $submission;
    }

    /**
     * Build FPS payload for HMRC submission
     */
    private function buildFPSPayload(array $payrolls, string $taxYear): array
    {
        $employees = [];
        
        foreach ($payrolls as $payroll) {
            $employee = $payroll->employee;
            
            $employees[] = [
                'employeeDetails' => [
                    'nino' => $employee->national_insurance_number,
                    'surname' => $employee->last_name,
                    'forename' => $employee->first_name,
                    'dateOfBirth' => $employee->date_of_birth->format('Y-m-d')
                ],
                'employment' => [
                    'payrollId' => $employee->employee_number,
                    'startDate' => $employee->start_date->format('Y-m-d'),
                    'taxCode' => $payroll->tax_code_used
                ],
                'payment' => [
                    'paymentDate' => $payroll->pay_date->format('Y-m-d'),
                    'taxablePay' => $payroll->gross_pay,
                    'taxDeducted' => $payroll->income_tax,
                    'employeeNICs' => $payroll->employee_ni,
                    'employerNICs' => $payroll->employer_ni,
                    'pensionContributions' => $payroll->employee_pension,
                    'payAfterStatutoryDeductions' => $payroll->net_pay,
                    'benefitsInKind' => 0, // Would need to be calculated
                    'expenses' => 0
                ],
                'yearToDate' => [
                    'taxablePay' => $payroll->taxable_pay_to_date,
                    'taxDeducted' => $payroll->tax_paid_to_date,
                    'employeeNICs' => $payroll->ni_paid_to_date
                ]
            ];
        }

        return [
            'fps' => [
                'header' => [
                    'submissionTime' => now()->toISOString(),
                    'taxYear' => $taxYear,
                    'employerReference' => config('hmrc.employer_reference'),
                    'schemeCeased' => false
                ],
                'employees' => $employees
            ]
        ];
    }

    /**
     * Build EPS payload for HMRC submission
     */
    private function buildEPSPayload(string $taxYear, string $payPeriod, array $data): array
    {
        return [
            'eps' => [
                'header' => [
                    'submissionTime' => now()->toISOString(),
                    'taxYear' => $taxYear,
                    'employerReference' => config('hmrc.employer_reference'),
                    'payFrequency' => 'M1' // Monthly
                ],
                'employerPaymentSummary' => [
                    'payPeriod' => $payPeriod,
                    'totalEmployerNICs' => $data['total_employer_nics'] ?? 0,
                    'totalCIS' => $data['total_cis'] ?? 0,
                    'totalStudentLoans' => $data['total_student_loans'] ?? 0,
                    'apprenticeshipLevy' => $data['apprenticeship_levy'] ?? 0
                ]
            ]
        ];
    }

    /**
     * Make HTTP request to HMRC API
     */
    private function makeHmrcRequest(string $endpoint, array $data): array
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->accessToken,
            'Content-Type' => 'application/json',
            'Accept' => 'application/vnd.hmrc.1.0+json',
            'Gov-Client-Connection-Method' => 'WEB_APP_VIA_SERVER',
            'Gov-Client-User-IDs' => 'os=' . config('app.name'),
            'Gov-Vendor-Version' => config('app.name') . '=' . config('app.version', '1.0.0')
        ])->post($this->baseUrl . $endpoint, $data);

        if (!$response->successful()) {
            $error = $response->json();
            throw new \Exception(
                'HMRC API Error: ' . ($error['message'] ?? 'Unknown error') . 
                ' (Code: ' . $response->status() . ')'
            );
        }

        return $response->json();
    }

    /**
     * Get OAuth access token from HMRC
     */
    public function getAccessToken(string $authorizationCode): string
    {
        $response = Http::asForm()->post($this->baseUrl . '/oauth/token', [
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'grant_type' => 'authorization_code',
            'code' => $authorizationCode,
            'redirect_uri' => config('hmrc.redirect_uri')
        ]);

        if (!$response->successful()) {
            throw new \Exception('Failed to get access token from HMRC');
        }

        $data = $response->json();
        return $data['access_token'];
    }

    /**
     * Refresh OAuth access token
     */
    public function refreshAccessToken(string $refreshToken): array
    {
        $response = Http::asForm()->post($this->baseUrl . '/oauth/token', [
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'grant_type' => 'refresh_token',
            'refresh_token' => $refreshToken
        ]);

        if (!$response->successful()) {
            throw new \Exception('Failed to refresh access token');
        }

        return $response->json();
    }

    /**
     * Check submission status with HMRC
     */
    public function checkSubmissionStatus(HmrcSubmission $submission): void
    {
        if (!$submission->correlation_id) {
            return;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->accessToken,
                'Accept' => 'application/vnd.hmrc.1.0+json'
            ])->get($this->baseUrl . '/rti/status/' . $submission->correlation_id);

            if ($response->successful()) {
                $data = $response->json();
                
                $submission->update([
                    'status' => $data['status'] ?? $submission->status,
                    'hmrc_response' => json_encode($data),
                    'acknowledged_at' => $data['acknowledgedAt'] ? 
                        Carbon::parse($data['acknowledgedAt']) : null
                ]);
            }

        } catch (\Exception $e) {
            Log::error('Failed to check submission status', [
                'submission_id' => $submission->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Validate employee data before submission
     */
    public function validateEmployeeData(Employee $employee): array
    {
        $errors = [];

        if (!$employee->national_insurance_number) {
            $errors[] = 'National Insurance number is required';
        }

        if (!$employee->tax_code) {
            $errors[] = 'Tax code is required';
        }

        if (!$employee->first_name || !$employee->last_name) {
            $errors[] = 'Employee name is required';
        }

        if (!$employee->date_of_birth) {
            $errors[] = 'Date of birth is required';
        }

        return $errors;
    }

    /**
     * Get HMRC authorization URL for OAuth flow
     */
    public function getAuthorizationUrl(): string
    {
        $params = http_build_query([
            'response_type' => 'code',
            'client_id' => $this->clientId,
            'scope' => 'read:rti write:rti',
            'redirect_uri' => config('hmrc.redirect_uri'),
            'state' => csrf_token()
        ]);

        return $this->baseUrl . '/oauth/authorize?' . $params;
    }
} 