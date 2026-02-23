<?php
$token = 'itr3_5d04bd3e-dbe0-4ca2-89cb-6558d4585872';
$baseUrl = 'https://mock-simulation.omts.in';

echo "Draining mock server queue...\n";
$total = 0;
while (true) {
    $ch = curl_init("$baseUrl/messages/pending");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['X-Api-Key: ' . $token]);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $resp = curl_exec($ch);
    $data = json_decode($resp, true);
    curl_close($ch);
    
    $msgs = $data['messages'] ?? [];
    if (empty($msgs)) break;
    
    $count = count($msgs);
    $total += $count;
    echo "Fetched and cleared $count messages. Total: $total\n";
    // The mere act of calling /messages/pending clears them from the mock server queue
}
echo "Queue drained: $total messages cleared.\n";
