<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();

$uploadDir = '../uploads/maintenance_files/';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $yearType = $_GET['yearType'] ?? 'current';
        $currentYear = date('Y');
        $where = '';
        if ($yearType === 'current') {
            $where = 'WHERE year = ' . intval($currentYear);
        } else if ($yearType === 'archived') {
            $where = 'WHERE year < ' . intval($currentYear);
        }
        $query = "SELECT * FROM maintenance_files $where ORDER BY year DESC, category, asset_type, asset_id, uploaded_at DESC";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $files = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'files' => $files]);
        break;
    case 'POST':
        $asset_type = $_POST['asset_type'] ?? null;
        $asset_id = $_POST['asset_id'] ?? null;
        $category = $_POST['category'] ?? null;
        $year = $_POST['year'] ?? null;
        $notes = $_POST['notes'] ?? null;
        if (empty($_FILES['file']['tmp_name'])) {
            echo json_encode(['success' => false, 'error' => 'No file uploaded']);
            exit;
        }
        $original_name = $_FILES['file']['name'];
        $ext = pathinfo($original_name, PATHINFO_EXTENSION);
        $file_name = uniqid('maintfile_') . '.' . $ext;
        if (!move_uploaded_file($_FILES['file']['tmp_name'], $uploadDir . $file_name)) {
            echo json_encode(['success' => false, 'error' => 'File upload failed']);
            exit;
        }
        $query = "INSERT INTO maintenance_files (asset_type, asset_id, category, year, file_name, original_name, notes) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $db->prepare($query);
        try {
            $stmt->execute([$asset_type, $asset_id, $category, $year, $file_name, $original_name, $notes]);
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            @unlink($uploadDir . $file_name);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;
    case 'DELETE':
        $id = $_GET['id'] ?? null;
        if (!$id) {
            echo json_encode(['success' => false, 'error' => 'No file ID']);
            exit;
        }
        $stmt = $db->prepare('SELECT file_name FROM maintenance_files WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            echo json_encode(['success' => false, 'error' => 'File not found']);
            exit;
        }
        $file_name = $row['file_name'];
        $stmt = $db->prepare('DELETE FROM maintenance_files WHERE id = ?');
        try {
            $stmt->execute([$id]);
            if ($file_name && file_exists($uploadDir . $file_name)) {
                @unlink($uploadDir . $file_name);
            }
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;
} 