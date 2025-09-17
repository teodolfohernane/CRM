<?php
session_start();
require_once '../config/db_connect.php';

header('Content-Type: application/json');

// --- LOG FUNCTION ---
function log_user_action($conn, $admin_id, $admin_type, $action, $description, $module = 'schedule management')
{
    $stmt = $conn->prepare("INSERT INTO tbl_user_logs (user_id, user_type, log_action, log_description, log_module, log_time) VALUES (?, ?, ?, ?, ?, NOW())");
    $stmt->execute([$admin_id, $admin_type, $action, $description, $module]);
}

$user_id = $_SESSION['admin_id'] ?? null;
$user_type = $_SESSION['user_type'] ?? null;

if (!$user_id || !$user_type) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($pdo)) {
    $pdo = $conn;
}

$action = $data['action'] ?? 'fetch';

if ($action === 'fetch') {
    // Fetch all schedules with users - Fixed query for correct table structure
    $stmt = $pdo->prepare("
        SELECT s.*, GROUP_CONCAT(CONCAT(u.id, ':', u.name, ':', u.profile_photo, ':', su.user_type) SEPARATOR '|') as users
        FROM tbl_schedules s
        LEFT JOIN tbl_schedule_users su ON s.id = su.schedule_id
        LEFT JOIN (
            SELECT id, name, profile_photo, 'super_admin' as user_type FROM tbladmin
            UNION ALL
            SELECT id, name, profile_photo, user_type FROM tbluser
        ) u ON su.user_id = u.id AND su.user_type = u.user_type
        GROUP BY s.id
        ORDER BY s.date, s.start_time
    ");
    $stmt->execute();
    $schedules = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $users = [];
        if ($row['users']) {
            foreach (explode('|', $row['users']) as $userStr) {
                $parts = explode(':', $userStr);
                if (count($parts) >= 4) {
                    list($uid, $uname, $uphoto, $utype) = $parts;
                    $users[] = [
                        'id' => $uid,
                        'name' => $uname,
                        'profile_photo' => $uphoto ?: 'https://ui-avatars.com/api/?name=' . urlencode($uname),
                        'user_type' => $utype
                    ];
                }
            }
        }
        $schedules[] = [
            'id' => $row['id'],
            'title' => $row['title'],
            'status' => $row['status'],
            'date' => $row['date'],
            'start_time' => $row['start_time'],
            'end_time' => $row['end_time'],
            'all_day' => $row['all_day'],
            'created_by' => $row['created_by'],
            'users' => $users
        ];
    }
    echo json_encode(['success' => true, 'schedules' => $schedules]);
    exit;
}

if ($action === 'add' || $action === 'update') {
    try {
        $required = ['title', 'date', 'users'];
        foreach ($required as $f) {
            if (!isset($data[$f]) || $data[$f] === '' || $data[$f] === null) {
                echo json_encode(['success' => false, 'error' => "Missing $f"]);
                exit;
            }
        }

        $all_day = !empty($data['all_day']) ? 1 : 0;
        $start_time = $all_day ? null : ($data['start_time'] ?? null);
        $end_time = $all_day ? null : ($data['end_time'] ?? null);
        $event_color = isset($data['event_color']) && $data['event_color'] ? $data['event_color'] : 'linear-gradient(135deg, #e3f0ff 0%, #c9e6ff 100%)';

        // Get user names for logging - Fixed query
        $user_names = [];
        foreach ($data['users'] as $u) {
            $stmt = $pdo->prepare("
                SELECT name FROM (
                    SELECT id, name, 'super_admin' as user_type FROM tbladmin
                    UNION ALL
                    SELECT id, name, user_type FROM tbluser
                ) users WHERE id = ? AND user_type = ?
            ");
            $stmt->execute([$u['id'], $u['user_type']]);
            $user_result = $stmt->fetch(PDO::FETCH_ASSOC);
            $user_names[] = $user_result ? $user_result['name'] : "Unknown User";
        }

        if ($action === 'add') {
            $stmt = $pdo->prepare("INSERT INTO tbl_schedules (title, status, date, start_time, end_time, all_day, created_by, user_type, event_color) VALUES (?, 'active', ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $data['title'],
                $data['date'],
                $start_time,
                $end_time,
                $all_day,
                $user_id,
                $user_type,
                $event_color
            ]);
            $schedule_id = $pdo->lastInsertId();

            // Create notification for new schedule with proper time formatting
            if ($all_day) {
                $time_display = 'All Day';
            } else {
                $start_time_12hr = date('g:i A', strtotime($start_time)); // Converts 17:45 to 5:45 PM
                $end_time_12hr = date('g:i A', strtotime($end_time));     // Converts 05:45 to 5:45 AM
                $time_display = "{$start_time_12hr} - {$end_time_12hr}";
            }
            $formatted_date = date('M j', strtotime($data['date'])); // Converts 2025-08-10 to Aug 10
            $notification_message = "{$data['title']} on {$formatted_date} ({$time_display})";
            $notif_stmt = $pdo->prepare("INSERT INTO tbl_notifications (type, ref_id, message, is_global, created_at, updated_at) VALUES (?, ?, ?, 1, NOW(), NOW())");
            $notif_stmt->execute(['schedule', $schedule_id, $notification_message]);
            $notification_id = $pdo->lastInsertId();

            // Notify ALL users - admins and regular users
            // Get all superadmins
            $superadmins = $pdo->query("SELECT id FROM tbladmin")->fetchAll(PDO::FETCH_COLUMN);

            foreach ($superadmins as $admin_id2) {
                $stmt = $pdo->prepare("INSERT INTO tbl_user_notifications (notification_id, user_id, user_type, is_read, delivered_at) VALUES (?, ?, ?, 0, NOW())");
                $stmt->execute([$notification_id, $admin_id2, 'super_admin']);
            }

            // Get all regular users with all user types
            $all_users = $pdo->query("SELECT id, user_type FROM tbluser")->fetchAll(PDO::FETCH_ASSOC);

            foreach ($all_users as $user) {
                $stmt = $pdo->prepare("INSERT INTO tbl_user_notifications (notification_id, user_id, user_type, is_read, delivered_at) VALUES (?, ?, ?, 0, NOW())");
                $stmt->execute([$notification_id, $user['id'], $user['user_type']]);
            }

            // --- LOGGING ---
            if ($all_day) {
                $time_info = 'all-day event';
            } else {
                $start_time_12hr = date('g:i A', strtotime($start_time));
                $end_time_12hr = date('g:i A', strtotime($end_time));
                $time_info = "from {$start_time_12hr} to {$end_time_12hr}";
            }
            $assigned_users = implode(', ', $user_names);
            $desc = "Created new schedule '{$data['title']}' scheduled for {$formatted_date} ({$time_info}). Assigned users: {$assigned_users}. Notification sent to all users.";
            log_user_action($pdo, $user_id, $user_type, 'add', $desc, 'schedule management');

        } else {
            if (empty($data['id'])) {
                echo json_encode(['success' => false, 'error' => 'Missing ID']);
                exit;
            }
            $schedule_id = $data['id'];
            $stmt = $pdo->prepare("UPDATE tbl_schedules SET title=?, date=?, start_time=?, end_time=?, all_day=?, user_type=?, event_color=? WHERE id=?");
            $stmt->execute([
                $data['title'],
                $data['date'],
                $start_time,
                $end_time,
                $all_day,
                $user_type,
                $event_color,
                $schedule_id
            ]);

            // Update notification in tbl_notifications with proper time formatting
            if ($all_day) {
                $time_display = 'All Day';
            } else {
                $start_time_12hr = date('g:i A', strtotime($start_time)); // Converts 17:45 to 5:45 PM
                $end_time_12hr = date('g:i A', strtotime($end_time));     // Converts 05:45 to 5:45 AM
                $time_display = "{$start_time_12hr} - {$end_time_12hr}";
            }
            $formatted_date = date('M j', strtotime($data['date'])); // Converts 2025-08-10 to Aug 10
            $notification_message = "Schedule Updated: {$data['title']} on {$formatted_date} ({$time_display})";
            $notif_stmt = $pdo->prepare("UPDATE tbl_notifications SET message=?, updated_at=NOW() WHERE type='schedule' AND ref_id=?");
            $notif_stmt->execute([$notification_message, $schedule_id]);

            // For updates, we don't add new user notifications since the existing ones will show the updated message

            // --- LOGGING ---
            if ($all_day) {
                $time_info = 'all-day event';
            } else {
                $start_time_12hr = date('g:i A', strtotime($start_time));
                $end_time_12hr = date('g:i A', strtotime($end_time));
                $time_info = "from {$start_time_12hr} to {$end_time_12hr}";
            }
            $assigned_users = implode(', ', $user_names);
            $desc = "Updated schedule '{$data['title']}' scheduled for {$formatted_date} ({$time_info}). Assigned users: {$assigned_users}.";
            log_user_action($pdo, $user_id, $user_type, 'edit', $desc, 'schedule management');

            $pdo->prepare("DELETE FROM tbl_schedule_users WHERE schedule_id=?")->execute([$schedule_id]);
        }

        $user_stmt = $pdo->prepare("INSERT INTO tbl_schedule_users (schedule_id, user_id, user_type) VALUES (?, ?, ?)");
        foreach ($data['users'] as $u) {
            $user_stmt->execute([$schedule_id, $u['id'], $u['user_type']]);
        }
        echo json_encode(['success' => true, 'id' => $schedule_id]);
        exit;

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}

if ($action === 'delete') {
    try {
        if (empty($data['id'])) {
            echo json_encode(['success' => false, 'error' => 'Missing ID']);
            exit;
        }

        // Get schedule details for logging
        $stmt = $pdo->prepare("SELECT title, date FROM tbl_schedules WHERE id=?");
        $stmt->execute([$data['id']]);
        $schedule = $stmt->fetch(PDO::FETCH_ASSOC);

        $stmt = $pdo->prepare("DELETE FROM tbl_schedules WHERE id=?");
        $stmt->execute([$data['id']]);

        // Delete related notifications
        $notif_id_stmt = $pdo->prepare("SELECT id FROM tbl_notifications WHERE type='schedule' AND ref_id=?");
        $notif_id_stmt->execute([$data['id']]);
        $notif_ids = $notif_id_stmt->fetchAll(PDO::FETCH_COLUMN);
        if ($notif_ids) {
            // Delete from tbl_user_notifications
            $in = str_repeat('?,', count($notif_ids) - 1) . '?';
            $del_user_notif = $pdo->prepare("DELETE FROM tbl_user_notifications WHERE notification_id IN ($in)");
            $del_user_notif->execute($notif_ids);
            // Delete from tbl_notifications
            $del_notif = $pdo->prepare("DELETE FROM tbl_notifications WHERE id IN ($in)");
            $del_notif->execute($notif_ids);
        }

        // --- LOGGING ---
        if ($schedule) {
            $formatted_date = date('M j', strtotime($schedule['date']));
            $desc = "Deleted schedule '{$schedule['title']}' that was scheduled for {$formatted_date}. Related notifications and user assignments were also removed.";
            log_user_action($pdo, $user_id, $user_type, 'delete', $desc, 'schedule management');
        }

        echo json_encode(['success' => true]);
        exit;

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}

echo json_encode(['success' => false, 'error' => 'Invalid action']);
?>