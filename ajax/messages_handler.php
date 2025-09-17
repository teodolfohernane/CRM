<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../config/db_connect.php';
header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

function get_profile_initial($name)
{
    return strtoupper(mb_substr(trim($name), 0, 1));
}

if ($action === 'get_users') {
    // Get current user type from session
    $current_user_type = $_SESSION['user_type'] ?? '';

    // Build query based on current user type
    $query = "SELECT id, name, user_type, sidebar_profile_img, profile_photo FROM tbluser WHERE status = 'active'";

    // If current user is a driver, exclude other drivers from the list
    if ($current_user_type === 'driver') {
        $query .= " AND user_type != 'driver'";
    }

    $users = $GLOBALS['conn']->query($query)->fetchAll(PDO::FETCH_ASSOC);
    foreach ($users as &$user) {
        $user['profile_initial'] = get_profile_initial($user['name']);
        $user['type_label'] = $user['user_type'];
        // Set correct profile image field based on user_type
        if ($user['user_type'] === 'accounting') {
            $user['profile_img'] = $user['sidebar_profile_img'];
        } else if (in_array($user['user_type'], ['safety', 'dispatch', 'driver', 'admin'])) {
            // For these user types, prefer profile_photo, fallback to sidebar_profile_img
            if (!empty($user['profile_photo'])) {
                $user['profile_img'] = $user['profile_photo'];
                // Add the correct path for profile_photo (only if it doesn't already have a path)
                if (!str_contains($user['profile_img'], '/')) {
                    $user['profile_img'] = 'uploads/profile_photos/' . $user['profile_img'];
                }
            } else {
                // Fallback to sidebar_profile_img (which already has the correct path)
                $user['profile_img'] = $user['sidebar_profile_img'];
            }
        } else {
            $user['profile_img'] = $user['profile_photo'] ?: $user['sidebar_profile_img'];
        }
    }
    // Get all admins from tbladmin
    $admins = $GLOBALS['conn']->query("SELECT id, name, profile_photo FROM tbladmin")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($admins as &$admin) {
        $admin['user_type'] = 'admin';
        $admin['profile_initial'] = get_profile_initial($admin['name']);
        $admin['type_label'] = 'admin';
        $admin['profile_img'] = $admin['profile_photo'];
        // If profile_photo is empty, set to default
        if (empty($admin['profile_img'])) {
            $admin['profile_img'] = 'media/assetlogo-removebg-preview.png';
        } else {
            // Add the correct path for profile_photo (only if it doesn't already have a path)
            if (!str_contains($admin['profile_img'], '/')) {
                $admin['profile_img'] = 'uploads/profile_photos/' . $admin['profile_img'];
            }
        }
    }
    $all = array_merge($users, $admins);
    echo json_encode(['success' => true, 'users' => $all]);
    exit;
}

if ($action === 'get_messages') {
    $sid = $_POST['sender_id'] ?? 0;
    $stype = $_POST['sender_type'] ?? '';
    $rid = $_POST['receiver_id'] ?? 0;
    $rtype = $_POST['receiver_type'] ?? '';
    if (!$sid || !$stype || !$rid || !$rtype) {
        echo json_encode(['success' => false, 'message' => 'Missing parameters']);
        exit;
    }
    $stmt = $GLOBALS['conn']->prepare("SELECT * FROM tblmessages WHERE 
        (sender_id = :sid AND sender_type = :stype AND receiver_id = :rid AND receiver_type = :rtype)
        OR (sender_id = :rid AND sender_type = :rtype AND receiver_id = :sid AND receiver_type = :stype)
        ORDER BY sent_at ASC");
    $stmt->execute([':sid' => $sid, ':stype' => $stype, ':rid' => $rid, ':rtype' => $rtype]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'messages' => $messages]);
    exit;
}

if ($action === 'send_message') {
    $sid = $_POST['sender_id'] ?? 0;
    $stype = $_POST['sender_type'] ?? '';
    $rid = $_POST['receiver_id'] ?? 0;
    $rtype = $_POST['receiver_type'] ?? '';
    $message = $_POST['message'] ?? '';
    $attachment = null;
    // Handle file upload
    if (!empty($_FILES['attachment']['name'])) {
        $target_dir = '../uploads/messages/';
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        $filename = uniqid('msg_') . '_' . basename($_FILES['attachment']['name']);
        $target_file = $target_dir . $filename;
        if (move_uploaded_file($_FILES['attachment']['tmp_name'], $target_file)) {
            $attachment = 'uploads/messages/' . $filename;
        }
    }
    $stmt = $GLOBALS['conn']->prepare("INSERT INTO tblmessages (sender_id, sender_type, receiver_id, receiver_type, message, attachment) VALUES (?, ?, ?, ?, ?, ?)");
    $ok = $stmt->execute([$sid, $stype, $rid, $rtype, $message, $attachment]);
    if ($ok) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to send message']);
    }
    exit;
}

if ($action === 'get_unread_counts') {
    $uid = $_POST['user_id'] ?? 0;
    $utype = $_POST['user_type'] ?? '';
    if (!$uid || !$utype) {
        echo json_encode(['success' => false, 'message' => 'Missing parameters']);
        exit;
    }
    $stmt = $GLOBALS['conn']->prepare("SELECT sender_id, sender_type, COUNT(*) as unread_count FROM tblmessages WHERE receiver_id = ? AND receiver_type = ? AND seen = 0 GROUP BY sender_id, sender_type");
    $stmt->execute([$uid, $utype]);
    $counts = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $key = $row['sender_id'] . ':' . $row['sender_type'];
        $counts[$key] = (int)$row['unread_count'];
    }
    echo json_encode(['success' => true, 'counts' => $counts]);
    exit;
}

if ($action === 'mark_seen') {
    $uid = $_POST['user_id'] ?? 0;
    $utype = $_POST['user_type'] ?? '';
    $sid = $_POST['sender_id'] ?? 0;
    $stype = $_POST['sender_type'] ?? '';
    if (!$uid || !$utype || !$sid || !$stype) {
        echo json_encode(['success' => false, 'message' => 'Missing parameters']);
        exit;
    }
    $stmt = $GLOBALS['conn']->prepare("UPDATE tblmessages SET seen = 1 WHERE sender_id = ? AND sender_type = ? AND receiver_id = ? AND receiver_type = ? AND seen = 0");
    $stmt->execute([$sid, $stype, $uid, $utype]);
    echo json_encode(['success' => true]);
    exit;
}

if (isset($_POST['action']) && $_POST['action'] === 'get_group_messages') {
    $groupId = $_POST['group_id'];
    $stmt = $GLOBALS['conn']->prepare("
        SELECT m.*, u.name as sender_name
        FROM tblgroup_message m
        JOIN tbluser u ON m.sender_id = u.id
        WHERE m.group_id = ?
        ORDER BY m.sent_at ASC
    ");
    $stmt->execute([$groupId]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    // --- Attach reply_preview for threaded replies ---
    $replyIds = array_filter(array_column($messages, 'reply_to'));
    $replyPreviews = [];
    if ($replyIds) {
        $in = implode(',', array_map('intval', $replyIds));
        $stmt2 = $GLOBALS['conn']->query("SELECT m.id, m.message, u.name as sender_name, m.sender_id FROM tblgroup_message m JOIN tbluser u ON m.sender_id = u.id WHERE m.id IN ($in)");
        while ($row = $stmt2->fetch(PDO::FETCH_ASSOC)) {
            $replyPreviews[$row['id']] = $row;
        }
    }
    foreach ($messages as &$msg) {
        if ($msg['reply_to'] && isset($replyPreviews[$msg['reply_to']])) {
            $msg['reply_preview'] = $replyPreviews[$msg['reply_to']];
        }
    }
    echo json_encode(['success' => true, 'messages' => $messages]);
    exit;
}

if (isset($_POST['action']) && $_POST['action'] === 'send_group_message') {
    $groupId = $_POST['group_id'] ?? 0;
    $senderId = $_POST['sender_id'] ?? 0;
    $message = $_POST['message'] ?? '';
    $replyTo = isset($_POST['reply_to']) && $_POST['reply_to'] !== '' ? intval($_POST['reply_to']) : null;
    $attachment = null;
    // Handle file upload
    if (!empty($_FILES['attachment']['name'])) {
        $target_dir = '../uploads/messages/';
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        $filename = uniqid('msg_') . '_' . basename($_FILES['attachment']['name']);
        $target_file = $target_dir . $filename;
        if (move_uploaded_file($_FILES['attachment']['tmp_name'], $target_file)) {
            $attachment = 'uploads/messages/' . $filename;
        }
    }
    $stmt = $GLOBALS['conn']->prepare("INSERT INTO tblgroup_message (group_id, sender_id, message, attachment, reply_to) VALUES (?, ?, ?, ?, ?)");
    $ok = $stmt->execute([$groupId, $senderId, $message, $attachment, $replyTo]);
    if ($ok) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to send group message']);
    }
    exit;
}

if ($action === 'get_group_members') {
    $groupId = $_POST['group_id'] ?? $_GET['group_id'] ?? null;
    if (!$groupId) {
        echo json_encode(['success' => false, 'error' => 'Missing group_id']);
        exit;
    }
    // Fetch group members
    $stmt = $GLOBALS['conn']->prepare("SELECT u.id, u.name, u.user_type, u.profile_photo, u.sidebar_profile_img FROM tblgroup_member gm JOIN tbluser u ON gm.user_id = u.id WHERE gm.group_id = ?");
    $stmt->execute([$groupId]);
    $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
    // Fetch group admin (created_by)
    $adminStmt = $GLOBALS['conn']->prepare("SELECT created_by FROM tblgroup WHERE id = ?");
    $adminStmt->execute([$groupId]);
    $adminRow = $adminStmt->fetch(PDO::FETCH_ASSOC);
    $adminId = $adminRow ? $adminRow['created_by'] : null;
    echo json_encode(['success' => true, 'members' => $members, 'admin_id' => $adminId]);
    exit;
}

if ($action === 'remove_group_member') {
    $groupId = $_POST['group_id'] ?? null;
    $memberId = $_POST['member_id'] ?? null;
    if (!$groupId || !$memberId) {
        echo json_encode(['success' => false, 'error' => 'Missing group_id or member_id']);
        exit;
    }
    // Get member name before removal
    $stmt = $GLOBALS['conn']->prepare("SELECT name FROM tbluser WHERE id = ?");
    $stmt->execute([$memberId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $removedName = $row ? $row['name'] : '';
    // Remove from group
    $delStmt = $GLOBALS['conn']->prepare("DELETE FROM tblgroup_member WHERE group_id = ? AND user_id = ?");
    $ok = $delStmt->execute([$groupId, $memberId]);
    if ($ok) {
        echo json_encode(['success' => true, 'removed_name' => $removedName]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to remove member']);
    }
    exit;
}

if ($action === 'send_group_system_message') {
    $groupId = $_POST['group_id'] ?? null;
    $message = $_POST['message'] ?? '';
    if (!$groupId || !$message) {
        echo json_encode(['success' => false, 'error' => 'Missing group_id or message']);
        exit;
    }
    // Insert system message with sender_id = 0
    $stmt = $GLOBALS['conn']->prepare("INSERT INTO tblgroup_message (group_id, sender_id, message) VALUES (?, 0, ?)");
    $ok = $stmt->execute([$groupId, $message]);
    echo json_encode(['success' => $ok]);
    exit;
}

if ($action === 'delete_group') {
    $groupId = $_POST['group_id'] ?? null;
    if (!$groupId) {
        echo json_encode(['success' => false, 'error' => 'Missing group_id']);
        exit;
    }
    // Delete group messages
    $stmt1 = $GLOBALS['conn']->prepare("DELETE FROM tblgroup_message WHERE group_id = ?");
    $stmt1->execute([$groupId]);
    // Delete group members
    $stmt2 = $GLOBALS['conn']->prepare("DELETE FROM tblgroup_member WHERE group_id = ?");
    $stmt2->execute([$groupId]);
    // Delete group itself
    $stmt3 = $GLOBALS['conn']->prepare("DELETE FROM tblgroup WHERE id = ?");
    $ok = $stmt3->execute([$groupId]);
    if ($ok) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to delete group']);
    }
    exit;
}

if ($action === 'add_group_member') {
    $groupId = $_POST['group_id'] ?? null;
    $userId = $_POST['user_id'] ?? null;
    $currentUserId = $_POST['current_user_id'] ?? null;
    if (!$groupId || !$userId || !$currentUserId) {
        echo json_encode(['success' => false, 'error' => 'Missing group_id, user_id, or current_user_id']);
        exit;
    }
    // Check if current user is admin
    $adminStmt = $GLOBALS['conn']->prepare("SELECT created_by FROM tblgroup WHERE id = ?");
    $adminStmt->execute([$groupId]);
    $adminRow = $adminStmt->fetch(PDO::FETCH_ASSOC);
    $adminId = $adminRow ? $adminRow['created_by'] : null;
    if (strval($adminId) !== strval($currentUserId)) {
        echo json_encode(['success' => false, 'error' => 'Only the group admin can add members.']);
        exit;
    }
    // Check if user is already a member
    $checkStmt = $GLOBALS['conn']->prepare("SELECT 1 FROM tblgroup_member WHERE group_id = ? AND user_id = ?");
    $checkStmt->execute([$groupId, $userId]);
    if ($checkStmt->fetch()) {
        echo json_encode(['success' => false, 'error' => 'User is already a member.']);
        exit;
    }
    // Add user to group
    $addStmt = $GLOBALS['conn']->prepare("INSERT INTO tblgroup_member (group_id, user_id) VALUES (?, ?)");
    $ok = $addStmt->execute([$groupId, $userId]);
    if ($ok) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to add member.']);
    }
    exit;
}

if ($action === 'mark_group_seen') {
    $groupId = $_POST['group_id'] ?? null;
    $userId = $_POST['user_id'] ?? null;
    if (!$groupId || !$userId) {
        echo json_encode(['success' => false, 'error' => 'Missing group_id or user_id']);
        exit;
    }
    // Get latest message id in group
    $stmt = $GLOBALS['conn']->prepare("SELECT MAX(id) as max_id FROM tblgroup_message WHERE group_id = ?");
    $stmt->execute([$groupId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $lastSeenId = $row ? ($row['max_id'] ?? 0) : 0;
    // Upsert into tblgroup_message_seen
    $upsert = $GLOBALS['conn']->prepare("INSERT INTO tblgroup_message_seen (group_id, user_id, last_seen_message_id) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE last_seen_message_id = VALUES(last_seen_message_id)");
    $ok = $upsert->execute([$groupId, $userId, $lastSeenId]);
    echo json_encode(['success' => $ok]);
    exit;
}

if ($action === 'get_group_unread_counts') {
    $userId = $_POST['user_id'] ?? null;
    if (!$userId) {
        echo json_encode(['success' => false, 'error' => 'Missing user_id']);
        exit;
    }
    // Get all groups for user
    $stmt = $GLOBALS['conn']->prepare("SELECT group_id FROM tblgroup_member WHERE user_id = ?");
    $stmt->execute([$userId]);
    $groups = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $counts = [];
    foreach ($groups as $groupId) {
        // Get last seen message id
        $seenStmt = $GLOBALS['conn']->prepare("SELECT last_seen_message_id FROM tblgroup_message_seen WHERE group_id = ? AND user_id = ?");
        $seenStmt->execute([$groupId, $userId]);
        $lastSeenId = $seenStmt->fetchColumn() ?: 0;
        // Count unread messages NOT sent by this user
        $countStmt = $GLOBALS['conn']->prepare("SELECT COUNT(*) FROM tblgroup_message WHERE group_id = ? AND id > ? AND sender_id != ?");
        $countStmt->execute([$groupId, $lastSeenId, $userId]);
        $unread = $countStmt->fetchColumn();
        $counts[$groupId] = (int)$unread;
    }
    echo json_encode(['success' => true, 'counts' => $counts]);
    exit;
}

if ($action === 'unsent_message') {
    $messageId = $_POST['message_id'] ?? null;
    $userId = $_POST['user_id'] ?? null;
    if (!$messageId || !$userId) {
        echo json_encode(['success' => false, 'error' => 'Missing message_id or user_id']);
        exit;
    }
    // Only allow sender to unsent
    $stmt = $GLOBALS['conn']->prepare("SELECT * FROM tblmessages WHERE id = ? AND sender_id = ?");
    $stmt->execute([$messageId, $userId]);
    $msg = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$msg) {
        echo json_encode(['success' => false, 'error' => 'Message not found or not allowed']);
        exit;
    }
    $update = $GLOBALS['conn']->prepare("UPDATE tblmessages SET message = 'Message unsent', attachment = NULL WHERE id = ?");
    $ok = $update->execute([$messageId]);
    echo json_encode(['success' => $ok]);
    exit;
}

if ($action === 'unsent_group_message') {
    $messageId = $_POST['message_id'] ?? null;
    $userId = $_POST['user_id'] ?? null;
    if (!$messageId || !$userId) {
        echo json_encode(['success' => false, 'error' => 'Missing message_id or user_id']);
        exit;
    }
    // Only allow sender to unsent
    $stmt = $GLOBALS['conn']->prepare("SELECT * FROM tblgroup_message WHERE id = ? AND sender_id = ?");
    $stmt->execute([$messageId, $userId]);
    $msg = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$msg) {
        echo json_encode(['success' => false, 'error' => 'Message not found or not allowed']);
        exit;
    }
    $update = $GLOBALS['conn']->prepare("UPDATE tblgroup_message SET message = 'Message unsent', attachment = NULL WHERE id = ?");
    $ok = $update->execute([$messageId]);
    echo json_encode(['success' => $ok]);
    exit;
}

if ($action === 'leave_group') {
    $groupId = $_POST['group_id'] ?? null;
    $userId = $_SESSION['admin_id'] ?? null;
    if (!$groupId || !$userId) {
        echo json_encode(['success' => false, 'error' => 'Missing group_id or not logged in']);
        exit;
    }
    $stmt = $GLOBALS['conn']->prepare("DELETE FROM tblgroup_member WHERE group_id = ? AND user_id = ?");
    $ok = $stmt->execute([$groupId, $userId]);
    echo json_encode(['success' => $ok]);
    exit;
}

if ($action === 'update_group_info') {
    $groupId = $_POST['group_id'] ?? null;
    $groupName = $_POST['groupName'] ?? null;
    $groupImage = $_POST['groupImage'] ?? null;
    $groupDescription = $_POST['groupDescription'] ?? null;

    if (!$groupId || !$groupName) {
        echo json_encode(['success' => false, 'error' => 'Missing group_id or groupName']);
        exit;
    }

    // Check if user is admin of the group
    $adminStmt = $GLOBALS['conn']->prepare("SELECT admin_id FROM tblgroup WHERE id = ?");
    $adminStmt->execute([$groupId]);
    $adminId = $adminStmt->fetchColumn();

    if ($adminId != $_SESSION['admin_id']) {
        echo json_encode(['success' => false, 'error' => 'Only the group admin can update group info']);
        exit;
    }

    // Handle image upload if provided
    $imagePath = null;
    if (isset($_FILES['groupImage']) && $_FILES['groupImage']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '../uploads/group_photos/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $fileExtension = pathinfo($_FILES['groupImage']['name'], PATHINFO_EXTENSION);
        $fileName = 'group_' . $groupId . '_' . time() . '.' . $fileExtension;
        $uploadPath = $uploadDir . $fileName;

        if (move_uploaded_file($_FILES['groupImage']['tmp_name'], $uploadPath)) {
            $imagePath = 'uploads/group_photos/' . $fileName;
        }
    }

    // Update group info
    $updateStmt = $GLOBALS['conn']->prepare("UPDATE tblgroup SET name = ?, description = ?" . ($imagePath ? ", image = ?" : "") . " WHERE id = ?");
    $params = [$groupName, $groupDescription];
    if ($imagePath) {
        $params[] = $imagePath;
    }
    $params[] = $groupId;

    $ok = $updateStmt->execute($params);
    echo json_encode(['success' => $ok, 'imagePath' => $imagePath]);
    exit;
}

if ($action === 'add_group_members') {
    $groupId = $_POST['group_id'] ?? null;
    $members = $_POST['members'] ?? [];

    if (!$groupId || empty($members)) {
        echo json_encode(['success' => false, 'error' => 'Missing group_id or members']);
        exit;
    }

    // Check if user is admin of the group
    $adminStmt = $GLOBALS['conn']->prepare("SELECT admin_id FROM tblgroup WHERE id = ?");
    $adminStmt->execute([$groupId]);
    $adminId = $adminStmt->fetchColumn();

    if ($adminId != $_SESSION['admin_id']) {
        echo json_encode(['success' => false, 'error' => 'Only the group admin can add members']);
        exit;
    }

    $success = true;
    $stmt = $GLOBALS['conn']->prepare("INSERT IGNORE INTO tblgroup_member (group_id, user_id) VALUES (?, ?)");

    foreach ($members as $memberId) {
        $ok = $stmt->execute([$groupId, $memberId]);
        if (!$ok) {
            $success = false;
        }
    }

    echo json_encode(['success' => $success]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);
