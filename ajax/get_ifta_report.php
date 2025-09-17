<?php
require_once '../config/db_connect.php';
header('Content-Type: application/json');

$truck = $_POST['truck'] ?? 'all';
$start_date = $_POST['start_date'] ?? null;
$end_date = $_POST['end_date'] ?? null;
$quarter = $_POST['quarter'] ?? '';

try {
    // Build date conditions
    $date_conditions = [];
    $params = [];
    
    if ($quarter) {
        $current_year = date('Y');
        switch ($quarter) {
            case 'Q1':
                $start_date = $current_year . '-01-01';
                $end_date = $current_year . '-03-31';
                break;
            case 'Q2':
                $start_date = $current_year . '-04-01';
                $end_date = $current_year . '-06-30';
                break;
            case 'Q3':
                $start_date = $current_year . '-07-01';
                $end_date = $current_year . '-09-30';
                break;
            case 'Q4':
                $start_date = $current_year . '-10-01';
                $end_date = $current_year . '-12-31';
                break;
        }
    }
    if ($start_date) {
        $date_conditions[] = "fuel_date >= ?";
        $params[] = $start_date;
    }
    if ($end_date) {
        $date_conditions[] = "fuel_date <= ?";
        $params[] = $end_date;
    }
    $truck_condition = "";
    if ($truck !== 'all') {
        $truck_condition = "AND truck_id = ?";
        $params[] = $truck;
    }
    $where_clause = "WHERE jurisdiction IS NOT NULL AND jurisdiction != ''";
    if (!empty($date_conditions)) {
        $where_clause .= " AND " . implode(" AND ", $date_conditions);
    }
    if ($truck_condition) {
        $where_clause .= " " . $truck_condition;
    }
    // Group by jurisdiction, calculate miles from odometer, sum gallons
    $sql = "
        SELECT 
            jurisdiction,
            SUM(gallons) as total_gallons,
            MIN(odometer) as min_odometer,
            MAX(odometer) as max_odometer
        FROM tblfuel_logs 
        $where_clause
        GROUP BY jurisdiction
        ORDER BY jurisdiction
    ";
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $fuel_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $summary = [];
    $total_miles = 0;
    $total_gallons = 0;
    foreach ($fuel_data as $data) {
        $jurisdiction = $data['jurisdiction'];
        $gallons = floatval($data['total_gallons']);
        $min_odometer = floatval($data['min_odometer']);
        $max_odometer = floatval($data['max_odometer']);
        $miles = $max_odometer - $min_odometer;
        if ($miles <= 0 || $min_odometer == 0) {
            $avg_mpg = 6.5;
            $miles = $gallons * $avg_mpg;
        }
        $mpg = $gallons > 0 ? round($miles / $gallons, 2) : 0;
        $summary[] = [
            'jurisdiction' => $jurisdiction,
            'miles' => number_format($miles, 0),
            'gallons' => number_format($gallons, 2),
            'mpg' => $mpg
        ];
        $total_miles += $miles;
        $total_gallons += $gallons;
    }
    if (!empty($summary)) {
        $overall_mpg = $total_gallons > 0 ? round($total_miles / $total_gallons, 2) : 0;
        $summary[] = [
            'jurisdiction' => 'TOTAL',
            'miles' => number_format($total_miles, 0),
            'gallons' => number_format($total_gallons, 2),
            'mpg' => $overall_mpg,
            'is_total' => true
        ];
    }
    echo json_encode([
        'status' => 'success',
        'summary' => $summary,
        'filters' => [
            'truck' => $truck,
            'start_date' => $start_date,
            'end_date' => $end_date,
            'quarter' => $quarter
        ]
    ]);
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Database error: ' . $e->getMessage()
    ]);
} 