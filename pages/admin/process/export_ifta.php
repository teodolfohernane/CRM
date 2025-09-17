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

$start_date = $_GET['start'] ?? date('Y-m-01');
$end_date = $_GET['end'] ?? date('Y-m-t');

// Get fuel logs data
$stmt = $conn->prepare("
    SELECT 
        f.fuel_date,
        f.truck_id,
        f.gallons,
        f.cost_per_gallon,
        f.odometer,
        'Unknown' as jurisdiction
    FROM tblfuel_logs f
    WHERE f.fuel_date BETWEEN ? AND ?
    ORDER BY f.fuel_date, f.truck_id
");
$stmt->execute([$start_date, $end_date]);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Set headers for CSV download
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="ifta_fuel_data_' . $start_date . '_to_' . $end_date . '.csv"');

// Output CSV
$output = fopen('php://output', 'w');
fputcsv($output, ['Date', 'Truck ID', 'Jurisdiction', 'Gallons', 'Cost per Gallon', 'Total Cost', 'Odometer']);

foreach ($data as $row) {
    $total_cost = $row['gallons'] * $row['cost_per_gallon'];
    fputcsv($output, [
        $row['fuel_date'],
        $row['truck_id'],
        $row['jurisdiction'],
        $row['gallons'],
        '$' . number_format($row['cost_per_gallon'], 3),
        '$' . number_format($total_cost, 2),
        $row['odometer']
    ]);
}

fclose($output);
exit();
?>