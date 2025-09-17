<?php
session_start();
header('Content-Type: application/json');
require_once '../config/db_connect.php';

if (!isset($_SESSION['user_type']) || !isset($_SESSION['admin_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Not authenticated']);
    exit;
}

$user_type = $_SESSION['user_type'];
$admin_id = $_SESSION['admin_id'];

// Get POST data
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$profile_photo = $_FILES['profile_photo'] ?? null;

// Validate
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

// Determine table and update
if ($user_type === 'admin') {
    // Check if admin exists in tbladmin
    $stmt = $conn->prepare("SELECT id FROM tbladmin WHERE id = ?");
    $stmt->execute([$admin_id]);
    if ($stmt->fetch()) {
        // Update tbladmin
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
        echo json_encode(['status' => 'success', 'message' => 'Profile updated successfully']);
        exit;
    }
}

// If not in tbladmin, check tbluser (admin user)
$stmt = $conn->prepare("SELECT id FROM tbluser WHERE id = ? AND user_type = 'admin'");
$stmt->execute([$admin_id]);
if ($stmt->fetch()) {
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
    echo json_encode(['status' => 'success', 'message' => 'Profile updated successfully']);
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'User not found.']);