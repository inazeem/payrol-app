<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class HmrcModeCommand extends Command
{
    protected $signature = 'hmrc:mode {mode : The HMRC mode (sandbox|test|production)}';
    protected $description = 'Switch between HMRC API modes';

    public function handle()
    {
        $mode = $this->argument('mode');
        $envPath = base_path('.env');

        if (!File::exists($envPath)) {
            $this->error('.env file not found!');
            return 1;
        }

        $envContent = File::get($envPath);

        switch ($mode) {
            case 'sandbox':
                $this->info('🧪 Switching to Sandbox Mode (Local Simulation)');
                $envContent = $this->updateEnvValue($envContent, 'HMRC_SANDBOX_MODE', 'true');
                $this->line('   • Local simulation enabled');
                $this->line('   • No real API calls to HMRC');
                $this->line('   • Perfect for development and testing');
                break;

            case 'test':
                $this->info('🔧 Switching to Test Mode (Real HMRC Test API)');
                $envContent = $this->updateEnvValue($envContent, 'HMRC_SANDBOX_MODE', 'false');
                $envContent = $this->updateEnvValue($envContent, 'HMRC_BASE_URL', 'https://test-api.service.hmrc.gov.uk');
                $this->line('   • Real HMRC test API enabled');
                $this->line('   • OAuth authorization required');
                $this->line('   • Test data submissions to HMRC');
                $this->warn('   ⚠️  Make sure you have valid HMRC test credentials!');
                break;

            case 'production':
                $this->info('🚀 Switching to Production Mode (Live HMRC API)');
                $envContent = $this->updateEnvValue($envContent, 'HMRC_SANDBOX_MODE', 'false');
                $envContent = $this->updateEnvValue($envContent, 'HMRC_BASE_URL', 'https://api.service.hmrc.gov.uk');
                $this->line('   • Live HMRC API enabled');
                $this->line('   • Production OAuth authorization required');
                $this->line('   • Real submissions to HMRC');
                $this->error('   🚨 CAUTION: This will make real submissions to HMRC!');
                break;

            default:
                $this->error("Invalid mode: {$mode}");
                $this->line('Available modes: sandbox, test, production');
                return 1;
        }

        File::put($envPath, $envContent);

        $this->newLine();
        $this->info('✅ Environment updated successfully!');
        $this->line('🔄 Please restart your application to apply changes.');

        if ($mode !== 'sandbox') {
            $this->newLine();
            $this->warn('📋 Required Environment Variables:');
            $this->line('   • HMRC_CLIENT_ID=your-client-id');
            $this->line('   • HMRC_CLIENT_SECRET=your-client-secret');
            $this->line('   • HMRC_REDIRECT_URI=your-callback-url');
            $this->line('   • HMRC_EMPLOYER_REFERENCE=your-paye-reference');
            $this->line('   • HMRC_ACCOUNTS_OFFICE_REFERENCE=your-ao-reference');
            $this->newLine();
            $this->line('📖 See HMRC_LIVE_SETUP.md for detailed setup instructions.');
        }

        return 0;
    }

    private function updateEnvValue($envContent, $key, $value)
    {
        $pattern = "/^{$key}=.*$/m";
        $replacement = "{$key}={$value}";

        if (preg_match($pattern, $envContent)) {
            return preg_replace($pattern, $replacement, $envContent);
        } else {
            return $envContent . "\n{$replacement}";
        }
    }
} 