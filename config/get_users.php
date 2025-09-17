<?php
session_start();
require_once 'db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Not authorized']);
    exit;
}

try {
    $stmt = $conn->prepare("SELECT id, name, user_type, department FROM tbluser WHERE status = 'active' ORDER BY name ASC");
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $formattedUsers = array_map(function ($user) {
        $displayName = $user['name'] . ' (' . $user['user_type'] . ')';
        if (!empty($user['department'])) {
            $displayName .= ' - ' . $user['department'];
        }
        return [
            'id' => $user['id'],
            'display' => $displayName
        ];
    }, $users);

    echo json_encode(['status' => 'success', 'users' => $formattedUsers]);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
