<?php
$token = 'itr3_5d04bd3e-dbe0-4ca2-89cb-6558d4585872';
$baseUrl = 'https://mock-simulation.omts.in';
$senderId = 'ig_ca5546b379'; // A known contact

function callApi($url, $method = 'GET', $body = null) {
    global $token;
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'X-Api-Key: ' . $token,
        'Content-Type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }
    $resp = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['status' => $status, 'body' => json_decode($resp, true), 'raw' => $resp];
}

echo "Step 1: Sending reply to $senderId...\n";
$sendResp = callApi("$baseUrl/send", 'POST', ['sender_id' => $senderId, 'message' => 'Are you there? ' . time()]);
echo "Send Status: {$sendResp['status']} - " . json_encode($sendResp['body']) . "\n";

echo "Step 2: Polling for auto-reply (30 seconds)...\n";
$found = false;
for ($i = 0; $i < 30; $i++) {
    $pending = callApi("$baseUrl/messages/pending");
    $messages = $pending['body']['messages'] ?? [];
    echo "Poll $i: Found " . count($messages) . " pending messages.\n";
    
    foreach ($messages as $msg) {
        // Look for our senderId anywhere in the message
        $raw = json_encode($msg);
        if (strpos($raw, $senderId) !== false) {
            echo "Bingo! Found message involving $senderId:\n";
            echo $raw . "\n";
            $found = true;
        }
    }
    
    if ($found) break;
    sleep(1);
}

if (!$found) {
    echo "No auto-reply found for $senderId in 30 seconds.\n";
}
