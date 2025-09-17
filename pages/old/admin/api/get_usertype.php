<?php
require_once '../config/db_connect.php';

header('Content-Type: application/json');

$usertype = isset($_GET['usertype']) ? $_GET['usertype'] : '';

if (!$usertype) {
    echo json_encode([]);
    exit;
}

// Adjust this WHERE clause if your role column is named differently
$stmt = $conn->prepare("SELECT id, name FROM tbluser WHERE user_type = ? AND status = 'active'");
$stmt->execute([$usertype]);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($users);