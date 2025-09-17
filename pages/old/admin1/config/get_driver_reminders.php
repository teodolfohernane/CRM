<?php
session_start();
require_once 'db_connect.php';

// Check if driver is logged in
if (!isset($_SESSION['driver_id']) || $_SESSION['user_type'] !== 'driver') {
    echo json_encode(['status' => 'error', 'message' => 'Not authorized']);
    exit;
}

$driver_id = $_SESSION['driver_id'];
$status_filter = $_GET['status'] ?? 'pending'; // Default to pending reminders

// Validate status filter
$valid_statuses = ['pending', 'completed', 'all'];
if (!in_array($status_filter, $valid_statuses)) {
    $status_filter = 'pending';
}

try {
    // Build the query based on status filter
    $where_clause = "WHERE r.recipient_id = ?";
    $params = [$driver_id];

    if ($status_filter === 'pending') {
        $where_clause .= " AND r.status IN ('pending', 'sent', 'read')";
    } elseif ($status_filter === 'completed') {
        $where_clause .= " AND r.status = 'completed'";
    }
    // For 'all', no additional filter needed

    $stmt = $conn->prepare("
        SELECT r.*, 
               CASE 
                   WHEN r.sender = 'admin' THEN a.name 
                   ELSE u.name 
               END as sender_name
        FROM tblreminders r
        LEFT JOIN tbladmin a ON r.sender = a.id AND r.sender_type = 'admin'
        LEFT JOIN tbluser u ON r.sender = u.id AND r.sender_type = 'user'
        $where_clause
        ORDER BY r.reminder_datetime DESC
    ");

    $stmt->execute($params);
    $reminders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get counts for different statuses
    $count_stmt = $conn->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status IN ('pending', 'sent', 'read') THEN 1 ELSE 0 END) as pending_count,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_count
        FROM tblreminders 
        WHERE recipient_id = ?
    ");
    $count_stmt->execute([$driver_id]);
    $counts = $count_stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        'status' => 'success',
        'reminders' => $reminders,
        'total_count' => count($reminders),
        'counts' => $counts,
        'current_filter' => $status_filter
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
