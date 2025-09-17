<?php
header('Content-Type: application/json');
error_reporting(0);
require_once '../config/db_connect.php';

$user_id = $_GET['user_id'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$status = $_GET['status'] ?? '';
$chart_type = $_GET['chart_type'] ?? 'payroll_by_week';

$result = [];

try {
    // Base query for payroll data
    $sql = "SELECT * FROM tblpayroll WHERE 1";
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
    $payroll_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // If no data with filters, get all data for demo
    if (empty($payroll_data)) {
        $sql = "SELECT * FROM tblpayroll ORDER BY created_at DESC LIMIT 50";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $payroll_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Generate chart data
    $chart_labels = [];
    $chart_datasets = [];

    switch ($chart_type) {
        case 'payroll_by_week':
            // Bar chart for payroll by settlement week
            $week_totals = [];
            foreach ($payroll_data as $payroll) {
                $week = $payroll['settlement_week'] ?: 'Unknown Week';
                $week_totals[$week] = ($week_totals[$week] ?? 0) + $payroll['net_pay'];
            }
            
            arsort($week_totals);
            $chart_labels = array_keys($week_totals);
            $chart_datasets[] = [
                'label' => 'Net Pay by Week',
                'data' => array_values($week_totals),
                'backgroundColor' => 'rgba(54, 162, 235, 0.8)'
            ];
            break;

        case 'gross_vs_net':
            // Line chart comparing gross vs net pay
            $week_data = [];
            foreach ($payroll_data as $payroll) {
                $week = $payroll['settlement_week'] ?: 'Unknown Week';
                if (!isset($week_data[$week])) {
                    $week_data[$week] = ['gross' => 0, 'net' => 0];
                }
                $week_data[$week]['gross'] += $payroll['contract_gross'];
                $week_data[$week]['net'] += $payroll['net_pay'];
            }
            
            ksort($week_data);
            $chart_labels = array_keys($week_data);
            $chart_datasets[] = [
                'label' => 'Gross Pay',
                'data' => array_column($week_data, 'gross'),
                'borderColor' => '#FF6384',
                'backgroundColor' => 'rgba(255, 99, 132, 0.1)',
                'fill' => false
            ];
            $chart_datasets[] = [
                'label' => 'Net Pay',
                'data' => array_column($week_data, 'net'),
                'borderColor' => '#36A2EB',
                'backgroundColor' => 'rgba(54, 162, 235, 0.1)',
                'fill' => false
            ];
            break;

        case 'deductions_analysis':
            // Bar chart for deductions vs additions
            $week_data = [];
            foreach ($payroll_data as $payroll) {
                $week = $payroll['settlement_week'] ?: 'Unknown Week';
                if (!isset($week_data[$week])) {
                    $week_data[$week] = ['additions' => 0, 'deductions' => 0];
                }
                $week_data[$week]['additions'] += $payroll['total_additions'];
                $week_data[$week]['deductions'] += $payroll['total_deductions'];
            }
            
            ksort($week_data);
            $chart_labels = array_keys($week_data);
            $chart_datasets[] = [
                'label' => 'Additions',
                'data' => array_column($week_data, 'additions'),
                'backgroundColor' => 'rgba(75, 192, 192, 0.8)'
            ];
            $chart_datasets[] = [
                'label' => 'Deductions',
                'data' => array_column($week_data, 'deductions'),
                'backgroundColor' => 'rgba(255, 99, 132, 0.8)'
            ];
            break;

        case 'payroll_status':
            // Pie/Doughnut chart for payroll status
            $status_counts = [];
            foreach ($payroll_data as $payroll) {
                $status = $payroll['status'] ?: 'Unknown';
                $status_counts[$status] = ($status_counts[$status] ?? 0) + 1;
            }
            
            $chart_labels = array_keys($status_counts);
            $chart_datasets[] = [
                'label' => 'Payroll by Status',
                'data' => array_values($status_counts),
                'backgroundColor' => [
                    '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF'
                ]
            ];
            break;

        case 'monthly_payroll':
            // Line chart for monthly payroll totals
            $monthly_totals = [];
            foreach ($payroll_data as $payroll) {
                $month = date('Y-m', strtotime($payroll['created_at']));
                $monthly_totals[$month] = ($monthly_totals[$month] ?? 0) + $payroll['net_pay'];
            }
            
            ksort($monthly_totals);
            $chart_labels = array_keys($monthly_totals);
            $chart_datasets[] = [
                'label' => 'Monthly Net Pay',
                'data' => array_values($monthly_totals),
                'borderColor' => '#FFCE56',
                'backgroundColor' => 'rgba(255, 206, 86, 0.1)',
                'fill' => true
            ];
            break;

        default:
            // Default: payroll by week
            $week_totals = [];
            foreach ($payroll_data as $payroll) {
                $week = $payroll['settlement_week'] ?: 'Unknown Week';
                $week_totals[$week] = ($week_totals[$week] ?? 0) + $payroll['net_pay'];
            }
            
            arsort($week_totals);
            $chart_labels = array_keys($week_totals);
            $chart_datasets[] = [
                'label' => 'Net Pay by Week',
                'data' => array_values($week_totals),
                'backgroundColor' => 'rgba(54, 162, 235, 0.8)'
            ];
    }

    // Calculate summary statistics
    $total_payrolls = count($payroll_data);
    $total_gross = array_sum(array_column($payroll_data, 'contract_gross'));
    $total_net = array_sum(array_column($payroll_data, 'net_pay'));
    $total_additions = array_sum(array_column($payroll_data, 'total_additions'));
    $total_deductions = array_sum(array_column($payroll_data, 'total_deductions'));
    
    // Get unique drivers
    $unique_drivers = count(array_unique(array_column($payroll_data, 'driver_id')));
    
    // Get average net pay
    $avg_net_pay = $total_payrolls > 0 ? round($total_net / $total_payrolls, 2) : 0;
    
    // Get status distribution
    $status_distribution = [];
    foreach ($payroll_data as $payroll) {
        $status = $payroll['status'] ?: 'Unknown';
        $status_distribution[$status] = ($status_distribution[$status] ?? 0) + 1;
    }

    $result = [
        'success' => true,
        'data' => [
            'payroll' => $payroll_data,
            'chart' => [
                'labels' => $chart_labels,
                'datasets' => $chart_datasets
            ],
            'summary' => [
                'total_payrolls' => $total_payrolls,
                'total_gross' => $total_gross,
                'total_net' => $total_net,
                'total_additions' => $total_additions,
                'total_deductions' => $total_deductions,
                'unique_drivers' => $unique_drivers,
                'avg_net_pay' => $avg_net_pay,
                'status_distribution' => $status_distribution
            ]
        ]
    ];

    echo json_encode($result);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
