<?php
require_once '../config/db_connect.php';

header('Content-Type: application/json');

$user_type = isset($_GET['user_type']) ? $_GET['user_type'] : '';
$department = isset($_GET['department']) ? $_GET['department'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$sql = "
    SELECT 
        u.id,
        u.name,
        u.email,
        u.user_type,
        u.department,
        u.company,
        u.role_type,
        u.profile_photo,
        s.status,
        s.last_activity,
        s.login_time,
        s.logout_time
    FROM tbluser_sessions s
    JOIN tbluser u ON s.user_id = u.id
    WHERE s.status = 'active'
";

$params = [];
if ($user_type) {
    $sql .= " AND u.user_type = ?";
    $params[] = $user_type;
}
if ($department) {
    $sql .= " AND u.department = ?";
    $params[] = $department;
}
if ($search) {
    $sql .= " AND (u.name LIKE ? OR u.email LIKE ? OR u.department LIKE ? OR u.company LIKE ? OR u.role_type LIKE ?)";
    $searchTerm = '%' . $search . '%';
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
}

$sql .= " ORDER BY s.last_activity DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    'users' => $users,
    'total' => count($users)
]);