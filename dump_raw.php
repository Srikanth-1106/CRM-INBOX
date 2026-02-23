<?php
$token = 'itr3_5d04bd3e-dbe0-4ca2-89cb-6558d4585872';
$baseUrl = 'https://mock-simulation.omts.in';

$ch = curl_init("$baseUrl/messages/pending");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['X-Api-Key: ' . $token]);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
$resp = curl_exec($ch);
file_put_contents('raw_dump.json', $resp);
echo "Dumped " . strlen($resp) . " bytes to raw_dump.json\n";
curl_close($ch);
