<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$apiKey = trim("316e6073-21f5-409f-a7d3-2edb97b932ce"); 
$url = "https://api.gomotive.com/v1/vehicles";

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Authorization: ApiKey 316e6073-21f5-409f-a7d3-2edb97b932ce",
    "Content-Type: application/json"
]);

$response = curl_exec($ch);

if ($response === false) {
    die("cURL Error: " . curl_error($ch));
}

$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP Status: $httpCode<br><br>";

$data = json_decode($response, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    echo "JSON Decode Error: " . json_last_error_msg();
    echo "<br>Raw Response:<br><pre>$response</pre>";
} else {
    echo "<pre>";
    print_r($data);
    echo "</pre>";
}
