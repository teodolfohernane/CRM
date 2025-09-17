<?php
require_once '../config/db_connect.php';
header('Content-Type: application/json');
$response = ['success' => false, 'statuses' => []];
if (isset($_GET['ids']) && is_array($_GET['ids'])) {
    $ids = array_filter($_GET['ids'], 'is_numeric');
    if (count($ids) > 0) {
        $in = str_repeat('?,', count($ids) - 1) . '?';
        $stmt = $conn->prepare("SELECT id, load_status FROM tbldispatch WHERE id IN ($in)");
        $stmt->execute($ids);
        $statuses = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $statuses[$row['id']] = $row['load_status'];
        }
        $response = ['success' => true, 'statuses' => $statuses];
    }
}
echo json_encode($response); 