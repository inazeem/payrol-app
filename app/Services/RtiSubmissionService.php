<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RtiSubmissionService
{
    private string $baseUrl;
    private string $employerReference;
    private string $accountsOfficeReference;
    private string $vendorId;
    private string $productName;
    private string $productVersion;
    private string $senderId;
    private string $senderPassword;
    private bool $sandboxMode;
    private int $gatewayTest;
    private string $submissionUrl;
    private string $pollUrl;

    public function __construct()
    {
        $this->sandboxMode = (bool) config('services.hmrc.sandbox_mode', true);

        $defaultBaseUrl = $this->sandboxMode
            ? 'https://test-transaction-engine.tax.service.gov.uk'
            : 'https://transaction-engine.tax.service.gov.uk';

        $this->baseUrl = rtrim((string) config('services.hmrc.base_url', $defaultBaseUrl), '/');
        $this->employerReference = (string) config('services.hmrc.employer_reference', '123/AB12345');
        $this->accountsOfficeReference = (string) config('services.hmrc.accounts_office_reference', '123PA00012345');
        $this->vendorId = trim((string) config('services.hmrc.vendor_id', ''));
        $this->productName = trim((string) config('services.hmrc.product_name', 'TaxSubmit Studio'));
        $this->productVersion = trim((string) config('services.hmrc.product_version', '1.0'));
        $this->senderId = trim((string) config('services.hmrc.sender_id', $this->vendorId));
        $this->senderPassword = (string) config('services.hmrc.sender_password', '');
        $this->gatewayTest = (int) config('services.hmrc.gateway_test', $this->sandboxMode ? 1 : 0);

        $this->submissionUrl = $this->resolveSubmissionUrl();
        $this->pollUrl = $this->resolvePollUrl();
    }

    public function getModeMetadata(): array
    {
        return [
            'sandbox_mode' => $this->sandboxMode,
            'gateway_test' => $this->gatewayTest,
            'submission_url' => $this->submissionUrl,
            'poll_url' => $this->pollUrl,
            'sender_id_configured' => $this->senderId !== '',
            'sender_password_configured' => $this->senderPassword !== '',
        ];
    }

    public function submitFps(array $employees, string $payDate, ?string $taxYear = null): array
    {
        $ninoError = $this->validateEmployeeNinos($employees);
        if ($ninoError !== null) {
            return $ninoError;
        }

        $taxYear = $taxYear ?? $this->getCurrentTaxYear();
        $xml = $this->generateFpsXml($employees, $payDate, $taxYear);

        return $this->submitToHmrc($xml, 'FPS');
    }

    public function submitEps(array $summaryData, ?string $taxYear = null): array
    {
        $taxYear = $taxYear ?? $this->getCurrentTaxYear();
        $xml = $this->generateEpsXml($summaryData, $taxYear);

        return $this->submitToHmrc($xml, 'EPS');
    }

    public function pollSubmissionStatus(string $correlationId, ?string $submissionType = null): array
    {
        if ($correlationId === '') {
            return [
                'success' => false,
                'status' => 'failed',
                'message' => 'Correlation ID is required to poll status',
            ];
        }

        if ($this->isDemoMode()) {
            return [
                'success' => true,
                'status' => 'accepted',
                'correlation_id' => $correlationId,
                'message' => 'DEMO: submission accepted (simulated)',
                'demo_mode' => true,
            ];
        }

        $pollMessage = $this->buildPollMessage($correlationId, $this->resolveMessageClass($submissionType));

        $response = Http::withHeaders([
            'Content-Type' => 'application/xml; charset=UTF-8',
            'SOAPAction' => 'poll',
            'User-Agent' => 'Laravel-Payroll-RTI/1.0',
        ])->withBody($pollMessage, 'application/xml; charset=UTF-8')
            ->timeout(60)
            ->post($this->pollUrl);

        if (!$response->successful()) {
            return [
                'success' => false,
                'status' => 'failed',
                'message' => 'Poll request failed',
                'status_code' => $response->status(),
                'error' => $response->body(),
            ];
        }

        $parsed = $this->parseGovTalkResponse($response->body());

        return [
            'success' => !$parsed['has_errors'],
            'status' => $parsed['status'],
            'correlation_id' => $parsed['correlation_id'] ?: $correlationId,
            'message' => $parsed['message'] ?: 'Poll completed',
            'response' => $response->body(),
            'govtalk_errors' => $parsed['errors'],
            'validation_errors' => $parsed['validation_errors'],
        ];
    }

    public function generateFinalSubmissionXml(string $submissionType, array $submissionData, ?string $payPeriod = null, ?string $taxYear = null): string
    {
        $type = strtoupper($submissionType);
        $resolvedTaxYear = $taxYear ?: $this->getCurrentTaxYear();

        if ($type === 'FPS') {
            $employees = $submissionData['employees'] ?? [];
            $payDate = $this->resolvePayDateFromPeriod($payPeriod);
            $xml = $this->generateFpsXml($employees, $payDate, $resolvedTaxYear);
        } elseif ($type === 'EPS') {
            $xml = $this->generateEpsXml($submissionData, $resolvedTaxYear);
        } else {
            throw new \InvalidArgumentException('Unsupported submission type: ' . $submissionType);
        }

        $finalXml = $this->addIrMark($xml);

        return $this->maskSenderPasswordInXml($finalXml);
    }

    private function generateFpsXml(array $employees, string $payDate, string $taxYear): string
    {
        $officeNo = $this->employerOfficeNumber();
        $payeRef = $this->employerPayeReference();
        $relatedTaxYear = $this->formatRelatedTaxYear($taxYear);
        $fpsNs = $this->getRtiNamespace('FPS', $relatedTaxYear);
        $monthNo = (int) Carbon::parse($payDate)->format('n');

        $transactionId = $this->generateGovTalkId();

        $xml = '<?xml version="1.0" encoding="UTF-8"?>';
        $xml .= '<GovTalkMessage xmlns="http://www.govtalk.gov.uk/CM/envelope">';
        $xml .= '<EnvelopeVersion>2.0</EnvelopeVersion>';
        $xml .= '<Header><MessageDetails><Class>HMRC-PAYE-RTI-FPS</Class><Qualifier>request</Qualifier><Function>submit</Function>';
        $xml .= '<TransactionID>' . $transactionId . '</TransactionID>';
        $xml .= '<Transformation>XML</Transformation><GatewayTest>' . $this->gatewayTest . '</GatewayTest></MessageDetails>';
        $xml .= '<SenderDetails><IDAuthentication><SenderID>' . htmlspecialchars($this->senderId, ENT_XML1) . '</SenderID>';
        $xml .= '<Authentication><Method>clear</Method><Value>' . htmlspecialchars($this->senderPassword, ENT_XML1) . '</Value></Authentication>';
        $xml .= '</IDAuthentication></SenderDetails></Header>';
        $xml .= $this->buildGovTalkDetails($officeNo, $payeRef) . '<Body>';

        $xml .= '<IRenvelope xmlns="' . htmlspecialchars($fpsNs, ENT_XML1) . '">';
        $xml .= '<IRheader><Keys><Key Type="TaxOfficeNumber">' . htmlspecialchars($officeNo, ENT_XML1) . '</Key>';
        $xml .= '<Key Type="TaxOfficeReference">' . htmlspecialchars($payeRef, ENT_XML1) . '</Key></Keys>';
        $xml .= '<PeriodEnd>' . Carbon::parse($payDate)->format('Y-m-d') . '</PeriodEnd><Sender>Company</Sender></IRheader>';

        $xml .= '<FullPaymentSubmission><EmpRefs><OfficeNo>' . htmlspecialchars($officeNo, ENT_XML1) . '</OfficeNo>';
        $xml .= '<PayeRef>' . htmlspecialchars($payeRef, ENT_XML1) . '</PayeRef><AORef>' . htmlspecialchars($this->accountsOfficeReference, ENT_XML1) . '</AORef></EmpRefs>';
        $xml .= '<RelatedTaxYear>' . htmlspecialchars($relatedTaxYear, ENT_XML1) . '</RelatedTaxYear>';

        foreach ($employees as $employee) {
            $grossPay = number_format((float) ($employee['gross_pay'] ?? 0), 2, '.', '');
            $taxDeducted = number_format((float) ($employee['tax_deducted'] ?? 0), 2, '.', '');
            $taxCode = htmlspecialchars((string) ($employee['tax_code'] ?? '1257L'), ENT_XML1);
            $firstName = htmlspecialchars((string) ($employee['first_name'] ?? 'Unknown'), ENT_XML1);
            $lastName = htmlspecialchars((string) ($employee['last_name'] ?? 'Employee'), ENT_XML1);
            $nino = strtoupper(str_replace(' ', '', (string) ($employee['national_insurance_number'] ?? '')));
            $payId = htmlspecialchars((string) ($employee['employee_number'] ?? 'EMP001'), ENT_XML1);
            $gender = strtoupper(substr((string) ($employee['gender'] ?? 'M'), 0, 1));
            $birthDate = $employee['date_of_birth'] ?? $employee['birth_date'] ?? null;

            if (!in_array($gender, ['M', 'F'], true)) {
                $gender = 'M';
            }

            $xml .= '<Employee><EmployeeDetails>';
            if ($nino !== '') {
                $xml .= '<NINO>' . htmlspecialchars($nino, ENT_XML1) . '</NINO>';
            }
            $xml .= '<Name><Fore>' . $firstName . '</Fore><Sur>' . $lastName . '</Sur></Name>';
            if ($birthDate) {
                $xml .= '<BirthDate>' . Carbon::parse($birthDate)->format('Y-m-d') . '</BirthDate>';
            }
            $xml .= '<Gender>' . $gender . '</Gender></EmployeeDetails>';

            $xml .= '<Employment><PayId>' . $payId . '</PayId>';
            $xml .= '<FiguresToDate><TaxablePay>' . $grossPay . '</TaxablePay><TotalTax>' . $taxDeducted . '</TotalTax></FiguresToDate>';
            $xml .= '<Payment><PayFreq>M1</PayFreq><PmtDate>' . Carbon::parse($payDate)->format('Y-m-d') . '</PmtDate>';
            $xml .= '<MonthNo>' . $monthNo . '</MonthNo><PeriodsCovered>1</PeriodsCovered><HoursWorked>D</HoursWorked>';
            $xml .= '<TaxCode>' . $taxCode . '</TaxCode><TaxablePay>' . $grossPay . '</TaxablePay><TaxDeductedOrRefunded>' . $taxDeducted . '</TaxDeductedOrRefunded></Payment>';
            $xml .= '<NIlettersAndValues><NIletter>A</NIletter>';
            $xml .= '<GrossEarningsForNICsInPd>' . $grossPay . '</GrossEarningsForNICsInPd>';
            $xml .= '<GrossEarningsForNICsYTD>' . $grossPay . '</GrossEarningsForNICsYTD>';
            $xml .= '<AtLELYTD>0.00</AtLELYTD><LELtoPTYTD>0.00</LELtoPTYTD><PTtoUELYTD>0.00</PTtoUELYTD>';
            $xml .= '<TotalEmpNICInPd>0.00</TotalEmpNICInPd><TotalEmpNICYTD>0.00</TotalEmpNICYTD>';
            $xml .= '<EmpeeContribnsInPd>0.00</EmpeeContribnsInPd><EmpeeContribnsYTD>0.00</EmpeeContribnsYTD>';
            $xml .= '</NIlettersAndValues></Employment></Employee>';
        }

        $xml .= '</FullPaymentSubmission></IRenvelope></Body></GovTalkMessage>';

        return $xml;
    }

    private function generateEpsXml(array $summaryData, string $taxYear): string
    {
        $officeNo = $this->employerOfficeNumber();
        $payeRef = $this->employerPayeReference();
        $relatedTaxYear = $this->formatRelatedTaxYear($taxYear);
        $epsNs = $this->getRtiNamespace('EPS', $relatedTaxYear);
        $periodEnd = Carbon::parse((string) ($summaryData['period_end'] ?? now()->format('Y-m-d')));

        $transactionId = $this->generateGovTalkId();

        $xml = '<?xml version="1.0" encoding="UTF-8"?>';
        $xml .= '<GovTalkMessage xmlns="http://www.govtalk.gov.uk/CM/envelope">';
        $xml .= '<EnvelopeVersion>2.0</EnvelopeVersion>';
        $xml .= '<Header><MessageDetails><Class>HMRC-PAYE-RTI-EPS</Class><Qualifier>request</Qualifier><Function>submit</Function>';
        $xml .= '<TransactionID>' . $transactionId . '</TransactionID>';
        $xml .= '<Transformation>XML</Transformation><GatewayTest>' . $this->gatewayTest . '</GatewayTest></MessageDetails>';
        $xml .= '<SenderDetails><IDAuthentication><SenderID>' . htmlspecialchars($this->senderId, ENT_XML1) . '</SenderID>';
        $xml .= '<Authentication><Method>clear</Method><Value>' . htmlspecialchars($this->senderPassword, ENT_XML1) . '</Value></Authentication>';
        $xml .= '</IDAuthentication></SenderDetails></Header>';
        $xml .= $this->buildGovTalkDetails($officeNo, $payeRef) . '<Body>';

        $xml .= '<IRenvelope xmlns="' . htmlspecialchars($epsNs, ENT_XML1) . '">';
        $xml .= '<IRheader><Keys><Key Type="TaxOfficeNumber">' . htmlspecialchars($officeNo, ENT_XML1) . '</Key>';
        $xml .= '<Key Type="TaxOfficeReference">' . htmlspecialchars($payeRef, ENT_XML1) . '</Key></Keys>';
        $xml .= '<PeriodEnd>' . $periodEnd->format('Y-m-d') . '</PeriodEnd><Sender>Company</Sender></IRheader>';

        $xml .= '<EmployerPaymentSummary><EmpRefs><OfficeNo>' . htmlspecialchars($officeNo, ENT_XML1) . '</OfficeNo>';
        $xml .= '<PayeRef>' . htmlspecialchars($payeRef, ENT_XML1) . '</PayeRef><AORef>' . htmlspecialchars($this->accountsOfficeReference, ENT_XML1) . '</AORef></EmpRefs>';
        $xml .= '<RelatedTaxYear>' . htmlspecialchars($relatedTaxYear, ENT_XML1) . '</RelatedTaxYear>';

        if (!empty($summaryData['no_payment_for_period'])) {
            $xml .= '<NoPaymentForPeriod>Yes</NoPaymentForPeriod>';
            $xml .= '<NoPaymentDates><From>' . $periodEnd->copy()->startOfMonth()->format('Y-m-06') . '</From>';
            $xml .= '<To>' . $periodEnd->copy()->startOfMonth()->format('Y-m-05') . '</To></NoPaymentDates>';
        }

        $xml .= '</EmployerPaymentSummary></IRenvelope></Body></GovTalkMessage>';

        return $xml;
    }

    private function submitToHmrc(string $xmlDocument, string $type): array
    {
        try {
            if (!$this->isDemoMode() && $this->senderPassword === '') {
                return [
                    'success' => false,
                    'type' => $type,
                    'status' => 'failed',
                    'message' => 'HMRC_SENDER_PASSWORD is required for live/test RTI submissions',
                ];
            }

            $xmlWithIrMark = $this->addIrMark($xmlDocument);

            if ($this->isDemoMode()) {
                return $this->simulateRtiSubmission($xmlWithIrMark, $type);
            }

            $response = Http::withHeaders([
                'Content-Type' => 'application/xml; charset=UTF-8',
                'SOAPAction' => 'submit',
                'User-Agent' => 'Laravel-Payroll-RTI/1.0',
            ])->withBody($xmlWithIrMark, 'application/xml; charset=UTF-8')
                ->timeout(60)
                ->post($this->submissionUrl);

            Log::info("RTI {$type} submission", [
                'status' => $response->status(),
                'response' => $response->body(),
                'submission_url' => $this->submissionUrl,
            ]);

            if (!$response->successful()) {
                return [
                    'success' => false,
                    'type' => $type,
                    'status' => 'failed',
                    'message' => "{$type} submission failed",
                    'error' => $response->body(),
                    'status_code' => $response->status(),
                ];
            }

            $parsed = $this->parseGovTalkResponse($response->body());

            return [
                'success' => !$parsed['has_errors'],
                'type' => $type,
                'status' => $parsed['status'],
                'correlation_id' => $parsed['correlation_id'] ?? $this->extractCorrelationId($response->body()),
                'message' => $parsed['message'] ?: "{$type} submitted to HMRC",
                'response' => $response->body(),
                'poll_url' => $parsed['poll_url'] ?: $this->pollUrl,
                'govtalk_errors' => $parsed['errors'],
            ];
        } catch (\Throwable $e) {
            Log::error("RTI {$type} submission error", ['error' => $e->getMessage()]);

            return [
                'success' => false,
                'type' => $type,
                'status' => 'error',
                'message' => $e->getMessage(),
            ];
        }
    }

    private function isDemoMode(): bool
    {
        return $this->sandboxMode;
    }

    private function simulateRtiSubmission(string $xmlDocument, string $type): array
    {
        $correlationId = strtoupper($type) . '-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid('', true)), 0, 8));

        return [
            'success' => true,
            'type' => $type,
            'status' => 'submitted',
            'correlation_id' => $correlationId,
            'message' => "DEMO: {$type} submitted successfully (simulated)",
            'demo_mode' => true,
            'xml_generated' => true,
            'irmark_added' => true,
            'submission_method' => 'RTI XML Simulation',
            'response' => $this->generateDemoResponse($correlationId, $type),
        ];
    }

    private function generateDemoResponse(string $correlationId, string $type): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?>'
            . '<GovTalkMessage xmlns="http://www.govtalk.gov.uk/CM/envelope">'
            . '<EnvelopeVersion>2.0</EnvelopeVersion><Header><MessageDetails>'
            . '<Class>HMRC-PAYE-RTI-' . $type . '</Class><Qualifier>response</Qualifier><Function>submit</Function>'
            . '<CorrelationID>' . $correlationId . '</CorrelationID><ResponseEndPoint Poll="true">' . $this->pollUrl . '</ResponseEndPoint>'
            . '</MessageDetails></Header><GovTalkDetails><GovTalkErrors/></GovTalkDetails><Body>'
            . '<SuccessResponse><IRmark Type="generic">' . base64_encode(hash('sha1', $correlationId, true)) . '</IRmark>'
            . '<Message>Your ' . $type . ' submission has been received</Message></SuccessResponse></Body></GovTalkMessage>';
    }

    private function addIrMark(string $xmlDocument): string
    {
        $doc = new \DOMDocument();
        $doc->preserveWhiteSpace = true;
        $doc->loadXML($xmlDocument);

        $xpath = new \DOMXPath($doc);
        $xpath->registerNamespace('gov', 'http://www.govtalk.gov.uk/CM/envelope');

        $bodyNode = $xpath->query('//gov:Body')->item(0);
        if (!$bodyNode) {
            throw new \RuntimeException('Could not find Body element in XML');
        }

        $irMark = $this->generateIRMark($bodyNode->C14N() ?: '');

        $irHeaderNode = $xpath->query('//*[local-name()="IRheader"]')->item(0);
        if ($irHeaderNode) {
            $ns = $irHeaderNode->namespaceURI ?: '';
            $irMarkElement = $doc->createElementNS($ns, 'IRmark', $irMark);
            $irMarkElement->setAttribute('Type', 'generic');

            $senderNode = $xpath->query('./*[local-name()="Sender"]', $irHeaderNode)->item(0);
            if ($senderNode) {
                $irHeaderNode->insertBefore($irMarkElement, $senderNode);
            } else {
                $irHeaderNode->appendChild($irMarkElement);
            }
        }

        return $doc->saveXML() ?: $xmlDocument;
    }

    private function generateIRMark(string $xmlBody): string
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", $xmlBody);
        return base64_encode(sha1($normalized, true));
    }

    private function extractCorrelationId(string $responseXml): ?string
    {
        try {
            $doc = new \DOMDocument();
            $doc->loadXML($responseXml);

            $xpath = new \DOMXPath($doc);
            $xpath->registerNamespace('gov', 'http://www.govtalk.gov.uk/CM/envelope');

            $node = $xpath->query('//gov:CorrelationID')->item(0);
            return $node ? trim($node->textContent) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function parseGovTalkResponse(string $responseXml): array
    {
        $parsed = [
            'status' => 'submitted',
            'message' => null,
            'correlation_id' => null,
            'poll_url' => null,
            'errors' => [],
            'validation_errors' => [],
            'has_errors' => false,
        ];

        try {
            $doc = new \DOMDocument();
            $doc->loadXML($responseXml);

            $xpath = new \DOMXPath($doc);
            $xpath->registerNamespace('gov', 'http://www.govtalk.gov.uk/CM/envelope');

            $qualifier = trim((string) ($xpath->query('//gov:Qualifier')->item(0)?->textContent ?? ''));
            $parsed['correlation_id'] = trim((string) ($xpath->query('//gov:CorrelationID')->item(0)?->textContent ?? '')) ?: null;
            $parsed['poll_url'] = trim((string) ($xpath->query('//gov:ResponseEndPoint')->item(0)?->textContent ?? '')) ?: null;

            foreach ($xpath->query('//gov:GovTalkErrors/gov:Error') as $errorNode) {
                $parsed['errors'][] = [
                    'number' => trim((string) ($xpath->query('gov:Number', $errorNode)->item(0)?->textContent ?? '')),
                    'text' => trim((string) ($xpath->query('gov:Text', $errorNode)->item(0)?->textContent ?? 'Unknown GovTalk error')),
                ];
            }

            foreach ($xpath->query('//gov:Body//*[local-name()="Error"]') as $errorNode) {
                $number = trim((string) ($xpath->query('.//*[local-name()="Number"]', $errorNode)->item(0)?->textContent ?? ''));
                $text = trim((string) ($xpath->query('.//*[local-name()="Text"]', $errorNode)->item(0)?->textContent ?? ''));
                if ($text === '') {
                    $text = trim($errorNode->textContent);
                }

                if ($text !== '') {
                    $parsed['validation_errors'][] = [
                        'number' => $number,
                        'text' => $text,
                    ];
                }
            }

            $msgNode = $xpath->query('//gov:Body//*[local-name()="Message"]')->item(0);
            if ($msgNode) {
                $parsed['message'] = trim($msgNode->textContent);
            }

            if (!empty($parsed['errors'])) {
                $parsed['has_errors'] = true;
                $parsed['status'] = !empty($parsed['validation_errors']) ? 'rejected' : 'failed';
                $parsed['message'] = $parsed['validation_errors'][0]['text'] ?? $parsed['errors'][0]['text'];
            } elseif (!empty($parsed['validation_errors'])) {
                $parsed['has_errors'] = true;
                $parsed['status'] = 'rejected';
                $parsed['message'] = $parsed['validation_errors'][0]['text'];
            } elseif ($qualifier === 'response') {
                $parsed['status'] = 'accepted';
                $parsed['message'] = $parsed['message'] ?: 'Submission accepted by HMRC';
            } elseif ($qualifier === 'acknowledgement' || $parsed['poll_url']) {
                $parsed['status'] = 'submitted';
                $parsed['message'] = $parsed['message'] ?: 'Submission received — poll again shortly';
            } elseif ($qualifier === 'error') {
                $parsed['has_errors'] = true;
                $parsed['status'] = 'rejected';
                $parsed['message'] = $parsed['message'] ?: 'Submission rejected by HMRC';
            } else {
                $parsed['status'] = 'accepted';
            }
        } catch (\Throwable) {
            // Keep defaults when response is not parseable XML.
        }

        return $parsed;
    }

    private function buildPollMessage(string $correlationId, string $messageClass): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>';
        $xml .= '<GovTalkMessage xmlns="http://www.govtalk.gov.uk/CM/envelope">';
        $xml .= '<EnvelopeVersion>2.0</EnvelopeVersion>';
        $xml .= '<Header><MessageDetails>';
        $xml .= '<Class>' . htmlspecialchars($messageClass, ENT_XML1) . '</Class>';
        $xml .= '<Qualifier>poll</Qualifier><Function>submit</Function>';
        $xml .= '<CorrelationID>' . htmlspecialchars($correlationId, ENT_XML1) . '</CorrelationID>';
        $xml .= '<Transformation>XML</Transformation>';
        $xml .= '<GatewayTest>' . $this->gatewayTest . '</GatewayTest>';
        $xml .= '</MessageDetails></Header>';
        $xml .= '<GovTalkDetails><Keys/></GovTalkDetails>';
        $xml .= '<Body/></GovTalkMessage>';

        return $xml;
    }

    private function resolveMessageClass(?string $submissionType): string
    {
        return match (strtoupper((string) $submissionType)) {
            'EPS' => 'HMRC-PAYE-RTI-EPS',
            'FPS' => 'HMRC-PAYE-RTI-FPS',
            default => 'HMRC-PAYE-RTI-FPS',
        };
    }

    private function buildGovTalkDetails(string $officeNo, string $payeRef): string
    {
        $xml = '<GovTalkDetails><Keys><Key Type="TaxOfficeNumber">' . htmlspecialchars($officeNo, ENT_XML1) . '</Key>';
        $xml .= '<Key Type="TaxOfficeReference">' . htmlspecialchars($payeRef, ENT_XML1) . '</Key></Keys>';
        $xml .= '<TargetDetails><Organisation>IR</Organisation></TargetDetails>';
        $xml .= '<ChannelRouting><Channel>';
        $xml .= '<URI>' . htmlspecialchars($this->vendorUri(), ENT_XML1) . '</URI>';
        $xml .= '<Product>' . htmlspecialchars($this->productName, ENT_XML1) . '</Product>';
        if ($this->productVersion !== '') {
            $xml .= '<Version>' . htmlspecialchars($this->productVersion, ENT_XML1) . '</Version>';
        }
        $xml .= '</Channel></ChannelRouting></GovTalkDetails>';

        return $xml;
    }

    private function vendorUri(): string
    {
        $digits = preg_replace('/\D/', '', $this->vendorId) ?? '';

        return strlen($digits) === 4 ? $digits : $this->vendorId;
    }

    private function validateEmployeeNinos(array $employees): ?array
    {
        foreach ($employees as $employee) {
            $nino = strtoupper(str_replace(' ', '', (string) ($employee['national_insurance_number'] ?? '')));
            if ($nino === '') {
                continue;
            }

            if (!$this->isValidPayeNino($nino)) {
                $name = trim(($employee['first_name'] ?? '') . ' ' . ($employee['last_name'] ?? ''));

                return [
                    'success' => false,
                    'type' => 'FPS',
                    'status' => 'rejected',
                    'message' => "Invalid NINO for {$name}: {$nino}. Use a valid 9-character HMRC NINO (e.g. AB123456C).",
                ];
            }
        }

        return null;
    }

    private function isValidPayeNino(string $nino): bool
    {
        return preg_match(
            '/^([ACEHJLMOPRSWXY][A-CEGHJ-NPR-TW-Z]|B[A-CEHJ-NPR-TW-Z]|G[ACEGHJ-NPR-TW-Z]|[KT][A-CEGHJ-MPR-TW-Z]|N[A-CEGHJL-NPR-SW-Z]|Z[A-CEGHJ-NPR-TW-Y])[0-9]{6}[A-D]$/',
            $nino
        ) === 1;
    }

    private function employerOfficeNumber(): string
    {
        return trim(explode('/', $this->employerReference)[0] ?? '');
    }

    private function employerPayeReference(): string
    {
        return trim(explode('/', $this->employerReference)[1] ?? '');
    }

    private function formatRelatedTaxYear(string $taxYear): string
    {
        if (preg_match('/^(\d{4})-(\d{2})$/', $taxYear, $m) === 1) {
            return substr($m[1], -2) . '-' . $m[2];
        }

        return $taxYear;
    }

    private function getRtiNamespace(string $submissionType, string $relatedTaxYear): string
    {
        [$start, $end] = array_pad(explode('-', $relatedTaxYear), 2, '');
        $token = $start . '-' . $end;

        return $submissionType === 'EPS'
            ? "http://www.govtalk.gov.uk/taxation/PAYE/RTI/EmployerPaymentSummary/{$token}/1"
            : "http://www.govtalk.gov.uk/taxation/PAYE/RTI/FullPaymentSubmission/{$token}/1";
    }

    private function resolveSubmissionUrl(): string
    {
        $configured = (string) config('services.hmrc.submission_url', '');
        if ($configured !== '') {
            return $configured;
        }

        if (str_ends_with($this->baseUrl, '/submission')) {
            return $this->baseUrl;
        }

        if (str_contains($this->baseUrl, 'transaction-engine.tax.service.gov.uk')) {
            return $this->baseUrl . '/submission';
        }

        return $this->baseUrl . '/transaction-engine/submission';
    }

    private function resolvePollUrl(): string
    {
        $configured = (string) config('services.hmrc.poll_url', '');
        if ($configured !== '') {
            return $configured;
        }

        if (str_ends_with($this->baseUrl, '/poll')) {
            return $this->baseUrl;
        }

        if (str_contains($this->baseUrl, 'transaction-engine.tax.service.gov.uk')) {
            return $this->baseUrl . '/poll';
        }

        return $this->baseUrl . '/transaction-engine/poll';
    }

    private function getCurrentTaxYear(): string
    {
        $now = Carbon::now();
        $taxYearStart = Carbon::create($now->year, 4, 6);

        if ($now->lt($taxYearStart)) {
            return ($now->year - 1) . '-' . substr((string) $now->year, 2);
        }

        return $now->year . '-' . substr((string) ($now->year + 1), 2);
    }

    private function generateGovTalkId(): string
    {
        return strtoupper(bin2hex(random_bytes(16)));
    }

    private function resolvePayDateFromPeriod(?string $payPeriod): string
    {
        if (!empty($payPeriod) && preg_match('/^\d{4}-\d{2}$/', $payPeriod) === 1) {
            return $payPeriod . '-01';
        }

        return now()->format('Y-m-d');
    }

    private function maskSenderPasswordInXml(string $xml): string
    {
        try {
            $doc = new \DOMDocument();
            $doc->loadXML($xml);

            $xpath = new \DOMXPath($doc);
            $xpath->registerNamespace('gov', 'http://www.govtalk.gov.uk/CM/envelope');

            foreach ($xpath->query('//gov:SenderDetails//gov:Value') as $valueNode) {
                $valueNode->nodeValue = '********';
            }

            return $doc->saveXML() ?: $xml;
        } catch (\Throwable) {
            return $xml;
        }
    }
}
