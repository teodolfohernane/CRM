<?php
require_once '../config/db_connect.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $groupName = trim($_POST['groupName'] ?? '');
    $groupImage = $_POST['groupImage'] ?? null; // base64 or file path
    $members = $_POST['members'] ?? [];
    $createdBy = $_SESSION['admin_id'] ?? null;

    if (!$groupName || !$createdBy || empty($members)) {
        echo json_encode(['success' => false, 'error' => 'Missing required fields.']);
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
    } elseif ($groupImage) {
        $imagePath = $groupImage; // fallback if already a path
    }

    try {
        $conn->beginTransaction();

        // Insert group
        $stmt = $conn->prepare("INSERT INTO tblgroup (name, image, created_by) VALUES (?, ?, ?)");
        $stmt->execute([$groupName, $imagePath, $createdBy]);
        $groupId = $conn->lastInsertId();

        // Add creator as member
        $stmt = $conn->prepare("INSERT INTO tblgroup_member (group_id, user_id) VALUES (?, ?)");
        $stmt->execute([$groupId, $createdBy]);

        // Add selected members
        foreach ($members as $userId) {
            if ($userId != $createdBy) {
                $stmt->execute([$groupId, $userId]);
            }
        }

        $conn->commit();
        echo json_encode(['success' => true, 'group_id' => $groupId]);
    } catch (Exception $e) {
        $conn->rollBack();
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}
