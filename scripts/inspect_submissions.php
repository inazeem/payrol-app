<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$submissions = App\Models\HmrcSubmission::orderByDesc('id')->limit(8)->get();

foreach ($submissions as $s) {
    echo "ID {$s->id} {$s->submission_type} status={$s->status} correlation={$s->correlation_id}\n";
    if ($s->error_code) {
        echo "  error {$s->error_code}: {$s->error_message}\n";
    }
}

$latest = App\Models\HmrcSubmission::where('status', 'submitted')->whereNotNull('correlation_id')->orderByDesc('id')->first();

if (!$latest) {
    echo "\nNo submitted record to poll.\n";
    exit(0);
}

echo "\nPolling submission #{$latest->id} ({$latest->submission_type}) correlation {$latest->correlation_id}...\n";

$result = app(App\Services\RtiSubmissionService::class)->pollSubmissionStatus($latest->correlation_id);

echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
