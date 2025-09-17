<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$upload_dir = '../uploads/driver_safety_files/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

$method = $_SERVER['REQUEST_METHOD'];

function error($msg) {
    echo json_encode(['success' => false, 'error' => $msg]);
    exit;
}

if ($method === 'GET') {
    // List all driver safety files
    $query = "SELECT dsf.*, u.name as driver_name, u.id as driver_number FROM driver_safety_files dsf LEFT JOIN tbluser u ON dsf.driver_id = u.id ORDER BY dsf.uploaded_at DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $files = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'files' => $files]);
    exit;
}

if ($method === 'POST' && isset($_GET['id'])) {
    // Update driver safety file
    $id = $_GET['id'];
    $driver_id = $_POST['driver_id'] ?? null;
    $file_type = $_POST['file_type'] ?? null;
    $notes = $_POST['notes'] ?? null;
    if (!$id || !$driver_id || !$file_type) error('Missing required fields');

    // Get current file name
    $stmt = $db->prepare('SELECT file_name FROM driver_safety_files WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $current_file = $row ? $row['file_name'] : null;
    $new_file_name = $current_file;
    $original_name = null;

    if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
        $original_name = basename($_FILES['file']['name']);
        $ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
        $allowed_exts = ['pdf','doc','docx','jpg','jpeg','png','gif','mp4','mov','avi','wmv','mkv'];
        $allowed_mimes = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'image/jpeg','image/png','image/gif',
            'video/mp4','video/quicktime','video/x-msvideo','video/x-ms-wmv','video/x-matroska'
        ];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $_FILES['file']['tmp_name']);
        finfo_close($finfo);
        if (!in_array($ext, $allowed_exts) || !in_array($mime, $allowed_mimes)) {
            error('Invalid file type. Allowed: doc, docx, pdf, images, videos');
        }
        $new_file_name = 'driversafety_' . uniqid() . '.' . $ext;
        $target_path = $upload_dir . $new_file_name;
        if (!move_uploaded_file($_FILES['file']['tmp_name'], $target_path)) {
            error('Failed to save uploaded file');
        }
        // Remove old file
        if ($current_file && file_exists($upload_dir . $current_file)) {
            @unlink($upload_dir . $current_file);
        }
    }

    $query = "UPDATE driver_safety_files SET driver_id = ?, file_type = ?, file_name = ?, original_name = COALESCE(?, original_name), notes = ? WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$driver_id, $file_type, $new_file_name, $original_name, $notes, $id]);
    echo json_encode(['success' => true]);
    exit;
}

if ($method === 'POST') {
    // Handle file upload
    $driver_id = $_POST['driver_id'] ?? null;
    $file_type = $_POST['file_type'] ?? null;
    $notes = $_POST['notes'] ?? null;
    if (!$driver_id || !$file_type) error('Missing required fields');

    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        error('No file uploaded or upload error');
    }
    $original_name = basename($_FILES['file']['name']);
    $ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
    $allowed_exts = ['pdf','doc','docx','jpg','jpeg','png','gif','mp4','mov','avi','wmv','mkv'];
    $allowed_mimes = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'image/jpeg','image/png','image/gif',
        'video/mp4','video/quicktime','video/x-msvideo','video/x-ms-wmv','video/x-matroska'
    ];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $_FILES['file']['tmp_name']);
    finfo_close($finfo);
    if (!in_array($ext, $allowed_exts) || !in_array($mime, $allowed_mimes)) {
        error('Invalid file type. Allowed: doc, docx, pdf, images, videos');
    }
    $unique_name = 'driversafety_' . uniqid() . '.' . $ext;
    $target_path = $upload_dir . $unique_name;
    if (!move_uploaded_file($_FILES['file']['tmp_name'], $target_path)) {
        error('Failed to save uploaded file');
    }

    // Get creator info from session
    $created_by = null;
    $created_by_name = null;
    $created_by_type = null;
    
    if (isset($_SESSION['user_type'])) {
        $created_by_type = $_SESSION['user_type'];
        $created_by = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? null;
        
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

    $query = "INSERT INTO driver_safety_files (driver_id, file_type, file_name, original_name, notes, created_by, created_by_name, created_by_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $db->prepare($query);
    $stmt->execute([$driver_id, $file_type, $unique_name, $original_name, $notes, $created_by, $created_by_name, $created_by_type]);
    echo json_encode(['success' => true]);
    exit;
}

if ($method === 'PUT') {
    parse_str($_SERVER['QUERY_STRING'], $params);
    $id = $params['id'] ?? null;
    $input = json_decode(file_get_contents('php://input'), true);
    $file_type = $input['file_type'] ?? null;
    $notes = $input['notes'] ?? null;
    if (!$id || !$file_type) error('Missing required fields');
    $query = "UPDATE driver_safety_files SET file_type = ?, notes = ? WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$file_type, $notes, $id]);
    echo json_encode(['success' => true]);
    exit;
}

if ($method === 'DELETE') {
    // Remove a file and its record
    $id = $_GET['id'] ?? null;
    if (!$id) error('Missing file id');
    $stmt = $db->prepare('SELECT file_name FROM driver_safety_files WHERE id = ?');
    $stmt->execute([$id]);
    $file = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($file && !empty($file['file_name'])) {
        $file_path = $upload_dir . $file['file_name'];
        if (file_exists($file_path)) @unlink($file_path);
    }
    $stmt = $db->prepare('DELETE FROM driver_safety_files WHERE id = ?');
    $stmt->execute([$id]);
    echo json_encode(['success' => true]);
    exit;
}

echo json_encode(['success' => false, 'error' => 'Invalid request']); 