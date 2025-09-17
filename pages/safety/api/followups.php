<?php
require_once '../config/database.php';
header('Content-Type: application/json');
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$database = new Database();
$conn = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $sql = "SELECT f.*, c.claim_type, da.first_name, da.last_name 
            FROM followups f 
            LEFT JOIN claims c ON f.claim_id = c.id 
            LEFT JOIN driver_applications da ON c.driver_id = da.id 
            ORDER BY f.due_date ASC, f.created_at DESC";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $followups = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'followups' => $followups]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    $required = ['claim_id', 'followup_type', 'due_date', 'notes'];
    $missing = array_filter($required, fn($f) => !isset($_POST[$f]) || empty($_POST[$f]));
    
    if ($missing) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Missing required fields: ' . implode(', ', $missing)]);
        exit;
    }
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
    $stmt = $conn->prepare("INSERT INTO followups (claim_id, followup_type, due_date, notes, status, created_by, created_by_name, created_by_type, created_at) VALUES (?, ?, ?, ?, 'pending', ?, ?, ?, NOW())");
    $result = $stmt->execute([
        intval($_POST['claim_id']),
        $_POST['followup_type'],
        $_POST['due_date'],
        $_POST['notes'],
        $created_by,
        $created_by_name,
        $created_by_type
    ]);

    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Follow-up created successfully']);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Failed to create follow-up']);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    $followup_id = intval($_POST['followup_id'] ?? 0);
    $status = $_POST['status'] ?? '';
    
    if ($followup_id <= 0 || empty($status)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid follow-up ID or status']);
        exit;
    }

    $stmt = $conn->prepare("UPDATE followups SET status = ?, updated_at = NOW() WHERE id = ?");
    $result = $stmt->execute([$status, $followup_id]);

    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Follow-up status updated']);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Failed to update follow-up']);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $followup_id = intval($_POST['followup_id'] ?? 0);
    
    if ($followup_id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid follow-up ID']);
        exit;
    }

    $stmt = $conn->prepare("DELETE FROM followups WHERE id = ?");
    $result = $stmt->execute([$followup_id]);

    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Follow-up deleted successfully']);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Failed to delete follow-up']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'error' => 'Method not allowed']);
exit;