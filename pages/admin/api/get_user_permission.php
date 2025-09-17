<?php
require_once '../config/db_connect.php';

$user_id = intval($_GET['user_id'] ?? 0);

// Get all module access
$stmt = $conn->prepare("SELECT module, granted FROM tbl_user_module_access WHERE user_id = ?");
$stmt->execute([$user_id]);
$modules = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $modules[$row['module']] = [
        'granted' => (bool) $row['granted'],
        'permissions' => []
    ];
}

// Get all sub-permissions
$stmt = $conn->prepare("SELECT module, permission, granted FROM tbl_user_module_permission WHERE user_id = ?");
$stmt->execute([$user_id]);
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    if (!isset($modules[$row['module']])) {
        $modules[$row['module']] = [
            'granted' => false,
            'permissions' => []
        ];
    }
    $modules[$row['module']]['permissions'][$row['permission']] = (bool) $row['granted'];
}

// Get user type and company
$stmt = $conn->prepare("SELECT user_type, company FROM tbluser WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

echo json_encode([
    'modules' => $modules,
    'user_type' => $user['user_type'] ?? '',
    'company' => $user['company'] ?? ''
]);