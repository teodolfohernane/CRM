<?php
require_once '../config/db_connect.php';
header('Content-Type: application/json');

$type = $_GET['type'] ?? 'open';
$keyword = trim($_GET['keyword'] ?? '');
$field = $_GET['field'] ?? 'all';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

$where = ["t.is_deleted = 0", "t.created_by = 'dispatch'"];
$params = [];

if ($type === 'open') {
    $where[] = "t.load_status NOT IN ('Delivered', 'Completed')";
} elseif ($type === 'delivered') {
    $where[] = "t.load_status IN ('Delivered', 'Completed')";
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid type']);
    exit;
}

// Keyword search
if ($keyword !== '') {
    if ($field === 'customer') {
        $where[] = 't.bill_to LIKE ?';
        $params[] = "%$keyword%";
    } elseif ($field === 'driver') {
        $where[] = 'u.name LIKE ?';
        $params[] = "%$keyword%";
    } elseif ($field === 'load_number') {
        $where[] = 't.load_number LIKE ?';
        $params[] = "%$keyword%";
    } else { // all
        $where[] = '(
            t.bill_to LIKE ? OR
            t.load_number LIKE ? OR
            u.name LIKE ? OR
            t.work_order_number LIKE ? OR
            t.shipper_location LIKE ? OR
            t.consignee_location LIKE ?
        )';
        for ($i = 0; $i < 6; $i++) $params[] = "%$keyword%";
    }
}

// Date filter
if ($date_from && $date_to) {
    $where[] = '(t.created_at BETWEEN ? AND ?)';
    $params[] = $date_from . ' 00:00:00';
    $params[] = $date_to . ' 23:59:59';
}

$where_sql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$sql = "SELECT t.*, u.name as driver_name FROM tbldispatch t LEFT JOIN tbluser u ON t.driver_id = u.id $where_sql ORDER BY t.shipper_date DESC";

try {
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'data' => $rows]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} 