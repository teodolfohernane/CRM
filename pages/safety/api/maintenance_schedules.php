<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

switch($method) {
    case 'GET':
        if (isset($_GET['id'])) {
            $stmt = $db->prepare('SELECT ms.*, u.name as driver_name FROM maintenance_schedules ms LEFT JOIN tbluser u ON ms.driver_id = u.id WHERE ms.id = ?');
            $stmt->execute([$_GET['id']]);
            $schedule = $stmt->fetch(PDO::FETCH_ASSOC);
            echo json_encode($schedule);
        } else {
            $stmt = $db->query('SELECT ms.*, u.name as driver_name FROM maintenance_schedules ms LEFT JOIN tbluser u ON ms.driver_id = u.id ORDER BY ms.next_service_date ASC');
            $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(["success" => true, "schedules" => $schedules]);
        }
        break;
    case 'POST':
        $data = $_POST;
        // Determine created_by, created_by_name, created_by_type: Prefer session, fallback to POST, error if missing
        $created_by = null;
        $created_by_name = null;
        $created_by_type = null;
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        if (isset($_SESSION['user_type'])) {
            $created_by_type = $_SESSION['user_type'];
            $created_by = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? $_SESSION['id'] ?? null;
            
            // For safety users, try multiple session variables for the name
            if ($created_by_type === 'safety') {
                $created_by_name = $_SESSION['user_name'] ?? $_SESSION['admin_name'] ?? 'Unknown';
            } else {
                $created_by_name = $_SESSION['user_name'] ?? $_SESSION['admin_name'] ?? 'Unknown';
            }
            
            // If still unknown, try to fetch from database
            if ($created_by_name === 'Unknown' && $created_by) {
                try {
                    $stmt = $db->prepare("SELECT name FROM tbluser WHERE id = ?");
                    $stmt->execute([$created_by]);
                    $user = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($user && $user['name']) {
                        $created_by_name = $user['name'];
                    }
                } catch (Exception $e) {
                    // Log error but continue with 'Unknown'
                    error_log("Failed to fetch user name from database: " . $e->getMessage());
                }
            }
        }
        if (!$created_by && !empty($data['created_by'])) {
            $created_by = $data['created_by'];
            $created_by_name = $data['created_by_name'] ?? 'Unknown';
            $created_by_type = $data['created_by_type'] ?? null;
        }
        if (!$created_by) {
            echo json_encode(['success' => false, 'error' => 'Missing field: created_by (not found in session or POST)']);
            exit;
        }
        $stmt = $db->prepare('INSERT INTO maintenance_schedules (entity_type, vehicle_id, driver_id, maintenance_type, frequency_value, frequency_unit, last_service_date, next_service_date, notes, status, completed_at, created_by, created_by_name, created_by_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        try {
            $stmt->execute([
                $data['entity_type'] ?? 'ASSET',
                $data['vehicle_id'] ?? null,
                $data['driver_id'] ?? null,
                $data['maintenance_type'] ?? null,
                $data['frequency_value'] ?? null,
                $data['frequency_unit'] ?? null,
                $data['last_service_date'] ?? null,
                $data['next_service_date'] ?? null,
                $data['notes'] ?? null,
                $data['status'] ?? 'Pending',
                $data['completed_at'] ?? null,
                $created_by,
                $created_by_name,
                $created_by_type
            ]);
            echo json_encode(['success' => true, 'id' => $db->lastInsertId()]);
        } catch(PDOException $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;
    case 'PUT':
        parse_str(file_get_contents('php://input'), $data);
        $id = $_GET['id'] ?? null;
        if (!$id) {
            echo json_encode(['success' => false, 'error' => 'ID required']);
            exit;
        }
        // Mark as complete
        if (isset($data['mark_complete']) && $data['mark_complete'] == '1') {
            $stmt = $db->prepare('UPDATE maintenance_schedules SET status = ?, completed_at = NOW() WHERE id = ?');
            try {
                $stmt->execute(['Completed', $id]);
                echo json_encode(['success' => true]);
            } catch(PDOException $e) {
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
        } else {
            // General update
            $stmt = $db->prepare('UPDATE maintenance_schedules SET entity_type = ?, vehicle_id = ?, driver_id = ?, maintenance_type = ?, frequency_value = ?, frequency_unit = ?, last_service_date = ?, next_service_date = ?, notes = ?, status = ?, completed_at = ? WHERE id = ?');
            try {
                $stmt->execute([
                    $data['entity_type'] ?? 'ASSET',
                    $data['vehicle_id'] ?? null,
                    $data['driver_id'] ?? null,
                    $data['maintenance_type'] ?? null,
                    $data['frequency_value'] ?? null,
                    $data['frequency_unit'] ?? null,
                    $data['last_service_date'] ?? null,
                    $data['next_service_date'] ?? null,
                    $data['notes'] ?? null,
                    $data['status'] ?? 'Pending',
                    $data['completed_at'] ?? null,
                    $id
                ]);
                echo json_encode(['success' => true]);
            } catch(PDOException $e) {
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
        }
        break;
    case 'DELETE':
        $id = $_GET['id'] ?? null;
        if (!$id) {
            echo json_encode(['success' => false, 'error' => 'ID required']);
            exit;
        }
        $stmt = $db->prepare('DELETE FROM maintenance_schedules WHERE id = ?');
        try {
            $stmt->execute([$id]);
            echo json_encode(['success' => true]);
        } catch(PDOException $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;
    default:
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Method not allowed']);
} 