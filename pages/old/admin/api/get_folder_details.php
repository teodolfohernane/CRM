<?php
session_start();
require_once '../config/db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['admin_id'];
$folder_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$stmt = $conn->prepare("SELECT * FROM tbl_folders WHERE id = ? AND user_id = ? AND is_deleted = 0");
$stmt->execute([$folder_id, $user_id]);
$folder = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$folder) {
    echo json_encode(['error' => 'Folder not found']);
    exit;
}

// Get owner info
$stmt = $conn->prepare("SELECT name, email FROM tbluser WHERE id = ?");
$stmt->execute([$folder['user_id']]);
$owner = $stmt->fetch(PDO::FETCH_ASSOC);

// Avatars for shared users
function renderAvatars($shared_with, $conn)
{
    if (!$shared_with)
        return '';
    $ids = json_decode($shared_with, true);
    if (!is_array($ids))
        return '';
    $avatars = '';
    $count = 0;
    foreach ($ids as $uid) {
        if ($count >= 3)
            break;
        $stmt = $conn->prepare("SELECT name, profile_photo FROM tbluser WHERE id = ?");
        $stmt->execute([$uid]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        $avatar = (!empty($user['profile_photo']) && file_exists('../uploads/profile/' . $user['profile_photo']))
            ? '../uploads/profile/' . $user['profile_photo']
            : '../media/asset-corp.png';
        $avatars .= '<img src="' . htmlspecialchars($avatar) . '" alt="' . htmlspecialchars($user['name'] ?? 'User') . '" title="' . htmlspecialchars($user['name'] ?? 'User') . '" style="width:28px;height:28px;border-radius:50%;object-fit:cover;border:2px solid #fff;margin-right: -8px;">';
        $count++;
    }
    if (count($ids) > 3) {
        $avatars .= '<span style="margin-left:4px;font-size:13px;color:#555;">+' . (count($ids) - 3) . '</span>';
    }
    return $avatars;
}

echo json_encode([
    'folder_name' => $folder['folder_name'],
    'type' => 'Google Drive Folder',
    'location' => $folder['location'] ?? '-',
    'owner' => $owner ? htmlspecialchars($owner['name']) . ' (' . htmlspecialchars($owner['email']) . ')' : '-',
    'created_at' => $folder['created_at'] ?? '-',
    'modified_at' => $folder['updated_at'] ?? '-',
    'description' => $folder['description'] ?? '',
    'avatars_html' => renderAvatars($folder['shared_with'] ?? '', $conn),
]);