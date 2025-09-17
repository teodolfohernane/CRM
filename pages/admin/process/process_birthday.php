<?php
session_start();
require_once '../config/db_connect.php';

// --- LOG FUNCTION ---
function log_user_action($conn, $admin_id, $admin_type, $action, $description, $module = 'birthday management')
{
    $stmt = $conn->prepare("INSERT INTO tbl_user_logs (user_id, user_type, log_action, log_description, log_module, log_time) VALUES (?, ?, ?, ?, ?, NOW())");
    $stmt->execute([$admin_id, $admin_type, $action, $description, $module]);
}

function uploadImage($file, $dir)
{
    if (!isset($file['tmp_name']) || !$file['tmp_name'])
        return '';
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($ext, $allowed))
        return false;
    $filename = uniqid() . '.' . $ext;
    $target = $dir . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $target))
        return false;
    return $filename;
}

function respond($success, $message, $redirect = '../birthday.view.php?msg=added')
{
    if (
        isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
    ) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => $success,
            'message' => $message
        ]);
        exit;
    } else {
        header("Location: $redirect");
        exit;
    }
}

$admin_id = $_SESSION['admin_id'] ?? null;
$admin_type = $_SESSION['user_type'] ?? 'admin';

// Add Birthday Greeting
if (isset($_POST['action']) && $_POST['action'] === 'add') {
    $user_id = intval($_POST['user_id'] ?? 0);
    $greeting = trim($_POST['greeting'] ?? '');
    $template_id = $_POST['template_id'] ?? null;
    $scheduled_at = $_POST['scheduled_at'] ?? date('Y-m-d H:i:s');
    $destinations = $_POST['destination'] ?? [];
    $destination = implode(', ', $destinations);

    // Validate
    if (!$user_id || !$greeting) {
        respond(false, 'Please fill in all required fields.', '../birthday.view.php?msg=empty_fields');
    }

    // Get user name for logging
    $stmt = $conn->prepare("SELECT name FROM tbluser WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    $user_name = $user ? $user['name'] : "User ID $user_id";

    // Handle image upload
    $image = '';
    if (isset($_FILES['image']) && $_FILES['image']['tmp_name']) {
        $img = uploadImage($_FILES['image'], '../../../uploads/birthdays');
        if ($img === false) {
            respond(false, 'Invalid image.', '../birthday.view.php?msg=invalid_image');
        }
        $image = $img;
    }

    $stmt = $conn->prepare("INSERT INTO birthdays (user_id, greeting, template_id, image, destination, scheduled_at, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $status = (strtotime($scheduled_at) > time()) ? 'scheduled' : 'posted';
    $stmt->execute([$user_id, $greeting, $template_id ?: null, $image, $destination, $scheduled_at, $status]);
    $birthday_id = $conn->lastInsertId();

    // Insert notification into tbl_notifications (type = 'birthday', ref_id = $birthday_id, is_global = 1)
    $notif_stmt = $conn->prepare("INSERT INTO tbl_notifications (type, ref_id, message, is_global, created_at, updated_at) VALUES (?, ?, ?, 1, NOW(), NOW())");
    $notif_stmt->execute(['birthday', $birthday_id, $greeting]);
    $notification_id = $conn->lastInsertId();

    // Insert user notifications for all superadmins and all users
    $superadmins = $conn->query("SELECT id FROM tbladmin WHERE user_type = 'super_admin'")->fetchAll(PDO::FETCH_COLUMN);
    $users = $conn->query("SELECT id, user_type FROM tbluser")->fetchAll(PDO::FETCH_ASSOC);

    foreach ($superadmins as $admin_id2) {
        $stmt = $conn->prepare("INSERT INTO tbl_user_notifications (notification_id, user_id, user_type, is_read, delivered_at) VALUES (?, ?, ?, 0, NOW())");
        $stmt->execute([$notification_id, $admin_id2, 'super_admin']);
    }
    foreach ($users as $user2) {
        $stmt = $conn->prepare("INSERT INTO tbl_user_notifications (notification_id, user_id, user_type, is_read, delivered_at) VALUES (?, ?, ?, 0, NOW())");
        $stmt->execute([$notification_id, $user2['id'], $user2['user_type']]);
    }

    // --- LOGGING ---
    if ($admin_id) {
        $desc = "Added birthday greeting for {$user_name} with message: '{$greeting}'"
            . ($status === 'scheduled' ? " (scheduled for {$scheduled_at})" : " (posted immediately)")
            . ($destination ? " to: {$destination}." : ".");
        log_user_action($conn, $admin_id, $admin_type, 'add', $desc, 'birthday management');
    }

    $msg = ($status === 'scheduled') ? 'Birthday greeting scheduled!' : 'Birthday greeting added!';
    respond(true, $msg, "../birthday.view.php?msg=" . ($status === 'scheduled' ? 'scheduled' : 'added'));
}

// Edit Birthday Greeting
if (isset($_POST['action']) && $_POST['action'] === 'edit' && isset($_POST['id'])) {
    $id = intval($_POST['id']);
    $user_id = intval($_POST['user_id'] ?? 0);
    $greeting = trim($_POST['greeting'] ?? '');
    $template_id = $_POST['template_id'] ?? null;
    $scheduled_at = $_POST['scheduled_at'] ?? date('Y-m-d H:i:s');
    $destinations = $_POST['destination'] ?? [];
    $destination = implode(', ', $destinations);

    // Validate
    if (!$user_id || !$greeting) {
        respond(false, 'Please fill in all required fields.', '../birthday.view.php?msg=empty_fields');
    }

    // Get user name for logging
    $stmt = $conn->prepare("SELECT name FROM tbluser WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    $user_name = $user ? $user['name'] : "User ID $user_id";

    // Get old image
    $stmt = $conn->prepare("SELECT image FROM birthdays WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    $old_image = $row ? $row['image'] : '';

    // Handle image upload (replace if new uploaded, else keep old)
    $image = $old_image;
    if (isset($_FILES['image']) && $_FILES['image']['tmp_name']) {
        $img = uploadImage($_FILES['image'], '../../../uploads/birthdays');
        if ($img === false) {
            respond(false, 'Invalid image.', '../birthday.view.php?msg=invalid_image');
        }
        // Optionally delete old image file
        if ($old_image && file_exists('../../../uploads/birthdays/' . $old_image)) {
            @unlink('../../../uploads/birthdays/' . $old_image);
        }
        $image = $img;
    }

    // Update birthdays
    $status = (strtotime($scheduled_at) > time()) ? 'scheduled' : 'posted';
    $stmt = $conn->prepare("UPDATE birthdays SET user_id=?, greeting=?, template_id=?, image=?, destination=?, scheduled_at=?, status=? WHERE id=?");
    $stmt->execute([$user_id, $greeting, $template_id ?: null, $image, $destination, $scheduled_at, $status, $id]);

    // Update notification in tbl_notifications
    $notif_stmt = $conn->prepare("UPDATE tbl_notifications SET message=?, updated_at=NOW() WHERE type='birthday' AND ref_id=?");
    $notif_stmt->execute([$greeting, $id]);

    // --- LOGGING ---
    if ($admin_id) {
        $desc = "Edited birthday greeting for {$user_name} with message: '{$greeting}'"
            . ($status === 'scheduled' ? " (scheduled for {$scheduled_at})" : " (posted immediately)")
            . ($destination ? " to: {$destination}." : ".");
        log_user_action($conn, $admin_id, $admin_type, 'edit', $desc, 'birthday management');
    }

    $msg = ($status === 'scheduled') ? 'Birthday greeting scheduled!' : 'Birthday greeting updated!';
    respond(true, $msg, "../birthday.view.php?msg=" . ($status === 'scheduled' ? 'scheduled' : 'updated'));
}

// Add Template
if (isset($_POST['action']) && $_POST['action'] === 'add_template') {
    $title = trim($_POST['title'] ?? '');
    if (!$title) {
        respond(false, 'Please enter a template title.', '../birthday.view.php?msg=empty_fields');
    }
    $image = '';
    if (isset($_FILES['image']) && $_FILES['image']['tmp_name']) {
        $img = uploadImage($_FILES['image'], '../../../uploads/birthday_templates');
        if ($img === false) {
            respond(false, 'Invalid image.', '../birthday.view.php?msg=invalid_image');
        }
        $image = $img;
    }
    $stmt = $conn->prepare("INSERT INTO birthday_templates (title, image) VALUES (?, ?)");
    $stmt->execute([$title, $image]);

    // --- LOGGING ---
    if ($admin_id) {
        $desc = "Added birthday template titled '{$title}'.";
        log_user_action($conn, $admin_id, $admin_type, 'add_template', $desc, 'birthday management');
    }

    respond(true, 'Template added!', '../birthday.view.php?msg=added');
}

// Delete Template
if (isset($_POST['action']) && $_POST['action'] === 'delete_template' && isset($_POST['id'])) {
    $id = intval($_POST['id']);
    // Optionally: delete image file from server
    $stmt = $conn->prepare("SELECT title, image FROM birthday_templates WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row && $row['image'] && file_exists('../../../uploads/birthday_templates/' . $row['image'])) {
        @unlink('../../../uploads/birthday_templates/' . $row['image']);
    }
    $stmt = $conn->prepare("DELETE FROM birthday_templates WHERE id = ?");
    $stmt->execute([$id]);

    // --- LOGGING ---
    if ($admin_id && $row && $row['title']) {
        $desc = "Deleted birthday template titled '{$row['title']}'.";
        log_user_action($conn, $admin_id, $admin_type, 'delete_template', $desc, 'birthday management');
    }

    respond(true, 'Template deleted!', '../birthday.view.php?msg=deleted');
}

// Delete Birthday and related notifications
if (isset($_POST['action']) && $_POST['action'] === 'delete_birthday' && isset($_POST['id'])) {
    $id = intval($_POST['id']);
    // Optionally: delete image file from server
    $stmt = $conn->prepare("SELECT b.greeting, b.image, u.name FROM birthdays b LEFT JOIN tbluser u ON b.user_id = u.id WHERE b.id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    $user_name = ($row && $row['name']) ? $row['name'] : '';

    if ($row && $row['image'] && file_exists('../../../uploads/birthdays/' . $row['image'])) {
        @unlink('../../../uploads/birthdays/' . $row['image']);
    }
    $stmt = $conn->prepare("DELETE FROM birthdays WHERE id = ?");
    $stmt->execute([$id]);
    // Delete notification(s) as well
    $notif_id_stmt = $conn->prepare("SELECT id FROM tbl_notifications WHERE type='birthday' AND ref_id=?");
    $notif_id_stmt->execute([$id]);
    $notif_ids = $notif_id_stmt->fetchAll(PDO::FETCH_COLUMN);
    if ($notif_ids) {
        // Delete from tbl_user_notifications
        $in = str_repeat('?,', count($notif_ids) - 1) . '?';
        $del_user_notif = $conn->prepare("DELETE FROM tbl_user_notifications WHERE notification_id IN ($in)");
        $del_user_notif->execute($notif_ids);
        // Delete from tbl_notifications
        $del_notif = $conn->prepare("DELETE FROM tbl_notifications WHERE id IN ($in)");
        $del_notif->execute($notif_ids);
    }

    // --- LOGGING ---
    if ($admin_id && $row && $row['greeting']) {
        $desc = "Deleted birthday greeting for {$user_name} with message: '{$row['greeting']}'. Related notifications and image were also removed.";
        log_user_action($conn, $admin_id, $admin_type, 'delete_birthday', $desc, 'birthday management');
    }

    respond(true, 'Birthday greeting deleted!', '../birthday.view.php?msg=deleted');
}

// Default fallback
respond(false, 'Invalid request.', '../birthday.view.php');