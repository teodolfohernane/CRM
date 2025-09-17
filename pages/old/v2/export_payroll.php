<?php
session_start();
require_once '../config/db_connect.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: sign-in.php");
    exit();
}

// Get the settlement week from URL parameter or use current week
$settlement_week = isset($_GET['week']) ? $_GET['week'] : date('Y-m-d', strtotime('next friday'));

// Get finalized payroll entries for the specified week
$stmt = $conn->prepare("
    SELECT p.*, u.name as driver_name, u.email as driver_email
    FROM tblpayroll p 
    JOIN tbluser u ON p.driver_id = u.id 
    WHERE p.settlement_week = ? 
    AND p.status = 'Finalized' 
    ORDER BY u.name
");
$stmt->execute([$settlement_week]);
$payroll_entries = $stmt->fetchAll();

// Set headers for Excel download
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="Payroll_Report_' . date('Y-m-d', strtotime($settlement_week)) . '.xls"');
header('Cache-Control: max-age=0');

// Start Excel content
echo "Payroll Report - Week Ending " . date('M d, Y', strtotime($settlement_week)) . "\n\n";

// Headers
echo "Driver Name\tEmail\tContract Gross\tTotal Additions\tTotal Deductions\tNet Pay\tFinalized Date\tNotes\n";

// Data rows
foreach ($payroll_entries as $entry) {
    // Get additions
    $additions = $conn->prepare("SELECT * FROM tblpayroll_additions WHERE payroll_id = ?");
    $additions->execute([$entry['id']]);
    $additions_list = $additions->fetchAll();

    // Get deductions
    $deductions = $conn->prepare("SELECT * FROM tblpayroll_deductions WHERE payroll_id = ?");
    $deductions->execute([$entry['id']]);
    $deductions_list = $deductions->fetchAll();

    // Format the data
    $row = array(
        $entry['driver_name'],
        $entry['driver_email'] ?? 'N/A',
        number_format($entry['contract_gross'], 2),
        number_format($entry['total_additions'], 2),
        number_format($entry['total_deductions'], 2),
        number_format($entry['net_pay'], 2),
        date('M d, Y', strtotime($entry['finalized_at'])),
        str_replace("\n", " ", $entry['description'] ?? '')
    );

    // Output the row
    echo implode("\t", $row) . "\n";

    // Add details for additions
    if (!empty($additions_list)) {
        echo "\nAdditions for " . $entry['driver_name'] . ":\n";
        echo "Description\tAmount\n";
        foreach ($additions_list as $addition) {
            echo $addition['description'] . "\t" . number_format($addition['amount'], 2) . "\n";
        }
    }

    // Add details for deductions
    if (!empty($deductions_list)) {
        echo "\nDeductions for " . $entry['driver_name'] . ":\n";
        echo "Description\tAmount\n";
        foreach ($deductions_list as $deduction) {
            echo $deduction['description'] . "\t" . number_format($deduction['amount'], 2) . "\n";
        }
    }

    echo "\n"; // Add space between entries
}

// Add summary
echo "\nSummary\n";
echo "Total Entries: " . count($payroll_entries) . "\n";
echo "Total Gross: $" . number_format(array_sum(array_column($payroll_entries, 'contract_gross')), 2) . "\n";
echo "Total Additions: $" . number_format(array_sum(array_column($payroll_entries, 'total_additions')), 2) . "\n";
echo "Total Deductions: $" . number_format(array_sum(array_column($payroll_entries, 'total_deductions')), 2) . "\n";
echo "Total Net Pay: $" . number_format(array_sum(array_column($payroll_entries, 'net_pay')), 2) . "\n";
echo "\nGenerated on: " . date('M d, Y H:i:s');
