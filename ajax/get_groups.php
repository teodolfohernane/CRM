<?php
require_once '../config/db_connect.php';
session_start();

// Use driver_id if set, else user_id, else admin_id
$userId = $_SESSION['driver_id'] ?? $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? null;
if (!$userId) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

$stmt = $conn->prepare("
    SELECT g.id, g.name, g.description, g.image
    FROM tblgroup g
    JOIN tblgroup_member gm ON g.id = gm.group_id
    WHERE gm.user_id = ?
    ORDER BY g.created_at DESC
");
$stmt->execute([$userId]);
$groups = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['success' => true, 'groups' => $groups]);
