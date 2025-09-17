<?php
session_start();
require_once '../config/db_connect.php';

// --- LOG FUNCTION ---
function log_user_action($conn, $admin_id, $admin_type, $action, $description, $module = 'quicklink management')
{
    $stmt = $conn->prepare("INSERT INTO tbl_user_logs (user_id, user_type, log_action, log_description, log_module, log_time) VALUES (?, ?, ?, ?, ?, NOW())");
    $stmt->execute([$admin_id, $admin_type, $action, $description, $module]);
}

function respond($success, $message)
{
    if (
        isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
    ) {
        header('Content-Type: application/json');
        echo json_encode(['success' => $success, 'message' => $message]);
        exit;
    }
}

if (!isset($_SESSION['admin_id'])) {
    respond(false, "Unauthorized access.");
    header("Location: sign-in.php");
    exit();
}

$user_id = $_SESSION['admin_id'];
$user_type = $_SESSION['user_type'] ?? 'unknown';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $id = intval($_POST['id']);

    // Get quicklink data before deletion for logging
    $stmt = $conn->prepare("SELECT name, description, link, image FROM quicklinks WHERE id = ?");
    $stmt->execute([$id]);
    $quicklink_data = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$quicklink_data) {
        log_user_action($conn, $user_id, $user_type, 'error', "Attempted to delete non-existent quicklink with ID: {$id}.", 'quicklink management');
        respond(false, "No quicklink found with that ID.");
        header("Location: ../quicklinks.view.php");
        exit();
    }

    try {
        $stmt = $conn->prepare("DELETE FROM quicklinks WHERE id=?");
        if ($stmt->execute([$id])) {
            if ($stmt->rowCount() > 0) {
                // --- LOGGING ---
                $desc = "Deleted quicklink '{$quicklink_data['name']}' (ID: {$id}). Description: '{$quicklink_data['description']}', Link: '{$quicklink_data['link']}', Image: '{$quicklink_data['image']}'.";
                log_user_action($conn, $user_id, $user_type, 'delete', $desc, 'quicklink management');

                respond(true, "Quicklink deleted!");
            } else {
                log_user_action($conn, $user_id, $user_type, 'error', "Failed to delete quicklink with ID: {$id}. No rows affected.", 'quicklink management');
                respond(false, "No quicklink found with that ID.");
            }
        } else {
            log_user_action($conn, $user_id, $user_type, 'error', "Database error occurred while trying to delete quicklink '{$quicklink_data['name']}' (ID: {$id}).", 'quicklink management');
            respond(false, "Failed to delete quicklink.");
        }
    } catch (Exception $e) {
        // Log database exception
        $desc = "Failed to delete quicklink '{$quicklink_data['name']}' (ID: {$id}). Database error: " . $e->getMessage();
        log_user_action($conn, $user_id, $user_type, 'error', $desc, 'quicklink management');

        respond(false, "Failed to delete quicklink.");
    }

    header("Location: ../quicklinks.view.php");
    exit();
} else {
    // Log invalid request attempt
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        log_user_action($conn, $user_id, $user_type, 'error', "Invalid quicklink delete request: Missing ID parameter.", 'quicklink management');
    } else {
        log_user_action($conn, $user_id, $user_type, 'error', "Invalid request method for quicklink delete. Expected POST with ID.", 'quicklink management');
    }
}

// fallback for non-AJAX or GET
header("Location: ../quicklinks.view.php");
exit();
?>