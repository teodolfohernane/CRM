<?php
 require_once '../config/db_connect.php';
header('Content-Type: application/json');
$stmt = $conn->prepare("SELECT id, title, details, image, author, is_active, DATE_FORMAT(created_at, '%b %d, %Y %h:%i %p') as created_at FROM announcements WHERE archived=0 ORDER BY created_at DESC LIMIT 4");
$stmt->execute();
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));