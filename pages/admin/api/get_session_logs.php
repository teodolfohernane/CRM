<?php
require_once '../config/db_connect.php';

$search = $_GET['search'] ?? '';

$where = [];
$params = [];

if ($search) {
    $where[] = '(l.action LIKE ? OR l.status LIKE ? OR l.timestamp LIKE ? OR l.session_id LIKE ? OR u.name LIKE ? OR u.department LIKE ?)';
    $searchTerm = '%' . $search . '%';
    $params = [$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm];
}

$sql = "
    SELECT 
        l.id, 
        l.session_id, 
        l.action, 
        l.status, 
        l.timestamp,
        u.name AS user_name,
        u.profile_photo,
        u.department,
        u.user_type,
        u.id AS user_id
    FROM tbluser_session_logs l
    JOIN tbluser_sessions s ON l.session_id = s.id
    JOIN tbluser u ON s.user_id = u.id
";
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY l.timestamp DESC';

$stmt = $conn->prepare($sql);
$stmt->execute($params);

$logs = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $logs[] = [
        'id' => $row['id'],
        'session_id' => $row['session_id'],
        'action' => $row['action'],
        'status' => $row['status'],
        'timestamp' => $row['timestamp'],
        'user_name' => $row['user_name'],
        'department' => $row['department'],
        'user_type' => $row['user_type'],
        'user_id' => $row['user_id'],
        'profile_photo' => $row['profile_photo']
    ];
}
header('Content-Type: application/json');
echo json_encode(['logs' => $logs]);