<?php
require_once '../config/db_connect.php';

// Active vs Inactive
$stmt = $conn->query("SELECT status, COUNT(*) as count FROM tbluser_sessions GROUP BY status");
$active = $inactive = 0;
while ($row = $stmt->fetch()) {
    if ($row['status'] === 'active')
        $active = $row['count'];
    if ($row['status'] === 'inactive')
        $inactive = $row['count'];
}

// Sessions per Department (using tbluser.department)
$deptStmt = $conn->query("
    SELECT u.department, COUNT(s.id) AS sessions
    FROM tbluser_sessions s
    JOIN tbluser u ON s.user_id = u.id
    GROUP BY u.department
");
$departments = [];
$sessions_per_department = [];
while ($row = $deptStmt->fetch()) {
    $departments[] = $row['department'] ?: 'Unknown';
    $sessions_per_department[] = $row['sessions'];
}

// Avg. Session Duration per Day (last 7 days)
$durationStmt = $conn->query("
    SELECT DATE(login_time) as day, AVG(session_duration)/60 as avg_duration
    FROM tbluser_sessions
    WHERE session_duration IS NOT NULL AND login_time >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY day
    ORDER BY day ASC
");
$days = [];
$avg_duration_per_day = [];
while ($row = $durationStmt->fetch()) {
    $days[] = $row['day'];
    $avg_duration_per_day[] = round($row['avg_duration'], 2);
}

header('Content-Type: application/json');
echo json_encode([
    'active_sessions' => $active,
    'inactive_sessions' => $inactive,
    'departments' => $departments,
    'sessions_per_department' => $sessions_per_department,
    'days' => $days,
    'avg_duration_per_day' => $avg_duration_per_day
]);