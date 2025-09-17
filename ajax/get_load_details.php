<?php
require_once '../config/db_connect.php';
header('Content-Type: application/json');
$response = ['success' => false, 'message' => 'Invalid request.'];
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $conn->prepare('SELECT * FROM tbldispatch WHERE id = ?');
    $stmt->execute([$id]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($data) {
        $response = ['success' => true, 'data' => $data];
    } else {
        $response = ['success' => false, 'message' => 'Load not found.'];
    }
}
echo json_encode($response); 