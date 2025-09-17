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

// Sessions per User Type (Role)
$userTypeStmt = $conn->query("
    SELECT u.user_type, COUNT(s.id) AS sessions
    FROM tbluser_sessions s
    JOIN tbluser u ON s.user_id = u.id
    GROUP BY u.user_type
");
$user_types = [];
$sessions_per_usertype = [];
while ($row = $userTypeStmt->fetch()) {
    $user_types[] = $row['user_type'] ?: 'Unknown';
    $sessions_per_usertype[] = $row['sessions'];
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
    'user_types' => $user_types,
    'sessions_per_usertype' => $sessions_per_usertype,
    'days' => $days,
    'avg_duration_per_day' => $avg_duration_per_day
]);