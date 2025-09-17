<?php
require_once '../config/db_connect.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$groupId = $data['group_id'] ?? null;
$groupName = trim($data['group_name'] ?? '');
$groupDescription = trim($data['group_description'] ?? '');
$groupImage = $data['group_image'] ?? null;

if (!$groupId || !$groupName) {
    echo json_encode(['success' => false, 'error' => 'Missing group_id or group_name']);
    exit;
}

// Handle image: save base64 to file if needed
$imagePath = null;
if ($groupImage && strpos($groupImage, 'data:image') === 0) {
    $imgData = explode(',', $groupImage, 2)[1];
    $imgDecoded = base64_decode($imgData);
    $imgName = 'group_' . time() . '_' . rand(1000, 9999) . '.png';
    $imgPath = '../uploads/group_photos/' . $imgName;
    if (!is_dir('../uploads/group_photos/')) {
        mkdir('../uploads/group_photos/', 0777, true);
    }
    file_put_contents($imgPath, $imgDecoded);
    $imagePath = 'uploads/group_photos/' . $imgName;
} elseif ($groupImage && strpos($groupImage, 'uploads/group_photos/') !== false) {
    $imagePath = $groupImage;
}

try {
    if ($imagePath) {
        $stmt = $conn->prepare('UPDATE tblgroup SET name = ?, description = ?, image = ? WHERE id = ?');
        $stmt->execute([$groupName, $groupDescription, $imagePath, $groupId]);
    } else {
        $stmt = $conn->prepare('UPDATE tblgroup SET name = ?, description = ? WHERE id = ?');
        $stmt->execute([$groupName, $groupDescription, $groupId]);
    }
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
