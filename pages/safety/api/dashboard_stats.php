<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

if($method === 'GET') {
    $period = $_GET['period'] ?? 'month';
    
    switch($period) {
        case 'today':
            $date_condition = "DATE(sa.alert_date) = CURDATE()";
            break;
        case 'week':
            $date_condition = "sa.alert_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
            break;
        case 'year':
            $date_condition = "sa.alert_date >= DATE_SUB(NOW(), INTERVAL 1 YEAR)";
            break;
        default: 
            $date_condition = "sa.alert_date >= DATE_SUB(NOW(), INTERVAL 1 MONTH)";
    }
    
    $severity_query = "SELECT 
                        severity,
                        COUNT(*) as count
                       FROM safety_alerts sa
                       WHERE $date_condition
                       GROUP BY severity";
    $severity_stmt = $db->prepare($severity_query);
    $severity_stmt->execute();
    $severity_stats = $severity_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $type_query = "SELECT 
                    alert_type,
                    COUNT(*) as count
                   FROM safety_alerts sa
                   WHERE $date_condition
                   GROUP BY alert_type
                   ORDER BY count DESC
                   LIMIT 10";
    $type_stmt = $db->prepare($type_query);
    $type_stmt->execute();
    $type_stats = $type_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $summary_query = "SELECT 
                        COUNT(*) as total_violations,
                        SUM(CASE WHEN severity = 'Minor' THEN 1 ELSE 0 END) as minor_count,
                        SUM(CASE WHEN severity = 'Repeat' THEN 1 ELSE 0 END) as repeat_count,
                        SUM(CASE WHEN severity = 'Critical' THEN 1 ELSE 0 END) as critical_count,
                        SUM(CASE WHEN action_taken = 'Training Required' THEN 1 ELSE 0 END) as training_required,
                        SUM(CASE WHEN status = 'Resolved' THEN 1 ELSE 0 END) as resolved_count
                       FROM safety_alerts sa
                       WHERE $date_condition";
    $summary_stmt = $db->prepare($summary_query);
    $summary_stmt->execute();
    $summary_stats = $summary_stmt->fetch(PDO::FETCH_ASSOC);
    
    $response = [
        'severity_stats' => $severity_stats,
        'type_stats' => $type_stats,
        'summary_stats' => $summary_stats,
        'period' => $period
    ];
    
    echo json_encode($response);
} else if ($method === 'GET' && isset($_GET['overview'])) {
    $total_drivers = $db->query("SELECT COUNT(*) FROM drivers WHERE status = 'active'")->fetchColumn();
    $active_vehicles = 0;
    if ($db->query("SHOW TABLES LIKE 'vehicles'")->fetch()) {
        $active_vehicles = $db->query("SELECT COUNT(*) FROM vehicles WHERE status = 'active'")->fetchColumn();
    }
    $safety_alerts = $db->query("SELECT COUNT(*) FROM safety_alerts")->fetchColumn();
    $maintenance_due = 0;
    if ($db->query("SHOW TABLES LIKE 'maintenance'")->fetch()) {
        $maintenance_due = $db->query("SELECT COUNT(*) FROM maintenance WHERE status = 'Due' OR (next_due_date IS NOT NULL AND next_due_date <= CURDATE())")->fetchColumn();
    }
    echo json_encode([
        'total_drivers' => (int)$total_drivers,
        'active_vehicles' => (int)$active_vehicles,
        'safety_alerts' => (int)$safety_alerts,
        'maintenance_due' => (int)$maintenance_due
    ]);
    exit;
} else {
    $total_drivers = $db->query("SELECT COUNT(*) FROM drivers WHERE status = 'active'")->fetchColumn();
    $active_vehicles = 0;
    if ($db->query("SHOW TABLES LIKE 'vehicles'")->fetch()) {
        $active_vehicles = $db->query("SELECT COUNT(*) FROM vehicles WHERE status = 'active'")->fetchColumn();
    }
    $safety_alerts = $db->query("SELECT COUNT(*) FROM safety_alerts")->fetchColumn();
    $maintenance_due = 0;
    if ($db->query("SHOW TABLES LIKE 'maintenance'")->fetch()) {
        $maintenance_due = $db->query("SELECT COUNT(*) FROM maintenance WHERE status = 'Due' OR (next_due_date IS NOT NULL AND next_due_date <= CURDATE())")->fetchColumn();
    }
    echo json_encode([
        'total_drivers' => (int)$total_drivers,
        'active_vehicles' => (int)$active_vehicles,
        'safety_alerts' => (int)$safety_alerts,
        'maintenance_due' => (int)$maintenance_due
    ]);
}
?> 