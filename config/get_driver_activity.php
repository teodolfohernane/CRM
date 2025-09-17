<?php
session_start();
require_once 'db_connect.php';

// Check if driver is logged in
if (!isset($_SESSION['driver_id']) || $_SESSION['user_type'] !== 'driver') {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access']);
    exit();
}

$driver_id = $_SESSION['driver_id'];

try {
    $activities = [];

    // Get recent toll activities
    $stmt = $conn->prepare("
        SELECT 
            'toll' as type,
            'Toll Payment' as title,
            CONCAT('Toll payment for $', FORMAT(total_amount, 2), ' - ', invoice_number) as description,
            created_at as activity_date,
            status,
            'fas fa-road' as icon
        FROM tbltolls_violations 
        WHERE driver_id = ? 
        ORDER BY created_at DESC 
        LIMIT 5
    ");
    $stmt->execute([$driver_id]);
    $toll_activities = $stmt->fetchAll();

    foreach ($toll_activities as $activity) {
        $activities[] = [
            'type' => $activity['type'],
            'title' => $activity['title'],
            'description' => $activity['description'],
            'date' => $activity['activity_date'],
            'status' => $activity['status'],
            'icon' => $activity['icon']
        ];
    }

    // Get recent reminders
    $stmt = $conn->prepare("
        SELECT 
            'reminder' as type,
            'Reminder Received' as title,
            content as description,
            created_at as activity_date,
            priority_level as status,
            'fas fa-bell' as icon
        FROM tblreminders 
        WHERE recipient_id = ?
        ORDER BY created_at DESC 
        LIMIT 3
    ");
    $stmt->execute([$driver_id]);
    $reminder_activities = $stmt->fetchAll();

    foreach ($reminder_activities as $activity) {
        $activities[] = [
            'type' => $activity['type'],
            'title' => $activity['title'],
            'description' => $activity['description'],
            'date' => $activity['activity_date'],
            'status' => $activity['status'],
            'icon' => $activity['icon']
        ];
    }

    // Sort all activities by date (most recent first)
    usort($activities, function ($a, $b) {
        return strtotime($b['date']) - strtotime($a['date']);
    });

    // Limit to 10 most recent activities
    $activities = array_slice($activities, 0, 10);

    // Format dates for display
    foreach ($activities as &$activity) {
        $activity['time_ago'] = getTimeAgo($activity['date']);
    }

    echo json_encode([
        'status' => 'success',
        'activities' => $activities
    ]);
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}

function getTimeAgo($datetime)
{
    $time = time() - strtotime($datetime);

    if ($time < 60) {
        return 'Just now';
    } elseif ($time < 3600) {
        $minutes = floor($time / 60);
        return $minutes . ' minute' . ($minutes > 1 ? 's' : '') . ' ago';
    } elseif ($time < 86400) {
        $hours = floor($time / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($time < 2592000) {
        $days = floor($time / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } elseif ($time < 31536000) {
        $months = floor($time / 2592000);
        return $months . ' month' . ($months > 1 ? 's' : '') . ' ago';
    } else {
        $years = floor($time / 31536000);
        return $years . ' year' . ($years > 1 ? 's' : '') . ' ago';
    }
}
