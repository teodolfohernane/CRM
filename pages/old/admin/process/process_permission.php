<?php
session_start();
require_once '../config/db_connect.php';


if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    if ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '' === 'XMLHttpRequest') {
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
        exit();
    }
    header("Location: sign-in.view.php");
    exit();
}

header('Content-Type: application/json');

$permissions = $_POST['permissions'] ?? [];
$all_features = [
    'general_update' => ['update'],
    'general_view' => ['view'],
    'modules' => [
        // --- ADMIN/COMMON MODULES ---
        'dashboard',
        'users',
        'active_users',
        'user_logs',
        'dispatch',
        'safety',
        'accounting',
        'driver_overview',
        'driver_profiles',
        'driver_logs',
        'file_manager',
        'folder',
        'retrieval',
        'reports',
        'account_settings',
        'system_settings',
        'system_logs',
        'quicklinks',
        'compliance',
        'brokerage',
        // --- ACCOUNTING ---
        'loans',
        'tolls',
        'truck_rentals',
        'lease_purchase',
        'lampugnano',
        'fuel',
        'driver_profile',
        'notes',
        'messages',
        // --- DISPATCH ---
        'dispatch_management',
        'rate_confirmation',
        'driver_equipment',
        'account_profile',
        'dispatcher_pay',
        'announcements',
        'schedule',
        'eld',
        'load_board',
        'project_management',
        // --- DRIVER ---
        'payroll',
        'loads',
        'announcement',
        'hall_of_fame',
        'violation',
        'maintenance',
        'birthday_notification',
        // --- SAFETY ---
        'safety_compliance',
        'claims',
        'notes_reminders',
        'renewals',
        // Add more as needed, but only ONCE each!
    ],
];

function get_selected_features($permissions, $all_features)
{
    $selected = [];
    foreach ($all_features as $feature => $perms) {
        foreach ($perms as $perm) {
            $key = $feature . '.' . $perm;
            if (isset($permissions[$key])) {
                if (!isset($selected[$feature]))
                    $selected[$feature] = [];
                $selected[$feature][] = $perm;
            }
        }
    }
    return $selected;
}

try {
    if (isset($_POST['bulk']) && $_POST['bulk'] == '1') {
        $user_type = trim($_POST['user_type'] ?? '');
        $department = trim($_POST['department'] ?? '');

        $valid_user_type = $user_type !== '' && in_array($user_type, ['safety', 'driver', 'dispatch', 'accounting', 'admin']);
        $valid_department = $department !== '' && in_array($department, ['safety', 'dispatch', 'accounting']);

        if (!$valid_user_type && !$valid_department) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid  selection.']);
            exit();
        }

        // Build SQL for user selection
        $where = [];
        $params = [];
        if ($valid_user_type) {
            $where[] = "user_type = ?";
            $params[] = $user_type;
        }
        if ($valid_department) {
            $where[] = "department = ?";
            $params[] = $department;
        }
        $sql = "SELECT id FROM tbluser";
        if ($where) {
            $sql .= " WHERE " . implode(" OR ", $where);
        }
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $users = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // Only process selected features
        $selected_features = get_selected_features($permissions, $all_features);

        foreach ($users as $user_id) {
            $del = $conn->prepare("DELETE FROM user_permissions WHERE user_id = ?");
            $del->execute([$user_id]);

            foreach ($selected_features as $feature => $perms) {
                foreach ($perms as $perm) {
                    $key = $feature . '.' . $perm;
                    $granted = isset($permissions[$key]) ? 1 : 0;
                    $ins = $conn->prepare("INSERT INTO user_permissions (user_id, feature, permission, granted) VALUES (?, ?, ?, ?)");
                    $ins->execute([$user_id, $feature, $perm, $granted]);
                }
            }
        }
        echo json_encode(['status' => 'success', 'message' => 'Permissions applied!']);
        exit();
    }

    $user_id = intval($_POST['user_id'] ?? 0);

    if ($user_id > 0) {
        $check = $conn->prepare("SELECT id FROM tbluser WHERE id = ?");
        $check->execute([$user_id]);
        if (!$check->fetchColumn()) {
            echo json_encode(['status' => 'error', 'message' => 'User not found.']);
            exit();
        }

        $stmt = $conn->prepare("DELETE FROM user_permissions WHERE user_id = ?");
        $stmt->execute([$user_id]);

        // Only process selected features
        $selected_features = get_selected_features($permissions, $all_features);

        foreach ($selected_features as $feature => $perms) {
            foreach ($perms as $perm) {
                $key = $feature . '.' . $perm;
                $granted = isset($permissions[$key]) ? 1 : 0;
                $stmt = $conn->prepare("INSERT INTO user_permissions (user_id, feature, permission, granted) VALUES (?, ?, ?, ?)");
                $stmt->execute([$user_id, $feature, $perm, $granted]);
            }
        }
        echo json_encode(['status' => 'success', 'message' => 'Permissions saved!']);
        exit();
    }

    echo json_encode(['status' => 'error', 'message' => 'Invalid request.']);
    exit();
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Server error: ' . $e->getMessage()]);
    exit();
}