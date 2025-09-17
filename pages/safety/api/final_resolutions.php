<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    if (!$db) {
        throw new Exception('Database connection failed');
    }
} catch(Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Database connection failed: ' . $e->getMessage()]);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'GET') {
    if ($action === 'list') {
        $query = "SELECT fr.*, da.first_name, da.last_name, c.claim_type, c.incident_date, c.claim_amount as original_amount, c.status as claim_status
                  FROM final_resolutions fr
                  LEFT JOIN claims c ON fr.claim_id = c.id
                  LEFT JOIN driver_applications da ON c.driver_id = da.id
                  ORDER BY fr.resolution_date DESC";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $resolutions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'resolutions' => $resolutions]);
    } elseif ($action === 'get') {
        $id = $_GET['id'] ?? null;
        if (!$id) {
            echo json_encode(['success' => false, 'error' => 'Resolution ID required']);
            exit;
        }
        
        $query = "SELECT fr.*, da.first_name, da.last_name, c.claim_type, c.incident_date, c.claim_amount as original_amount
                  FROM final_resolutions fr
                  LEFT JOIN claims c ON fr.claim_id = c.id
                  LEFT JOIN driver_applications da ON c.driver_id = da.id
                  WHERE fr.id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$id]);
        $resolution = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($resolution) {
            echo json_encode(['success' => true, 'resolution' => $resolution]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Resolution not found']);
        }
    } elseif ($action === 'by_claim') {
        $claim_id = $_GET['claim_id'] ?? null;
        if (!$claim_id) {
            echo json_encode(['success' => false, 'error' => 'Claim ID required']);
            exit;
        }
        
        $query = "SELECT fr.*, da.first_name, da.last_name, c.claim_type, c.incident_date, c.claim_amount as original_amount
                  FROM final_resolutions fr
                  LEFT JOIN claims c ON fr.claim_id = c.id
                  LEFT JOIN driver_applications da ON c.driver_id = da.id
                  WHERE fr.claim_id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$claim_id]);
        $resolution = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'resolution' => $resolution]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }
} elseif ($method === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $claim_id = $_POST['claim_id'] ?? null;
        $settlement_amount = $_POST['settlement_amount'] ?? null;
        $preventability = $_POST['preventability'] ?? null;
        $prevention_notes = $_POST['prevention_notes'] ?? '';
        
        if (!$claim_id || !$settlement_amount || !$preventability) {
            echo json_encode(['success' => false, 'error' => 'Missing required fields']);
            exit;
        }
        
        $settlement_docs = '';
        if (isset($_FILES['settlement_docs']) && $_FILES['settlement_docs']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/resolutions/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_extension = pathinfo($_FILES['settlement_docs']['name'], PATHINFO_EXTENSION);
            $filename = 'resolution_' . time() . '_' . $claim_id . '.' . $file_extension;
            $filepath = $upload_dir . $filename;
            
            if (move_uploaded_file($_FILES['settlement_docs']['tmp_name'], $filepath)) {
                $settlement_docs = $filename;
            }
        }
        
        $check_query = "SELECT id FROM final_resolutions WHERE claim_id = ?";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->execute([$claim_id]);
        
        if ($check_stmt->fetch()) {
            echo json_encode(['success' => false, 'error' => 'Resolution already exists for this claim']);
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
        if (!$created_by && !empty($_POST['created_by'])) {
            $created_by = $_POST['created_by'];
            $created_by_name = $_POST['created_by_name'] ?? 'Unknown';
            $created_by_type = $_POST['created_by_type'] ?? null;
        }
        if (!$created_by) {
            echo json_encode(['success' => false, 'error' => 'Missing field: created_by (not found in session or POST)']);
            exit;
        }
        $query = "INSERT INTO final_resolutions (claim_id, settlement_amount, settlement_docs, preventability, prevention_notes, created_by, created_by_name, created_by_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $db->prepare($query);
        $stmt->execute([$claim_id, $settlement_amount, $settlement_docs, $preventability, $prevention_notes, $created_by, $created_by_name, $created_by_type]);
        
        $update_claim_query = "UPDATE claims SET status = 'settled' WHERE id = ?";
        $update_stmt = $db->prepare($update_claim_query);
        $update_stmt->execute([$claim_id]);
        
        echo json_encode(['success' => true, 'message' => 'Resolution created successfully']);
        
    } elseif ($action === 'update') {
        $id = $_POST['id'] ?? null;
        $settlement_amount = $_POST['settlement_amount'] ?? null;
        $preventability = $_POST['preventability'] ?? null;
        $prevention_notes = $_POST['prevention_notes'] ?? '';
        
        if (!$id || !$settlement_amount || !$preventability) {
            echo json_encode(['success' => false, 'error' => 'Missing required fields']);
            exit;
        }
        
        $settlement_docs = '';
        if (isset($_FILES['settlement_docs']) && $_FILES['settlement_docs']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/resolutions/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_extension = pathinfo($_FILES['settlement_docs']['name'], PATHINFO_EXTENSION);
            $filename = 'resolution_' . time() . '_' . $id . '.' . $file_extension;
            $filepath = $upload_dir . $filename;
            
            if (move_uploaded_file($_FILES['settlement_docs']['tmp_name'], $filepath)) {
                $settlement_docs = $filename;
            }
        }
        
        if ($settlement_docs) {
            $query = "UPDATE final_resolutions SET settlement_amount = ?, settlement_docs = ?, preventability = ?, prevention_notes = ? WHERE id = ?";
            $stmt = $db->prepare($query);
            $stmt->execute([$settlement_amount, $settlement_docs, $preventability, $prevention_notes, $id]);
        } else {
            $query = "UPDATE final_resolutions SET settlement_amount = ?, preventability = ?, prevention_notes = ? WHERE id = ?";
            $stmt = $db->prepare($query);
            $stmt->execute([$settlement_amount, $preventability, $prevention_notes, $id]);
        }
        
        echo json_encode(['success' => true, 'message' => 'Resolution updated successfully']);
        
    } elseif ($action === 'delete') {
        $id = $_POST['id'] ?? null;
        if (!$id) {
            echo json_encode(['success' => false, 'error' => 'Resolution ID required']);
            exit;
        }
        
        $get_claim_query = "SELECT claim_id FROM final_resolutions WHERE id = ?";
        $get_stmt = $db->prepare($get_claim_query);
        $get_stmt->execute([$id]);
        $resolution = $get_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($resolution) {
            $query = "DELETE FROM final_resolutions WHERE id = ?";
            $stmt = $db->prepare($query);
            $stmt->execute([$id]);
            
            $update_claim_query = "UPDATE claims SET status = 'in_progress' WHERE id = ?";
            $update_stmt = $db->prepare($update_claim_query);
            $update_stmt->execute([$resolution['claim_id']]);
            
            echo json_encode(['success' => true, 'message' => 'Resolution deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'error' => 'Resolution not found']);
        }
        
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
}
?> 