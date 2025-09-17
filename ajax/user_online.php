<?php
require_once '../config/db_connect.php';
header('Content-Type: application/json');
$action = $_POST['action'] ?? $_GET['action'] ?? '';
if ($action === 'heartbeat') {
    $user_id = $_POST['user_id'] ?? 0;
    $user_type = $_POST['user_type'] ?? '';
    if (!$user_id || !$user_type) {
        echo json_encode(['success' => false, 'message' => 'Missing parameters']);
        exit;
    }
    $now = date('Y-m-d H:i:s');
    $stmt = $conn->prepare("INSERT INTO tbluser_online (user_id, user_type, last_active) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE last_active = VALUES(last_active)");
    $stmt->execute([$user_id, $user_type, $now]);
    echo json_encode(['success' => true]);
    exit;
}
if ($action === 'get_online') {
    $since = date('Y-m-d H:i:s', time() - 60); // last 60 seconds
    $stmt = $conn->prepare("SELECT user_id, user_type FROM tbluser_online WHERE last_active >= ?");
    $stmt->execute([$since]);
    $online = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $online[$row['user_id'] . ':' . $row['user_type']] = true;
    }
    echo json_encode(['success' => true, 'online' => $online]);
    exit;
}
echo json_encode(['success' => false, 'message' => 'Invalid action']);
