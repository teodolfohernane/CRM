<?php
session_start();
require_once 'config/db_connect.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    die('Unauthorized access');
}

$admin_id = $_SESSION['admin_id'];

try {
    // Get admin name
    $stmt = $conn->prepare("SELECT name FROM tbladmin WHERE id = ?");
    $stmt->execute([$admin_id]);
    $admin = $stmt->fetch();
    
    if (!$admin) {
        die('Admin not found');
    }
    
    // Update paid tolls that don't have paid_by value
    $stmt = $conn->prepare("UPDATE tbltolls_violations SET 
        paid_by = ? 
        WHERE status = 'Paid' AND paid_by IS NULL");
    
    $result = $stmt->execute([$admin_id]);
    
    $affected_rows = $stmt->rowCount();
    
    echo "Successfully updated $affected_rows paid toll(s) with your admin ID ($admin[name]).<br>";
    echo "These tolls will now show your name in the 'Paid By' column.<br>";
    echo "<a href='pages/tolls.php'>Return to Tolls Page</a>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?> 