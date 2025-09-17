<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];
$upload_dir = '../uploads/sidebar/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

$profile_img_url = null;
$bg_img_url = null;
$profile_img_name = null;
$bg_img_name = null;
$remove_profile = isset($_POST['remove_profile']);
$remove_bg = isset($_POST['remove_bg']);

// Handle profile image
if (isset($_FILES['profile_img']) && $_FILES['profile_img']['error'] === UPLOAD_ERR_OK) {
    $ext = pathinfo($_FILES['profile_img']['name'], PATHINFO_EXTENSION);
    $profile_img_name = 'profile_' . $user_id . '_' . time() . '.' . $ext;
    $target = $upload_dir . $profile_img_name;
    if (move_uploaded_file($_FILES['profile_img']['tmp_name'], $target)) {
        $profile_img_url = 'uploads/sidebar/' . $profile_img_name;
    }
}
// Handle background image
if (isset($_FILES['bg_img']) && $_FILES['bg_img']['error'] === UPLOAD_ERR_OK) {
    $ext = pathinfo($_FILES['bg_img']['name'], PATHINFO_EXTENSION);
    $bg_img_name = 'bg_' . $user_id . '_' . time() . '.' . $ext;
    $target = $upload_dir . $bg_img_name;
    if (move_uploaded_file($_FILES['bg_img']['tmp_name'], $target)) {
        $bg_img_url = 'uploads/sidebar/' . $bg_img_name;
    }
}

// Update DB
$set = [];
$params = [];
if ($profile_img_url) {
    $set[] = 'sidebar_profile_img = ?';
    $params[] = $profile_img_url;
}
if ($bg_img_url) {
    $set[] = 'sidebar_bg_img = ?';
    $params[] = $bg_img_url;
}
if ($remove_profile) {
    $set[] = 'sidebar_profile_img = NULL';
}
if ($remove_bg) {
    $set[] = 'sidebar_bg_img = NULL';
}
if ($set) {
    $sql = 'UPDATE tbluser SET ' . implode(', ', $set) . ' WHERE id = ?';
    $params[] = $user_id;
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
}

// Compose response
$response = ['success' => false];
if ($profile_img_url) {
    $response['profile_img'] = $profile_img_url;
}
if ($bg_img_url) {
    $response['bg_img'] = $bg_img_url;
}
if ($remove_profile) {
    $response['profile_img'] = null;
}
if ($remove_bg) {
    $response['bg_img'] = null;
}
if ($profile_img_url || $bg_img_url || $remove_profile || $remove_bg) {
    $response['success'] = true;
}
echo json_encode($response);
