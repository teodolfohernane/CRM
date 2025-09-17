<?php
session_start();
require_once '../config/db_connect.php';

// Security: Only allow admin access
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: sign-in.view.php");
    exit();
}


$permissions = $_POST['permissions'] ?? [];
$all_features = [
    'general' => ['create', 'edit', 'delete', 'update', 'view'],
];

// Bulk permission for department/user_type
if (isset($_POST['bulk']) && $_POST['bulk'] == '1') {
    $department = trim($_POST['department'] ?? '');
    $user_type = trim($_POST['user_type'] ?? '');

    // Validate input
    $valid_department = $department === '' || in_array($department, ['Accounting', 'Safety', 'Dispatch', 'N/A']);
    $valid_user_type = $user_type === '' || in_array($user_type, ['safety', 'driver', 'dispatch', 'accounting']);

    if (!$valid_department || !$valid_user_type) {
        header('Location: ../users.view.php?msg=invalid_department_or_role');
        exit();
    }


    $where = [];
    $params = [];
    if ($department !== '') {
        $where[] = 'department = ?';
        $params[] = $department;
    }
    if ($user_type !== '') {
        $where[] = 'user_type = ?';
        $params[] = $user_type;
    }
    if (empty($where)) {

        header('Location: ../users.view.php?msg=select_department_or_role');
        exit();
    }

    $sql = "SELECT id FROM tbluser WHERE " . implode(' AND ', $where);
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll(PDO::FETCH_COLUMN);

    foreach ($users as $user_id) {

        $del = $conn->prepare("DELETE FROM user_permissions WHERE user_id = ?");
        $del->execute([$user_id]);


        foreach ($all_features as $feature => $perms) {
            foreach ($perms as $perm) {
                $key = $feature . '.' . $perm;
                $granted = isset($permissions[$key]) ? 1 : 0;
                $ins = $conn->prepare("INSERT INTO user_permissions (user_id, feature, permission, granted) VALUES (?, ?, ?, ?)");
                $ins->execute([$user_id, $feature, $perm, $granted]);
            }
        }
    }
    header('Location: ../users.view.php?msg=bulk_permissions_applied');
    exit();
}


$user_id = intval($_POST['user_id'] ?? 0);

if ($user_id > 0) {

    $check = $conn->prepare("SELECT id FROM tbluser WHERE id = ?");
    $check->execute([$user_id]);
    if (!$check->fetchColumn()) {
        header('Location: ../users.view.php?msg=user_not_found');
        exit();
    }

    $stmt = $conn->prepare("DELETE FROM user_permissions WHERE user_id = ?");
    $stmt->execute([$user_id]);

    foreach ($all_features as $feature => $perms) {
        foreach ($perms as $perm) {
            $key = $feature . '.' . $perm;
            $granted = isset($permissions[$key]) ? 1 : 0;
            $stmt = $conn->prepare("INSERT INTO user_permissions (user_id, feature, permission, granted) VALUES (?, ?, ?, ?)");
            $stmt->execute([$user_id, $feature, $perm, $granted]);
        }
    }
}

header('Location: ../users.view.php?msg=permissions_saved');
exit();