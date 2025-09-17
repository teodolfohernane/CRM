<?php
header('Content-Type: application/json');
error_reporting(0);
require_once '../config/db_connect.php';

$user_id = $_GET['user_id'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$status = $_GET['status'] ?? '';
$chart_type = $_GET['chart_type'] ?? 'loans_by_status';

$result = [];

try {
    // Base query for loans data
    $sql = "SELECT * FROM tblloans WHERE 1";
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
    $loans_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // If no data with filters, get all data for demo
    if (empty($loans_data)) {
        $sql = "SELECT * FROM tblloans ORDER BY created_at DESC LIMIT 50";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $loans_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Generate chart data
    $chart_labels = [];
    $chart_datasets = [];

    switch ($chart_type) {
        case 'loans_by_status':
            // Pie/Doughnut chart for loan status
            $status_totals = [];
            foreach ($loans_data as $loan) {
                $status = $loan['status'] ?: 'Unknown';
                $status_totals[$status] = ($status_totals[$status] ?? 0) + $loan['loan_amount'];
            }
            
            $chart_labels = array_keys($status_totals);
            $chart_datasets[] = [
                'label' => 'Loans by Status',
                'data' => array_values($status_totals),
                'backgroundColor' => [
                    '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40'
                ]
            ];
            break;

        case 'monthly_loans':
            // Line chart for monthly loan amounts
            $monthly_totals = [];
            foreach ($loans_data as $loan) {
                $month = date('Y-m', strtotime($loan['created_at']));
                $monthly_totals[$month] = ($monthly_totals[$month] ?? 0) + $loan['loan_amount'];
            }
            
            ksort($monthly_totals);
            $chart_labels = array_keys($monthly_totals);
            $chart_datasets[] = [
                'label' => 'Monthly Loan Amounts',
                'data' => array_values($monthly_totals),
                'borderColor' => '#FF6384',
                'backgroundColor' => 'rgba(255, 99, 132, 0.1)',
                'fill' => true
            ];
            break;

        case 'loan_purpose':
            // Bar chart for loans by purpose
            $purpose_totals = [];
            foreach ($loans_data as $loan) {
                $purpose = $loan['purpose'] ?: 'Other';
                $purpose_totals[$purpose] = ($purpose_totals[$purpose] ?? 0) + $loan['loan_amount'];
            }
            
            arsort($purpose_totals);
            $chart_labels = array_keys($purpose_totals);
            $chart_datasets[] = [
                'label' => 'Loans by Purpose',
                'data' => array_values($purpose_totals),
                'backgroundColor' => 'rgba(54, 162, 235, 0.8)'
            ];
            break;

        case 'interest_rates':
            // Bar chart for loans by interest rate ranges
            $rate_ranges = [
                '0-5%' => 0,
                '5-10%' => 0,
                '10-15%' => 0,
                '15-20%' => 0,
                '20%+' => 0
            ];
            
            foreach ($loans_data as $loan) {
                $rate = $loan['interest_rate'] ?? 0;
                if ($rate <= 5) {
                    $rate_ranges['0-5%'] += $loan['loan_amount'];
                } elseif ($rate <= 10) {
                    $rate_ranges['5-10%'] += $loan['loan_amount'];
                } elseif ($rate <= 15) {
                    $rate_ranges['10-15%'] += $loan['loan_amount'];
                } elseif ($rate <= 20) {
                    $rate_ranges['15-20%'] += $loan['loan_amount'];
                } else {
                    $rate_ranges['20%+'] += $loan['loan_amount'];
                }
            }
            
            $chart_labels = array_keys($rate_ranges);
            $chart_datasets[] = [
                'label' => 'Loans by Interest Rate',
                'data' => array_values($rate_ranges),
                'backgroundColor' => 'rgba(255, 206, 86, 0.8)'
            ];
            break;

        case 'loan_vs_payback':
            // Line chart comparing loan amount vs payback amount
            $loan_data = [];
            foreach ($loans_data as $loan) {
                $month = date('Y-m', strtotime($loan['created_at']));
                if (!isset($loan_data[$month])) {
                    $loan_data[$month] = ['loan' => 0, 'payback' => 0];
                }
                $loan_data[$month]['loan'] += $loan['loan_amount'];
                $loan_data[$month]['payback'] += $loan['payback_amount'];
            }
            
            ksort($loan_data);
            $chart_labels = array_keys($loan_data);
            $chart_datasets[] = [
                'label' => 'Loan Amount',
                'data' => array_column($loan_data, 'loan'),
                'borderColor' => '#FF6384',
                'backgroundColor' => 'rgba(255, 99, 132, 0.1)',
                'fill' => false
            ];
            $chart_datasets[] = [
                'label' => 'Payback Amount',
                'data' => array_column($loan_data, 'payback'),
                'borderColor' => '#36A2EB',
                'backgroundColor' => 'rgba(54, 162, 235, 0.1)',
                'fill' => false
            ];
            break;

        default:
            // Default: loans by status
            $status_totals = [];
            foreach ($loans_data as $loan) {
                $status = $loan['status'] ?: 'Unknown';
                $status_totals[$status] = ($status_totals[$status] ?? 0) + $loan['loan_amount'];
            }
            
            $chart_labels = array_keys($status_totals);
            $chart_datasets[] = [
                'label' => 'Loans by Status',
                'data' => array_values($status_totals),
                'backgroundColor' => [
                    '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40'
                ]
            ];
    }

    // Calculate summary statistics
    $total_loans = count($loans_data);
    $total_loan_amount = array_sum(array_column($loans_data, 'loan_amount'));
    $total_payback_amount = array_sum(array_column($loans_data, 'payback_amount'));
    $total_interest_amount = array_sum(array_column($loans_data, 'interest_amount'));
    
    // Get unique drivers
    $unique_drivers = count(array_unique(array_column($loans_data, 'driver_id')));
    
    // Get average loan amount
    $avg_loan_amount = $total_loans > 0 ? round($total_loan_amount / $total_loans, 2) : 0;
    
    // Get status distribution
    $status_distribution = [];
    foreach ($loans_data as $loan) {
        $status = $loan['status'] ?: 'Unknown';
        $status_distribution[$status] = ($status_distribution[$status] ?? 0) + 1;
    }
    
    // Get purpose distribution
    $purpose_distribution = [];
    foreach ($loans_data as $loan) {
        $purpose = $loan['purpose'] ?: 'Other';
        $purpose_distribution[$purpose] = ($purpose_distribution[$purpose] ?? 0) + 1;
    }

    $result = [
        'success' => true,
        'data' => [
            'loans' => $loans_data,
            'chart' => [
                'labels' => $chart_labels,
                'datasets' => $chart_datasets
            ],
            'summary' => [
                'total_loans' => $total_loans,
                'total_loan_amount' => $total_loan_amount,
                'total_payback_amount' => $total_payback_amount,
                'total_interest_amount' => $total_interest_amount,
                'unique_drivers' => $unique_drivers,
                'avg_loan_amount' => $avg_loan_amount,
                'status_distribution' => $status_distribution,
                'purpose_distribution' => $purpose_distribution
            ]
        ]
    ];

    echo json_encode($result);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
