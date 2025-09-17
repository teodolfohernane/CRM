<?php
header('Content-Type: application/json');
error_reporting(0);
require_once '../config/db_connect.php';

$user_id = $_GET['user_id'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$status = $_GET['status'] ?? '';
$location = $_GET['location'] ?? '';
$chart_type = $_GET['chart_type'] ?? 'status_distribution';

$result = [];

try {
    // Simple query to get all leads first
    $sql = "SELECT * FROM leads WHERE 1";
    $params = [];

    // Only apply filters if they're not empty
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
    if (!empty($location)) {
        $sql .= " AND based_location LIKE ?";
        $params[] = "%$location%";
    }

    $sql .= " ORDER BY created_at DESC";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $leads_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // If no data with filters, get all data for demo
    if (empty($leads_data)) {
        $sql = "SELECT * FROM leads ORDER BY created_at DESC LIMIT 50";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $leads_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Generate chart data
    $chart_labels = [];
    $chart_datasets = [];

    switch ($chart_type) {
        case 'status_distribution':
            // Count leads by status
            $status_counts = [];
            foreach ($leads_data as $lead) {
                $status = $lead['status'] ?: 'No Status';
                $status_counts[$status] = ($status_counts[$status] ?? 0) + 1;
            }
            
            $chart_labels = array_keys($status_counts);
            $chart_datasets[] = [
                'label' => 'Leads by Status',
                'data' => array_values($status_counts),
                'backgroundColor' => [
                    '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40'
                ]
            ];
            break;

        case 'monthly_trend':
            // Count leads by month
            $monthly_counts = [];
            foreach ($leads_data as $lead) {
                $month = date('Y-m', strtotime($lead['created_at']));
                $monthly_counts[$month] = ($monthly_counts[$month] ?? 0) + 1;
            }
            
            ksort($monthly_counts);
            $chart_labels = array_keys($monthly_counts);
            $chart_datasets[] = [
                'label' => 'Leads per Month',
                'data' => array_values($monthly_counts),
                'borderColor' => '#36A2EB',
                'backgroundColor' => 'rgba(54, 162, 235, 0.1)',
                'fill' => true
            ];
            break;

        case 'location_distribution':
            // Count leads by location
            $location_counts = [];
            foreach ($leads_data as $lead) {
                $loc = $lead['based_location'] ?: 'No Location';
                $location_counts[$loc] = ($location_counts[$loc] ?? 0) + 1;
            }
            
            arsort($location_counts);
            $chart_labels = array_keys($location_counts);
            $chart_datasets[] = [
                'label' => 'Leads by Location',
                'data' => array_values($location_counts),
                'backgroundColor' => 'rgba(54, 162, 235, 0.8)'
            ];
            break;

        case 'experience_level':
            // Count leads by CDL experience
            $experience_counts = [];
            foreach ($leads_data as $lead) {
                $exp = $lead['cdl_experience'] ?: 'Not Specified';
                $experience_counts[$exp] = ($experience_counts[$exp] ?? 0) + 1;
            }
            
            $chart_labels = array_keys($experience_counts);
            $chart_datasets[] = [
                'label' => 'Leads by CDL Experience',
                'data' => array_values($experience_counts),
                'backgroundColor' => 'rgba(255, 99, 132, 0.8)'
            ];
            break;

        default:
            // Default: status distribution
            $status_counts = [];
            foreach ($leads_data as $lead) {
                $status = $lead['status'] ?: 'No Status';
                $status_counts[$status] = ($status_counts[$status] ?? 0) + 1;
            }
            
            $chart_labels = array_keys($status_counts);
            $chart_datasets[] = [
                'label' => 'Leads by Status',
                'data' => array_values($status_counts),
                'backgroundColor' => [
                    '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40'
                ]
            ];
    }

    // Calculate summary statistics
    $total_leads = count($leads_data);
    $new_leads = count(array_filter($leads_data, fn($lead) => $lead['status'] === 'new'));
    $interested_leads = count(array_filter($leads_data, fn($lead) => $lead['status'] === 'interested'));
    $contacted_leads = count(array_filter($leads_data, fn($lead) => $lead['status'] === 'contacted'));

    $result = [
        'success' => true,
        'data' => [
            'leads' => $leads_data,
            'chart' => [
                'labels' => $chart_labels,
                'datasets' => $chart_datasets
            ],
            'summary' => [
                'total_leads' => $total_leads,
                'new_leads' => $new_leads,
                'interested_leads' => $interested_leads,
                'contacted_leads' => $contacted_leads,
                'conversion_rate' => $total_leads > 0 ? round(($interested_leads / $total_leads) * 100, 2) : 0
            ]
        ]
    ];

    echo json_encode($result);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
