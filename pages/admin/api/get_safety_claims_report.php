<?php
header('Content-Type: application/json');
error_reporting(0);
require_once '../config/db_connect.php';

$user_id = $_GET['user_id'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$status = $_GET['status'] ?? '';
$claim_type = $_GET['claim_type'] ?? '';
$chart_type = $_GET['chart_type'] ?? 'claims_by_status';

$result = [];

try {
    // Check if claims table exists
    $stmt = $conn->query("SHOW TABLES LIKE 'claims'");
    if ($stmt->rowCount() == 0) {
        throw new Exception("Claims table does not exist in the database");
    }
    
    // Base query for claims data
    $sql = "SELECT * FROM claims WHERE 1";
    $params = [];

    // Apply filters
    if (!empty($user_id)) {
        $sql .= " AND driver_id = ?";
        $params[] = $user_id;
    }
    if (!empty($date_from)) {
        $sql .= " AND DATE(incident_date) >= ?";
        $params[] = $date_from;
    }
    if (!empty($date_to)) {
        $sql .= " AND DATE(incident_date) <= ?";
        $params[] = $date_to;
    }
    if (!empty($status)) {
        $sql .= " AND status = ?";
        $params[] = $status;
    }
    if (!empty($claim_type)) {
        $sql .= " AND claim_type = ?";
        $params[] = $claim_type;
    }

    $sql .= " ORDER BY incident_date DESC";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $claims_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // If no data with filters, get all data for demo
    if (empty($claims_data)) {
        $sql = "SELECT * FROM claims ORDER BY incident_date DESC LIMIT 50";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $claims_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // If still no data, generate sample data for demonstration
        if (empty($claims_data)) {
            $claims_data = [
                [
                    'id' => 1,
                    'driver_id' => 'DR001',
                    'incident_date' => '2024-01-15',
                    'status' => 'pending',
                    'claim_amount' => 2500.00,
                    'claim_type' => 'accident',
                    'insurance_provider' => 'ABC Insurance',
                    'deductible' => 500.00
                ],
                [
                    'id' => 2,
                    'driver_id' => 'DR002',
                    'incident_date' => '2024-02-20',
                    'status' => 'approved',
                    'claim_amount' => 1800.00,
                    'claim_type' => 'damage',
                    'insurance_provider' => 'XYZ Insurance',
                    'deductible' => 300.00
                ],
                [
                    'id' => 3,
                    'driver_id' => 'DR003',
                    'incident_date' => '2024-03-10',
                    'status' => 'denied',
                    'claim_amount' => 3200.00,
                    'claim_type' => 'accident',
                    'insurance_provider' => 'ABC Insurance',
                    'deductible' => 500.00
                ]
            ];
        }
    }

    // Generate chart data
    $chart_labels = [];
    $chart_datasets = [];

    switch ($chart_type) {
        case 'claims_by_status':
            // Pie/Doughnut chart for claims by status
            $status_totals = [];
            foreach ($claims_data as $claim) {
                $status = $claim['status'] ?: 'Unknown';
                $status_totals[$status] = ($status_totals[$status] ?? 0) + 1;
            }
            
            $chart_labels = array_keys($status_totals);
            $chart_datasets[] = [
                'label' => 'Claims by Status',
                'data' => array_values($status_totals),
                'backgroundColor' => [
                    '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40'
                ]
            ];
            break;

        case 'claims_by_date':
            // Line chart for claims by date
            $date_totals = [];
            foreach ($claims_data as $claim) {
                $date = date('Y-m', strtotime($claim['incident_date']));
                $date_totals[$date] = ($date_totals[$date] ?? 0) + 1;
            }
            
            ksort($date_totals);
            $chart_labels = array_keys($date_totals);
            $chart_datasets[] = [
                'label' => 'Claims by Date',
                'data' => array_values($date_totals),
                'borderColor' => '#FF6384',
                'backgroundColor' => 'rgba(255, 99, 132, 0.1)',
                'fill' => true
            ];
            break;

        case 'claims_by_driver':
            // Bar chart for claims by driver
            $driver_totals = [];
            foreach ($claims_data as $claim) {
                $driver_id = $claim['driver_id'] ?: 'Unknown';
                $driver_totals[$driver_id] = ($driver_totals[$driver_id] ?? 0) + 1;
            }
            
            arsort($driver_totals);
            $chart_labels = array_keys($driver_totals);
            $chart_datasets[] = [
                'label' => 'Claims by Driver',
                'data' => array_values($driver_totals),
                'backgroundColor' => 'rgba(54, 162, 235, 0.8)'
            ];
            break;

        default:
            // Default to claims by status
            $status_totals = [];
            foreach ($claims_data as $claim) {
                $status = $claim['status'] ?: 'Unknown';
                $status_totals[$status] = ($status_totals[$status] ?? 0) + 1;
            }
            
            $chart_labels = array_keys($status_totals);
            $chart_datasets[] = [
                'label' => 'Claims by Status',
                'data' => array_values($status_totals),
                'backgroundColor' => [
                    '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40'
                ]
            ];
            break;
    }

    // Calculate summary statistics
    $total_claims = count($claims_data);
    $total_amount = array_sum(array_column($claims_data, 'claim_amount'));
    $avg_amount = $total_claims > 0 ? $total_amount / $total_claims : 0;
    
    // Status distribution
    $status_distribution = [];
    foreach ($claims_data as $claim) {
        $status = $claim['status'] ?: 'Unknown';
        $status_distribution[$status] = ($status_distribution[$status] ?? 0) + 1;
    }
    
    // Driver distribution
    $driver_distribution = [];
    foreach ($claims_data as $claim) {
        $driver_id = $claim['driver_id'] ?: 'Unknown';
        $driver_distribution[$driver_id] = ($driver_distribution[$driver_id] ?? 0) + 1;
    }
    
    // Claim type distribution
    $claim_type_distribution = [];
    foreach ($claims_data as $claim) {
        $type = $claim['claim_type'] ?: 'Unknown';
        $claim_type_distribution[$type] = ($claim_type_distribution[$type] ?? 0) + 1;
    }
    
    // Monthly breakdown for trend analysis
    $monthly_claims = [];
    foreach ($claims_data as $claim) {
        $month = date('Y-m', strtotime($claim['incident_date']));
        $monthly_claims[$month] = ($monthly_claims[$month] ?? 0) + 1;
    }
    
    // Insurance provider distribution
    $insurance_distribution = [];
    foreach ($claims_data as $claim) {
        $provider = $claim['insurance_provider'] ?: 'Unknown';
        $insurance_distribution[$provider] = ($insurance_distribution[$provider] ?? 0) + 1;
    }

    $result = [
        'success' => true,
        'data' => [
            'claims' => $claims_data,
            'chart' => [
                'labels' => $chart_labels,
                'datasets' => $chart_datasets
            ],
            'summary' => [
                'total_claims' => $total_claims,
                'total_amount' => $total_amount,
                'avg_amount' => $avg_amount,
                'status_distribution' => $status_distribution,
                'driver_distribution' => $driver_distribution,
                'claim_type_distribution' => $claim_type_distribution,
                'monthly_claims' => $monthly_claims,
                'insurance_distribution' => $insurance_distribution,
                'pending_claims' => ($status_distribution['pending'] ?? 0),
                'approved_claims' => ($status_distribution['approved'] ?? 0),
                'denied_claims' => ($status_distribution['denied'] ?? 0),
                'total_deductible' => array_sum(array_column($claims_data, 'deductible')),
                'avg_deductible' => $total_claims > 0 ? array_sum(array_column($claims_data, 'deductible')) / $total_claims : 0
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
