<?php
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['_method']) &&
    strtoupper($_POST['_method']) === 'PUT'
) {
    $_SERVER['REQUEST_METHOD'] = 'PUT';
}

$method = $_SERVER['REQUEST_METHOD'];

header('Content-Type: application/json');

switch ($method) {
    case 'GET':
        if (isset($_GET['id'])) {
            $stmt = $db->prepare('SELECT i.id, i.vehicle_id, i.driver_name, u.name as driver_name, i.inspection_type, i.inspection_date, i.inspector_name, i.status, i.findings, i.created_at FROM inspections i LEFT JOIN tbluser u ON i.driver_name = u.id WHERE i.id = ?');
            $stmt->execute([$_GET['id']]);
            $inspection = $stmt->fetch(PDO::FETCH_ASSOC);
            echo json_encode($inspection);
        } else {
            $statusFilter = isset($_GET['status']) ? $_GET['status'] : null;
            if ($statusFilter) {
                $stmt = $db->prepare('SELECT i.id, i.vehicle_id, i.driver_name, u.name as driver_name, i.inspection_type, i.inspection_date, i.inspector_name, i.status, i.findings, i.created_at FROM inspections i LEFT JOIN tbluser u ON i.driver_name = u.id WHERE i.status = ? ORDER BY i.inspection_date DESC');
                $stmt->execute([$statusFilter]);
            } else {
                $stmt = $db->query('SELECT i.id, i.vehicle_id, i.driver_name, u.name as driver_name, i.inspection_type, i.inspection_date, i.inspector_name, i.status, i.findings, i.created_at FROM inspections i LEFT JOIN tbluser u ON i.driver_name = u.id ORDER BY i.inspection_date DESC');
            }
            $inspections = $statusFilter ? $stmt->fetchAll(PDO::FETCH_ASSOC) : $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(["success" => true, "inspections" => $inspections]);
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
        $stmt = $db->prepare('INSERT INTO inspections (vehicle_id, driver_name, inspection_type, inspection_date, inspector_name, status, findings, created_by, created_by_name, created_by_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        try {
            $stmt->execute([
                $data['vehicle_id'],
                $data['driver_name'],
                $data['inspection_type'],
                $data['inspection_date'],
                $data['inspector_name'],
                $data['status'],
                $data['findings'] ?? null,
                $created_by,
                $created_by_name,
                $created_by_type
            ]);
            echo json_encode(['success' => true, 'id' => $db->lastInsertId()]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;
    case 'DELETE':
        if (!isset($_GET['id'])) {
            echo json_encode(['success' => false, 'error' => 'Missing id']);
            exit;
        }
        $stmt = $db->prepare('DELETE FROM inspections WHERE id = ?');
        try {
            $stmt->execute([$_GET['id']]);
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;
    case 'PUT':
        if (!isset($_GET['id'])) {
            echo json_encode(['success' => false, 'error' => 'Missing id']);
            exit;
        }
        $id = $_GET['id'];
        $data = $_POST;
        if (empty($data)) {
            $data = json_decode(file_get_contents('php://input'), true);
        }
        $fields = [];
        $params = [];
        if (isset($data['vehicle_id'])) { $fields[] = 'vehicle_id = ?'; $params[] = $data['vehicle_id']; }
        if (isset($data['inspection_type'])) { $fields[] = 'inspection_type = ?'; $params[] = $data['inspection_type']; }
        if (isset($data['inspection_date'])) { $fields[] = 'inspection_date = ?'; $params[] = $data['inspection_date']; }
        if (isset($data['inspector_name'])) { $fields[] = 'inspector_name = ?'; $params[] = $data['inspector_name']; }
        if (isset($data['status'])) { $fields[] = 'status = ?'; $params[] = $data['status']; }
        if (isset($data['findings'])) { $fields[] = 'findings = ?'; $params[] = $data['findings']; }
        if (isset($data['driver_name'])) { $fields[] = 'driver_name = ?'; $params[] = $data['driver_name']; }
        if (count($fields) > 0) {
            $params[] = $id;
            $sql = 'UPDATE inspections SET ' . implode(', ', $fields) . ' WHERE id = ?';
            $stmt = $db->prepare($sql);
            try {
                $stmt->execute($params);
                echo json_encode(['success' => true]);
            } catch (PDOException $e) {
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
        } else {
            echo json_encode(['success' => false, 'error' => 'No fields to update']);
        }
        break;
    default:
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Method not allowed']);
} 