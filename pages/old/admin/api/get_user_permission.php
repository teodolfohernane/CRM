<?php
require_once '../config/db_connect.php';

$user_id = intval($_GET['user_id'] ?? 0);


$stmt = $conn->prepare("SELECT feature, permission, granted FROM user_permissions WHERE user_id = ?");
$stmt->execute([$user_id]);
$perms = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $perms[$row['feature']][$row['permission']] = (bool) $row['granted'];
}


$stmt = $conn->prepare("SELECT user_type, company FROM tbluser WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

echo json_encode([
    'permissions' => $perms,
    'user_type' => $user['user_type'] ?? '',
    'company' => $user['company'] ?? ''
]);