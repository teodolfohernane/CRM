<?php
session_start();
require_once '../config/db_connect.php';

// Check if user is logged in and is admin
if(!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    die('Unauthorized access');
}

// Get filter parameters
$month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
$driver_id = isset($_GET['driver_id']) ? $_GET['driver_id'] : '';

// Calculate date range for the selected month
$start_date = date('Y-m-01', strtotime($month));
$end_date = date('Y-m-t', strtotime($month));

// Build query conditions
$conditions = ["da.settlement_week BETWEEN ? AND ?"];
$params = [$start_date, $end_date];

if ($driver_id) {
    $conditions[] = "da.driver_id = ?";
    $params[] = $driver_id;
}

$where_clause = "WHERE " . implode(" AND ", $conditions);

try {
    // Get dispatch and authority records
    $query = "SELECT da.*, d.name as driver_name 
              FROM tbldispatch_authority da 
              JOIN tbldrivers d ON da.driver_id = d.id 
              $where_clause 
              ORDER BY da.settlement_week DESC, d.name";
    
    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    $records = $stmt->fetchAll();
    
    // Calculate monthly totals
    $totals_query = "SELECT 
        SUM(dispatch_count) as total_dispatch,
        SUM(authority_count) as total_authority
        FROM tbldispatch_authority da 
        $where_clause";
    
    $stmt = $conn->prepare($totals_query);
    $stmt->execute($params);
    $totals = $stmt->fetch();
    
    // Set headers for CSV download
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="dispatch_authority_report_' . date('Y-m', strtotime($month)) . '.csv"');
    
    // Create CSV file
    $output = fopen('php://output', 'w');
    
    // Add UTF-8 BOM for proper Excel encoding
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Add report header
    fputcsv($output, ['Dispatch and Authority Report']);
    fputcsv($output, ['Coverage Period:', date('F d, Y', strtotime($start_date)) . ' to ' . date('F d, Y', strtotime($end_date))]);
    fputcsv($output, ['Total Dispatch:', number_format($totals['total_dispatch'])]);
    fputcsv($output, ['Total Authority:', number_format($totals['total_authority'])]);
    fputcsv($output, []); // Empty line for spacing
    
    // Add column headers
    fputcsv($output, [
        'Settlement Week',
        'Driver Name',
        'Authority Count',
        'Dispatch Count'
    ]);
    
    // Add data rows
    foreach($records as $record) {
        fputcsv($output, [
            date('M d, Y', strtotime($record['settlement_week'])),
            $record['driver_name'],
            number_format($record['authority_count']),
            number_format($record['dispatch_count'])
        ]);
    }
    
    fclose($output);
    
} catch(Exception $e) {
    die('Error: ' . $e->getMessage());
}
?> 