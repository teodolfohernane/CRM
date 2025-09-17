<?php
require_once '../../../config/db_connect.php';

$filter = $_GET['user_type'] ?? '';
$users = [];
header('Content-Type: application/json');

if ($filter === '' || $filter === 'all') {
    // All admins
    $stmt = $conn->query("SELECT id, name, profile_photo, 'admin' as user_type FROM tbladmin");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $users[] = $row;
    }
    // All user types from tbluser
    $stmt = $conn->query("SELECT id, name, profile_photo, user_type FROM tbluser WHERE status='active'");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        // Normalize user_type for consistency
        $row['user_type'] = strtolower($row['user_type']);
        $users[] = $row;
    }
} else {
    if ($filter === 'admin') {
        $stmt = $conn->query("SELECT id, name, profile_photo, 'admin' as user_type FROM tbladmin");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $users[] = $row;
        }
    } else {
        // Only fetch active users of the selected type
        $stmt = $conn->prepare("SELECT id, name, profile_photo, ? as user_type FROM tbluser WHERE user_type=? AND status='active'");
        $stmt->execute([$filter, $filter]);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $users[] = $row;
        }
    }
}

echo json_encode($users);