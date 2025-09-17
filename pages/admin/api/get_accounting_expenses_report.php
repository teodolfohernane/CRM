<?php
header('Content-Type: application/json');
error_reporting(0);
require_once '../config/db_connect.php';

$user_id = $_GET['user_id'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$expense_type = $_GET['expense_type'] ?? '';
$chart_type = $_GET['chart_type'] ?? 'expense_by_type';

$result = [];

try {
    // Base query for expenses data
    $sql = "SELECT * FROM tblexpenses WHERE 1";
    $params = [];

    // Apply filters
    if (!empty($user_id)) {
        $sql .= " AND created_by = ?";
        $params[] = $user_id;
    }
    if (!empty($date_from)) {
        $sql .= " AND DATE(expense_date) >= ?";
        $params[] = $date_from;
    }
    if (!empty($date_to)) {
        $sql .= " AND DATE(expense_date) <= ?";
        $params[] = $date_to;
    }
    if (!empty($expense_type)) {
        $sql .= " AND expense_type = ?";
        $params[] = $expense_type;
    }

    $sql .= " ORDER BY expense_date DESC";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $expenses_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // If no data with filters, get all data for demo
    if (empty($expenses_data)) {
        $sql = "SELECT * FROM tblexpenses ORDER BY expense_date DESC LIMIT 50";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $expenses_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Generate chart data
    $chart_labels = [];
    $chart_datasets = [];

    switch ($chart_type) {
        case 'expense_by_type':
            // Pie/Doughnut chart for expense types
            $type_totals = [];
            foreach ($expenses_data as $expense) {
                $type = $expense['expense_type'] ?: 'Other';
                $type_totals[$type] = ($type_totals[$type] ?? 0) + $expense['amount'];
            }
            
            arsort($type_totals);
            $chart_labels = array_keys($type_totals);
            $chart_datasets[] = [
                'label' => 'Expenses by Type',
                'data' => array_values($type_totals),
                'backgroundColor' => [
                    '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40'
                ]
            ];
            break;

        case 'monthly_expenses':
            // Line/Bar chart for monthly expenses
            $monthly_totals = [];
            foreach ($expenses_data as $expense) {
                $month = date('Y-m', strtotime($expense['expense_date']));
                $monthly_totals[$month] = ($monthly_totals[$month] ?? 0) + $expense['amount'];
            }
            
            ksort($monthly_totals);
            $chart_labels = array_keys($monthly_totals);
            $chart_datasets[] = [
                'label' => 'Monthly Expenses',
                'data' => array_values($monthly_totals),
                'borderColor' => '#FF6384',
                'backgroundColor' => 'rgba(255, 99, 132, 0.1)',
                'fill' => true
            ];
            break;

        case 'expense_trend':
            // Line chart for expense trend over time
            $daily_totals = [];
            foreach ($expenses_data as $expense) {
                $date = date('Y-m-d', strtotime($expense['expense_date']));
                $daily_totals[$date] = ($daily_totals[$date] ?? 0) + $expense['amount'];
            }
            
            ksort($daily_totals);
            $chart_labels = array_keys($daily_totals);
            $chart_datasets[] = [
                'label' => 'Daily Expenses',
                'data' => array_values($daily_totals),
                'borderColor' => '#36A2EB',
                'backgroundColor' => 'rgba(54, 162, 235, 0.1)',
                'fill' => true
            ];
            break;

        case 'payment_methods':
            // Bar chart for payment methods
            $payment_totals = [];
            foreach ($expenses_data as $expense) {
                $payment = $expense['payment'] ?: 'Unknown';
                $payment_totals[$payment] = ($payment_totals[$payment] ?? 0) + $expense['amount'];
            }
            
            arsort($payment_totals);
            $chart_labels = array_keys($payment_totals);
            $chart_datasets[] = [
                'label' => 'Expenses by Payment Method',
                'data' => array_values($payment_totals),
                'backgroundColor' => 'rgba(255, 206, 86, 0.8)'
            ];
            break;

        default:
            // Default: expense by type
            $type_totals = [];
            foreach ($expenses_data as $expense) {
                $type = $expense['expense_type'] ?: 'Other';
                $type_totals[$type] = ($type_totals[$type] ?? 0) + $expense['amount'];
            }
            
            arsort($type_totals);
            $chart_labels = array_keys($type_totals);
            $chart_datasets[] = [
                'label' => 'Expenses by Type',
                'data' => array_values($type_totals),
                'backgroundColor' => [
                    '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40'
                ]
            ];
    }

    // Calculate summary statistics
    $total_expenses = count($expenses_data);
    $total_amount = array_sum(array_column($expenses_data, 'amount'));
    $avg_amount = $total_expenses > 0 ? round($total_amount / $total_expenses, 2) : 0;
    
    // Get unique expense types
    $expense_types = array_unique(array_column($expenses_data, 'expense_type'));
    $unique_types = count($expense_types);
    
    // Get highest expense
    $highest_expense = $total_expenses > 0 ? max(array_column($expenses_data, 'amount')) : 0;
    
    // Get expenses by type for summary
    $type_counts = [];
    foreach ($expenses_data as $expense) {
        $type = $expense['expense_type'] ?: 'Other';
        $type_counts[$type] = ($type_counts[$type] ?? 0) + 1;
    }

    $result = [
        'success' => true,
        'data' => [
            'expenses' => $expenses_data,
            'chart' => [
                'labels' => $chart_labels,
                'datasets' => $chart_datasets
            ],
            'summary' => [
                'total_expenses' => $total_expenses,
                'total_amount' => $total_amount,
                'avg_amount' => $avg_amount,
                'unique_types' => $unique_types,
                'highest_expense' => $highest_expense,
                'type_counts' => $type_counts
            ]
        ]
    ];

    echo json_encode($result);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
