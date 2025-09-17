<?php
header('Content-Type: application/json');
error_reporting(0);
require_once '../config/db_connect.php';

$user_id = $_GET['user_id'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$driver_id = $_GET['driver_id'] ?? '';
$chart_type = $_GET['chart_type'] ?? 'fuel_by_driver';

$result = [];

try {
    // Base query for fuel logs data
    $sql = "SELECT * FROM tblfuel_logs WHERE 1";
    $params = [];

    // Apply filters
    if (!empty($user_id)) {
        $sql .= " AND created_by = ?";
        $params[] = $user_id;
    }
    if (!empty($date_from)) {
        $sql .= " AND DATE(fuel_date) >= ?";
        $params[] = $date_from;
    }
    if (!empty($date_to)) {
        $sql .= " AND DATE(fuel_date) <= ?";
        $params[] = $date_to;
    }
    if (!empty($driver_id)) {
        $sql .= " AND driver_id = ?";
        $params[] = $driver_id;
    }

    $sql .= " ORDER BY fuel_date DESC";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $fuel_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // If no data with filters, get all data for demo
    if (empty($fuel_data)) {
        $sql = "SELECT * FROM tblfuel_logs ORDER BY fuel_date DESC LIMIT 50";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $fuel_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Generate chart data
    $chart_labels = [];
    $chart_datasets = [];

    switch ($chart_type) {
        case 'fuel_by_driver':
            // Bar chart for fuel consumption by driver
            $driver_totals = [];
            foreach ($fuel_data as $fuel) {
                $driver = $fuel['driver_id'] ?: 'Unknown Driver';
                $driver_totals[$driver] = ($driver_totals[$driver] ?? 0) + $fuel['gallons'];
            }
            
            arsort($driver_totals);
            $chart_labels = array_keys($driver_totals);
            $chart_datasets[] = [
                'label' => 'Fuel Consumption by Driver',
                'data' => array_values($driver_totals),
                'backgroundColor' => 'rgba(54, 162, 235, 0.8)'
            ];
            break;

        case 'fuel_trend':
            // Line chart for fuel consumption trend
            $daily_totals = [];
            foreach ($fuel_data as $fuel) {
                $date = date('Y-m-d', strtotime($fuel['fuel_date']));
                $daily_totals[$date] = ($daily_totals[$date] ?? 0) + $fuel['gallons'];
            }
            
            ksort($daily_totals);
            $chart_labels = array_keys($daily_totals);
            $chart_datasets[] = [
                'label' => 'Daily Fuel Consumption',
                'data' => array_values($daily_totals),
                'borderColor' => '#FF6384',
                'backgroundColor' => 'rgba(255, 99, 132, 0.1)',
                'fill' => true
            ];
            break;

        case 'fuel_cost_trend':
            // Line chart for fuel cost trend
            $cost_totals = [];
            foreach ($fuel_data as $fuel) {
                $month = date('Y-m', strtotime($fuel['fuel_date']));
                $total_cost = $fuel['gallons'] * $fuel['cost_per_gallon'];
                $cost_totals[$month] = ($cost_totals[$month] ?? 0) + $total_cost;
            }
            
            ksort($cost_totals);
            $chart_labels = array_keys($cost_totals);
            $chart_datasets[] = [
                'label' => 'Monthly Fuel Costs',
                'data' => array_values($cost_totals),
                'borderColor' => '#36A2EB',
                'backgroundColor' => 'rgba(54, 162, 235, 0.1)',
                'fill' => true
            ];
            break;

        case 'gallons_vs_cost':
            // Bar chart comparing gallons vs cost
            $comparison_data = [];
            foreach ($fuel_data as $fuel) {
                $month = date('Y-m', strtotime($fuel['fuel_date']));
                if (!isset($comparison_data[$month])) {
                    $comparison_data[$month] = ['gallons' => 0, 'cost' => 0];
                }
                $comparison_data[$month]['gallons'] += $fuel['gallons'];
                $comparison_data[$month]['cost'] += ($fuel['gallons'] * $fuel['cost_per_gallon']);
            }
            
            ksort($comparison_data);
            $chart_labels = array_keys($comparison_data);
            $chart_datasets[] = [
                'label' => 'Gallons',
                'data' => array_column($comparison_data, 'gallons'),
                'backgroundColor' => 'rgba(255, 99, 132, 0.8)'
            ];
            $chart_datasets[] = [
                'label' => 'Total Cost',
                'data' => array_column($comparison_data, 'cost'),
                'backgroundColor' => 'rgba(54, 162, 235, 0.8)'
            ];
            break;

        case 'cost_per_gallon_trend':
            // Line chart for cost per gallon trend
            $price_totals = [];
            foreach ($fuel_data as $fuel) {
                $month = date('Y-m', strtotime($fuel['fuel_date']));
                if (!isset($price_totals[$month])) {
                    $price_totals[$month] = ['total_cost' => 0, 'total_gallons' => 0];
                }
                $price_totals[$month]['total_cost'] += ($fuel['gallons'] * $fuel['cost_per_gallon']);
                $price_totals[$month]['total_gallons'] += $fuel['gallons'];
            }
            
            ksort($price_totals);
            $chart_labels = array_keys($price_totals);
            $avg_prices = [];
            foreach ($price_totals as $month => $data) {
                $avg_prices[] = $data['total_gallons'] > 0 ? round($data['total_cost'] / $data['total_gallons'], 2) : 0;
            }
            
            $chart_datasets[] = [
                'label' => 'Average Cost per Gallon',
                'data' => $avg_prices,
                'borderColor' => '#FFCE56',
                'backgroundColor' => 'rgba(255, 206, 86, 0.1)',
                'fill' => true
            ];
            break;

        default:
            // Default: fuel by driver
            $driver_totals = [];
            foreach ($fuel_data as $fuel) {
                $driver = $fuel['driver_id'] ?: 'Unknown Driver';
                $driver_totals[$driver] = ($driver_totals[$driver] ?? 0) + $fuel['gallons'];
            }
            
            arsort($driver_totals);
            $chart_labels = array_keys($driver_totals);
            $chart_datasets[] = [
                'label' => 'Fuel Consumption by Driver',
                'data' => array_values($driver_totals),
                'backgroundColor' => 'rgba(54, 162, 235, 0.8)'
            ];
    }

    // Calculate summary statistics
    $total_logs = count($fuel_data);
    $total_gallons = array_sum(array_column($fuel_data, 'gallons'));
    $total_cost = 0;
    foreach ($fuel_data as $fuel) {
        $total_cost += $fuel['gallons'] * $fuel['cost_per_gallon'];
    }
    $avg_cost_per_gallon = $total_gallons > 0 ? round($total_cost / $total_gallons, 2) : 0;
    $avg_gallons_per_log = $total_logs > 0 ? round($total_gallons / $total_logs, 2) : 0;
    
    // Get unique drivers
    $unique_drivers = count(array_unique(array_column($fuel_data, 'driver_id')));
    
    // Get unique trucks
    $unique_trucks = count(array_unique(array_column($fuel_data, 'truck_id')));
    
    // Get driver distribution
    $driver_distribution = [];
    foreach ($fuel_data as $fuel) {
        $driver = $fuel['driver_id'] ?: 'Unknown';
        $driver_distribution[$driver] = ($driver_distribution[$driver] ?? 0) + 1;
    }
    
    // Get truck distribution
    $truck_distribution = [];
    foreach ($fuel_data as $fuel) {
        $truck = $fuel['truck_id'] ?: 'Unknown';
        $truck_distribution[$truck] = ($truck_distribution[$truck] ?? 0) + 1;
    }

    $result = [
        'success' => true,
        'data' => [
            'fuel_logs' => $fuel_data,
            'chart' => [
                'labels' => $chart_labels,
                'datasets' => $chart_datasets
            ],
            'summary' => [
                'total_logs' => $total_logs,
                'total_gallons' => $total_gallons,
                'total_cost' => $total_cost,
                'avg_cost_per_gallon' => $avg_cost_per_gallon,
                'avg_gallons_per_log' => $avg_gallons_per_log,
                'unique_drivers' => $unique_drivers,
                'unique_trucks' => $unique_trucks,
                'driver_distribution' => $driver_distribution,
                'truck_distribution' => $truck_distribution
            ]
        ]
    ];

    echo json_encode($result);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
