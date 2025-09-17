<?php
header('Content-Type: application/json');
error_reporting(0);
require_once '../config/db_connect.php';

$user_id = $_GET['user_id'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$status = $_GET['status'] ?? '';
$is_deducted = $_GET['is_deducted'] ?? '';
$chart_type = $_GET['chart_type'] ?? 'tolls_by_status';

$result = [];

try {
    // Base query for tolls violations data
    $sql = "SELECT * FROM tbltolls_violations WHERE 1";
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
    if (!empty($is_deducted)) {
        $sql .= " AND is_deducted = ?";
        $params[] = $is_deducted;
    }

    $sql .= " ORDER BY created_at DESC";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $tolls_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // If no data with filters, get all data for demo
    if (empty($tolls_data)) {
        $sql = "SELECT * FROM tbltolls_violations ORDER BY created_at DESC LIMIT 50";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $tolls_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Generate chart data
    $chart_labels = [];
    $chart_datasets = [];

    switch ($chart_type) {
        case 'tolls_by_status':
            // Pie/Doughnut chart for tolls by status
            $status_totals = [];
            foreach ($tolls_data as $toll) {
                $status = $toll['status'] ?: 'Unknown';
                $status_totals[$status] = ($status_totals[$status] ?? 0) + $toll['total_amount'];
            }
            
            $chart_labels = array_keys($status_totals);
            $chart_datasets[] = [
                'label' => 'Tolls by Status',
                'data' => array_values($status_totals),
                'backgroundColor' => [
                    '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40'
                ]
            ];
            break;

        case 'monthly_tolls':
            // Line chart for monthly tolls amounts
            $monthly_totals = [];
            foreach ($tolls_data as $toll) {
                $month = date('Y-m', strtotime($toll['created_at']));
                $monthly_totals[$month] = ($monthly_totals[$month] ?? 0) + $toll['total_amount'];
            }
            
            ksort($monthly_totals);
            $chart_labels = array_keys($monthly_totals);
            $chart_datasets[] = [
                'label' => 'Monthly Tolls Amounts',
                'data' => array_values($monthly_totals),
                'borderColor' => '#FF6384',
                'backgroundColor' => 'rgba(255, 99, 132, 0.1)',
                'fill' => true
            ];
            break;

        case 'deducted_vs_paid':
            // Bar chart for deducted vs paid tolls
            $deducted_totals = [];
            foreach ($tolls_data as $toll) {
                $month = date('Y-m', strtotime($toll['created_at']));
                if (!isset($deducted_totals[$month])) {
                    $deducted_totals[$month] = ['deducted' => 0, 'paid' => 0];
                }
                if ($toll['is_deducted'] == 1) {
                    $deducted_totals[$month]['deducted'] += $toll['total_amount'];
                } else {
                    $deducted_totals[$month]['paid'] += $toll['total_amount'];
                }
            }
            
            ksort($deducted_totals);
            $chart_labels = array_keys($deducted_totals);
            $chart_datasets[] = [
                'label' => 'Deducted',
                'data' => array_column($deducted_totals, 'deducted'),
                'backgroundColor' => 'rgba(255, 99, 132, 0.8)'
            ];
            $chart_datasets[] = [
                'label' => 'Paid',
                'data' => array_column($deducted_totals, 'paid'),
                'backgroundColor' => 'rgba(54, 162, 235, 0.8)'
            ];
            break;

        case 'late_penalties':
            // Bar chart for late penalties
            $penalty_totals = [];
            foreach ($tolls_data as $toll) {
                $month = date('Y-m', strtotime($toll['created_at']));
                $penalty_totals[$month] = ($penalty_totals[$month] ?? 0) + $toll['late_penalty'];
            }
            
            ksort($penalty_totals);
            $chart_labels = array_keys($penalty_totals);
            $chart_datasets[] = [
                'label' => 'Late Penalties by Month',
                'data' => array_values($penalty_totals),
                'backgroundColor' => 'rgba(255, 206, 86, 0.8)'
            ];
            break;

        case 'tolls_trend':
            // Line chart for tolls trend over time
            $daily_totals = [];
            foreach ($tolls_data as $toll) {
                $date = date('Y-m-d', strtotime($toll['created_at']));
                $daily_totals[$date] = ($daily_totals[$date] ?? 0) + $toll['total_amount'];
            }
            
            ksort($daily_totals);
            $chart_labels = array_keys($daily_totals);
            $chart_datasets[] = [
                'label' => 'Daily Tolls Amounts',
                'data' => array_values($daily_totals),
                'borderColor' => '#36A2EB',
                'backgroundColor' => 'rgba(54, 162, 235, 0.1)',
                'fill' => true
            ];
            break;

        default:
            // Default: tolls by status
            $status_totals = [];
            foreach ($tolls_data as $toll) {
                $status = $toll['status'] ?: 'Unknown';
                $status_totals[$status] = ($status_totals[$status] ?? 0) + $toll['total_amount'];
            }
            
            $chart_labels = array_keys($status_totals);
            $chart_datasets[] = [
                'label' => 'Tolls by Status',
                'data' => array_values($status_totals),
                'backgroundColor' => [
                    '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40'
                ]
            ];
    }

    // Calculate summary statistics
    $total_tolls = count($tolls_data);
    $total_amount = array_sum(array_column($tolls_data, 'total_amount'));
    $total_penalties = array_sum(array_column($tolls_data, 'late_penalty'));
    $deducted_tolls = count(array_filter($tolls_data, function($toll) { return $toll['is_deducted'] == 1; }));
    $paid_tolls = $total_tolls - $deducted_tolls;
    $avg_amount = $total_tolls > 0 ? round($total_amount / $total_tolls, 2) : 0;
    
    // Get unique drivers
    $unique_drivers = count(array_unique(array_column($tolls_data, 'driver_id')));
    
    // Get status distribution
    $status_distribution = [];
    foreach ($tolls_data as $toll) {
        $status = $toll['status'] ?: 'Unknown';
        $status_distribution[$status] = ($status_distribution[$status] ?? 0) + 1;
    }
    
    // Get deduction distribution
    $deduction_distribution = [];
    foreach ($tolls_data as $toll) {
        $deducted = $toll['is_deducted'] == 1 ? 'Deducted' : 'Paid';
        $deduction_distribution[$deducted] = ($deduction_distribution[$deducted] ?? 0) + 1;
    }

    $result = [
        'success' => true,
        'data' => [
            'tolls_violations' => $tolls_data,
            'chart' => [
                'labels' => $chart_labels,
                'datasets' => $chart_datasets
            ],
            'summary' => [
                'total_tolls' => $total_tolls,
                'total_amount' => $total_amount,
                'total_penalties' => $total_penalties,
                'deducted_tolls' => $deducted_tolls,
                'paid_tolls' => $paid_tolls,
                'unique_drivers' => $unique_drivers,
                'avg_amount' => $avg_amount,
                'status_distribution' => $status_distribution,
                'deduction_distribution' => $deduction_distribution
            ]
        ]
    ];

    echo json_encode($result);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
