<?php
 require_once '../config/db_connect.php';
$user_id = intval($_GET['user_id'] ?? 0);

$stmt = $conn->prepare("SELECT id, name, birthdate FROM tbluser WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($user) {
    echo json_encode([
        'success' => true,
        'user' => [
            'id' => $user['id'],
            'name' => $user['name'],
            'birthdate' => $user['birthdate']
        ]
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'User not found'
    ]);
}