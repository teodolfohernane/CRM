<?php
// webhook.php

// Always respond with JSON
header("Content-Type: application/json");

// Read the raw POST body
$raw = file_get_contents("php://input");

// Decode JSON payload (if valid)
$data = json_decode($raw, true);

// Create a logs directory if it doesn’t exist
$logDir = __DIR__ . "/logs";
if (!file_exists($logDir)) {
    mkdir($logDir, 0777, true);
}

// Log file path
$logFile = $logDir . "/webhook_log_" . date("Y-m-d") . ".txt";

// Append log entry
file_put_contents($logFile, date("Y-m-d H:i:s") . " - " . $raw . "\n", FILE_APPEND);

// For testing: send back what we received
echo json_encode([
    "status" => "success",
    "message" => "Webhook received",
    "data" => $data
]);
