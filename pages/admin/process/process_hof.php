<?php

session_start();
require_once '../config/db_connect.php';

// --- LOG FUNCTION ---
function log_user_action($conn, $admin_id, $admin_type, $action, $description, $module = 'hall of fame management')
{
    $stmt = $conn->prepare("INSERT INTO tbl_user_logs (user_id, user_type, log_action, log_description, log_module, log_time) VALUES (?, ?, ?, ?, ?, NOW())");
    $stmt->execute([$admin_id, $admin_type, $action, $description, $module]);
}

// --- NOTIFICATION FUNCTIONS ---
function create_hof_notification($conn, $hof_id, $message, $type = 'hall_of_fame')
{
    $notif_stmt = $conn->prepare("INSERT INTO tbl_notifications (type, ref_id, message, is_global, created_at, updated_at) VALUES (?, ?, ?, 1, NOW(), NOW())");
    $notif_stmt->execute([$type, $hof_id, $message]);
    $notification_id = $conn->lastInsertId();

    $superadmins = $conn->query("SELECT id FROM tbladmin WHERE user_type = 'super_admin'")->fetchAll(PDO::FETCH_COLUMN);
    $users = $conn->query("SELECT id, user_type FROM tbluser")->fetchAll(PDO::FETCH_ASSOC);

    foreach ($superadmins as $admin_id) {
        $stmt = $conn->prepare("INSERT INTO tbl_user_notifications (notification_id, user_id, user_type, is_read, delivered_at) VALUES (?, ?, ?, 0, NOW())");
        $stmt->execute([$notification_id, $admin_id, 'super_admin']);
    }
    foreach ($users as $user) {
        $stmt = $conn->prepare("INSERT INTO tbl_user_notifications (notification_id, user_id, user_type, is_read, delivered_at) VALUES (?, ?, ?, 0, NOW())");
        $stmt->execute([$notification_id, $user['id'], $user['user_type']]);
    }

    return $notification_id;
}

function update_hof_notification($conn, $hof_id, $message)
{
    $notif_stmt = $conn->prepare("UPDATE tbl_notifications SET message=?, updated_at=NOW() WHERE type='hall_of_fame' AND ref_id=?");
    $notif_stmt->execute([$message, $hof_id]);
}

function delete_hof_notifications($conn, $hof_id)
{
    $notif_id_stmt = $conn->prepare("SELECT id FROM tbl_notifications WHERE type='hall_of_fame' AND ref_id=?");
    $notif_id_stmt->execute([$hof_id]);
    $notif_ids = $notif_id_stmt->fetchAll(PDO::FETCH_COLUMN);

    if ($notif_ids) {
        $in = str_repeat('?,', count($notif_ids) - 1) . '?';
        $del_user_notif = $conn->prepare("DELETE FROM tbl_user_notifications WHERE notification_id IN ($in)");
        $del_user_notif->execute($notif_ids);

        $del_notif = $conn->prepare("DELETE FROM tbl_notifications WHERE id IN ($in)");
        $del_notif->execute($notif_ids);
    }
}

$admin_id = $_SESSION['admin_id'] ?? null;
$admin_type = $_SESSION['user_type'] ?? 'admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Add Entry
    if (isset($_POST['action']) && $_POST['action'] === 'add') {
        $user_id = intval($_POST['user_id']);
        $badge_name = trim($_POST['badge_name']);
        $badge_color = trim($_POST['badge_color']);
        $bg_gradient = trim($_POST['bg_gradient']);
        $avatar_border = trim($_POST['avatar_border']);
        $description = trim($_POST['description'] ?? '');

        // Get user name for logging and notifications
        $stmt = $conn->prepare("SELECT name FROM tbluser WHERE id=?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        $user_name = $user ? $user['name'] : "User ID $user_id";

        // Insert Hall of Fame entry (no month_badges column)
        $stmt = $conn->prepare("INSERT INTO tbl_hof (user_id, badge_name, badge_color, description, card_bg_color, avatar_border, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$user_id, $badge_name, $badge_color, $description, $bg_gradient, $avatar_border]);
        $hof_id = $conn->lastInsertId();

        // Insert months into month_badges table
        $month_badges = [];
        if (isset($_POST['month_badges']) && is_array($_POST['month_badges'])) {
            $stmt_month = $conn->prepare("INSERT INTO month_badges (hof_id, month) VALUES (?, ?)");
            foreach ($_POST['month_badges'] as $month) {
                $month = trim($month);
                if ($month !== '') {
                    $stmt_month->execute([$hof_id, $month]);
                    $month_badges[] = $month;
                }
            }
        }

        // Create notification message
        $months_str = empty($month_badges) ? '' : ' for ' . implode(', ', $month_badges);
        $notif_message = "🏆 {$user_name} has been added to the Hall of Fame with the badge \"{$badge_name}\"{$months_str}! " .
            ($description ? "Achievement: {$description}" : "Congratulations on this outstanding achievement!");

        create_hof_notification($conn, $hof_id, $notif_message);

        // --- LOGGING ---
        if ($admin_id) {
            $months_str_log = empty($month_badges) ? 'no months' : implode(', ', $month_badges);
            $desc = "Added Hall of Fame entry for {$user_name} with badge '{$badge_name}', months: {$months_str_log}, description: '{$description}'.";
            log_user_action($conn, $admin_id, $admin_type, 'add', $desc, 'hall of fame management');
        }

        header("Location: ../hall_of_fame.view.php?success=added");
        exit;
    }

    // Edit Entry
    if (isset($_POST['action']) && $_POST['action'] === 'edit') {
        $id = intval($_POST['hof_id']);
        $user_id = intval($_POST['user_id']);
        $badge_name = trim($_POST['badge_name']);
        $badge_color = trim($_POST['badge_color']);
        $bg_gradient = trim($_POST['bg_gradient']);
        $avatar_border = trim($_POST['avatar_border']);
        $description = trim($_POST['description'] ?? '');

        // Get user name for logging and notifications
        $stmt = $conn->prepare("SELECT name FROM tbluser WHERE id=?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        $user_name = $user ? $user['name'] : "User ID $user_id";

        // Update Hall of Fame entry (no month_badges column)
        $stmt = $conn->prepare("UPDATE tbl_hof SET user_id=?, badge_name=?, badge_color=?, description=?, card_bg_color=?, avatar_border=? WHERE id=?");
        $stmt->execute([$user_id, $badge_name, $badge_color, $description, $bg_gradient, $avatar_border, $id]);

        // Delete old months
        $stmt_del = $conn->prepare("DELETE FROM month_badges WHERE hof_id = ?");
        $stmt_del->execute([$id]);

        // Insert new months
        $month_badges = [];
        if (isset($_POST['month_badges']) && is_array($_POST['month_badges'])) {
            $stmt_month = $conn->prepare("INSERT INTO month_badges (hof_id, month) VALUES (?, ?)");
            foreach ($_POST['month_badges'] as $month) {
                $month = trim($month);
                if ($month !== '') {
                    $stmt_month->execute([$id, $month]);
                    $month_badges[] = $month;
                }
            }
        }

        // Update notification message
        $months_str = empty($month_badges) ? '' : ' for ' . implode(', ', $month_badges);
        $notif_message = "✨ {$user_name}'s Hall of Fame entry has been updated! New badge: \"{$badge_name}\"{$months_str}. " .
            ($description ? "Updated achievement: {$description}" : "Keep up the excellent work!");

        update_hof_notification($conn, $id, $notif_message);

        // --- LOGGING ---
        if ($admin_id) {
            $months_str_log = empty($month_badges) ? 'no months' : implode(', ', $month_badges);
            $desc = "Edited Hall of Fame entry for {$user_name}: badge '{$badge_name}', months: {$months_str_log}, description: '{$description}'.";
            log_user_action($conn, $admin_id, $admin_type, 'edit', $desc, 'hall of fame management');
        }

        header("Location: ../hall_of_fame.view.php?success=edited");
        exit;
    }

    // Delete Entry
    if (isset($_POST['action']) && $_POST['action'] === 'delete') {
        $id = intval($_POST['hof_id']);

        // Get info for log and notification
        $stmt = $conn->prepare("SELECT h.user_id, h.badge_name, h.description, u.name FROM tbl_hof h LEFT JOIN tbluser u ON h.user_id = u.id WHERE h.id=?");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $user_name = ($row && $row['name']) ? $row['name'] : "User ID " . ($row['user_id'] ?? '');

        // Delete Hall of Fame entry
        $stmt = $conn->prepare("DELETE FROM tbl_hof WHERE id=?");
        $stmt->execute([$id]);

        // Delete related months
        $stmt = $conn->prepare("DELETE FROM month_badges WHERE hof_id=?");
        $stmt->execute([$id]);

        // Delete related notifications
        delete_hof_notifications($conn, $id);

        // --- LOGGING ---
        if ($admin_id && $row) {
            $desc = "Deleted Hall of Fame entry for {$user_name} with badge '{$row['badge_name']}'. Related notifications and months were also removed.";
            log_user_action($conn, $admin_id, $admin_type, 'delete', $desc, 'hall of fame management');
        }

        header("Location: ../hall_of_fame.view.php?success=deleted");
        exit;
    }

    // Upload Avatar Border
    if (isset($_POST['action']) && $_POST['action'] === 'upload_border' && isset($_FILES['border_image'])) {
        $file = $_FILES['border_image'];
        if ($file['error'] === 0 && $file['type'] === 'image/png') {
            $upload_dir = '../../../media/avatar_borders/';

            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }

            $filename = uniqid('border_') . '.png';
            $target = $upload_dir . $filename;
            if (move_uploaded_file($file['tmp_name'], $target)) {
                $border_name = trim($_POST['border_name']) ?: 'Custom Border';
                // Store relative path instead of full path
                $relative_path = '../../media/avatar_borders/' . $filename;
                $stmt = $conn->prepare("INSERT INTO tbl_avatar_borders (border_path, border_name) VALUES (?, ?)");
                $stmt->execute([$relative_path, $border_name]);

                // --- LOGGING ---
                if ($admin_id) {
                    $desc = "Uploaded new avatar border '{$border_name}' to '{$relative_path}'.";
                    log_user_action($conn, $admin_id, $admin_type, 'upload_border', $desc, 'hall of fame management');
                }

                header("Location: ../hall_of_fame.view.php?success=border_uploaded");
                exit;
            } else {
                header("Location: ../hall_of_fame.view.php?error=upload_failed");
                exit;
            }
        } else {
            header("Location: ../hall_of_fame.view.php?error=invalid_file");
            exit;
        }
    }
}

header("Location: ../hall_of_fame.view.php");
exit;