<?php

function has_access($module, $permission = null)
{
    $user_type = $_SESSION['user_type'] ?? null;
    $user_id = $_SESSION['admin_id'] ?? null;

    // super_admin: always allow all modules
    if ($user_type === 'super_admin') {
        return true;
    }

    // admin: restrict based on module access and permissions
    if ($user_type === 'admin') {
        global $conn;

        if ($permission) {
            // Check specific permission (view/update) from tbl_user_module_permission
            $stmt = $conn->prepare("SELECT granted FROM tbl_user_module_permission WHERE user_id = ? AND module = ? AND permission = ? AND granted = 1");
            $stmt->execute([$user_id, $module, $permission]);
            return $stmt->fetchColumn() ? true : false;
        } else {
            // Check general module access from tbl_user_module_access
            if (!isset($GLOBALS['allowed_modules'])) {
                $allowed_modules = [];
                if ($user_id) {
                    $stmt = $conn->prepare("SELECT module FROM tbl_user_module_access WHERE user_id = ? AND granted = 1");
                    $stmt->execute([$user_id]);
                    $allowed_modules = $stmt->fetchAll(PDO::FETCH_COLUMN);
                }
                $GLOBALS['allowed_modules'] = $allowed_modules;
            }
            return in_array($module, $GLOBALS['allowed_modules']);
        }
    }

    return false;
}

function get_module_permissions($module)
{
    $user_type = $_SESSION['user_type'] ?? null;
    $user_id = $_SESSION['admin_id'] ?? null;

    // super_admin: always allow all permissions
    if ($user_type === 'super_admin') {
        return ['view' => true, 'update' => true, 'delete' => true, 'create' => true];
    }

    $permissions = ['view' => false, 'update' => false, 'delete' => false, 'create' => false];

    if ($user_type === 'admin' && $user_id) {
        global $conn;

        $stmt = $conn->prepare("SELECT permission, granted FROM tbl_user_module_permission WHERE user_id = ? AND module = ? AND granted = 1");
        $stmt->execute([$user_id, $module]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($results as $row) {
            $permissions[$row['permission']] = true;
        }
    }

    return $permissions;
}

function get_all_permissions()
{
    $user_type = $_SESSION['user_type'] ?? null;
    $user_id = $_SESSION['admin_id'] ?? null;

    // super_admin: always allow all permissions for all modules
    if ($user_type === 'super_admin') {
        return ['super_admin' => true];
    }

    $all_permissions = [];

    if ($user_type === 'admin' && $user_id) {
        global $conn;

        // Get all module permissions
        $stmt = $conn->prepare("SELECT module, permission, granted FROM tbl_user_module_permission WHERE user_id = ? AND granted = 1");
        $stmt->execute([$user_id]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($results as $row) {
            if (!isset($all_permissions[$row['module']])) {
                $all_permissions[$row['module']] = [];
            }
            $all_permissions[$row['module']][$row['permission']] = true;
        }
    }

    return $all_permissions;
}