<?php
require_once '../config/db_connect.php';

$provider = $_GET['provider'] ?? '';

if (empty($provider)) {
    echo json_encode(['success' => false, 'error' => 'Provider not specified.']);
    exit;
}

// Get total coverage amount for the provider
$stmt_coverage = $conn->prepare("SELECT SUM(coverage_amount) as total_coverage FROM insurance_policies WHERE provider = ?");
$stmt_coverage->execute([$provider]);
$total_coverage = $stmt_coverage->fetchColumn();

// Get total amount already assigned to drivers for this provider
$stmt_assigned = $conn->prepare("SELECT SUM(amount) as total_assigned FROM driver_insurance WHERE provider = ?");
$stmt_assigned->execute([$provider]);
$total_assigned = $stmt_assigned->fetchColumn();

$remaining_coverage = $total_coverage - $total_assigned;

echo json_encode(['success' => true, 'remaining_coverage' => $remaining_coverage]);
