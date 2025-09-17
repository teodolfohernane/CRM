<?php
session_start();
if (!isset($_SESSION['driver_id'])) {
    header('Location: dashboard.php');
    exit();
}
require_once '../../../config/db_connect.php';

$driver_id = $_SESSION['driver_id'];
$upload_dir = '../../../uploads/driver_photos/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
    $file = $_FILES['profile_photo'];
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $max_size = 5 * 1024 * 1024; // 5MB

    if (!in_array($file['type'], $allowed_types)) {
        $_SESSION['photo_error'] = 'Invalid file type. Only JPG, PNG, GIF, WEBP allowed.';
        header('Location: dashboard.php');
        exit();
    }
    if ($file['size'] > $max_size) {
        $_SESSION['photo_error'] = 'File too large. Max 5MB.';
        header('Location: dashboard.php');
        exit();
    }

    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'driver_' . $driver_id . '_' . time() . '.' . $ext;
    $filepath = $upload_dir . $filename;
    $db_path = 'uploads/driver_photos/' . $filename;

    // Remove old photo if exists
    $stmt = $conn->prepare('SELECT profile_photo FROM tbluser WHERE id = ?');
    $stmt->execute([$driver_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!empty($row['profile_photo']) && file_exists('../../../' . $row['profile_photo'])) {
        unlink('../../../' . $row['profile_photo']);
    }

    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        $stmt = $conn->prepare('UPDATE tbluser SET profile_photo = ? WHERE id = ?');
        $stmt->execute([$db_path, $driver_id]);
        $_SESSION['photo_success'] = 'Profile photo updated!';
    } else {
        $_SESSION['photo_error'] = 'Failed to upload photo.';
    }
} else {
    $_SESSION['photo_error'] = 'No file uploaded.';
}
header('Location: dashboard.php');
exit();

