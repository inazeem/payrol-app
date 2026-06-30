<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class HmrcApiService
{
    private $baseUrl;
    private $clientId;
    private $clientSecret;
    private $redirectUri;
    private $employerReference;
    private $accountsOfficeReference;

    public function __construct()
    {
        $this->baseUrl = config('services.hmrc.base_url', 'https://test-api.service.hmrc.gov.uk');
        $this->clientId = config('services.hmrc.client_id');
        $this->clientSecret = config('services.hmrc.client_secret');
        $this->redirectUri = config('services.hmrc.redirect_uri');
        $this->employerReference = config('services.hmrc.employer_reference');
        $this->accountsOfficeReference = config('services.hmrc.accounts_office_reference');
    }

    /**
     * Get OAuth authorization URL
     * Note: RTI submissions use Government Gateway authentication, not OAuth scopes
     */
    public function getAuthorizationUrl()
    {
        // For RTI submissions, we redirect to Government Gateway login
        // This is not OAuth but direct Government Gateway authentication
        $params = [
            'service' => 'HMRC-PAYE-RTI',
            'continue' => $this->redirectUri,
        ];

        return $this->baseUrl . '/government-gateway/session/login?' . http_build_query($params);
    }

    /**
     * Exchange authorization code for access token
     */
    public function exchangeCodeForToken($code, $state)
    {
        // Verify state parameter
        $storedState = Cache::get('hmrc_oauth_state');
        if (!$storedState || $storedState !== $state) {
            throw new \Exception('Invalid state parameter');
        }

        $response = Http::asForm()->post($this->baseUrl . '/oauth/token', [
            'grant_type' => 'authorization_code',
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'redirect_uri' => $this->redirectUri,
            'code' => $code,
        ]);

        if ($response->failed()) {
            Log::error('HMRC token exchange failed', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);
            throw new \Exception('Failed to exchange code for token');
        }

        $tokenData = $response->json();
        
        // Store tokens securely
        Cache::put('hmrc_access_token', $tokenData['access_token'], $tokenData['expires_in'] - 60);
        if (isset($tokenData['refresh_token'])) {
            Cache::put('hmrc_refresh_token', $tokenData['refresh_token'], 86400 * 30); // 30 days
        }

        return $tokenData;
    }

    /**
     * Get valid access token (refresh if needed)
     */
    private function getAccessToken()
    {
        $token = Cache::get('hmrc_access_token');
        
        if (!$token) {
            $refreshToken = Cache::get('hmrc_refresh_token');
            if ($refreshToken) {
                return $this->refreshAccessToken($refreshToken);
            }
            throw new \Exception('No valid access token available. Please re-authorize.');
        }

        return $token;
    }

    /**
     * Refresh access token using refresh token
     */
    private function refreshAccessToken($refreshToken)
    {
        $response = Http::asForm()->post($this->baseUrl . '/oauth/token', [
            'grant_type' => 'refresh_token',
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'refresh_token' => $refreshToken,
        ]);

        if ($response->failed()) {
            Log::error('HMRC token refresh failed', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);
            throw new \Exception('Failed to refresh access token');
        }

        $tokenData = $response->json();
        
        Cache::put('hmrc_access_token', $tokenData['access_token'], $tokenData['expires_in'] - 60);
        if (isset($tokenData['refresh_token'])) {
            Cache::put('hmrc_refresh_token', $tokenData['refresh_token'], 86400 * 30);
        }

        return $tokenData['access_token'];
    }

    /**
     * Test API connection
     */
    public function testConnection()
    {
        try {
            $token = $this->getAccessToken();
            
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $token,
                'Accept' => 'application/vnd.hmrc.1.0+json',
                'Content-Type' => 'application/json',
            ])->get($this->baseUrl . '/hello/world');

            Log::info('HMRC API test connection', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);

            return [
                'success' => $response->successful(),
                'status' => $response->status(),
                'message' => $response->successful() ? 'Connection successful' : 'Connection failed',
                'data' => $response->json()
            ];
        } catch (\Exception $e) {
            Log::error('HMRC API connection test failed', ['error' => $e->getMessage()]);
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Submit FPS (Full Payment Submission)
     */
    public function submitFps($payrollData)
    {
        try {
            $token = $this->getAccessToken();
            
            $fpsPayload = $this->buildFpsPayload($payrollData);
            
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $token,
                'Accept' => 'application/vnd.hmrc.1.0+json',
                'Content-Type' => 'application/json',
                'Gov-Client-Connection-Method' => 'WEB_APP_VIA_SERVER',
                'Gov-Client-User-IDs' => 'os=' . php_uname('s') . '&device-id=' . gethostname(),
            ])->post($this->baseUrl . '/payroll/fps', $fpsPayload);

            Log::info('HMRC FPS submission', [
                'status' => $response->status(),
                'body' => $response->body(),
                'payload' => $fpsPayload
            ]);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'correlation_id' => $response->header('X-Correlation-ID'),
                    'status' => 'submitted',
                    'message' => 'FPS submitted successfully',
                    'response_data' => $response->json()
                ];
            } else {
                return [
                    'success' => false,
                    'status' => 'failed',
                    'message' => 'FPS submission failed',
                    'errors' => $response->json()
                ];
            }
        } catch (\Exception $e) {
            Log::error('HMRC FPS submission failed', ['error' => $e->getMessage()]);
            return [
                'success' => false,
                'status' => 'failed',
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Submit EPS (Employer Payment Summary)
     */
    public function submitEps($epsData)
    {
        try {
            $token = $this->getAccessToken();
            
            $epsPayload = $this->buildEpsPayload($epsData);
            
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $token,
                'Accept' => 'application/vnd.hmrc.1.0+json',
                'Content-Type' => 'application/json',
                'Gov-Client-Connection-Method' => 'WEB_APP_VIA_SERVER',
                'Gov-Client-User-IDs' => 'os=' . php_uname('s') . '&device-id=' . gethostname(),
            ])->post($this->baseUrl . '/payroll/eps', $epsPayload);

            Log::info('HMRC EPS submission', [
                'status' => $response->status(),
                'body' => $response->body(),
                'payload' => $epsPayload
            ]);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'correlation_id' => $response->header('X-Correlation-ID'),
                    'status' => 'submitted',
                    'message' => 'EPS submitted successfully',
                    'response_data' => $response->json()
                ];
            } else {
                return [
                    'success' => false,
                    'status' => 'failed',
                    'message' => 'EPS submission failed',
                    'errors' => $response->json()
                ];
            }
        } catch (\Exception $e) {
            Log::error('HMRC EPS submission failed', ['error' => $e->getMessage()]);
            return [
                'success' => false,
                'status' => 'failed',
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Check submission status
     */
    public function checkSubmissionStatus($correlationId)
    {
        try {
            $token = $this->getAccessToken();
            
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $token,
                'Accept' => 'application/vnd.hmrc.1.0+json',
            ])->get($this->baseUrl . "/payroll/submission/{$correlationId}/status");

            Log::info('HMRC submission status check', [
                'correlation_id' => $correlationId,
                'status' => $response->status(),
                'body' => $response->body()
            ]);

            if ($response->successful()) {
                $data = $response->json();
                return [
                    'success' => true,
                    'status' => $data['status'] ?? 'unknown',
                    'message' => $data['message'] ?? 'Status retrieved',
                    'data' => $data
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Failed to check status',
                    'errors' => $response->json()
                ];
            }
        } catch (\Exception $e) {
            Log::error('HMRC status check failed', ['error' => $e->getMessage()]);
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Build FPS payload according to HMRC specification
     */
    private function buildFpsPayload($payrollData)
    {
        return [
            'fps' => [
                'header' => [
                    'empRef' => $this->employerReference,
                    'payFreq' => 'M1', // Monthly
                    'taxYear' => $payrollData['tax_year'],
                    'payId' => $payrollData['pay_id'],
                    'noPaymentsForPeriod' => false,
                ],
                'employee' => array_map(function ($employee) {
                    return [
                        'name' => [
                            'forename' => $employee['first_name'],
                            'surname' => $employee['last_name'],
                        ],
                        'nino' => $employee['national_insurance_number'],
                        'payrollId' => $employee['employee_number'],
                        'payment' => [
                            'payFreq' => 'M1',
                            'payPeriodEndDate' => $employee['pay_date'],
                            'paymentDate' => $employee['pay_date'],
                            'taxablePay' => $employee['gross_pay'],
                            'taxDeducted' => $employee['tax_deducted'],
                            'studentLoanDeductions' => $employee['student_loan_deduction'] ?? 0,
                            'niContributions' => [
                                'employeeContribs' => $employee['employee_ni'],
                                'employerContribs' => $employee['employer_ni'],
                            ],
                        ],
                    ];
                }, $payrollData['employees']),
            ],
        ];
    }

    /**
     * Build EPS payload according to HMRC specification
     */
    private function buildEpsPayload($epsData)
    {
        return [
            'eps' => [
                'header' => [
                    'empRef' => $this->employerReference,
                    'taxYear' => $epsData['tax_year'],
                    'payId' => $epsData['pay_id'],
                ],
                'summary' => [
                    'totalTaxablePay' => $epsData['total_taxable_pay'],
                    'totalTaxDeducted' => $epsData['total_tax_deducted'],
                    'totalEmployeeNI' => $epsData['total_employee_ni'],
                    'totalEmployerNI' => $epsData['total_employer_ni'],
                    'totalStudentLoanDeductions' => $epsData['total_student_loan_deductions'] ?? 0,
                ],
            ],
        ];
    }

    /**
     * Get authorization status
     */
    public function getAuthorizationStatus()
    {
        $accessToken = Cache::get('hmrc_access_token');
        $refreshToken = Cache::get('hmrc_refresh_token');
        
        return [
            'authorized' => !empty($accessToken) || !empty($refreshToken),
            'access_token_valid' => !empty($accessToken),
            'refresh_token_available' => !empty($refreshToken),
        ];
    }

    /**
     * Clear stored tokens (for logout)
     */
    public function clearTokens()
    {
        Cache::forget('hmrc_access_token');
        Cache::forget('hmrc_refresh_token');
        Cache::forget('hmrc_oauth_state');
    }

    /**
     * Get RTI submission URL
     * RTI uses XML submissions to Government Gateway, not OAuth
     */
    public function getRtiSubmissionUrl()
    {
        // RTI submissions go to Government Gateway Transaction Engine
        return $this->baseUrl . '/transaction-engine/submission';
    }

    /**
     * Submit RTI XML document
     */
    public function submitRtiDocument($xmlDocument, $service = 'PAYE-RTI')
    {
        $url = $this->getRtiSubmissionUrl();
        
        $headers = [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'SOAPAction' => 'submit',
            'User-Agent' => 'Laravel-Payroll-App/1.0'
        ];

        $response = Http::withHeaders($headers)
            ->timeout(30)
            ->post($url, $xmlDocument);

        return $response;
    }

    /**
     * Generate IRMark for RTI XML document
     */
    public function generateIRMark($xmlBody)
    {
        // Load XML document
        $doc = new \DOMDocument();
        $doc->preserveWhiteSpace = true;
        $doc->loadXML($xmlBody);

        // Remove any existing IRMark
        $xpath = new \DOMXPath($doc);
        $xpath->registerNamespace('ns', 'http://www.govtalk.gov.uk/taxation/PAYE/RTI/2');
        $irMarkNodes = $xpath->query('//ns:IRmark');
        
        foreach ($irMarkNodes as $node) {
            $node->parentNode->removeChild($node);
        }

        // Canonicalize the document
        $canonicalXml = $doc->C14N();
        
        // Normalize line endings
        $canonicalXml = str_replace("\r\n", "\n", $canonicalXml);
        $canonicalXml = str_replace("\r", "\n", $canonicalXml);

        // Generate SHA-1 hash
        $hash = sha1($canonicalXml, true);
        
        // Return base64 encoded hash
        return base64_encode($hash);
    }
} 