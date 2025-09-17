<?php
header('Content-Type: application/json');
error_reporting(0);
require_once '../config/db_connect.php';

$user_id = $_GET['user_id'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$status = $_GET['status'] ?? '';
$driver_id = $_GET['driver_id'] ?? '';
$chart_type = $_GET['chart_type'] ?? 'loads_by_status';

$result = [];

try {
    // Base query for loads data
    $sql = "SELECT * FROM tblloads WHERE 1";
    $params = [];

    // Apply filters
    if (!empty($user_id)) {
        $sql .= " AND created_by = ?";
        $params[] = $user_id;
    }
    if (!empty($date_from)) {
        $sql .= " AND DATE(load_date) >= ?";
        $params[] = $date_from;
    }
    if (!empty($date_to)) {
        $sql .= " AND DATE(load_date) <= ?";
        $params[] = $date_to;
    }
    if (!empty($status)) {
        $sql .= " AND status = ?";
        $params[] = $status;
    }
    if (!empty($driver_id)) {
        $sql .= " AND driver_id = ?";
        $params[] = $driver_id;
    }

    $sql .= " ORDER BY load_date DESC";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $loads_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // If no data with filters, get all data for demo
    if (empty($loads_data)) {
        $sql = "SELECT * FROM tblloads ORDER BY load_date DESC LIMIT 50";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $loads_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Generate chart data
    $chart_labels = [];
    $chart_datasets = [];

    switch ($chart_type) {
        case 'loads_by_status':
            // Pie/Doughnut chart for loads by status
            $status_totals = [];
            foreach ($loads_data as $load) {
                $status = $load['status'] ?: 'Unknown';
                $status_totals[$status] = ($status_totals[$status] ?? 0) + 1;
            }
            
            $chart_labels = array_keys($status_totals);
            $chart_datasets[] = [
                'label' => 'Loads by Status',
                'data' => array_values($status_totals),
                'backgroundColor' => [
                    '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40'
                ]
            ];
            break;

        case 'loads_by_driver':
            // Bar chart for loads by driver
            $driver_totals = [];
            foreach ($loads_data as $load) {
                $driver = $load['driver_id'] ?: 'Unknown Driver';
                $driver_totals[$driver] = ($driver_totals[$driver] ?? 0) + 1;
            }
            
            arsort($driver_totals);
            $chart_labels = array_keys($driver_totals);
            $chart_datasets[] = [
                'label' => 'Loads by Driver',
                'data' => array_values($driver_totals),
                'backgroundColor' => 'rgba(54, 162, 235, 0.8)'
            ];
            break;

        case 'monthly_loads':
            // Line chart for monthly loads
            $monthly_totals = [];
            foreach ($loads_data as $load) {
                $month = date('Y-m', strtotime($load['load_date']));
                $monthly_totals[$month] = ($monthly_totals[$month] ?? 0) + 1;
            }
            
            ksort($monthly_totals);
            $chart_labels = array_keys($monthly_totals);
            $chart_datasets[] = [
                'label' => 'Monthly Loads',
                'data' => array_values($monthly_totals),
                'borderColor' => '#FF6384',
                'backgroundColor' => 'rgba(255, 99, 132, 0.1)',
                'fill' => true
            ];
            break;

        case 'revenue_by_month':
            // Line chart for revenue by month
            $revenue_totals = [];
            foreach ($loads_data as $load) {
                $month = date('Y-m', strtotime($load['load_date']));
                $revenue = $load['rate_amount'] ?: 0;
                $revenue_totals[$month] = ($revenue_totals[$month] ?? 0) + $revenue;
            }
            
            ksort($revenue_totals);
            $chart_labels = array_keys($revenue_totals);
            $chart_datasets[] = [
                'label' => 'Monthly Revenue',
                'data' => array_values($revenue_totals),
                'borderColor' => '#36A2EB',
                'backgroundColor' => 'rgba(54, 162, 235, 0.1)',
                'fill' => true
            ];
            break;

        case 'miles_analysis':
            // Bar chart for loaded vs deadhead miles
            $miles_data = [];
            foreach ($loads_data as $load) {
                $month = date('Y-m', strtotime($load['load_date']));
                if (!isset($miles_data[$month])) {
                    $miles_data[$month] = ['loaded' => 0, 'deadhead' => 0];
                }
                $miles_data[$month]['loaded'] += $load['loaded_miles'] ?: 0;
                $miles_data[$month]['deadhead'] += $load['deadhead_miles'] ?: 0;
            }
            
            ksort($miles_data);
            $chart_labels = array_keys($miles_data);
            $chart_datasets[] = [
                'label' => 'Loaded Miles',
                'data' => array_column($miles_data, 'loaded'),
                'backgroundColor' => 'rgba(255, 99, 132, 0.8)'
            ];
            $chart_datasets[] = [
                'label' => 'Deadhead Miles',
                'data' => array_column($miles_data, 'deadhead'),
                'backgroundColor' => 'rgba(54, 162, 235, 0.8)'
            ];
            break;

        case 'rate_per_mile_trend':
            // Line chart for rate per mile trend
            $rate_totals = [];
            foreach ($loads_data as $load) {
                $month = date('Y-m', strtotime($load['load_date']));
                if (!isset($rate_totals[$month])) {
                    $rate_totals[$month] = ['total_rate' => 0, 'count' => 0];
                }
                $rate_totals[$month]['total_rate'] += $load['rate_per_mile'] ?: 0;
                $rate_totals[$month]['count'] += 1;
            }
            
            ksort($rate_totals);
            $chart_labels = array_keys($rate_totals);
            $avg_rates = [];
            foreach ($rate_totals as $month => $data) {
                $avg_rates[] = $data['count'] > 0 ? round($data['total_rate'] / $data['count'], 2) : 0;
            }
            
            $chart_datasets[] = [
                'label' => 'Average Rate per Mile',
                'data' => $avg_rates,
                'borderColor' => '#FFCE56',
                'backgroundColor' => 'rgba(255, 206, 86, 0.1)',
                'fill' => true
            ];
            break;

        default:
            // Default: loads by status
            $status_totals = [];
            foreach ($loads_data as $load) {
                $status = $load['status'] ?: 'Unknown';
                $status_totals[$status] = ($status_totals[$status] ?? 0) + 1;
            }
            
            $chart_labels = array_keys($status_totals);
            $chart_datasets[] = [
                'label' => 'Loads by Status',
                'data' => array_values($status_totals),
                'backgroundColor' => [
                    '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40'
                ]
            ];
    }

    // Calculate summary statistics
    $total_loads = count($loads_data);
    $total_revenue = array_sum(array_column($loads_data, 'rate_amount'));
    $total_loaded_miles = array_sum(array_column($loads_data, 'loaded_miles'));
    $total_deadhead_miles = array_sum(array_column($loads_data, 'deadhead_miles'));
    $total_miles = $total_loaded_miles + $total_deadhead_miles;
    $avg_rate_per_mile = $total_miles > 0 ? round($total_revenue / $total_miles, 2) : 0;
    
    // Get unique drivers
    $unique_drivers = count(array_unique(array_column($loads_data, 'driver_id')));
    
    // Get unique carriers
    $unique_carriers = count(array_unique(array_column($loads_data, 'carrier')));
    
    // Get status distribution
    $status_distribution = [];
    foreach ($loads_data as $load) {
        $status = $load['status'] ?: 'Unknown';
        $status_distribution[$status] = ($status_distribution[$status] ?? 0) + 1;
    }
    
    // Get driver distribution
    $driver_distribution = [];
    foreach ($loads_data as $load) {
        $driver = $load['driver_id'] ?: 'Unknown';
        $driver_distribution[$driver] = ($driver_distribution[$driver] ?? 0) + 1;
    }
    
    // Get carrier distribution
    $carrier_distribution = [];
    foreach ($loads_data as $load) {
        $carrier = $load['carrier'] ?: 'Unknown';
        $carrier_distribution[$carrier] = ($carrier_distribution[$carrier] ?? 0) + 1;
    }

    $result = [
        'success' => true,
        'data' => [
            'loads' => $loads_data,
            'chart' => [
                'labels' => $chart_labels,
                'datasets' => $chart_datasets
            ],
            'summary' => [
                'total_loads' => $total_loads,
                'total_revenue' => $total_revenue,
                'total_loaded_miles' => $total_loaded_miles,
                'total_deadhead_miles' => $total_deadhead_miles,
                'total_miles' => $total_miles,
                'avg_rate_per_mile' => $avg_rate_per_mile,
                'unique_drivers' => $unique_drivers,
                'unique_carriers' => $unique_carriers,
                'status_distribution' => $status_distribution,
                'driver_distribution' => $driver_distribution,
                'carrier_distribution' => $carrier_distribution
            ]
        ]
    ];

    echo json_encode($result);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
