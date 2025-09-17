<?php
header('Content-Type: application/json');
error_reporting(0);
require_once '../config/db_connect.php';

$user_id = $_GET['user_id'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$vendor = $_GET['vendor'] ?? '';
$status = $_GET['status'] ?? '';
$chart_type = $_GET['chart_type'] ?? 'asset_expenses_by_vendor';

$result = [];

try {
    // Base query for asset transport expenses data
    $sql = "SELECT * FROM tblasset_transport_expenses WHERE 1";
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
    if (!empty($vendor)) {
        $sql .= " AND vendor = ?";
        $params[] = $vendor;
    }
    if (!empty($status)) {
        $sql .= " AND status = ?";
        $params[] = $status;
    }

    $sql .= " ORDER BY expense_date DESC";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $asset_expenses_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // If no data with filters, get all data for demo
    if (empty($asset_expenses_data)) {
        $sql = "SELECT * FROM tblasset_transport_expenses ORDER BY expense_date DESC LIMIT 50";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $asset_expenses_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Generate chart data
    $chart_labels = [];
    $chart_datasets = [];

    switch ($chart_type) {
        case 'asset_expenses_by_vendor':
            // Pie/Doughnut chart for expenses by vendor
            $vendor_totals = [];
            foreach ($asset_expenses_data as $expense) {
                $vendor_name = $expense['vendor'] ?: 'Unknown Vendor';
                $vendor_totals[$vendor_name] = ($vendor_totals[$vendor_name] ?? 0) + $expense['amount'];
            }
            
            arsort($vendor_totals);
            $chart_labels = array_keys($vendor_totals);
            $chart_datasets[] = [
                'label' => 'Asset Transport Expenses by Vendor',
                'data' => array_values($vendor_totals),
                'backgroundColor' => [
                    '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40'
                ]
            ];
            break;

        case 'monthly_asset_expenses':
            // Line chart for monthly asset transport expenses
            $monthly_totals = [];
            foreach ($asset_expenses_data as $expense) {
                $month = date('Y-m', strtotime($expense['expense_date']));
                $monthly_totals[$month] = ($monthly_totals[$month] ?? 0) + $expense['amount'];
            }
            
            ksort($monthly_totals);
            $chart_labels = array_keys($monthly_totals);
            $chart_datasets[] = [
                'label' => 'Monthly Asset Transport Expenses',
                'data' => array_values($monthly_totals),
                'borderColor' => '#FF6384',
                'backgroundColor' => 'rgba(255, 99, 132, 0.1)',
                'fill' => true
            ];
            break;

        case 'asset_expenses_by_status':
            // Bar chart for expenses by status
            $status_totals = [];
            foreach ($asset_expenses_data as $expense) {
                $status = $expense['status'] ?: 'Unknown';
                $status_totals[$status] = ($status_totals[$status] ?? 0) + $expense['amount'];
            }
            
            $chart_labels = array_keys($status_totals);
            $chart_datasets[] = [
                'label' => 'Asset Transport Expenses by Status',
                'data' => array_values($status_totals),
                'backgroundColor' => 'rgba(54, 162, 235, 0.8)'
            ];
            break;

        case 'asset_expenses_trend':
            // Line chart for asset expenses trend over time
            $daily_totals = [];
            foreach ($asset_expenses_data as $expense) {
                $date = date('Y-m-d', strtotime($expense['expense_date']));
                $daily_totals[$date] = ($daily_totals[$date] ?? 0) + $expense['amount'];
            }
            
            ksort($daily_totals);
            $chart_labels = array_keys($daily_totals);
            $chart_datasets[] = [
                'label' => 'Daily Asset Transport Expenses',
                'data' => array_values($daily_totals),
                'borderColor' => '#36A2EB',
                'backgroundColor' => 'rgba(54, 162, 235, 0.1)',
                'fill' => true
            ];
            break;

        case 'vendor_performance':
            // Bar chart for vendor performance (amount vs count)
            $vendor_performance = [];
            foreach ($asset_expenses_data as $expense) {
                $vendor_name = $expense['vendor'] ?: 'Unknown Vendor';
                if (!isset($vendor_performance[$vendor_name])) {
                    $vendor_performance[$vendor_name] = ['amount' => 0, 'count' => 0];
                }
                $vendor_performance[$vendor_name]['amount'] += $expense['amount'];
                $vendor_performance[$vendor_name]['count'] += 1;
            }
            
            arsort($vendor_performance);
            $chart_labels = array_keys($vendor_performance);
            $chart_datasets[] = [
                'label' => 'Total Amount',
                'data' => array_column($vendor_performance, 'amount'),
                'backgroundColor' => 'rgba(255, 99, 132, 0.8)'
            ];
            $chart_datasets[] = [
                'label' => 'Transaction Count',
                'data' => array_column($vendor_performance, 'count'),
                'backgroundColor' => 'rgba(54, 162, 235, 0.8)'
            ];
            break;

        default:
            // Default: asset expenses by vendor
            $vendor_totals = [];
            foreach ($asset_expenses_data as $expense) {
                $vendor_name = $expense['vendor'] ?: 'Unknown Vendor';
                $vendor_totals[$vendor_name] = ($vendor_totals[$vendor_name] ?? 0) + $expense['amount'];
            }
            
            arsort($vendor_totals);
            $chart_labels = array_keys($vendor_totals);
            $chart_datasets[] = [
                'label' => 'Asset Transport Expenses by Vendor',
                'data' => array_values($vendor_totals),
                'backgroundColor' => [
                    '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40'
                ]
            ];
    }

    // Calculate summary statistics
    $total_expenses = count($asset_expenses_data);
    $total_amount = array_sum(array_column($asset_expenses_data, 'amount'));
    $avg_amount = $total_expenses > 0 ? round($total_amount / $total_expenses, 2) : 0;
    
    // Get unique vendors
    $unique_vendors = count(array_unique(array_column($asset_expenses_data, 'vendor')));
    
    // Get highest expense
    $highest_expense = $total_expenses > 0 ? max(array_column($asset_expenses_data, 'amount')) : 0;
    
    // Get vendor distribution
    $vendor_distribution = [];
    foreach ($asset_expenses_data as $expense) {
        $vendor = $expense['vendor'] ?: 'Unknown';
        $vendor_distribution[$vendor] = ($vendor_distribution[$vendor] ?? 0) + 1;
    }
    
    // Get status distribution
    $status_distribution = [];
    foreach ($asset_expenses_data as $expense) {
        $status = $expense['status'] ?: 'Unknown';
        $status_distribution[$status] = ($status_distribution[$status] ?? 0) + 1;
    }

    $result = [
        'success' => true,
        'data' => [
            'asset_expenses' => $asset_expenses_data,
            'chart' => [
                'labels' => $chart_labels,
                'datasets' => $chart_datasets
            ],
            'summary' => [
                'total_expenses' => $total_expenses,
                'total_amount' => $total_amount,
                'avg_amount' => $avg_amount,
                'unique_vendors' => $unique_vendors,
                'highest_expense' => $highest_expense,
                'vendor_distribution' => $vendor_distribution,
                'status_distribution' => $status_distribution
            ]
        ]
    ];

    echo json_encode($result);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
