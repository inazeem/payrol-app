<?php

namespace App\Console\Commands;

use App\Services\RtiSubmissionService;
use Illuminate\Console\Command;

class HmrcDiagnoseCommand extends Command
{
    protected $signature = 'hmrc:diagnose';

    protected $description = 'Check RTI config against HMRC 1046 authentication checklist';

    public function handle(): int
    {
        $senderId = (string) config('services.hmrc.sender_id', '');
        $password = (string) config('services.hmrc.sender_password', '');
        $vendorId = trim((string) config('services.hmrc.vendor_id', ''));
        $productName = trim((string) config('services.hmrc.product_name', ''));
        $employerRef = (string) config('services.hmrc.employer_reference', '');
        $aoRef = (string) config('services.hmrc.accounts_office_reference', '');
        $gatewayTest = (int) config('services.hmrc.gateway_test', 1);
        $sandboxMode = (bool) config('services.hmrc.sandbox_mode', true);
        $submissionUrl = (string) config('services.hmrc.submission_url', '');
        $pollUrl = (string) config('services.hmrc.poll_url', '');

        $officeNo = trim(explode('/', $employerRef)[0] ?? '');
        $payeRef = trim(explode('/', $employerRef)[1] ?? '');

        $this->info('HMRC RTI diagnostic (error 1046 checklist)');
        $this->newLine();

        $this->check('SenderID configured', $senderId !== '', $senderId ?: '(empty)');
        $this->check('Sender password configured', $password !== '', $password === '' ? '(empty)' : 'length ' . strlen($password));

        $vendorDigits = preg_replace('/\D/', '', $vendorId) ?? '';
        $this->check('Vendor ID (4 digits for URI)', strlen($vendorDigits) === 4, $vendorId ?: '(empty)');
        $this->check('Product name configured (ChannelRouting)', $productName !== '', $productName ?: '(empty)');

        if ($password !== '' && preg_match('/[^\x20-\x7E]/', $password) === 1) {
            $this->warn('  Password contains non-ASCII characters — UTF-8 is allowed by HMRC, but this often means copy/paste corruption from email');
            $this->line('  Hex: ' . bin2hex($password));
        } else {
            $this->info('  Password uses ASCII only');
        }

        $this->check('Employer reference format (###/REF)', $officeNo !== '' && $payeRef !== '', $employerRef ?: '(empty)');
        $aoPrefixOk = $aoRef === '' || str_starts_with($aoRef, $officeNo);
        $this->check('AO ref office prefix matches PAYE (FPS/EPS body only)', $aoPrefixOk, "AO ref {$aoRef} vs office {$officeNo}");
        if (!$aoPrefixOk) {
            $this->line('  AO ref is not in the password document — use test employer data (e.g. 635/A635 with 635PC00000000)');
        }

        $testEndpoint = str_contains($submissionUrl, 'test-transaction-engine.tax.service.gov.uk');
        $liveEndpoint = str_contains($submissionUrl, 'transaction-engine.tax.service.gov.uk') && !$testEndpoint;

        if ($gatewayTest === 1) {
            $this->check('GatewayTest=1 with test endpoint', $testEndpoint, $submissionUrl);
        } else {
            $this->check('GatewayTest=0 with live endpoint', $liveEndpoint, $submissionUrl);
        }

        $this->check('Poll URL host matches submission URL', parse_url($submissionUrl, PHP_URL_HOST) === parse_url($pollUrl, PHP_URL_HOST), $pollUrl);
        $this->check('Not in local demo mode', !$sandboxMode, $sandboxMode ? 'HMRC_SANDBOX_MODE=true (no real HMRC call)' : 'HMRC_SANDBOX_MODE=false');

        $this->newLine();
        $this->line('Message class for FPS: HMRC-PAYE-RTI-FPS');
        $this->line('Message class for EPS: HMRC-PAYE-RTI-EPS');
        $this->line('GovTalk Keys: TaxOfficeNumber=' . $officeNo . ', TaxOfficeReference=' . $payeRef);
        $this->line('ChannelRouting URI (Vendor ID): ' . ($vendorDigits ?: $vendorId));
        $this->line('ChannelRouting Product: ' . $productName);

        $this->newLine();
        $this->line('Specs: https://www.gov.uk/government/publications/real-time-information-internet-submissions-2026-to-2027-technical-specifications');
        $this->line('       https://www.gov.uk/government/publications/real-time-information-internet-submissions-generic-technical-specifications');

        if ($senderId !== '' && $password !== '' && !$sandboxMode) {
            $this->newLine();
            $this->comment('Sample XML header (password masked):');
            $service = app(RtiSubmissionService::class);
            $xml = $service->generateFinalSubmissionXml('FPS', [
                'employees' => [[
                    'first_name' => 'Test',
                    'last_name' => 'Employee',
                    'national_insurance_number' => 'AB123456C',
                    'employee_number' => 'EMP001',
                    'tax_code' => '1257L',
                    'gross_pay' => 1000,
                    'tax_deducted' => 100,
                ]],
            ], now()->format('Y-m'));
            $headerEnd = (int) strpos($xml, '</GovTalkDetails>');
            $header = $headerEnd > 0
                ? substr($xml, 0, $headerEnd + 17)
                : substr($xml, 0, (int) strpos($xml, '</Header>') + 9);
            $this->line($header);
        }

        return self::SUCCESS;
    }

    private function check(string $label, bool $ok, string $detail = ''): void
    {
        $line = ($ok ? '  [OK] ' : '  [!!] ') . $label;
        if ($detail !== '') {
            $line .= ' — ' . $detail;
        }

        $ok ? $this->info($line) : $this->error($line);
    }
}
