<?php
$token = 'itr3_5d04bd3e-dbe0-4ca2-89cb-6558d4585872';
$baseUrl = 'https://mock-simulation.omts.in';

function callApi($url) {
    global $token;
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['X-Api-Key: ' . $token]);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $resp = curl_exec($ch);
    curl_close($ch);
    return $resp;
}

// 1. Send a reply to trigger auto-response
$senderId = 'ig_c1152b3789';
$ch = curl_init("$baseUrl/send");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['X-Api-Key: ' . $token, 'Content-Type: application/json']);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['sender_id' => $senderId, 'message' => 'Trigger ' . time()]));
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
$sendResp = curl_exec($ch);
curl_close($ch);
echo "Trigger response: $sendResp\n";

echo "Waiting 8s for auto-reply to queue...\n";
sleep(8);

// 2. Fetch pending and dump to file
$pending = callApi("$baseUrl/messages/pending");
file_put_contents('raw_dump.json', $pending);
echo "Dumped " . strlen($pending) . " bytes to raw_dump.json\n";
