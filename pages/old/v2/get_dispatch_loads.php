<?php
session_start();
require_once '../config/db_connect.php';

// Check if user is logged in and is admin
if(!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

try {
    // Get loads from dispatch that are not already in loads table
    $stmt = $conn->query("SELECT d.*, dr.name as driver_name 
                         FROM tbldispatch d 
                         JOIN tbldrivers dr ON d.driver_id = dr.id 
                         WHERE d.status = 'Completed' 
                         AND NOT EXISTS (
                             SELECT 1 FROM tblloads l 
                             WHERE l.load_number = d.load_number
                         )
                         ORDER BY d.load_date DESC");
    
    $loads = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format dates and times for display
    foreach($loads as &$load) {
        $load['load_date'] = date('M d, Y', strtotime($load['load_date']));
        $load['pickup_time'] = date('h:i A', strtotime($load['pickup_time']));
        $load['dropoff_time'] = date('h:i A', strtotime($load['dropoff_time']));
    }
    
    echo json_encode($loads);
} catch(Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?> 