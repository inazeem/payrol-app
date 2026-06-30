<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$service = app(App\Services\RtiSubmissionService::class);

$employees = [[
    'first_name' => 'John',
    'last_name' => 'Doe',
    'national_insurance_number' => 'AB123456C',
    'employee_number' => 'EMP001',
    'tax_code' => '1257L',
    'gross_pay' => 3000.00,
    'tax_deducted' => 400.00,
    'date_of_birth' => '1990-01-15',
    'gender' => 'M',
]];

echo "Submitting FPS...\n";
$submit = $service->submitFps($employees, now()->format('Y-m-d'), '2026-27');
echo json_encode($submit, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n\n";

if (empty($submit['correlation_id'])) {
    exit(1);
}

echo "Waiting 12s before poll...\n";
sleep(12);

echo "Polling {$submit['correlation_id']}...\n";
$poll = $service->pollSubmissionStatus($submit['correlation_id'], 'FPS');
echo json_encode($poll, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";

if (!empty($poll['response'])) {
    file_put_contents(__DIR__ . '/../storage/logs/last-poll-response.xml', $poll['response']);
    echo "\nFull poll XML saved to storage/logs/last-poll-response.xml\n";
}
