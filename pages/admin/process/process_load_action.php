<?php
session_start();
require_once '../config/db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access. Please login again.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';
$load_id = $input['load_id'] ?? '';

if (empty($action) || empty($load_id)) {
    echo json_encode(['success' => false, 'message' => 'Missing required parameters.']);
    exit();
}

try {
    switch ($action) {
        case 'confirm':
            $stmt = $conn->prepare("
                UPDATE tblloads 
                SET status = 'confirmed', 
                    confirmed_by = :confirmed_by, 
                    confirmed_date = NOW(),
                    confirmed_by_type = 'accounting',
                    updated_at = NOW()
                WHERE id = :load_id AND status = 'pending'
            ");
            $stmt->execute([
                ':confirmed_by' => $_SESSION['admin_id'],
                ':load_id' => $load_id
            ]);

            if ($stmt->rowCount() > 0) {
                echo json_encode(['success' => true, 'message' => 'Load has been confirmed successfully!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Load not found or already confirmed.']);
            }
            break;

        case 'process':
            $stmt = $conn->prepare("
                UPDATE tblloads 
                SET status = 'processed', 
                    processed_by = :processed_by, 
                    processed_date = NOW(),
                    updated_at = NOW()
                WHERE id = :load_id AND status = 'confirmed'
            ");
            $stmt->execute([
                ':processed_by' => $_SESSION['admin_id'],
                ':load_id' => $load_id
            ]);

            if ($stmt->rowCount() > 0) {
                echo json_encode(['success' => true, 'message' => 'Load has been processed successfully!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Load not found or not in confirmed status.']);
            }
            break;

        case 'delete':
            $stmt = $conn->prepare("DELETE FROM tblloads WHERE id = :load_id");
            $stmt->execute([':load_id' => $load_id]);

            if ($stmt->rowCount() > 0) {
                echo json_encode(['success' => true, 'message' => 'Load has been deleted successfully!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Load not found or already deleted.']);
            }
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action specified.']);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Operation failed. Please try again.']);
}
?>