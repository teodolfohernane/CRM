<?php
session_start();
require_once '../config/db_connect.php';

function log_user_action($conn, $admin_id, $admin_type, $action, $description, $module = 'users management')
{
    $stmt = $conn->prepare("INSERT INTO tbl_user_logs (user_id, user_type, log_action, log_description, log_module, log_time) VALUES (?, ?, ?, ?, ?, NOW())");
    $stmt->execute([$admin_id, $admin_type, $action, $description, $module]);
}

if (!isset($_SESSION['admin_id'])) {
    if ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '' === 'XMLHttpRequest') {
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
        exit();
    }
    header("Location: sign-in.view.php");
    exit();
}

header('Content-Type: application/json');

$permissions = $_POST['permissions'] ?? [];
$modules = $permissions['modules'] ?? [];
$sub_permissions = ['view', 'update'];

try {
    // --- BULK PERMISSION ---
    if (isset($_POST['bulk']) && $_POST['bulk'] == '1') {
        $user_type = trim($_POST['user_type'] ?? '');
        $department = trim($_POST['department'] ?? '');

        $valid_user_type = $user_type !== '' && in_array($user_type, ['safety', 'driver', 'dispatch', 'accounting', 'admin']);
        $valid_department = $department !== '' && in_array($department, ['safety', 'dispatch', 'accounting']);

        if (!$valid_user_type && !$valid_department) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid selection.']);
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

        foreach ($users as $user_id) {
            // Remove old permissions
            $del = $conn->prepare("DELETE FROM tbl_user_module_access WHERE user_id = ?");
            $del->execute([$user_id]);
            $del = $conn->prepare("DELETE FROM tbl_user_module_permission WHERE user_id = ?");
            $del->execute([$user_id]);

            // Insert new permissions
            foreach ($modules as $module_key => $main_checked) {
                // Only process main module keys (skip sub-permission keys)
                if (strpos($module_key, '-') !== false && preg_match('/-(view|update|create|delete)$/', $module_key)) {
                    continue;
                }
                // Main module access
                $stmt_access = $conn->prepare(
                    "INSERT INTO tbl_user_module_access (user_id, module, granted)
                     VALUES (?, ?, 1)
                     ON DUPLICATE KEY UPDATE granted=1"
                );
                $stmt_access->execute([$user_id, $module_key]);

                // Sub-permissions
                foreach ($sub_permissions as $perm) {
                    $perm_key = $module_key . '-' . $perm;
                    $granted = !empty($modules[$perm_key]) ? 1 : 0;
                    $stmt_perm = $conn->prepare(
                        "INSERT INTO tbl_user_module_permission (user_id, module, permission, granted)
                         VALUES (?, ?, ?, ?)
                         ON DUPLICATE KEY UPDATE granted=VALUES(granted)"
                    );
                    $stmt_perm->execute([$user_id, $module_key, $perm, $granted]);
                }
            }
        }

        // --- LOGGING ---
        $admin_id = $_SESSION['admin_id'];
        $admin_type = $_SESSION['user_type'] ?? 'admin';
        $desc = "Bulk updated permissions for user type: {$user_type}" . ($department ? ", department: {$department}" : "") . ".";
        log_user_action($conn, $admin_id, $admin_type, 'bulk_permission_update', $desc, 'users management');

        echo json_encode(['status' => 'success', 'message' => 'Permissions applied!']);
        exit();
    }

    // --- SINGLE USER PERMISSION ---
    $user_id = intval($_POST['user_id'] ?? 0);

    if ($user_id > 0) {
        $check = $conn->prepare("SELECT id, name FROM tbluser WHERE id = ?");
        $check->execute([$user_id]);
        $user = $check->fetch(PDO::FETCH_ASSOC);
        if (!$user) {
            echo json_encode(['status' => 'error', 'message' => 'User not found.']);
            exit();
        }

        // Remove old permissions
        $stmt = $conn->prepare("DELETE FROM tbl_user_module_access WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $stmt = $conn->prepare("DELETE FROM tbl_user_module_permission WHERE user_id = ?");
        $stmt->execute([$user_id]);

        // Insert new permissions
        foreach ($modules as $module_key => $main_checked) {
            // Only process main module keys (skip sub-permission keys)
            if (strpos($module_key, '-') !== false && preg_match('/-(view|update|create|delete)$/', $module_key)) {
                continue;
            }
            // Main module access
            $stmt_access = $conn->prepare(
                "INSERT INTO tbl_user_module_access (user_id, module, granted)
                 VALUES (?, ?, 1)
                 ON DUPLICATE KEY UPDATE granted=1"
            );
            $stmt_access->execute([$user_id, $module_key]);

            // Sub-permissions
            foreach ($sub_permissions as $perm) {
                $perm_key = $module_key . '-' . $perm;
                $granted = !empty($modules[$perm_key]) ? 1 : 0;
                $stmt_perm = $conn->prepare(
                    "INSERT INTO tbl_user_module_permission (user_id, module, permission, granted)
                     VALUES (?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE granted=VALUES(granted)"
                );
                $stmt_perm->execute([$user_id, $module_key, $perm, $granted]);
            }
        }

        // --- LOGGING ---
        $admin_id = $_SESSION['admin_id'];
        $admin_type = $_SESSION['user_type'] ?? 'admin';
        $desc = "Updated permissions for user {$user['name']}";
        log_user_action($conn, $admin_id, $admin_type, 'permission_update', $desc, 'users management');

        echo json_encode(['status' => 'success', 'message' => 'Permissions saved!']);
        exit();
    }

    echo json_encode(['status' => 'error', 'message' => 'Invalid request.']);
    exit();
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Server error: ' . $e->getMessage()]);
    exit();
}