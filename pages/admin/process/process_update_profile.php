<?php
session_start();
header('Content-Type: application/json');
require_once '../config/db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Not authenticated']);
    exit;
}

$admin_id = $_SESSION['admin_id'];
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$profile_photo = $_FILES['profile_photo'] ?? null;

if ($name === '' || $email === '') {
    echo json_encode(['status' => 'error', 'message' => 'Name and email are required.']);
    exit;
}

// Handle profile photo upload
$photo_filename = null;
if ($profile_photo && $profile_photo['tmp_name']) {
    $ext = strtolower(pathinfo($profile_photo['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (in_array($ext, $allowed)) {
        $photo_filename = 'admin_' . $admin_id . '_' . time() . '.' . $ext;
        $upload_dir = '../../../uploads/profile_photos/';
        if (!is_dir($upload_dir))
            mkdir($upload_dir, 0777, true);
        move_uploaded_file($profile_photo['tmp_name'], $upload_dir . $photo_filename);
    }
}

// Try tbladmin first
$stmt = $conn->prepare("SELECT id FROM tbladmin WHERE id = ?");
$stmt->execute([$admin_id]);
$found = $stmt->fetch();

$table = null;
if ($found) {
    $table = 'tbladmin';
} else {
    $stmt = $conn->prepare("SELECT id FROM tbluser WHERE id = ?");
    $stmt->execute([$admin_id]);
    $found = $stmt->fetch();
    if ($found) {
        $table = 'tbluser';
    }
}

if (!$table) {
    echo json_encode(['status' => 'error', 'message' => 'User not found.']);
    exit;
}

if ($table === 'tbladmin') {
    $sql = "UPDATE tbladmin SET name = ?, email = ?";
    $params = [$name, $email];
    if ($photo_filename) {
        $sql .= ", profile_photo = ?";
        $params[] = $photo_filename;
    }
    $sql .= " WHERE id = ?";
    $params[] = $admin_id;
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
} else {
    $sql = "UPDATE tbluser SET name = ?, email = ?";
    $params = [$name, $email];
    if ($photo_filename) {
        $sql .= ", profile_photo = ?";
        $params[] = $photo_filename;
    }
    $sql .= " WHERE id = ?";
    $params[] = $admin_id;
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
}

echo json_encode(['status' => 'success', 'message' => 'Profile updated successfully']);