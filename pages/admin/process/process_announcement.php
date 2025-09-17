<?php
session_start();
require_once '../config/db_connect.php';

// --- LOG FUNCTION ---
function log_user_action($conn, $admin_id, $admin_type, $action, $description, $module = 'announcement management')
{
    $stmt = $conn->prepare("INSERT INTO tbl_user_logs (user_id, user_type, log_action, log_description, log_module, log_time) VALUES (?, ?, ?, ?, ?, NOW())");
    $stmt->execute([$admin_id, $admin_type, $action, $description, $module]);
}

function handle_image_upload($input_name, $old_image = null)
{
    $upload_dir = '../../../uploads/announcements/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    if (isset($_FILES[$input_name]) && $_FILES[$input_name]['error'] === UPLOAD_ERR_OK) {
        $tmp_name = $_FILES[$input_name]['tmp_name'];
        $ext = strtolower(pathinfo($_FILES[$input_name]['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']))
            return $old_image;
        $filename = uniqid('ann_', true) . '.' . $ext;
        $destination = $upload_dir . $filename;
        if (move_uploaded_file($tmp_name, $destination)) {
            if ($old_image && file_exists($upload_dir . $old_image)) {
                @unlink($upload_dir . $old_image);
            }
            return $filename;
        }
    }
    return $old_image;
}

// Detect AJAX request
$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest';

$admin_id = $_SESSION['admin_id'] ?? null;
$admin_type = $_SESSION['user_type'] ?? 'admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $title = trim($_POST['title'] ?? '');
    $details = trim($_POST['details'] ?? '');
    $department = isset($_POST['department']) && $_POST['department'] !== '' ? trim($_POST['department']) : null;
    $user_type = isset($_POST['user_type']) && $_POST['user_type'] !== '' ? trim($_POST['user_type']) : null;

    if ($title === '' || $details === '') {
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Please fill all required fields.']);
            exit();
        }
        header("Location: ../announcement.view.php?msg=empty_fields");
        exit();
    }

    if ($_POST['action'] === 'add') {
        $image = handle_image_upload('image');
        $author = $_SESSION['admin_name'] ?? $_SESSION['username'] ?? 'Unknown';
        $stmt = $conn->prepare("INSERT INTO announcements (title, details, image, department, user_type, author, archived, created_at) VALUES (?, ?, ?, ?, ?, ?, 0, NOW())");
        $stmt->execute([$title, $details, $image, $department, $user_type, $author]);

        // Insert notification into tbl_notifications (type = 'announcement', ref_id = announcement_id, is_global = 1)
        $announcement_id = $conn->lastInsertId();
        $notif_stmt = $conn->prepare("INSERT INTO tbl_notifications (type, ref_id, message, is_global, created_at, updated_at) VALUES (?, ?, ?, 1, NOW(), NOW())");
        $notif_stmt->execute(['announcement', $announcement_id, $title]);
        $notification_id = $conn->lastInsertId();

        // Insert user notifications for all superadmins and all users
        $superadmins = $conn->query("SELECT id FROM tbladmin WHERE user_type = 'super_admin'")->fetchAll(PDO::FETCH_COLUMN);
        $users = $conn->query("SELECT id, user_type FROM tbluser")->fetchAll(PDO::FETCH_ASSOC);

        foreach ($superadmins as $admin_id2) {
            $stmt = $conn->prepare("INSERT INTO tbl_user_notifications (notification_id, user_id, user_type, is_read, delivered_at) VALUES (?, ?, ?, 0, NOW())");
            $stmt->execute([$notification_id, $admin_id2, 'super_admin']);
        }
        foreach ($users as $user) {
            $stmt = $conn->prepare("INSERT INTO tbl_user_notifications (notification_id, user_id, user_type, is_read, delivered_at) VALUES (?, ?, ?, 0, NOW())");
            $stmt->execute([$notification_id, $user['id'], $user['user_type']]);
        }

        // --- LOGGING ---
        if ($admin_id) {
            $desc = "Created a new announcement titled '{$title}' for " .
                ($department ? "department '{$department}'" : "all departments") . " and " .
                ($user_type ? "user type '{$user_type}'." : "all user types.");
            log_user_action($conn, $admin_id, $admin_type, 'add', $desc, 'announcement management');
        }

        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Announcement added!']);
            exit();
        }
        header("Location: ../announcement.view.php?msg=added");
        exit();
    }

    if ($_POST['action'] === 'update' && isset($_POST['id'])) {
        $id = intval($_POST['id']);
        $stmt = $conn->prepare("SELECT image FROM announcements WHERE id = ?");
        $stmt->execute([$id]);
        $old = $stmt->fetch();
        $old_image = $old ? $old['image'] : null;
        $image = handle_image_upload('image', $old_image);
        $author = $_SESSION['admin_name'] ?? $_SESSION['username'] ?? 'Unknown';
        $stmt = $conn->prepare("UPDATE announcements SET title=?, details=?, image=?, department=?, user_type=?, author=?, updated_at=NOW() WHERE id=?");
        $stmt->execute([$title, $details, $image, $department, $user_type, $author, $id]);

        // Update notification message in tbl_notifications
        $notif_stmt = $conn->prepare("UPDATE tbl_notifications SET message=?, updated_at=NOW() WHERE type='announcement' AND ref_id=?");
        $notif_stmt->execute([$title, $id]);

        // --- LOGGING ---
        if ($admin_id) {
            $desc = "Updated announcement to title '{$title}' for " .
                ($department ? "department '{$department}'" : "all departments") . " and " .
                ($user_type ? "user type '{$user_type}'." : "all user types.");
            log_user_action($conn, $admin_id, $admin_type, 'update', $desc, 'announcement management');
        }

        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Announcement updated!']);
            exit();
        }
        header("Location: ../announcement.view.php?msg=updated");
        exit();
    }
}

if (isset($_GET['action'], $_GET['id'])) {
    $id = intval($_GET['id']);
    $admin_id = $_SESSION['admin_id'] ?? null;
    $admin_type = $_SESSION['user_type'] ?? 'admin';

    if ($_GET['action'] === 'delete') {
        // Delete image file from server
        $stmt = $conn->prepare("SELECT title, image FROM announcements WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row && $row['image']) {
            $img_path = '../../../uploads/announcements/' . $row['image'];
            if (file_exists($img_path))
                @unlink($img_path);
        }
        // Delete announcement
        $stmt = $conn->prepare("DELETE FROM announcements WHERE id = ?");
        $stmt->execute([$id]);
        // Delete notification(s) as well
        $notif_id_stmt = $conn->prepare("SELECT id FROM tbl_notifications WHERE type='announcement' AND ref_id=?");
        $notif_id_stmt->execute([$id]);
        $notif_ids = $notif_id_stmt->fetchAll(PDO::FETCH_COLUMN);
        if ($notif_ids) {
            $in = str_repeat('?,', count($notif_ids) - 1) . '?';
            $del_user_notif = $conn->prepare("DELETE FROM tbl_user_notifications WHERE notification_id IN ($in)");
            $del_user_notif->execute($notif_ids);
            // Delete from tbl_notifications
            $del_notif = $conn->prepare("DELETE FROM tbl_notifications WHERE id IN ($in)");
            $del_notif->execute($notif_ids);
        }
        // --- LOGGING ---
        if ($admin_id && $row && $row['title']) {
            $desc = "Deleted announcement titled '{$row['title']}'. Related notifications and image were also removed.";
            log_user_action($conn, $admin_id, $admin_type, 'delete', $desc, 'announcement management');
        }
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Announcement deleted!']);
            exit();
        }
        header("Location: ../announcement.view.php?msg=deleted");
        exit();
    }
    if ($_GET['action'] === 'archive') {
        $stmt = $conn->prepare("SELECT title FROM announcements WHERE id=?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        $stmt = $conn->prepare("UPDATE announcements SET archived=1 WHERE id=?");
        $stmt->execute([$id]);
        // --- LOGGING ---
        if ($admin_id && $row && $row['title']) {
            $desc = "Archived announcement titled '{$row['title']}'.";
            log_user_action($conn, $admin_id, $admin_type, 'archive', $desc, 'announcement management');
        }
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Announcement archived!']);
            exit();
        }
        header("Location: ../announcement.view.php?msg=archived");
        exit();
    }
    if ($_GET['action'] === 'unarchive') {
        $stmt = $conn->prepare("SELECT title FROM announcements WHERE id=?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        $stmt = $conn->prepare("UPDATE announcements SET archived=0 WHERE id=?");
        $stmt->execute([$id]);
        // --- LOGGING ---
        if ($admin_id && $row && $row['title']) {
            $desc = "Unarchived announcement titled '{$row['title']}'.";
            log_user_action($conn, $admin_id, $admin_type, 'unarchive', $desc, 'announcement management');
        }
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Announcement unarchived!']);
            exit();
        }
        header("Location: ../announcement.view.php?archived=1&msg=unarchived");
        exit();
    }
}

// Default fallback
if ($isAjax) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit();
}
header("Location: ../announcement.view.php");
exit();