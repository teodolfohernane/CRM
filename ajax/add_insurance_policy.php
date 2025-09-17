<?php
require_once '../config/db_connect.php';

$policy_number = $_POST['policy_number'] ?? '';
$insured_party = $_POST['insurance_type'] ?? '';
$provider = $_POST['provider'] ?? '';
$start_date = $_POST['start_date'] ?? '';
$end_date = $_POST['end_date'] ?? '';
$coverage_amount = $_POST['coverage_amount'] ?? '';
$premium = $_POST['premium'] ?? '0';
$notes = $_POST['notes'] ?? '';

$stmt = $conn->prepare("INSERT INTO insurance_policies (policy_number, provider, insured_party, start_date, end_date, coverage_amount, premium, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
$result = $stmt->execute([$policy_number, $provider, $insured_party, $start_date, $end_date, $coverage_amount, $premium, $notes]);

if ($result) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Database insert failed']);
}
