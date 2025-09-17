<?php
header("Content-Type: application/json");

// 🔑 Your Motive API Key (replace with your internal API key)
$MOTIVE_API_KEY = "316e6073-21f5-409f-a7d3-2edb97b932ce";

// Get endpoint from query string (?endpoint=fleet)
$endpoint = $_GET['endpoint'] ?? 'fleet';

if($endpoint === 'fleet'){
    // Fetch vehicles
    $vehicles = callMotive("https://api.gomotive.com/v1/vehicles", $MOTIVE_API_KEY);

    echo json_encode([
        "vehicles" => $vehicles['data'] ?? []
    ]);
    exit;
}

function callMotive($url, $key){
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "X-API-Key: $key",
        "Accept: application/json"
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if($httpCode !== 200){
        return ["error"=>"HTTP $httpCode", "raw"=>$response];
    }

    return json_decode($response, true);
}
?>
