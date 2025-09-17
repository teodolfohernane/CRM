<?php
session_start();
require_once '../config/db_connect.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if ($name === '' || $email === '') {
    echo json_encode(['success' => false, 'error' => 'Name and email are required.']);
    exit;
}

try {
    if ($password !== '') {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('UPDATE tbluser SET name = ?, email = ?, password = ? WHERE id = ?');
        $stmt->execute([$name, $email, $hashed, $user_id]);
    } else {
        $stmt = $conn->prepare('UPDATE tbluser SET name = ?, email = ? WHERE id = ?');
        $stmt->execute([$name, $email, $user_id]);
    }
    // Optionally update session values
    $_SESSION['user_name'] = $name;
    $_SESSION['user_email'] = $email;
    echo json_encode(['success' => true, 'name' => $name, 'email' => $email]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
