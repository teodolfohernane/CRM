<?php
header('Content-Type: application/json');
error_reporting(0);
require_once '../config/db_connect.php';

$user_id = $_GET['user_id'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$lead_id = $_GET['lead_id'] ?? '';
$viewed_status = $_GET['viewed_status'] ?? '';
$chart_type = $_GET['chart_type'] ?? 'bar';

$result = [];

try {
    // Base query for followups data
    $sql = "SELECT lf.*, lf.lead_name, lf.contact AS lead_contact, l.email AS lead_email, l.status AS lead_status
            FROM lead_followups lf 
            LEFT JOIN leads l ON lf.lead_id = l.id 
            WHERE 1";
    $params = [];

    // Apply filters
    if ($user_id) {
        $sql .= " AND l.created_by = ?";
        $params[] = $user_id;
    }
    if ($date_from) {
        $sql .= " AND DATE(lf.created_at) >= ?";
        $params[] = $date_from;
    }
    if ($date_to) {
        $sql .= " AND DATE(lf.created_at) <= ?";
        $params[] = $date_to;
    }
    if ($lead_id) {
        $sql .= " AND lf.lead_id = ?";
        $params[] = $lead_id;
    }
    if ($viewed_status !== '') {
        $sql .= " AND lf.viewed = ?";
        $params[] = $viewed_status;
    }

    $sql .= " ORDER BY lf.followup_date DESC, lf.created_at DESC";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $followups_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Generate chart data based on chart type
    $chart_data = [];
    $chart_labels = [];
    $chart_datasets = [];

    switch ($chart_type) {
        case 'followup_trend':
            // Line/Bar chart for followup trend over time
            $daily_counts = [];
            foreach ($followups_data as $followup) {
                $date = date('Y-m-d', strtotime($followup['created_at']));
                $daily_counts[$date] = ($daily_counts[$date] ?? 0) + 1;
            }
            
            ksort($daily_counts);
            $chart_labels = array_keys($daily_counts);
            $chart_datasets[] = [
                'label' => 'Followups per Day',
                'data' => array_values($daily_counts),
                'borderColor' => '#FF6384',
                'backgroundColor' => 'rgba(255, 99, 132, 0.1)',
                'fill' => true
            ];
            break;

        case 'viewed_vs_unviewed':
            // Pie/Doughnut chart for viewed vs unviewed followups
            $viewed_count = count(array_filter($followups_data, fn($f) => $f['viewed'] == 1));
            $unviewed_count = count($followups_data) - $viewed_count;
            
            $chart_labels = ['Viewed', 'Unviewed'];
            $chart_datasets[] = [
                'label' => 'Followup Status',
                'data' => [$viewed_count, $unviewed_count],
                'backgroundColor' => ['#4BC0C0', '#FF6384']
            ];
            break;

        case 'lead_followup_count':
            // Bar chart showing followup count per lead
            $lead_followup_counts = [];
            foreach ($followups_data as $followup) {
                $lead_name = $followup['lead_name'] ?: 'Unknown Lead';
                $lead_followup_counts[$lead_name] = ($lead_followup_counts[$lead_name] ?? 0) + 1;
            }
            
            arsort($lead_followup_counts);
            $chart_labels = array_keys($lead_followup_counts);
            $chart_datasets[] = [
                'label' => 'Followups per Lead',
                'data' => array_values($lead_followup_counts),
                'backgroundColor' => 'rgba(54, 162, 235, 0.8)'
            ];
            break;

        case 'followup_schedule':
            // Bar chart for followups scheduled by date
            $scheduled_counts = [];
            foreach ($followups_data as $followup) {
                if ($followup['followup_date']) {
                    $date = date('Y-m-d', strtotime($followup['followup_date']));
                    $scheduled_counts[$date] = ($scheduled_counts[$date] ?? 0) + 1;
                }
            }
            
            ksort($scheduled_counts);
            $chart_labels = array_keys($scheduled_counts);
            $chart_datasets[] = [
                'label' => 'Scheduled Followups',
                'data' => array_values($scheduled_counts),
                'backgroundColor' => 'rgba(255, 206, 86, 0.8)'
            ];
            break;

        case 'lead_status_followups':
            // Bar chart for followups by lead status
            $status_followup_counts = [];
            foreach ($followups_data as $followup) {
                $status = $followup['lead_status'] ?: 'unknown';
                $status_followup_counts[$status] = ($status_followup_counts[$status] ?? 0) + 1;
            }
            
            $chart_labels = array_keys($status_followup_counts);
            $chart_datasets[] = [
                'label' => 'Followups by Lead Status',
                'data' => array_values($status_followup_counts),
                'backgroundColor' => [
                    '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF'
                ]
            ];
            break;

        default:
            // Default: viewed vs unviewed
            $viewed_count = count(array_filter($followups_data, fn($f) => $f['viewed'] == 1));
            $unviewed_count = count($followups_data) - $viewed_count;
            
            $chart_labels = ['Viewed', 'Unviewed'];
            $chart_datasets[] = [
                'label' => 'Followup Status',
                'data' => [$viewed_count, $unviewed_count],
                'backgroundColor' => ['#4BC0C0', '#FF6384']
            ];
    }

    // Calculate summary statistics
    $total_followups = count($followups_data);
    $viewed_followups = count(array_filter($followups_data, fn($f) => $f['viewed'] == 1));
    $unviewed_followups = $total_followups - $viewed_followups;
    $scheduled_followups = count(array_filter($followups_data, fn($f) => $f['followup_date']));
    $unique_leads = count(array_unique(array_column($followups_data, 'lead_id')));

    // Calculate followups per lead distribution
    $followups_per_lead = [];
    foreach ($followups_data as $followup) {
        $lead_id = $followup['lead_id'];
        $followups_per_lead[$lead_id] = ($followups_per_lead[$lead_id] ?? 0) + 1;
    }
    
    $single_followup = count(array_filter($followups_per_lead, fn($count) => $count == 1));
    $multiple_followups = count(array_filter($followups_per_lead, fn($count) => $count >= 2 && $count <= 3));
    $many_followups = count(array_filter($followups_per_lead, fn($count) => $count >= 4));

    $result = [
        'success' => true,
        'data' => [
            'followups' => $followups_data,
            'chart' => [
                'labels' => $chart_labels,
                'datasets' => $chart_datasets
            ],
            'summary' => [
                'total_followups' => $total_followups,
                'viewed_followups' => $viewed_followups,
                'unviewed_followups' => $unviewed_followups,
                'scheduled_followups' => $scheduled_followups,
                'unique_leads' => $unique_leads,
                'view_rate' => $total_followups > 0 ? round(($viewed_followups / $total_followups) * 100, 2) : 0,
                'avg_followups_per_lead' => $unique_leads > 0 ? round($total_followups / $unique_leads, 2) : 0,
                'single_followup' => $single_followup,
                'multiple_followups' => $multiple_followups,
                'many_followups' => $many_followups
            ]
        ]
    ];

    echo json_encode($result);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
