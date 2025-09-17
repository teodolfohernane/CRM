<?php
require_once __DIR__ . '/../config/db_connect.php';

// Get today's month and day
$today = date('m-d');

// Find users whose birthday is today
$stmt = $conn->prepare("SELECT * FROM tbluser WHERE DATE_FORMAT(birthdate, '%m-%d') = ?");
$stmt->execute([$today]);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($users as $user) {
    // Check if notification already exists for this user and this year
    $year = date('Y');
    $notif_check = $conn->prepare("
        SELECT id FROM tbl_notifications
        WHERE type = 'birthday' AND ref_id = ? AND YEAR(created_at) = ?
    ");
    $notif_check->execute([$user['id'], $year]);
    if ($notif_check->fetch()) {
        continue; // Already notified this year
    }

    // Create notification
    $greeting = "Happy Birthday, " . $user['name'] . "!";
    $notif_stmt = $conn->prepare("INSERT INTO tbl_notifications (type, ref_id, message, is_global, created_at, updated_at) VALUES (?, ?, ?, 1, NOW(), NOW())");
    $notif_stmt->execute(['birthday', $user['id'], $greeting]);
    $notification_id = $conn->lastInsertId();

    // Notify all superadmins and all users
    $superadmins = $conn->query("SELECT id FROM tbladmin WHERE user_type = 'super_admin'")->fetchAll(PDO::FETCH_COLUMN);
    $all_users = $conn->query("SELECT id, user_type FROM tbluser")->fetchAll(PDO::FETCH_ASSOC);

    foreach ($superadmins as $admin_id) {
        $stmt2 = $conn->prepare("INSERT INTO tbl_user_notifications (notification_id, user_id, user_type, is_read, delivered_at) VALUES (?, ?, ?, 0, NOW())");
        $stmt2->execute([$notification_id, $admin_id, 'super_admin']);
    }
    foreach ($all_users as $u) {
        $stmt2 = $conn->prepare("INSERT INTO tbl_user_notifications (notification_id, user_id, user_type, is_read, delivered_at) VALUES (?, ?, ?, 0, NOW())");
        $stmt2->execute([$notification_id, $u['id'], $u['user_type']]);
    }
}