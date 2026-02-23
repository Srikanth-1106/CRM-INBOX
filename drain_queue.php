<?php
/**
 * Standalone script to "drain" the mock server queue.
 * It fetches all pending messages but doesn't forward them anywhere,
 * essentially clearing the backlog.
 */

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$token = env('MOCK_API_TOKEN');
$url = env('MOCK_SERVER_URL', 'https://mock-simulation.omts.in') . '/messages/pending';

if (!$token) {
    die("Error: MOCK_API_TOKEN not found in .env\n");
}

echo "Draining mock server queue...\n";

$count = 0;
while (true) {
    $response = Illuminate\Support\Facades\Http::withHeaders(['X-Api-Key' => $token])
        ->get($url);

    if (!$response->successful()) {
        echo "Failed to fetch: " . $response->status() . "\n";
        break;
    }

    $messages = $response->json()['messages'] ?? [];
    if (empty($messages)) {
        echo "Queue is empty.\n";
        break;
    }

    $batchCount = count($messages);
    $count += $batchCount;
    echo "Discarded $batchCount messages. Total so far: $count\n";

    // Small sleep to be polite
    usleep(100000);
}

echo "Done! Discarded $count total messages.\n";
