<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$service = app(App\Services\RtiSubmissionService::class);
$result = $service->submitEps([
    'period_end' => '2026-06-30',
    'no_payment_for_period' => true,
], '2026-27');

echo json_encode([
    'success' => $result['success'] ?? false,
    'status' => $result['status'] ?? null,
    'correlation_id' => $result['correlation_id'] ?? null,
    'message' => $result['message'] ?? null,
    'govtalk_errors' => $result['govtalk_errors'] ?? [],
], JSON_PRETTY_PRINT) . PHP_EOL;
