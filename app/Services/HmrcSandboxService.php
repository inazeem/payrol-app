<?php

namespace App\Services;

use App\Models\HmrcSubmission;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class HmrcSandboxService
{
    private $sandboxMode = true;
    
    /**
     * Simulate HMRC OAuth authorization URL
     */
    public function getAuthorizationUrl(): string
    {
        return 'https://test-api.service.hmrc.gov.uk/oauth/authorize?' . http_build_query([
            'response_type' => 'code',
            'client_id' => config('services.hmrc.client_id', 'sandbox-client-id'),
            'scope' => 'read:payroll write:payroll',
            'state' => Str::random(32),
            'redirect_uri' => route('hmrc.callback')
        ]);
    }
    
    /**
     * Simulate OAuth token exchange
     */
    public function exchangeCodeForToken(string $code): array
    {
        // Simulate API delay
        usleep(500000); // 0.5 seconds
        
        return [
            'access_token' => 'sandbox-access-token-' . Str::random(32),
            'refresh_token' => 'sandbox-refresh-token-' . Str::random(32),
            'token_type' => 'Bearer',
            'expires_in' => 3600,
            'scope' => 'read:payroll write:payroll'
        ];
    }
    
    /**
     * Simulate FPS (Full Payment Submission) to HMRC
     */
    public function submitFps(array $payrollData): array
    {
        Log::info('SANDBOX: Submitting FPS', ['data' => $payrollData]);
        
        // Simulate processing time
        usleep(rand(1000000, 3000000)); // 1-3 seconds
        
        // Simulate different response scenarios
        $scenario = $this->getRandomScenario();
        
        $correlationId = 'FPS-' . date('Ymd') . '-' . Str::random(8);
        
        switch ($scenario) {
            case 'success':
                return [
                    'status' => 'accepted',
                    'correlation_id' => $correlationId,
                    'message' => 'FPS submission accepted by HMRC',
                    'submission_id' => 'HMRC-FPS-' . Str::random(12),
                    'timestamp' => now()->toISOString()
                ];
                
            case 'pending':
                return [
                    'status' => 'submitted',
                    'correlation_id' => $correlationId,
                    'message' => 'FPS submission received, processing',
                    'submission_id' => 'HMRC-FPS-' . Str::random(12),
                    'timestamp' => now()->toISOString()
                ];
                
            case 'validation_error':
                return [
                    'status' => 'failed',
                    'correlation_id' => $correlationId,
                    'error' => 'VALIDATION_ERROR',
                    'message' => 'Invalid employee National Insurance number format',
                    'details' => [
                        'field' => 'employee.nino',
                        'code' => 'INVALID_NINO_FORMAT'
                    ],
                    'timestamp' => now()->toISOString()
                ];
                
            case 'business_error':
                return [
                    'status' => 'failed',
                    'correlation_id' => $correlationId,
                    'error' => 'BUSINESS_RULE_ERROR',
                    'message' => 'Pay period already submitted for this employee',
                    'details' => [
                        'field' => 'pay_period',
                        'code' => 'DUPLICATE_SUBMISSION'
                    ],
                    'timestamp' => now()->toISOString()
                ];
                
            default:
                return [
                    'status' => 'failed',
                    'correlation_id' => $correlationId,
                    'error' => 'SYSTEM_ERROR',
                    'message' => 'HMRC system temporarily unavailable',
                    'timestamp' => now()->toISOString()
                ];
        }
    }
    
    /**
     * Simulate EPS (Employer Payment Summary) to HMRC
     */
    public function submitEps(array $summaryData): array
    {
        Log::info('SANDBOX: Submitting EPS', ['data' => $summaryData]);
        
        // Simulate processing time
        usleep(rand(1000000, 2000000)); // 1-2 seconds
        
        $scenario = $this->getRandomScenario();
        $correlationId = 'EPS-' . date('Ymd') . '-' . Str::random(8);
        
        switch ($scenario) {
            case 'success':
                return [
                    'status' => 'accepted',
                    'correlation_id' => $correlationId,
                    'message' => 'EPS submission accepted by HMRC',
                    'submission_id' => 'HMRC-EPS-' . Str::random(12),
                    'timestamp' => now()->toISOString()
                ];
                
            case 'pending':
                return [
                    'status' => 'submitted',
                    'correlation_id' => $correlationId,
                    'message' => 'EPS submission received, processing',
                    'submission_id' => 'HMRC-EPS-' . Str::random(12),
                    'timestamp' => now()->toISOString()
                ];
                
            default:
                return [
                    'status' => 'failed',
                    'correlation_id' => $correlationId,
                    'error' => 'VALIDATION_ERROR',
                    'message' => 'Invalid tax year format',
                    'details' => [
                        'field' => 'tax_year',
                        'code' => 'INVALID_TAX_YEAR'
                    ],
                    'timestamp' => now()->toISOString()
                ];
        }
    }
    
    /**
     * Simulate checking submission status
     */
    public function checkSubmissionStatus(string $correlationId): array
    {
        Log::info('SANDBOX: Checking submission status', ['correlation_id' => $correlationId]);
        
        // Simulate API delay
        usleep(300000); // 0.3 seconds
        
        // Simulate status progression for pending submissions
        $statuses = ['submitted', 'processing', 'accepted'];
        $randomStatus = $statuses[array_rand($statuses)];
        
        if ($randomStatus === 'accepted') {
            return [
                'status' => 'accepted',
                'correlation_id' => $correlationId,
                'message' => 'Submission processed successfully',
                'processed_at' => now()->subMinutes(rand(5, 30))->toISOString()
            ];
        } elseif ($randomStatus === 'processing') {
            return [
                'status' => 'processing',
                'correlation_id' => $correlationId,
                'message' => 'Submission is being processed',
                'estimated_completion' => now()->addMinutes(rand(5, 15))->toISOString()
            ];
        } else {
            return [
                'status' => 'submitted',
                'correlation_id' => $correlationId,
                'message' => 'Submission received, queued for processing'
            ];
        }
    }
    
    /**
     * Simulate getting employer information
     */
    public function getEmployerInfo(): array
    {
        return [
            'employer_reference' => '123/AB12345',
            'company_name' => 'Sandbox Test Company Ltd',
            'address' => [
                'line1' => '123 Test Street',
                'line2' => 'Test District',
                'city' => 'Test City',
                'postcode' => 'TE5T 1NG',
                'country' => 'GB'
            ],
            'contact' => [
                'name' => 'Test Contact',
                'email' => 'test@sandbox.hmrc.gov.uk',
                'phone' => '01234 567890'
            ]
        ];
    }
    
    /**
     * Simulate getting tax codes
     */
    public function getTaxCodes(): array
    {
        return [
            ['code' => '1257L', 'description' => 'Standard tax code'],
            ['code' => 'BR', 'description' => 'Basic rate'],
            ['code' => 'D0', 'description' => 'Higher rate'],
            ['code' => 'D1', 'description' => 'Additional rate'],
            ['code' => 'NT', 'description' => 'No tax'],
            ['code' => '0T', 'description' => 'No allowances']
        ];
    }
    
    /**
     * Simulate testing HMRC connection
     */
    public function testConnection(): array
    {
        // Simulate connection test
        usleep(500000); // 0.5 seconds
        
        $success = rand(1, 10) > 2; // 80% success rate
        
        if ($success) {
            return [
                'status' => 'success',
                'message' => 'Successfully connected to HMRC Sandbox API',
                'environment' => 'sandbox',
                'timestamp' => now()->toISOString(),
                'api_version' => '1.0',
                'rate_limit' => [
                    'remaining' => 1000,
                    'reset_time' => now()->addHour()->toISOString()
                ]
            ];
        } else {
            return [
                'status' => 'error',
                'message' => 'Connection to HMRC Sandbox API failed',
                'error_code' => 'CONNECTION_TIMEOUT',
                'timestamp' => now()->toISOString()
            ];
        }
    }
    
    /**
     * Get random scenario for testing different outcomes
     */
    private function getRandomScenario(): string
    {
        $scenarios = [
            'success' => 60,        // 60% success
            'pending' => 20,        // 20% pending
            'validation_error' => 10, // 10% validation error
            'business_error' => 5,   // 5% business error
            'system_error' => 5      // 5% system error
        ];
        
        $random = rand(1, 100);
        $cumulative = 0;
        
        foreach ($scenarios as $scenario => $percentage) {
            $cumulative += $percentage;
            if ($random <= $cumulative) {
                return $scenario;
            }
        }
        
        return 'success';
    }
    
    /**
     * Generate sample payroll data for testing
     */
    public function generateSamplePayrollData(string $payPeriod): array
    {
        return [
            'employer' => [
                'paye_reference' => '123/AB12345',
                'accounts_office_reference' => '123PA00012345'
            ],
            'pay_period' => $payPeriod,
            'tax_year' => $this->getTaxYearFromPeriod($payPeriod),
            'employees' => [
                [
                    'employee_id' => 'EMP001',
                    'nino' => 'AB123456C',
                    'first_name' => 'John',
                    'last_name' => 'Doe',
                    'gross_pay' => 2500.00,
                    'tax_deducted' => 350.00,
                    'ni_deducted' => 200.00,
                    'pension_contributions' => 125.00,
                    'net_pay' => 1825.00
                ],
                [
                    'employee_id' => 'EMP002',
                    'nino' => 'CD789012E',
                    'first_name' => 'Jane',
                    'last_name' => 'Smith',
                    'gross_pay' => 3000.00,
                    'tax_deducted' => 450.00,
                    'ni_deducted' => 240.00,
                    'pension_contributions' => 150.00,
                    'net_pay' => 2160.00
                ]
            ],
            'totals' => [
                'gross_pay' => 5500.00,
                'tax_deducted' => 800.00,
                'ni_deducted' => 440.00,
                'pension_contributions' => 275.00,
                'net_pay' => 3985.00
            ]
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
    
    /**
     * Check if sandbox mode is enabled
     */
    public function isSandboxMode(): bool
    {
        return $this->sandboxMode || config('app.env') !== 'production';
    }
} 