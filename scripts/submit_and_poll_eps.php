<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$service = app(App\Services\RtiSubmissionService::class);

echo "Submitting EPS...\n";
$submit = $service->submitEps(['period_end' => '2026-06-30', 'no_payment_for_period' => true], '2026-27');
echo json_encode($submit, JSON_PRETTY_PRINT) . "\n\n";

if (empty($submit['correlation_id'])) {
    exit(1);
}

sleep(12);

echo "Polling EPS {$submit['correlation_id']}...\n";
$poll = $service->pollSubmissionStatus($submit['correlation_id'], 'EPS');
echo json_encode($poll, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
