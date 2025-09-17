<?php
session_start();
require_once '../config/db_connect.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    die(json_encode(['success' => false, 'message' => 'Unauthorized access']));
}

// Get admin information
$admin_id = $_SESSION['admin_id'];

// Handle different actions
$action = $_POST['action'] ?? '';
$toll_id = $_POST['id'] ?? 0;

if (!$toll_id) {
    die(json_encode(['success' => false, 'message' => 'Invalid toll ID']));
}

try {
    // Start transaction
    $conn->beginTransaction();

    // Get current toll data
    $stmt = $conn->prepare("SELECT * FROM tbltolls_violations WHERE id = ?");
    $stmt->execute([$toll_id]);
    $toll = $stmt->fetch();

    if (!$toll) {
        throw new Exception("Toll/violation not found");
    }

    // Store old values for history
    $old_values = [
        'status' => $toll['status'],
        'confirmed_at' => $toll['confirmed_at'],
        'confirmed_by' => $toll['confirmed_by'],
        'paid_at' => $toll['paid_at'],
        'paid_by' => $toll['paid_by']
    ];

    switch ($action) {
        case 'confirm':
            if ($toll['status'] !== 'Unconfirmed') {
                throw new Exception("Only unconfirmed tolls can be confirmed");
            }

            $stmt = $conn->prepare("UPDATE tbltolls_violations SET 
                status = 'Confirmed',
                confirmed_at = NOW(),
                confirmed_by = ?
                WHERE id = ?");
            $stmt->execute([$admin_id, $toll_id]);

            $new_values = array_merge($old_values, [
                'status' => 'Confirmed',
                'confirmed_at' => date('Y-m-d H:i:s'),
                'confirmed_by' => $admin_id
            ]);
            break;

        case 'pay':
            if ($toll['status'] !== 'Unpaid') {
                throw new Exception("Only unpaid tolls can be marked as paid");
            }

            $stmt = $conn->prepare("UPDATE tbltolls_violations SET 
                status = 'Paid',
                paid_at = NOW(),
                paid_by = ?,
                paid_by_type = 'admin'
                WHERE id = ?");
            $stmt->execute([$admin_id, $toll_id]);

            $new_values = array_merge($old_values, [
                'status' => 'Paid',
                'paid_at' => date('Y-m-d H:i:s'),
                'paid_by' => $admin_id
            ]);
            break;

        case 'delete':
            if ($toll['status'] !== 'Unconfirmed') {
                throw new Exception("Only unconfirmed tolls can be deleted");
            }

            // Delete file if exists
            if ($toll['file_path'] && file_exists('../' . $toll['file_path'])) {
                unlink('../' . $toll['file_path']);
            }

            $stmt = $conn->prepare("DELETE FROM tbltolls_violations WHERE id = ?");
            $stmt->execute([$toll_id]);

            $new_values = null; // No new values for deletion
            break;

        default:
            throw new Exception("Invalid action");
    }

    // Log the action
    if ($action !== 'delete') {
        $stmt = $conn->prepare("INSERT INTO tbltolls_violations_history (
            toll_id, action, changed_by, old_values, new_values
        ) VALUES (?, ?, ?, ?, ?)");

        $stmt->execute([
            $toll_id,
            $action,
            $admin_id,
            json_encode($old_values),
            json_encode($new_values)
        ]);
    }

    // Commit transaction
    $conn->commit();

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
