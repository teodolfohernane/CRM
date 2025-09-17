<?php
session_start();
require_once '../../../config/db_connect.php';

header('Content-Type: application/json');

$user_id = $_SESSION['admin_id'] ?? null;
$user_type = $_SESSION['user_type'] ?? null;

if (!$user_id || !$user_type) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($pdo))
    $pdo = $conn;

$action = $data['action'] ?? 'fetch';

if ($action === 'fetch') {
    // Fetch all schedules with users
    $stmt = $pdo->prepare("
        SELECT s.*, GROUP_CONCAT(CONCAT(u.id, ':', u.name, ':', u.profile_photo, ':', su.user_type) SEPARATOR '|') as users
        FROM tbl_schedules s
        LEFT JOIN tbl_schedule_users su ON s.id = su.schedule_id
        LEFT JOIN (
            SELECT id, name, profile_photo, 'admin' as user_type FROM tbladmin
            UNION ALL
            SELECT id, name, profile_photo, 'driver' as user_type FROM tbldriver
            UNION ALL
            SELECT id, name, profile_photo, 'accounting' as user_type FROM tblaccounting
            UNION ALL
            SELECT id, name, profile_photo, 'dispatch' as user_type FROM tbldispatch
            UNION ALL
            SELECT id, name, profile_photo, 'safety' as user_type FROM tblsafety
            UNION ALL
            SELECT id, name, profile_photo, 'user' as user_type FROM tbluser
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
                [$uid, $uname, $uphoto, $utype] = explode(':', $userStr);
                $users[] = [
                    'id' => $uid,
                    'name' => $uname,
                    'profile_photo' => $uphoto ?: 'https://ui-avatars.com/api/?name=' . urlencode($uname),
                    'user_type' => $utype
                ];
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
    // Use event_color from frontend, fallback to default if not set
    $event_color = isset($data['event_color']) && $data['event_color'] ? $data['event_color'] : 'linear-gradient(135deg, #e3f0ff 0%, #c9e6ff 100%)';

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
        $pdo->prepare("DELETE FROM tbl_schedule_users WHERE schedule_id=?")->execute([$schedule_id]);
    }

    $user_stmt = $pdo->prepare("INSERT INTO tbl_schedule_users (schedule_id, user_id, user_type) VALUES (?, ?, ?)");
    foreach ($data['users'] as $u) {
        $user_stmt->execute([$schedule_id, $u['id'], $u['user_type']]);
    }
    echo json_encode(['success' => true, 'id' => $schedule_id]);
    exit;
}

if ($action === 'delete') {
    if (empty($data['id'])) {
        echo json_encode(['success' => false, 'error' => 'Missing ID']);
        exit;
    }
    $stmt = $pdo->prepare("DELETE FROM tbl_schedules WHERE id=?");
    $stmt->execute([$data['id']]);
    echo json_encode(['success' => true]);
    exit;
}

echo json_encode(['success' => false, 'error' => 'Invalid action']);