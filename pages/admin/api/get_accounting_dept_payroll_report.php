<?php
header('Content-Type: application/json');
error_reporting(0);
require_once '../config/db_connect.php';

$user_id = $_GET['user_id'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$department = $_GET['department'] ?? '';
$status = $_GET['status'] ?? '';
$chart_type = $_GET['chart_type'] ?? 'dept_payroll_by_week';

$result = [];

try {
    // Base query for department payroll data
    $sql = "SELECT * FROM dept_payroll WHERE 1";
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
    if (!empty($department)) {
        $sql .= " AND department = ?";
        $params[] = $department;
    }
    if (!empty($status)) {
        $sql .= " AND status = ?";
        $params[] = $status;
    }

    $sql .= " ORDER BY created_at DESC";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $dept_payroll_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // If no data with filters, get all data for demo
    if (empty($dept_payroll_data)) {
        $sql = "SELECT * FROM dept_payroll ORDER BY created_at DESC LIMIT 50";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $dept_payroll_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Generate chart data
    $chart_labels = [];
    $chart_datasets = [];

    switch ($chart_type) {
        case 'dept_payroll_by_week':
            // Bar chart for department payroll by settlement week
            $week_totals = [];
            foreach ($dept_payroll_data as $payroll) {
                $week = $payroll['settlement_week'] ?: 'Unknown Week';
                $week_totals[$week] = ($week_totals[$week] ?? 0) + $payroll['pay'];
            }
            
            arsort($week_totals);
            $chart_labels = array_keys($week_totals);
            $chart_datasets[] = [
                'label' => 'Department Pay by Week',
                'data' => array_values($week_totals),
                'backgroundColor' => 'rgba(54, 162, 235, 0.8)'
            ];
            break;

        case 'dept_payroll_by_department':
            // Pie/Doughnut chart for payroll by department
            $dept_totals = [];
            foreach ($dept_payroll_data as $payroll) {
                $dept = $payroll['department'] ?: 'Unknown Department';
                $dept_totals[$dept] = ($dept_totals[$dept] ?? 0) + $payroll['pay'];
            }
            
            $chart_labels = array_keys($dept_totals);
            $chart_datasets[] = [
                'label' => 'Payroll by Department',
                'data' => array_values($dept_totals),
                'backgroundColor' => [
                    '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40'
                ]
            ];
            break;

        case 'pay_vs_reimbursement':
            // Line chart comparing pay vs reimbursement
            $week_data = [];
            foreach ($dept_payroll_data as $payroll) {
                $week = $payroll['settlement_week'] ?: 'Unknown Week';
                if (!isset($week_data[$week])) {
                    $week_data[$week] = ['pay' => 0, 'reimbursement' => 0];
                }
                $week_data[$week]['pay'] += $payroll['pay'];
                $week_data[$week]['reimbursement'] += $payroll['reimbursement'];
            }
            
            ksort($week_data);
            $chart_labels = array_keys($week_data);
            $chart_datasets[] = [
                'label' => 'Pay',
                'data' => array_column($week_data, 'pay'),
                'borderColor' => '#FF6384',
                'backgroundColor' => 'rgba(255, 99, 132, 0.1)',
                'fill' => false
            ];
            $chart_datasets[] = [
                'label' => 'Reimbursement',
                'data' => array_column($week_data, 'reimbursement'),
                'borderColor' => '#36A2EB',
                'backgroundColor' => 'rgba(54, 162, 235, 0.1)',
                'fill' => false
            ];
            break;

        case 'dept_payroll_status':
            // Pie/Doughnut chart for department payroll status
            $status_counts = [];
            foreach ($dept_payroll_data as $payroll) {
                $status = $payroll['status'] ?: 'Unknown';
                $status_counts[$status] = ($status_counts[$status] ?? 0) + 1;
            }
            
            $chart_labels = array_keys($status_counts);
            $chart_datasets[] = [
                'label' => 'Department Payroll by Status',
                'data' => array_values($status_counts),
                'backgroundColor' => [
                    '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF'
                ]
            ];
            break;

        case 'monthly_dept_payroll':
            // Line chart for monthly department payroll totals
            $monthly_totals = [];
            foreach ($dept_payroll_data as $payroll) {
                $month = date('Y-m', strtotime($payroll['created_at']));
                $monthly_totals[$month] = ($monthly_totals[$month] ?? 0) + $payroll['pay'];
            }
            
            ksort($monthly_totals);
            $chart_labels = array_keys($monthly_totals);
            $chart_datasets[] = [
                'label' => 'Monthly Department Pay',
                'data' => array_values($monthly_totals),
                'borderColor' => '#FFCE56',
                'backgroundColor' => 'rgba(255, 206, 86, 0.1)',
                'fill' => true
            ];
            break;

        default:
            // Default: department payroll by week
            $week_totals = [];
            foreach ($dept_payroll_data as $payroll) {
                $week = $payroll['settlement_week'] ?: 'Unknown Week';
                $week_totals[$week] = ($week_totals[$week] ?? 0) + $payroll['pay'];
            }
            
            arsort($week_totals);
            $chart_labels = array_keys($week_totals);
            $chart_datasets[] = [
                'label' => 'Department Pay by Week',
                'data' => array_values($week_totals),
                'backgroundColor' => 'rgba(54, 162, 235, 0.8)'
            ];
    }

    // Calculate summary statistics
    $total_payrolls = count($dept_payroll_data);
    $total_pay = array_sum(array_column($dept_payroll_data, 'pay'));
    $total_reimbursement = array_sum(array_column($dept_payroll_data, 'reimbursement'));
    
    // Get unique departments
    $unique_departments = count(array_unique(array_column($dept_payroll_data, 'department')));
    
    // Get average pay
    $avg_pay = $total_payrolls > 0 ? round($total_pay / $total_payrolls, 2) : 0;
    
    // Get department distribution
    $dept_distribution = [];
    foreach ($dept_payroll_data as $payroll) {
        $dept = $payroll['department'] ?: 'Unknown';
        $dept_distribution[$dept] = ($dept_distribution[$dept] ?? 0) + 1;
    }
    
    // Get status distribution
    $status_distribution = [];
    foreach ($dept_payroll_data as $payroll) {
        $status = $payroll['status'] ?: 'Unknown';
        $status_distribution[$status] = ($status_distribution[$status] ?? 0) + 1;
    }

    $result = [
        'success' => true,
        'data' => [
            'dept_payroll' => $dept_payroll_data,
            'chart' => [
                'labels' => $chart_labels,
                'datasets' => $chart_datasets
            ],
            'summary' => [
                'total_payrolls' => $total_payrolls,
                'total_pay' => $total_pay,
                'total_reimbursement' => $total_reimbursement,
                'unique_departments' => $unique_departments,
                'avg_pay' => $avg_pay,
                'dept_distribution' => $dept_distribution,
                'status_distribution' => $status_distribution
            ]
        ]
    ];

    echo json_encode($result);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
