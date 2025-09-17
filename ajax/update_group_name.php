<?php
session_start();
require_once '../config/db_connect.php';

header('Content-Type: application/json');

$response = ['success' => false, 'error' => ''];

if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    $response['error'] = 'Unauthorized access.';
    echo json_encode($response);
    exit();
}

$admin_id = $_SESSION['admin_id'];

// Check if it's an AJAX request and necessary data is provided
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['group_id']) && isset($_POST['group_name'])) {
    $group_id = $_POST['group_id'];
    $new_group_name = trim($_POST['group_name']);

    if (empty($new_group_name)) {
        $response['error'] = 'Group name cannot be empty.';
        echo json_encode($response);
        exit();
    }

    try {
        // Get current group name
        $current_name_stmt = $conn->prepare("SELECT name FROM chat_groups WHERE id = ?");
        $current_name_stmt->execute([$group_id]);
        $current_group_name = $current_name_stmt->fetchColumn();

        if ($current_group_name === false) {
            $response['error'] = 'Group not found.';
            echo json_encode($response);
            exit();
        }

        if ($current_group_name === $new_group_name) {
            $response['success'] = true;
            $response['message'] = 'Group name is already the same. No update needed.';
            echo json_encode($response);
            exit();
        }

        // Update the group name in the database
        $stmt = $conn->prepare("UPDATE chat_groups SET name = ? WHERE id = ?");
        $stmt->execute([$new_group_name, $group_id]);

        if ($stmt->rowCount() > 0) {
            $response['success'] = true;
        } else {
            $response['error'] = 'Failed to update group name for an unknown reason.';
        }

    } catch (PDOException $e) {
        $response['error'] = 'Database error: ' . $e->getMessage() . ' (SQLSTATE: ' . $e->getCode() . ')';
    } catch (Exception $e) {
        $response['error'] = 'General error: ' . $e->getMessage();
    }
} else {
    $response['error'] = 'Invalid request. Missing group_id or group_name.';
}

echo json_encode($response);
?> 