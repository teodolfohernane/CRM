<?php
session_start();
require_once '../config/database.php';
header('Content-Type: application/json');
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$database = new Database();
$conn = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $where = '';
    $params = [];
    if (!empty($_GET['claim_id'])) {
        $where = 'WHERE pic.claim_id = ?';
        $params[] = intval($_GET['claim_id']);
    }
    $sql = "SELECT pic.*, c.claim_type, da.first_name, da.last_name
            FROM post_incident_checklists pic
            LEFT JOIN claims c ON pic.claim_id = c.id
            LEFT JOIN driver_applications da ON c.driver_id = da.id
            $where
            ORDER BY pic.created_at DESC";
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'checklists' => $rows]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $claim_id = intval($_POST['claim_id'] ?? 0);
    if ($claim_id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid claim ID']);
        exit;
    }
    $fields = [
        'drug_test_completed',
        'vehicle_inspection_completed',
        'driver_interview_completed',
        'safety_training_scheduled',
        'notes',
        'status'
    ];
    $data = [];
    foreach ($fields as $f) {
        $data[$f] = $_POST[$f] ?? ($f === 'notes' ? '' : 0);
    }
    $stmt = $conn->prepare('SELECT id FROM post_incident_checklists WHERE claim_id = ?');
    $stmt->execute([$claim_id]);
    $claim_status_updated = false;
    if ($row = $stmt->fetch()) {
        $sql = 'UPDATE post_incident_checklists SET drug_test_completed=?, vehicle_inspection_completed=?, driver_interview_completed=?, safety_training_scheduled=?, notes=?, status=?, updated_at=NOW() WHERE claim_id=?';
        $result = $conn->prepare($sql)->execute([
            $data['drug_test_completed'],
            $data['vehicle_inspection_completed'],
            $data['driver_interview_completed'],
            $data['safety_training_scheduled'],
            $data['notes'],
            $data['status'],
            $claim_id
        ]);
    } else {
        // Determine created_by, created_by_name, created_by_type: Prefer session, fallback to POST, error if missing
        $created_by = null;
        $created_by_name = null;
        $created_by_type = null;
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
                    $stmt = $conn->prepare("SELECT name FROM tbluser WHERE id = ?");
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
        if (!$created_by && !empty($_POST['created_by'])) {
            $created_by = $_POST['created_by'];
            $created_by_name = $_POST['created_by_name'] ?? 'Unknown';
            $created_by_type = $_POST['created_by_type'] ?? null;
        }
        if (!$created_by) {
            throw new Exception("Missing field: created_by (not found in session or POST)");
        }
        $sql = 'INSERT INTO post_incident_checklists (claim_id, drug_test_completed, vehicle_inspection_completed, driver_interview_completed, safety_training_scheduled, notes, status, created_by, created_by_name, created_by_type, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())';
        $result = $conn->prepare($sql)->execute([
            $claim_id,
            $data['drug_test_completed'],
            $data['vehicle_inspection_completed'],
            $data['driver_interview_completed'],
            $data['safety_training_scheduled'],
            $data['notes'],
            $data['status'],
            $created_by,
            $created_by_name,
            $created_by_type
        ]);
    }
    if ($data['status'] === 'in_progress') {
        $claim_status_updated = $conn->prepare('UPDATE claims SET status = ? WHERE id = ?')->execute(['in_progress', $claim_id]);
    }
    if ($result) {
        echo json_encode([
            'success' => true,
            'status' => $data['status'],
            'claim_status_updated' => $claim_status_updated
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Failed to save checklist.']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'error' => 'Method not allowed']);
exit;