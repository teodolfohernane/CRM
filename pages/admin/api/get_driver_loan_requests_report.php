<?php
header('Content-Type: application/json');
error_reporting(0);
require_once '../config/db_connect.php';

$user_id = $_GET['user_id'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$status = $_GET['status'] ?? '';
$driver_id = $_GET['driver_id'] ?? '';
$chart_type = $_GET['chart_type'] ?? 'loans_by_status';

$result = [];

try {
    // Base query for loan requests data
    $sql = "SELECT * FROM tblloan_requests WHERE 1";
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
    if (!empty($driver_id)) {
        $sql .= " AND driver_id = ?";
        $params[] = $driver_id;
    }

    $sql .= " ORDER BY created_at DESC";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $loan_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // If no data with filters, get all data for demo
    if (empty($loan_data)) {
        $sql = "SELECT * FROM tblloan_requests ORDER BY created_at DESC LIMIT 50";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $loan_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Generate chart data
    $chart_labels = [];
    $chart_datasets = [];

    switch ($chart_type) {
        case 'loans_by_status':
            // Pie/Doughnut chart for loans by status
            $status_totals = [];
            foreach ($loan_data as $loan) {
                $status = $loan['status'] ?: 'Unknown';
                $status_totals[$status] = ($status_totals[$status] ?? 0) + 1;
            }
            
            $chart_labels = array_keys($status_totals);
            $chart_datasets[] = [
                'label' => 'Loan Requests by Status',
                'data' => array_values($status_totals),
                'backgroundColor' => [
                    '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40'
                ]
            ];
            break;

        case 'loans_by_driver':
            // Bar chart for loans by driver
            $driver_totals = [];
            foreach ($loan_data as $loan) {
                $driver = $loan['driver_id'] ?: 'Unknown Driver';
                $driver_totals[$driver] = ($driver_totals[$driver] ?? 0) + 1;
            }
            
            arsort($driver_totals);
            $chart_labels = array_keys($driver_totals);
            $chart_datasets[] = [
                'label' => 'Loan Requests by Driver',
                'data' => array_values($driver_totals),
                'backgroundColor' => 'rgba(54, 162, 235, 0.8)'
            ];
            break;

        case 'monthly_loans':
            // Line chart for monthly loan requests
            $monthly_totals = [];
            foreach ($loan_data as $loan) {
                $month = date('Y-m', strtotime($loan['created_at']));
                $monthly_totals[$month] = ($monthly_totals[$month] ?? 0) + 1;
            }
            
            ksort($monthly_totals);
            $chart_labels = array_keys($monthly_totals);
            $chart_datasets[] = [
                'label' => 'Monthly Loan Requests',
                'data' => array_values($monthly_totals),
                'borderColor' => '#FF6384',
                'backgroundColor' => 'rgba(255, 99, 132, 0.1)',
                'fill' => true
            ];
            break;

        case 'loan_amounts':
            // Bar chart for loan amounts by month
            $amount_totals = [];
            foreach ($loan_data as $loan) {
                $month = date('Y-m', strtotime($loan['created_at']));
                $amount = $loan['loan_amount'] ?: 0;
                $amount_totals[$month] = ($amount_totals[$month] ?? 0) + $amount;
            }
            
            ksort($amount_totals);
            $chart_labels = array_keys($amount_totals);
            $chart_datasets[] = [
                'label' => 'Monthly Loan Amounts',
                'data' => array_values($amount_totals),
                'backgroundColor' => 'rgba(54, 162, 235, 0.8)'
            ];
            break;

        case 'loan_purpose_analysis':
            // Bar chart for loan purposes
            $purpose_totals = [];
            foreach ($loan_data as $loan) {
                $purpose = $loan['loan_purpose'] ?: 'Other';
                $purpose_totals[$purpose] = ($purpose_totals[$purpose] ?? 0) + 1;
            }
            
            arsort($purpose_totals);
            $chart_labels = array_keys($purpose_totals);
            $chart_datasets[] = [
                'label' => 'Loan Requests by Purpose',
                'data' => array_values($purpose_totals),
                'backgroundColor' => 'rgba(255, 206, 86, 0.8)'
            ];
            break;

        case 'repayment_analysis':
            // Line chart for repayment amounts vs loan amounts
            $repayment_data = [];
            foreach ($loan_data as $loan) {
                $month = date('Y-m', strtotime($loan['created_at']));
                if (!isset($repayment_data[$month])) {
                    $repayment_data[$month] = ['loan' => 0, 'repayment' => 0];
                }
                $repayment_data[$month]['loan'] += $loan['loan_amount'] ?: 0;
                $repayment_data[$month]['repayment'] += $loan['repayment_amount'] ?: 0;
            }
            
            ksort($repayment_data);
            $chart_labels = array_keys($repayment_data);
            $chart_datasets[] = [
                'label' => 'Loan Amounts',
                'data' => array_column($repayment_data, 'loan'),
                'borderColor' => '#FF6384',
                'backgroundColor' => 'rgba(255, 99, 132, 0.1)',
                'fill' => false
            ];
            $chart_datasets[] = [
                'label' => 'Repayment Amounts',
                'data' => array_column($repayment_data, 'repayment'),
                'borderColor' => '#36A2EB',
                'backgroundColor' => 'rgba(54, 162, 235, 0.1)',
                'fill' => false
            ];
            break;

        default:
            // Default: loans by status
            $status_totals = [];
            foreach ($loan_data as $loan) {
                $status = $loan['status'] ?: 'Unknown';
                $status_totals[$status] = ($status_totals[$status] ?? 0) + 1;
            }
            
            $chart_labels = array_keys($status_totals);
            $chart_datasets[] = [
                'label' => 'Loan Requests by Status',
                'data' => array_values($status_totals),
                'backgroundColor' => [
                    '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40'
                ]
            ];
    }

    // Calculate summary statistics
    $total_loans = count($loan_data);
    $total_loan_amount = array_sum(array_column($loan_data, 'loan_amount'));
    $total_repayment_amount = array_sum(array_column($loan_data, 'repayment_amount'));
    $avg_loan_amount = $total_loans > 0 ? round($total_loan_amount / $total_loans, 2) : 0;
    $avg_repayment_amount = $total_loans > 0 ? round($total_repayment_amount / $total_loans, 2) : 0;
    
    // Get unique drivers
    $unique_drivers = count(array_unique(array_column($loan_data, 'driver_id')));
    
    // Get unique companies
    $unique_companies = count(array_unique(array_column($loan_data, 'company')));
    
    // Get status distribution
    $status_distribution = [];
    foreach ($loan_data as $loan) {
        $status = $loan['status'] ?: 'Unknown';
        $status_distribution[$status] = ($status_distribution[$status] ?? 0) + 1;
    }
    
    // Get driver distribution
    $driver_distribution = [];
    foreach ($loan_data as $loan) {
        $driver = $loan['driver_id'] ?: 'Unknown';
        $driver_distribution[$driver] = ($driver_distribution[$driver] ?? 0) + 1;
    }
    
    // Get purpose distribution
    $purpose_distribution = [];
    foreach ($loan_data as $loan) {
        $purpose = $loan['loan_purpose'] ?: 'Other';
        $purpose_distribution[$purpose] = ($purpose_distribution[$purpose] ?? 0) + 1;
    }
    
    // Get company distribution
    $company_distribution = [];
    foreach ($loan_data as $loan) {
        $company = $loan['company'] ?: 'Unknown';
        $company_distribution[$company] = ($company_distribution[$company] ?? 0) + 1;
    }

    $result = [
        'success' => true,
        'data' => [
            'loan_requests' => $loan_data,
            'chart' => [
                'labels' => $chart_labels,
                'datasets' => $chart_datasets
            ],
            'summary' => [
                'total_loans' => $total_loans,
                'total_loan_amount' => $total_loan_amount,
                'total_repayment_amount' => $total_repayment_amount,
                'avg_loan_amount' => $avg_loan_amount,
                'avg_repayment_amount' => $avg_repayment_amount,
                'unique_drivers' => $unique_drivers,
                'unique_companies' => $unique_companies,
                'status_distribution' => $status_distribution,
                'driver_distribution' => $driver_distribution,
                'purpose_distribution' => $purpose_distribution,
                'company_distribution' => $company_distribution
            ]
        ]
    ];

    echo json_encode($result);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
