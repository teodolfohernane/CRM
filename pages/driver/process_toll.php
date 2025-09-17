<?php
session_start();
require_once '../../config/db_connect.php';

// Check if driver is logged in
if (!isset($_SESSION['driver_id']) || $_SESSION['user_type'] !== 'driver') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

$driver_id = $_SESSION['driver_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $toll_id = $_POST['id'] ?? '';

    if (empty($toll_id)) {
        echo json_encode(['success' => false, 'message' => 'Toll ID is required']);
        exit();
    }

    try {
        // Verify the toll belongs to this driver
        $stmt = $conn->prepare("SELECT * FROM tbltolls_violations WHERE id = ? AND driver_id = ?");
        $stmt->execute([$toll_id, $driver_id]);
        $toll = $stmt->fetch();

        if (!$toll) {
            echo json_encode(['success' => false, 'message' => 'Toll not found or access denied']);
            exit();
        }

        if ($action === 'pay') {
            // Check if toll is unpaid and not yet paid
            if ($toll['status'] !== 'Unpaid') {
                echo json_encode(['success' => false, 'message' => 'Only unpaid tolls can be marked as paid']);
                exit();
            }

            if ($toll['is_deducted'] === 'Yes') {
                echo json_encode(['success' => false, 'message' => 'This toll has already been paid']);
                exit();
            }

            // Update toll status to paid
            $stmt = $conn->prepare("UPDATE tbltolls_violations SET 
                status = 'Paid', 
                is_deducted = 'Yes',
                paid_by = ?,
                paid_by_type = 'driver',
                paid_at = NOW()
                WHERE id = ? AND driver_id = ?");

            $stmt->execute([$driver_id, $toll_id, $driver_id]);

            // Note: History logging is skipped for drivers since changed_by cannot be NULL
            // and drivers are not in the tbladmin table

            echo json_encode(['success' => true, 'message' => 'Toll marked as paid successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}