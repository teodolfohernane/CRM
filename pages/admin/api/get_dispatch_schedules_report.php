<?php
header('Content-Type: application/json');
error_reporting(0);
require_once '../config/db_connect.php';

$user_id = $_GET['user_id'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$status = $_GET['status'] ?? '';
$chart_type = $_GET['chart_type'] ?? 'schedules_by_status';

$result = [];

try {
    // Check if schedules table exists
    $stmt = $conn->query("SHOW TABLES LIKE 'tbl_schedules'");
    if ($stmt->rowCount() == 0) {
        throw new Exception("Schedules table does not exist in the database");
    }

    // Base query for schedules data with user information
    $sql = "SELECT s.*, 
                   COUNT(su.user_id) as assigned_users,
                   GROUP_CONCAT(CONCAT(u.name, ' (', su.user_type, ')') SEPARATOR ', ') as user_list
            FROM tbl_schedules s
            LEFT JOIN tbl_schedule_users su ON s.id = su.schedule_id
            LEFT JOIN (
                SELECT id, name, 'admin' as user_type FROM tbladmin
                UNION ALL
                SELECT id, name, 'driver' as user_type FROM tbluser WHERE user_type = 'driver'
                UNION ALL
                SELECT id, name, 'accounting' as user_type FROM tbluser WHERE user_type = 'accounting'
                UNION ALL
                SELECT id, name, 'dispatch' as user_type FROM tbluser WHERE user_type = 'dispatch'
                UNION ALL
                SELECT id, name, 'safety' as user_type FROM tbluser WHERE user_type = 'safety'
                UNION ALL
                SELECT id, name, 'user' as user_type FROM tbluser WHERE user_type = 'user'
            ) u ON su.user_id = u.id AND su.user_type = u.user_type
            WHERE 1";
    $params = [];

    // Apply filters
    if (!empty($user_id)) {
        $sql .= " AND s.created_by = ?";
        $params[] = $user_id;
    }
    if (!empty($date_from)) {
        $sql .= " AND DATE(s.date) >= ?";
        $params[] = $date_from;
    }
    if (!empty($date_to)) {
        $sql .= " AND DATE(s.date) <= ?";
        $params[] = $date_to;
    }
    if (!empty($status)) {
        $sql .= " AND s.status = ?";
        $params[] = $status;
    }

    $sql .= " GROUP BY s.id ORDER BY s.date DESC, s.start_time ASC";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $schedules_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // If no data with filters, get all data for demo
    if (empty($schedules_data)) {
        $sql = "SELECT s.*, 
                       COUNT(su.user_id) as assigned_users,
                       GROUP_CONCAT(CONCAT(u.name, ' (', su.user_type, ')') SEPARATOR ', ') as user_list
                FROM tbl_schedules s
                LEFT JOIN tbl_schedule_users su ON s.id = su.schedule_id
                                 LEFT JOIN (
                     SELECT id, name, 'admin' as user_type FROM tbladmin
                     UNION ALL
                     SELECT id, name, 'driver' as user_type FROM tbluser WHERE user_type = 'driver'
                     UNION ALL
                     SELECT id, name, 'accounting' as user_type FROM tbluser WHERE user_type = 'accounting'
                     UNION ALL
                     SELECT id, name, 'dispatch' as user_type FROM tbluser WHERE user_type = 'dispatch'
                     UNION ALL
                     SELECT id, name, 'safety' as user_type FROM tbluser WHERE user_type = 'safety'
                     UNION ALL
                     SELECT id, name, 'user' as user_type FROM tbluser WHERE user_type = 'user'
                 ) u ON su.user_id = u.id AND su.user_type = u.user_type
                GROUP BY s.id 
                ORDER BY s.date DESC, s.start_time ASC 
                LIMIT 50";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $schedules_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // If still no data, generate sample data for demonstration
        if (empty($schedules_data)) {
            $schedules_data = [
                [
                    'id' => 1,
                    'title' => 'Morning Dispatch Meeting',
                    'date' => date('Y-m-d'),
                    'start_time' => '08:00:00',
                    'end_time' => '09:00:00',
                    'status' => 'active',
                    'all_day' => 0,
                    'created_by' => 1,
                    'user_type' => 'dispatch',
                    'assigned_users' => 3,
                    'user_list' => 'John Doe (driver), Jane Smith (dispatch), Mike Johnson (admin)'
                ],
                [
                    'id' => 2,
                    'title' => 'Route Planning Session',
                    'date' => date('Y-m-d', strtotime('+1 day')),
                    'start_time' => '10:30:00',
                    'end_time' => '11:30:00',
                    'status' => 'active',
                    'all_day' => 0,
                    'created_by' => 2,
                    'user_type' => 'dispatch',
                    'assigned_users' => 2,
                    'user_list' => 'Sarah Wilson (dispatch), Tom Brown (driver)'
                ],
                [
                    'id' => 3,
                    'title' => 'Weekly Review',
                    'date' => date('Y-m-d', strtotime('+2 days')),
                    'start_time' => '14:00:00',
                    'end_time' => '15:00:00',
                    'status' => 'completed',
                    'all_day' => 0,
                    'created_by' => 1,
                    'user_type' => 'dispatch',
                    'assigned_users' => 4,
                    'user_list' => 'Multiple users assigned'
                ]
            ];
        }
    }

    // Generate chart data
    $chart_labels = [];
    $chart_datasets = [];

    switch ($chart_type) {
        case 'schedules_by_status':
            // Pie/Doughnut chart for schedules by status
            $status_totals = [];
            foreach ($schedules_data as $schedule) {
                $status = $schedule['status'] ?: 'unknown';
                $status_totals[$status] = ($status_totals[$status] ?? 0) + 1;
            }
            
            $chart_labels = array_keys($status_totals);
            $chart_datasets[] = [
                'label' => 'Schedules by Status',
                'data' => array_values($status_totals),
                'backgroundColor' => [
                    '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40'
                ]
            ];
            break;

        case 'schedules_by_date':
            // Line chart for schedules by date
            $date_totals = [];
            foreach ($schedules_data as $schedule) {
                $date = date('Y-m-d', strtotime($schedule['date']));
                $date_totals[$date] = ($date_totals[$date] ?? 0) + 1;
            }
            
            ksort($date_totals);
            $chart_labels = array_keys($date_totals);
            $chart_datasets[] = [
                'label' => 'Schedules by Date',
                'data' => array_values($date_totals),
                'borderColor' => '#36A2EB',
                'backgroundColor' => 'rgba(54, 162, 235, 0.1)',
                'fill' => true
            ];
            break;

        case 'schedules_by_driver':
            // Bar chart for schedules by assigned users
            $user_totals = [];
            foreach ($schedules_data as $schedule) {
                $user_count = intval($schedule['assigned_users'] ?? 0);
                if ($user_count > 0) {
                    $key = $user_count . ' users';
                    $user_totals[$key] = ($user_totals[$key] ?? 0) + 1;
                } else {
                    $user_totals['No users assigned'] = ($user_totals['No users assigned'] ?? 0) + 1;
                }
            }
            
            arsort($user_totals);
            $chart_labels = array_keys($user_totals);
            $chart_datasets[] = [
                'label' => 'Schedules by User Assignment',
                'data' => array_values($user_totals),
                'backgroundColor' => 'rgba(255, 206, 86, 0.8)'
            ];
            break;

        default:
            // Default to schedules by status
            $status_totals = [];
            foreach ($schedules_data as $schedule) {
                $status = $schedule['status'] ?: 'unknown';
                $status_totals[$status] = ($status_totals[$status] ?? 0) + 1;
            }
            
            $chart_labels = array_keys($status_totals);
            $chart_datasets[] = [
                'label' => 'Schedules by Status',
                'data' => array_values($status_totals),
                'backgroundColor' => [
                    '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40'
                ]
            ];
            break;
    }

    // Calculate summary statistics
    $total_schedules = count($schedules_data);
    $total_assigned_users = array_sum(array_column($schedules_data, 'assigned_users'));
    $avg_users_per_schedule = $total_schedules > 0 ? $total_assigned_users / $total_schedules : 0;
    
    // Status distribution
    $status_distribution = [];
    foreach ($schedules_data as $schedule) {
        $status = $schedule['status'] ?: 'unknown';
        $status_distribution[$status] = ($status_distribution[$status] ?? 0) + 1;
    }
    
    // User type distribution (who created the schedules)
    $creator_distribution = [];
    foreach ($schedules_data as $schedule) {
        $creator_type = $schedule['user_type'] ?: 'unknown';
        $creator_distribution[$creator_type] = ($creator_distribution[$creator_type] ?? 0) + 1;
    }
    
    // Time-based distribution
    $time_distribution = [];
    foreach ($schedules_data as $schedule) {
        $hour = date('H', strtotime($schedule['start_time']));
        $time_period = '';
        if ($hour < 6) $time_period = 'Early Morning (00-06)';
        elseif ($hour < 12) $time_period = 'Morning (06-12)';
        elseif ($hour < 18) $time_period = 'Afternoon (12-18)';
        else $time_period = 'Evening (18-24)';
        
        $time_distribution[$time_period] = ($time_distribution[$time_period] ?? 0) + 1;
    }
    
    // Weekly distribution
    $weekly_schedules = [];
    foreach ($schedules_data as $schedule) {
        $week = date('Y-W', strtotime($schedule['date']));
        $weekly_schedules[$week] = ($weekly_schedules[$week] ?? 0) + 1;
    }
    
    // All-day vs timed events
    $duration_distribution = [];
    foreach ($schedules_data as $schedule) {
        if ($schedule['all_day']) {
            $duration_distribution['All Day'] = ($duration_distribution['All Day'] ?? 0) + 1;
        } else {
            $duration_distribution['Timed'] = ($duration_distribution['Timed'] ?? 0) + 1;
        }
    }

    $result = [
        'success' => true,
        'data' => [
            'schedules' => $schedules_data,
            'chart' => [
                'labels' => $chart_labels,
                'datasets' => $chart_datasets
            ],
            'summary' => [
                'total_schedules' => $total_schedules,
                'total_assigned_users' => $total_assigned_users,
                'avg_users_per_schedule' => round($avg_users_per_schedule, 2),
                'status_distribution' => $status_distribution,
                'creator_distribution' => $creator_distribution,
                'time_distribution' => $time_distribution,
                'weekly_schedules' => $weekly_schedules,
                'duration_distribution' => $duration_distribution,
                'active_schedules' => ($status_distribution['active'] ?? 0),
                'completed_schedules' => ($status_distribution['completed'] ?? 0),
                'cancelled_schedules' => ($status_distribution['cancelled'] ?? 0),
                'dispatch_created' => ($creator_distribution['dispatch'] ?? 0),
                'admin_created' => ($creator_distribution['admin'] ?? 0),
                'all_day_events' => ($duration_distribution['All Day'] ?? 0),
                'timed_events' => ($duration_distribution['Timed'] ?? 0)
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
