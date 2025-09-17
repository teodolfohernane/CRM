<?php
session_start();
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
            $query = "SELECT * FROM training_logs WHERE id = ?";
            $stmt = $db->prepare($query);
            $stmt->execute([$id]);
            $training = $stmt->fetch(PDO::FETCH_ASSOC);

            $attendance_query = "SELECT ta.*, u.name AS driver_name, u.id as driver_number
                                 FROM training_attendance ta
                                 LEFT JOIN tbluser u ON ta.driver_id = u.id
                                 WHERE ta.training_id = ?";
            $attendance_stmt = $db->prepare($attendance_query);
            $attendance_stmt->execute([$id]);
            $training['attendance'] = $attendance_stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode($training);
            exit;
        } else {
            $query = "SELECT * FROM training_logs ORDER BY training_date DESC";
            $stmt = $db->prepare($query);
            $stmt->execute();
            $trainings = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($trainings);
            exit;
        }

    case 'POST':
        $training_type = $_POST['training_type'] ?? null;
        $training_date = $_POST['training_date'] ?? null;
        $notes = $_POST['notes'] ?? null;
        $material_file_name = null;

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
        if (!$created_by && !empty($_POST['created_by'])) {
            $created_by = $_POST['created_by'];
            $created_by_name = $_POST['created_by_name'] ?? 'Unknown';
            $created_by_type = $_POST['created_by_type'] ?? null;
        }

        if (isset($_FILES['material_file']) && $_FILES['material_file']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/training_materials/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            $original_name = basename($_FILES['material_file']['name']);
            $ext = pathinfo($original_name, PATHINFO_EXTENSION);
            $unique_name = 'training_' . time() . '_' . uniqid() . '.' . $ext;
            $target_path = $upload_dir . $unique_name;
            if (move_uploaded_file($_FILES['material_file']['tmp_name'], $target_path)) {
                $material_file_name = $unique_name;
            } else {
                echo json_encode(['success' => false, 'error' => 'Failed to upload file']);
                exit;
            }
        }

        if (empty($training_type) || empty($training_date)) {
            echo json_encode(['success' => false, 'error' => 'Missing required fields']);
            exit;
        }

        $query = "INSERT INTO training_logs (training_type, training_date, material_file, notes, created_by, created_by_name, created_by_type, created_at) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
        $stmt = $db->prepare($query);

        try {
            $stmt->execute([
                $training_type,
                $training_date,
                $material_file_name,
                $notes,
                $created_by,
                $created_by_name,
                $created_by_type
            ]);

            $training_id = $db->lastInsertId();

            if (isset($_POST['attendance']) && is_array($_POST['attendance'])) {
                $attendance_query = "INSERT INTO training_attendance 
                                     (training_id, driver_id, attendance_status, notes, created_by, created_by_name, created_by_type) 
                                     VALUES (?, ?, ?, ?, ?, ?, ?)";
                $attendance_stmt = $db->prepare($attendance_query);

                foreach ($_POST['attendance'] as $driver_id => $att) {
                    $status = $att['status'] ?? null;
                    $att_notes = $att['notes'] ?? null;
                    $attendance_stmt->execute([
                        $training_id,
                        $driver_id,
                        $status,
                        $att_notes,
                        $created_by,
                        $created_by_name,
                        $created_by_type
                    ]);
                }
            }

            echo json_encode(['success' => true, 'id' => $training_id]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        exit;

    case 'PUT':
        $data = json_decode(file_get_contents('php://input'), true);
        $id = $_GET['id'] ?? null;

        if (!$id) {
            echo json_encode(['success' => false, 'error' => 'Missing training log ID']);
            exit;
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

        $query = "UPDATE training_logs 
                  SET training_type = ?, training_date = ?, material_file = ?, notes = ? 
                  WHERE id = ?";
        $stmt = $db->prepare($query);

        try {
            $stmt->execute([
                $data['training_type'],
                $data['training_date'],
                $data['material_file'] ?? null,
                $data['notes'] ?? null,
                $id
            ]);

            if (isset($data['attendance']) && is_array($data['attendance'])) {
                $delete_attendance = "DELETE FROM training_attendance WHERE training_id = ?";
                $delete_stmt = $db->prepare($delete_attendance);
                $delete_stmt->execute([$id]);

                $attendance_query = "INSERT INTO training_attendance 
                                     (training_id, driver_id, attendance_status, notes, created_by, created_by_name, created_by_type) 
                                     VALUES (?, ?, ?, ?, ?, ?, ?)";
                $attendance_stmt = $db->prepare($attendance_query);

                foreach ($data['attendance'] as $attendance) {
                    $attendance_stmt->execute([
                        $id,
                        $attendance['driver_id'],
                        $attendance['attendance_status'],
                        $attendance['notes'] ?? null,
                        $created_by,
                        $created_by_name,
                        $created_by_type
                    ]);
                }
            }

            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        exit;

    case 'DELETE':
        $id = $_GET['id'] ?? null;

        if (!$id) {
            echo json_encode(['success' => false, 'error' => 'Missing training log ID']);
            exit;
        }

        // Fetch the material_file name
        $file_query = "SELECT material_file FROM training_logs WHERE id = ?";
        $file_stmt = $db->prepare($file_query);
        $file_stmt->execute([$id]);
        $row = $file_stmt->fetch(PDO::FETCH_ASSOC);

        if ($row && !empty($row['material_file'])) {
            $file_path = '../uploads/training_materials/' . $row['material_file'];
            if (file_exists($file_path)) {
                @unlink($file_path);
            }
        }

        $query = "DELETE FROM training_logs WHERE id = ?";
        $stmt = $db->prepare($query);

        try {
            $stmt->execute([$id]);
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        exit;
}
?>
