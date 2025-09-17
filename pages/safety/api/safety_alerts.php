<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        if (isset($_GET['id'])) {
            $id = $_GET['id'];
            $query = "SELECT sa.id, sa.driver_id, sa.alert_type, sa.severity, sa.description, sa.action_taken, sa.status, sa.video_file, sa.image_file, sa.notes, sa.alert_date, sa.created_by, sa.created_by_name, sa.created_by_type, CONCAT(d.first_name, ' ', d.last_name) as driver_name, d.application_number as driver_number 
                     FROM safety_alerts sa 
                     LEFT JOIN driver_applications d ON sa.driver_id = d.id 
                     WHERE sa.id = ?";
            $stmt = $db->prepare($query);
            $stmt->execute([$id]);
            $alert = $stmt->fetch(PDO::FETCH_ASSOC);
            echo json_encode($alert);
        } else {
            $query = "SELECT sa.id, sa.driver_id, sa.alert_type, sa.severity, sa.description, sa.action_taken, sa.status, sa.video_file, sa.image_file, sa.notes, sa.alert_date, sa.created_by, sa.created_by_name, sa.created_by_type, u.name as driver_name 
                     FROM safety_alerts sa 
                     LEFT JOIN tbluser u ON sa.driver_id = u.id 
                     ORDER BY sa.alert_date DESC";
            $stmt = $db->prepare($query);
            $stmt->execute();
            $alerts = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($alerts);
        }
        break;

    case 'POST':
        $data = [];

        if (isset($_FILES['video_file']) || isset($_FILES['image_file'])) {
            $data = $_POST;
        } else {
            $data = json_decode(file_get_contents('php://input'), true);
        }

        // Get creator info from session or POST
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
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

        // Use 'Other' value if selected for alert_type and action_taken
        if (isset($data['alert_type']) && $data['alert_type'] === 'Other' && !empty($data['alert_type_other'])) {
            $data['alert_type'] = $data['alert_type_other'];
        }
        if (isset($data['action_taken']) && $data['action_taken'] === 'Other' && !empty($data['action_taken_other'])) {
            $data['action_taken'] = $data['action_taken_other'];
        }

        $video_file = null;
        $image_file = null;

        if (isset($_GET['id'])) {
            // --- UPDATE LOGIC (edit) ---
            $id = $_GET['id'];
            $fetchQuery = "SELECT video_file, image_file FROM safety_alerts WHERE id = ?";
            $fetchStmt = $db->prepare($fetchQuery);
            $fetchStmt->execute([$id]);
            $oldFiles = $fetchStmt->fetch(PDO::FETCH_ASSOC);
            if (isset($_FILES['video_file']) && $_FILES['video_file']['error'] === UPLOAD_ERR_OK && !empty($oldFiles['video_file'])) {
                $oldPath = realpath(__DIR__ . '/../uploads/' . $oldFiles['video_file']);
                if ($oldPath && strpos($oldPath, realpath(__DIR__ . '/../uploads/safety_alert/')) === 0 && file_exists($oldPath)) {
                    @unlink($oldPath);
                }
            }
            if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK && !empty($oldFiles['image_file'])) {
                $oldPath = realpath(__DIR__ . '/../uploads/' . $oldFiles['image_file']);
                if ($oldPath && strpos($oldPath, realpath(__DIR__ . '/../uploads/safety_alert/')) === 0 && file_exists($oldPath)) {
                    @unlink($oldPath);
                }
            }
            if (isset($_FILES['video_file']) && $_FILES['video_file']['error'] === UPLOAD_ERR_OK) {
                $video_file = handleFileUpload($_FILES['video_file'], 'videos');
            }
            if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
                $image_file = handleFileUpload($_FILES['image_file'], 'images');
            }
            $query = "UPDATE safety_alerts 
                     SET driver_id = ?, alert_type = ?, severity = ?, description = ?, 
                         action_taken = ?, status = ?, notes = ?";
            $params = [
                $data['driver_id'],
                $data['alert_type'],
                $data['severity'],
                $data['description'],
                $data['action_taken'],
                $data['status'],
                $data['notes'] ?? null
            ];
            if ($video_file !== null) {
                $query .= ", video_file = ?";
                $params[] = $video_file;
            }
            if ($image_file !== null) {
                $query .= ", image_file = ?";
                $params[] = $image_file;
            }
            $query .= " WHERE id = ?";
            $params[] = $id;
            $stmt = $db->prepare($query);
            try {
                $stmt->execute($params);
                echo json_encode(['success' => true]);
            } catch (PDOException $e) {
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
        } else {
            // --- INSERT LOGIC (new) ---
            if (isset($_FILES['video_file']) && $_FILES['video_file']['error'] === UPLOAD_ERR_OK) {
                $video_file = handleFileUpload($_FILES['video_file'], 'videos');
            }
            if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
                $image_file = handleFileUpload($_FILES['image_file'], 'images');
            }
            $query = "INSERT INTO safety_alerts (driver_id, alert_type, severity, description, action_taken, status, video_file, image_file, notes, created_by, created_by_name, created_by_type) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $db->prepare($query);
            try {
                $stmt->execute([
                    $data['driver_id'],
                    $data['alert_type'],
                    $data['severity'],
                    $data['description'],
                    $data['action_taken'],
                    $data['status'] ?? 'Pending',
                    $video_file,
                    $image_file,
                    $data['notes'] ?? null,
                    $created_by,
                    $created_by_name,
                    $created_by_type
                ]);
                echo json_encode(['success' => true, 'id' => $db->lastInsertId()]);
            } catch (PDOException $e) {
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
        }
        break;

    case 'PUT':
        $data = json_decode(file_get_contents('php://input'), true);
        $id = $_GET['id'];

        // Use 'Other' value if selected for alert_type and action_taken
        if (isset($data['alert_type']) && $data['alert_type'] === 'Other' && !empty($data['alert_type_other'])) {
            $data['alert_type'] = $data['alert_type_other'];
        }
        if (isset($data['action_taken']) && $data['action_taken'] === 'Other' && !empty($data['action_taken_other'])) {
            $data['action_taken'] = $data['action_taken_other'];
        }

        $video_file = null;
        $image_file = null;

        // Fetch old file paths before updating
        $fetchQuery = "SELECT video_file, image_file FROM safety_alerts WHERE id = ?";
        $fetchStmt = $db->prepare($fetchQuery);
        $fetchStmt->execute([$id]);
        $oldFiles = $fetchStmt->fetch(PDO::FETCH_ASSOC);

        if (isset($_FILES['video_file']) && $_FILES['video_file']['error'] === UPLOAD_ERR_OK) {
            // Delete old video file if exists
            if (!empty($oldFiles['video_file'])) {
                $oldPath = realpath(__DIR__ . '/../uploads/' . $oldFiles['video_file']);
                if ($oldPath && strpos($oldPath, realpath(__DIR__ . '/../uploads/safety_alert/')) === 0 && file_exists($oldPath)) {
                    @unlink($oldPath);
                }
            }
            $video_file = handleFileUpload($_FILES['video_file'], 'videos');
        }

        if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
            // Delete old image file if exists
            if (!empty($oldFiles['image_file'])) {
                $oldPath = realpath(__DIR__ . '/../uploads/' . $oldFiles['image_file']);
                if ($oldPath && strpos($oldPath, realpath(__DIR__ . '/../uploads/safety_alert/')) === 0 && file_exists($oldPath)) {
                    @unlink($oldPath);
                }
            }
            $image_file = handleFileUpload($_FILES['image_file'], 'images');
        }

        $query = "UPDATE safety_alerts 
                 SET driver_id = ?, alert_type = ?, severity = ?, description = ?, 
                     action_taken = ?, status = ?, notes = ?";
        $params = [
            $data['driver_id'],
            $data['alert_type'],
            $data['severity'],
            $data['description'],
            $data['action_taken'],
            $data['status'],
            $data['notes'] ?? null
        ];

        if ($video_file !== null) {
            $query .= ", video_file = ?";
            $params[] = $video_file;
        }

        if ($image_file !== null) {
            $query .= ", image_file = ?";
            $params[] = $image_file;
        }

        $query .= " WHERE id = ?";
        $params[] = $id;

        $stmt = $db->prepare($query);

        try {
            $stmt->execute($params);
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'DELETE':
        $id = $_GET['id'];

        // Fetch file paths before deleting
        $fetchQuery = "SELECT video_file, image_file FROM safety_alerts WHERE id = ?";
        $fetchStmt = $db->prepare($fetchQuery);
        $fetchStmt->execute([$id]);
        $files = $fetchStmt->fetch(PDO::FETCH_ASSOC);

        // Delete files if they exist
        if ($files) {
            foreach (['video_file', 'image_file'] as $fileField) {
                if (!empty($files[$fileField])) {
                    $filePath = realpath(__DIR__ . '/../uploads/' . $files[$fileField]);
                    if ($filePath && strpos($filePath, realpath(__DIR__ . '/../uploads/safety_alert/')) === 0 && file_exists($filePath)) {
                        @unlink($filePath);
                    }
                }
            }
        }

        $query = "DELETE FROM safety_alerts WHERE id = ?";
        $stmt = $db->prepare($query);

        try {
            $stmt->execute([$id]);
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;
}

function handleFileUpload($file, $type)
{
    $upload_dir = "../uploads/safety_alert/";

    if (!file_exists($upload_dir . "videos/")) {
        mkdir($upload_dir . "videos/", 0777, true);
    }
    if (!file_exists($upload_dir . "images/")) {
        mkdir($upload_dir . "images/", 0777, true);
    }

    $allowed_video_types = ['video/mp4', 'video/avi', 'video/mov', 'video/wmv'];
    $allowed_image_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];

    if ($type === 'videos' && !in_array($file['type'], $allowed_video_types)) {
        throw new Exception('Invalid video file type. Allowed: MP4, AVI, MOV, WMV');
    }

    if ($type === 'images' && !in_array($file['type'], $allowed_image_types)) {
        throw new Exception('Invalid image file type. Allowed: JPEG, JPG, PNG, GIF');
    }

    $max_size = ($type === 'videos') ? 100 * 1024 * 1024 : 10 * 1024 * 1024;
    if ($file['size'] > $max_size) {
        throw new Exception('File too large. Max size: ' . ($max_size / 1024 / 1024) . 'MB');
    }

    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '_' . time() . '.' . $extension;
    $filepath = $upload_dir . $type . '/' . $filename;

    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return 'safety_alert/' . $type . '/' . $filename;
    } else {
        throw new Exception('Failed to upload file');
    }
}
?>