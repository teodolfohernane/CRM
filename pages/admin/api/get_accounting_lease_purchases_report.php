<?php
header('Content-Type: application/json');
error_reporting(0);
require_once '../config/db_connect.php';

$user_id = $_GET['user_id'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$status = $_GET['status'] ?? '';
$chart_type = $_GET['chart_type'] ?? 'lease_purchases_by_status';

$result = [];

try {
    // Base query for lease purchases data
    $sql = "SELECT * FROM tbllease_purchases WHERE 1";
    $params = [];

    // Apply filters
    if (!empty($user_id)) {
        $sql .= " AND created_by = ?";
        $params[] = $user_id;
    }
    if (!empty($date_from)) {
        $sql .= " AND DATE(created_at) >= ?";
        $params[] = $date_from;
    }
    if (!empty($date_to)) {
        $sql .= " AND DATE(created_at) <= ?";
        $params[] = $date_to;
    }
    if (!empty($status)) {
        $sql .= " AND status = ?";
        $params[] = $status;
    }

    $sql .= " ORDER BY created_at DESC";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $lease_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // If no data with filters, get all data for demo
    if (empty($lease_data)) {
        $sql = "SELECT * FROM tbllease_purchases ORDER BY created_at DESC LIMIT 50";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $lease_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Generate chart data
    $chart_labels = [];
    $chart_datasets = [];

    switch ($chart_type) {
        case 'lease_purchases_by_status':
            // Pie/Doughnut chart for lease purchase status
            $status_totals = [];
            foreach ($lease_data as $lease) {
                $status = $lease['status'] ?: 'Unknown';
                $status_totals[$status] = ($status_totals[$status] ?? 0) + $lease['contract_amount'];
            }
            
            $chart_labels = array_keys($status_totals);
            $chart_datasets[] = [
                'label' => 'Lease Purchases by Status',
                'data' => array_values($status_totals),
                'backgroundColor' => [
                    '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40'
                ]
            ];
            break;

        case 'monthly_lease_purchases':
            // Line chart for monthly lease purchase amounts
            $monthly_totals = [];
            foreach ($lease_data as $lease) {
                $month = date('Y-m', strtotime($lease['created_at']));
                $monthly_totals[$month] = ($monthly_totals[$month] ?? 0) + $lease['contract_amount'];
            }
            
            ksort($monthly_totals);
            $chart_labels = array_keys($monthly_totals);
            $chart_datasets[] = [
                'label' => 'Monthly Lease Purchase Amounts',
                'data' => array_values($monthly_totals),
                'borderColor' => '#FF6384',
                'backgroundColor' => 'rgba(255, 99, 132, 0.1)',
                'fill' => true
            ];
            break;

        case 'vehicle_makes':
            // Bar chart for lease purchases by vehicle make
            $make_totals = [];
            foreach ($lease_data as $lease) {
                $make = $lease['make'] ?: 'Unknown Make';
                $make_totals[$make] = ($make_totals[$make] ?? 0) + $lease['contract_amount'];
            }
            
            arsort($make_totals);
            $chart_labels = array_keys($make_totals);
            $chart_datasets[] = [
                'label' => 'Lease Purchases by Vehicle Make',
                'data' => array_values($make_totals),
                'backgroundColor' => 'rgba(54, 162, 235, 0.8)'
            ];
            break;

        case 'contract_vs_equipment_value':
            // Line chart comparing contract amount vs equipment value
            $lease_data_chart = [];
            foreach ($lease_data as $lease) {
                $month = date('Y-m', strtotime($lease['created_at']));
                if (!isset($lease_data_chart[$month])) {
                    $lease_data_chart[$month] = ['contract' => 0, 'equipment' => 0];
                }
                $lease_data_chart[$month]['contract'] += $lease['contract_amount'];
                $lease_data_chart[$month]['equipment'] += $lease['equipment_value'];
            }
            
            ksort($lease_data_chart);
            $chart_labels = array_keys($lease_data_chart);
            $chart_datasets[] = [
                'label' => 'Contract Amount',
                'data' => array_column($lease_data_chart, 'contract'),
                'borderColor' => '#FF6384',
                'backgroundColor' => 'rgba(255, 99, 132, 0.1)',
                'fill' => false
            ];
            $chart_datasets[] = [
                'label' => 'Equipment Value',
                'data' => array_column($lease_data_chart, 'equipment'),
                'borderColor' => '#36A2EB',
                'backgroundColor' => 'rgba(54, 162, 235, 0.1)',
                'fill' => false
            ];
            break;

        case 'fees_breakdown':
            // Bar chart for fees breakdown
            $fees_data = [];
            foreach ($lease_data as $lease) {
                $month = date('Y-m', strtotime($lease['created_at']));
                if (!isset($fees_data[$month])) {
                    $fees_data[$month] = ['insurance' => 0, 'repairs' => 0, 'sellers_fee' => 0, 'notarization' => 0];
                }
                $fees_data[$month]['insurance'] += $lease['insurance_tags'];
                $fees_data[$month]['repairs'] += $lease['repairs'];
                $fees_data[$month]['sellers_fee'] += $lease['sellers_fee'];
                $fees_data[$month]['notarization'] += $lease['notarization_fee'];
            }
            
            ksort($fees_data);
            $chart_labels = array_keys($fees_data);
            $chart_datasets[] = [
                'label' => 'Insurance Tags',
                'data' => array_column($fees_data, 'insurance'),
                'backgroundColor' => 'rgba(255, 99, 132, 0.8)'
            ];
            $chart_datasets[] = [
                'label' => 'Repairs',
                'data' => array_column($fees_data, 'repairs'),
                'backgroundColor' => 'rgba(54, 162, 235, 0.8)'
            ];
            $chart_datasets[] = [
                'label' => 'Sellers Fee',
                'data' => array_column($fees_data, 'sellers_fee'),
                'backgroundColor' => 'rgba(255, 206, 86, 0.8)'
            ];
            $chart_datasets[] = [
                'label' => 'Notarization Fee',
                'data' => array_column($fees_data, 'notarization'),
                'backgroundColor' => 'rgba(75, 192, 192, 0.8)'
            ];
            break;

        default:
            // Default: lease purchases by status
            $status_totals = [];
            foreach ($lease_data as $lease) {
                $status = $lease['status'] ?: 'Unknown';
                $status_totals[$status] = ($status_totals[$status] ?? 0) + $lease['contract_amount'];
            }
            
            $chart_labels = array_keys($status_totals);
            $chart_datasets[] = [
                'label' => 'Lease Purchases by Status',
                'data' => array_values($status_totals),
                'backgroundColor' => [
                    '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40'
                ]
            ];
    }

    // Calculate summary statistics
    $total_leases = count($lease_data);
    $total_contract_amount = array_sum(array_column($lease_data, 'contract_amount'));
    $total_equipment_value = array_sum(array_column($lease_data, 'equipment_value'));
    $total_insurance_tags = array_sum(array_column($lease_data, 'insurance_tags'));
    $total_repairs = array_sum(array_column($lease_data, 'repairs'));
    $total_sellers_fee = array_sum(array_column($lease_data, 'sellers_fee'));
    $total_notarization_fee = array_sum(array_column($lease_data, 'notarization_fee'));
    
    // Get unique drivers
    $unique_drivers = count(array_unique(array_column($lease_data, 'driver_id')));
    
    // Get average contract amount
    $avg_contract_amount = $total_leases > 0 ? round($total_contract_amount / $total_leases, 2) : 0;
    
    // Get status distribution
    $status_distribution = [];
    foreach ($lease_data as $lease) {
        $status = $lease['status'] ?: 'Unknown';
        $status_distribution[$status] = ($status_distribution[$status] ?? 0) + 1;
    }
    
    // Get make distribution
    $make_distribution = [];
    foreach ($lease_data as $lease) {
        $make = $lease['make'] ?: 'Unknown';
        $make_distribution[$make] = ($make_distribution[$make] ?? 0) + 1;
    }

    $result = [
        'success' => true,
        'data' => [
            'lease_purchases' => $lease_data,
            'chart' => [
                'labels' => $chart_labels,
                'datasets' => $chart_datasets
            ],
            'summary' => [
                'total_leases' => $total_leases,
                'total_contract_amount' => $total_contract_amount,
                'total_equipment_value' => $total_equipment_value,
                'total_insurance_tags' => $total_insurance_tags,
                'total_repairs' => $total_repairs,
                'total_sellers_fee' => $total_sellers_fee,
                'total_notarization_fee' => $total_notarization_fee,
                'unique_drivers' => $unique_drivers,
                'avg_contract_amount' => $avg_contract_amount,
                'status_distribution' => $status_distribution,
                'make_distribution' => $make_distribution
            ]
        ]
    ];

    echo json_encode($result);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
