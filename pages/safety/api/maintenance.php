<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
error_log('SESSION: ' . print_r($_SESSION, true));
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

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

switch ($method) {
    case 'GET':
        if (isset($_GET['id'])) {
            $id = $_GET['id'];
            $query = "SELECT m.*, u.name AS driver_name
                      FROM maintenance m
                      LEFT JOIN tbluser u ON m.driver_id = u.id
                      WHERE m.id = ?";
            $stmt = $db->prepare($query);
            $stmt->execute([$id]);
            $maintenance = $stmt->fetch(PDO::FETCH_ASSOC);
            echo json_encode($maintenance);
        } else {
            $query = "SELECT m.*, u.name AS driver_name
                      FROM maintenance m
                      LEFT JOIN tbluser u ON m.driver_id = u.id
                      ORDER BY m.maintenance_date DESC";
            $stmt = $db->prepare($query);
            $stmt->execute();
            $maintenance = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'maintenance' => $maintenance]);
        }
        break;

    case 'POST':
        $pictureFile = null;
        $videoFile = null;
        if (!empty($_FILES['picture']['tmp_name'])) {
            $uploadDir = '../uploads/maintenance/';
            if (!is_dir($uploadDir))
                mkdir($uploadDir, 0777, true);
            $ext = pathinfo($_FILES['picture']['name'], PATHINFO_EXTENSION);
            $pictureFile = uniqid('maintenance_pic_') . '.' . $ext;
            move_uploaded_file($_FILES['picture']['tmp_name'], $uploadDir . $pictureFile);
        }
        if (!empty($_FILES['video']['tmp_name'])) {
            $uploadDir = '../uploads/maintenance/';
            if (!is_dir($uploadDir))
                mkdir($uploadDir, 0777, true);
            $ext = pathinfo($_FILES['video']['name'], PATHINFO_EXTENSION);
            $videoFile = uniqid('maintenance_vid_') . '.' . $ext;
            move_uploaded_file($_FILES['video']['tmp_name'], $uploadDir . $videoFile);
        }
        $data = $_POST;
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
        if (!$created_by && !empty($data['created_by'])) {
            $created_by = $data['created_by'];
            $created_by_name = $data['created_by_name'] ?? 'Unknown';
            $created_by_type = $data['created_by_type'] ?? null;
        }
        if (!$created_by) {
            echo json_encode(['success' => false, 'error' => 'Missing field: created_by (not found in session or POST)']);
            exit;
        }
        file_put_contents(__DIR__ . '/../logs/maintenance_debug.log', "POST DATA: " . print_r($data, true) . "\n", FILE_APPEND);
        $query = "INSERT INTO maintenance (driver_id, vehicle_type, maintenance_type, description, maintenance_date, cost, status, notes, picture, video, created_by, created_by_name, created_by_type) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        file_put_contents(__DIR__ . '/../logs/maintenance_debug.log', "SQL: $query\nPARAMS: " . print_r([
            $data['driver_id'] ?? null,
            $data['vehicle_type'] ?? null,
            $data['maintenance_type'] ?? null,
            $data['description'] ?? null,
            $data['maintenance_date'] ?? null,
            $data['cost'] ?? null,
            $data['status'] ?? 'Pending',
            $data['notes'] ?? null,
            $pictureFile,
            $videoFile,
            $created_by,
            $created_by_name,
            $created_by_type
        ], true) . "\n", FILE_APPEND);
        $stmt = $db->prepare($query);
        try {
            $stmt->execute([
                $data['driver_id'] ?? null,
                $data['vehicle_type'] ?? null,
                $data['maintenance_type'] ?? null,
                $data['description'] ?? null,
                $data['maintenance_date'] ?? null,
                $data['cost'] ?? null,
                $data['status'] ?? 'Pending',
                $data['notes'] ?? null,
                $pictureFile,
                $videoFile,
                $created_by,
                $created_by_name,
                $created_by_type
            ]);
            echo json_encode(['success' => true, 'id' => $db->lastInsertId()]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'PUT':
        $id = $_GET['id'];
        $stmt = $db->prepare('SELECT picture, video FROM maintenance WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $oldPicture = $row['picture'] ?? null;
        $oldVideo = $row['video'] ?? null;

        $isMultipart = strpos($_SERVER['CONTENT_TYPE'] ?? '', 'multipart/form-data') !== false;
        if ($isMultipart) {
            $data = $_POST;
            $pictureFile = $oldPicture;
            $videoFile = $oldVideo;
            if (!empty($_FILES['picture']['tmp_name'])) {
                $uploadDir = '../uploads/maintenance/';
                if (!is_dir($uploadDir))
                    mkdir($uploadDir, 0777, true);
                $ext = pathinfo($_FILES['picture']['name'], PATHINFO_EXTENSION);
                $pictureFile = uniqid('maintenance_pic_') . '.' . $ext;
                move_uploaded_file($_FILES['picture']['tmp_name'], $uploadDir . $pictureFile);
                if ($oldPicture && file_exists($uploadDir . $oldPicture)) {
                    unlink($uploadDir . $oldPicture);
                }
            }
            if (!empty($_FILES['video']['tmp_name'])) {
                $uploadDir = '../uploads/maintenance/';
                if (!is_dir($uploadDir))
                    mkdir($uploadDir, 0777, true);
                $ext = pathinfo($_FILES['video']['name'], PATHINFO_EXTENSION);
                $videoFile = uniqid('maintenance_vid_') . '.' . $ext;
                move_uploaded_file($_FILES['video']['tmp_name'], $uploadDir . $videoFile);
                if ($oldVideo && file_exists($uploadDir . $oldVideo)) {
                    unlink($uploadDir . $oldVideo);
                }
            }
            $query = "UPDATE maintenance SET driver_id = ?, vehicle_type = ?, maintenance_type = ?, description = ?, maintenance_date = ?, cost = ?, status = ?, notes = ?, picture = ?, video = ? WHERE id = ?";
            $stmt = $db->prepare($query);
            try {
                $stmt->execute([
                    $data['driver_id'] ?? null,
                    $data['vehicle_type'] ?? null,
                    $data['maintenance_type'] ?? null,
                    $data['description'] ?? null,
                    $data['maintenance_date'] ?? null,
                    $data['cost'] ?? null,
                    $data['status'] ?? 'Pending',
                    $data['notes'] ?? null,
                    $pictureFile,
                    $videoFile,
                    $id
                ]);
                echo json_encode(['success' => true]);
            } catch (PDOException $e) {
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
        } else {
            $data = json_decode(file_get_contents('php://input'), true);
            if (count($data) === 1 && isset($data['status'])) {
                $query = "UPDATE maintenance SET status = ? WHERE id = ?";
                $stmt = $db->prepare($query);
                try {
                    $stmt->execute([$data['status'], $id]);
                    echo json_encode(['success' => true]);
                } catch (PDOException $e) {
                    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
                }
            } else {
                $query = "UPDATE maintenance SET driver_id = ?, vehicle_type = ?, maintenance_type = ?, description = ?, maintenance_date = ?, cost = ?, status = ?, notes = ? WHERE id = ?";
                $stmt = $db->prepare($query);
                try {
                    $stmt->execute([
                        $data['driver_id'] ?? null,
                        $data['vehicle_type'] ?? null,
                        $data['maintenance_type'] ?? null,
                        $data['description'] ?? null,
                        $data['maintenance_date'] ?? null,
                        $data['cost'] ?? null,
                        $data['status'] ?? 'Pending',
                        $data['notes'] ?? null,
                        $id
                    ]);
                    echo json_encode(['success' => true]);
                } catch (PDOException $e) {
                    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
                }
            }
        }
        break;

    case 'DELETE':
        $id = $_GET['id'];
        $stmt = $db->prepare('SELECT picture, video FROM maintenance WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $pictureFile = $row['picture'] ?? null;
        $videoFile = $row['video'] ?? null;
        $query = "DELETE FROM maintenance WHERE id = ?";
        $stmt = $db->prepare($query);
        try {
            $stmt->execute([$id]);
            if ($pictureFile && file_exists('../uploads/maintenance/' . $pictureFile)) {
                unlink('../uploads/maintenance/' . $pictureFile);
            }
            if ($videoFile && file_exists('../uploads/maintenance/' . $videoFile)) {
                unlink('../uploads/maintenance/' . $videoFile);
            }
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;
}
?>