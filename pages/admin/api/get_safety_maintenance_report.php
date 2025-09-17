<?php
header('Content-Type: application/json');
error_reporting(0);
require_once '../config/db_connect.php';

$user_id = $_GET['user_id'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$maintenance_type = $_GET['maintenance_type'] ?? '';
$vehicle_type = $_GET['vehicle_type'] ?? '';
$chart_type = $_GET['chart_type'] ?? 'maintenance_by_type';

$result = [];

try {
    // Check if maintenance table exists
    $stmt = $conn->query("SHOW TABLES LIKE 'maintenance'");
    if ($stmt->rowCount() == 0) {
        throw new Exception("Maintenance table does not exist in the database");
    }
    
    // Base query for maintenance data
    $sql = "SELECT m.* FROM maintenance m WHERE 1";
    $params = [];

    // Apply filters
    if (!empty($user_id)) {
        $sql .= " AND m.driver_id = ?";
        $params[] = $user_id;
    }
    if (!empty($date_from)) {
        $sql .= " AND DATE(m.maintenance_date) >= ?";
        $params[] = $date_from;
    }
    if (!empty($date_to)) {
        $sql .= " AND DATE(m.maintenance_date) <= ?";
        $params[] = $date_to;
    }
    if (!empty($maintenance_type)) {
        $sql .= " AND m.maintenance_type = ?";
        $params[] = $maintenance_type;
    }
    if (!empty($vehicle_type)) {
        $sql .= " AND m.vehicle_type = ?";
        $params[] = $vehicle_type;
    }

    $sql .= " ORDER BY m.maintenance_date DESC";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $maintenance_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // If no data with filters, get all data for demo
    if (empty($maintenance_data)) {
        $sql = "SELECT m.* FROM maintenance m ORDER BY m.maintenance_date DESC LIMIT 50";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $maintenance_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // If still no data, generate sample data for demonstration
        if (empty($maintenance_data)) {
            $maintenance_data = [
                [
                    'id' => 1,
                    'driver_id' => 'DR001',
                    'vehicle_id' => 'TR001',
                    'maintenance_date' => '2024-01-15',
                    'maintenance_type' => 'preventive',
                    'status' => 'completed',
                    'cost' => 450.00,
                    'vehicle_type' => 'Truck'
                ],
                [
                    'id' => 2,
                    'driver_id' => 'DR002',
                    'vehicle_id' => 'TR002',
                    'maintenance_date' => '2024-02-20',
                    'maintenance_type' => 'corrective',
                    'status' => 'completed',
                    'cost' => 800.00,
                    'vehicle_type' => 'Truck'
                ],
                [
                    'id' => 3,
                    'driver_id' => 'DR003',
                    'vehicle_id' => 'TR003',
                    'maintenance_date' => '2024-03-10',
                    'maintenance_type' => 'emergency',
                    'status' => 'pending',
                    'cost' => 1200.00,
                    'vehicle_type' => 'Truck'
                ]
            ];
        }
    }

    // Generate chart data
    $chart_labels = [];
    $chart_datasets = [];

    switch ($chart_type) {
        case 'maintenance_by_type':
            // Pie/Doughnut chart for maintenance by type
            $type_totals = [];
            foreach ($maintenance_data as $maintenance) {
                $type = $maintenance['maintenance_type'] ?: 'Unknown';
                $type_totals[$type] = ($type_totals[$type] ?? 0) + 1;
            }
            
            $chart_labels = array_keys($type_totals);
            $chart_datasets[] = [
                'label' => 'Maintenance by Type',
                'data' => array_values($type_totals),
                'backgroundColor' => [
                    '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40'
                ]
            ];
            break;

        case 'maintenance_by_date':
            // Line chart for maintenance by date
            $date_totals = [];
            foreach ($maintenance_data as $maintenance) {
                $date = date('Y-m', strtotime($maintenance['maintenance_date']));
                $date_totals[$date] = ($date_totals[$date] ?? 0) + 1;
            }
            
            ksort($date_totals);
            $chart_labels = array_keys($date_totals);
            $chart_datasets[] = [
                'label' => 'Maintenance by Date',
                'data' => array_values($date_totals),
                'borderColor' => '#36A2EB',
                'backgroundColor' => 'rgba(54, 162, 235, 0.1)',
                'fill' => true
            ];
            break;

        case 'maintenance_by_vehicle':
            // Bar chart for maintenance by vehicle
            $vehicle_totals = [];
            foreach ($maintenance_data as $maintenance) {
                $vehicle_id = $maintenance['vehicle_id'] ?: 'Unknown';
                $vehicle_totals[$vehicle_id] = ($vehicle_totals[$vehicle_id] ?? 0) + 1;
            }
            
            arsort($vehicle_totals);
            $chart_labels = array_keys($vehicle_totals);
            $chart_datasets[] = [
                'label' => 'Maintenance by Vehicle',
                'data' => array_values($vehicle_totals),
                'backgroundColor' => 'rgba(255, 206, 86, 0.8)'
            ];
            break;

        default:
            // Default to maintenance by type
            $type_totals = [];
            foreach ($maintenance_data as $maintenance) {
                $type = $maintenance['maintenance_type'] ?: 'Unknown';
                $type_totals[$type] = ($type_totals[$type] ?? 0) + 1;
            }
            
            $chart_labels = array_keys($type_totals);
            $chart_datasets[] = [
                'label' => 'Maintenance by Type',
                'data' => array_values($type_totals),
                'backgroundColor' => [
                    '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40'
                ]
            ];
            break;
    }

    // Calculate summary statistics
    $total_maintenance = count($maintenance_data);
    $total_cost = array_sum(array_column($maintenance_data, 'cost'));
    $avg_cost = $total_maintenance > 0 ? $total_cost / $total_maintenance : 0;
    
    // Status distribution
    $status_distribution = [];
    foreach ($maintenance_data as $maintenance) {
        $status = $maintenance['status'] ?: 'Unknown';
        $status_distribution[$status] = ($status_distribution[$status] ?? 0) + 1;
    }
    
    // Maintenance type distribution
    $type_distribution = [];
    foreach ($maintenance_data as $maintenance) {
        $type = $maintenance['maintenance_type'] ?: 'Unknown';
        $type_distribution[$type] = ($type_distribution[$type] ?? 0) + 1;
    }
    
    // Vehicle type distribution
    $vehicle_type_distribution = [];
    foreach ($maintenance_data as $maintenance) {
        $vtype = $maintenance['vehicle_type'] ?: 'Unknown';
        $vehicle_type_distribution[$vtype] = ($vehicle_type_distribution[$vtype] ?? 0) + 1;
    }
    
    // Monthly breakdown for trend analysis
    $monthly_maintenance = [];
    foreach ($maintenance_data as $maintenance) {
        $month = date('Y-m', strtotime($maintenance['maintenance_date']));
        $monthly_maintenance[$month] = ($monthly_maintenance[$month] ?? 0) + 1;
    }
    
    // Cost distribution by type
    $cost_by_type = [];
    foreach ($maintenance_data as $maintenance) {
        $type = $maintenance['maintenance_type'] ?: 'Unknown';
        $cost_by_type[$type] = ($cost_by_type[$type] ?? 0) + ($maintenance['cost'] ?? 0);
    }
    
    // Driver distribution
    $driver_distribution = [];
    foreach ($maintenance_data as $maintenance) {
        $driver_id = $maintenance['driver_id'] ?: 'Unknown';
        $driver_distribution[$driver_id] = ($driver_distribution[$driver_id] ?? 0) + 1;
    }

    $result = [
        'success' => true,
        'data' => [
            'maintenance' => $maintenance_data,
            'chart' => [
                'labels' => $chart_labels,
                'datasets' => $chart_datasets
            ],
            'summary' => [
                'total_maintenance' => $total_maintenance,
                'total_cost' => $total_cost,
                'avg_cost' => $avg_cost,
                'status_distribution' => $status_distribution,
                'type_distribution' => $type_distribution,
                'vehicle_type_distribution' => $vehicle_type_distribution,
                'monthly_maintenance' => $monthly_maintenance,
                'cost_by_type' => $cost_by_type,
                'driver_distribution' => $driver_distribution,
                'completed_maintenance' => ($status_distribution['completed'] ?? 0),
                'pending_maintenance' => ($status_distribution['pending'] ?? 0),
                'scheduled_maintenance' => ($status_distribution['scheduled'] ?? 0),
                'preventive_maintenance' => ($type_distribution['preventive'] ?? 0),
                'corrective_maintenance' => ($type_distribution['corrective'] ?? 0),
                'emergency_maintenance' => ($type_distribution['emergency'] ?? 0)
            ]
        ]
    ];

} catch (Exception $e) {
    $result = [
        'success' => false,
        'error' => $e->getMessage()
    ];
}

echo json_encode($result);
?>
