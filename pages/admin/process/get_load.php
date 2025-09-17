
<?php
session_start();
require_once '../config/db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit();
}

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'Load ID is required.']);
    exit();
}

try {
    $stmt = $conn->prepare("SELECT * FROM tblloads WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $load = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($load) {
        // Format datetime fields for HTML inputs
        if ($load['pickup_time']) {
            $load['pickup_time'] = date('Y-m-d\TH:i', strtotime($load['pickup_time']));
        }
        if ($load['dropoff_time']) {
            $load['dropoff_time'] = date('Y-m-d\TH:i', strtotime($load['dropoff_time']));
        }
        if ($load['eta']) {
            $load['eta'] = date('Y-m-d\TH:i', strtotime($load['eta']));
        }
        
        echo json_encode(['success' => true, 'load' => $load]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Load not found.']);
    }
} catch (PDOException $e) {
    error_log("Get load error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred.']);
} catch (Exception $e) {
    error_log("General error in get load: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An unexpected error occurred.']);
}
?>