<?php

session_start();
require_once '../config/db_connect.php';
require_once '../helper/user_module_access.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../sign-in.php");
    exit();
}

if (!has_access('accounting-admin')) {
    header("Location: ../forbidden.view.php");
    exit();
}

// Get the report data from POST
$report_data = json_decode($_POST['report_data'] ?? '{}', true);

if (empty($report_data)) {
    die('No report data provided');
}

// Set headers for CSV download
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="ifta_report_' . date('Y-m-d') . '.csv"');

// Output CSV
$output = fopen('php://output', 'w');

// Add report info
fputcsv($output, ['IFTA Report - Generated on ' . date('F j, Y')]);
fputcsv($output, []); // Empty row

// Add filters if available
if (isset($report_data['filters'])) {
    $filters = [];
    if ($report_data['filters']['truck'] !== 'all') {
        $filters[] = 'Truck: ' . $report_data['filters']['truck'];
    }
    if ($report_data['filters']['start_date']) {
        $filters[] = 'From: ' . $report_data['filters']['start_date'];
    }
    if ($report_data['filters']['end_date']) {
        $filters[] = 'To: ' . $report_data['filters']['end_date'];
    }
    if ($report_data['filters']['quarter']) {
        $filters[] = 'Quarter: ' . $report_data['filters']['quarter'];
    }
    
    if (!empty($filters)) {
        fputcsv($output, ['Filters: ' . implode(' | ', $filters)]);
        fputcsv($output, []); // Empty row
    }
}

// CSV header
fputcsv($output, ['Jurisdiction', 'Miles', 'Gallons', 'MPG', 'Tax Rate', 'Tax Due']);

// CSV data
if (!empty($report_data['summary'])) {
    foreach ($report_data['summary'] as $row) {
        fputcsv($output, [
            $row['jurisdiction'],
            $row['miles'],
            $row['gallons'],
            $row['mpg'],
            is_numeric($row['tax_rate']) ? number_format($row['tax_rate'], 4) : $row['tax_rate'],
            $row['tax_due']
        ]);
    }
}

fclose($output);
exit();
?>