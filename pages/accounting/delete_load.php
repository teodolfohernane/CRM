<?php
session_start();
require_once '../../config/db_connect.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['load_message'] = 'Invalid load ID.';
    header('Location: loads.php');
    exit();
}

$id = (int)$_GET['id'];

// Check if the user is logged in
if (!isset($_SESSION['admin_id'])) {
    $_SESSION['load_message'] = 'You must be logged in to delete a load.';
    header('Location: loads.php');
    exit();
}

// Optional: You can log who deleted it if needed
$user_name = $_SESSION['admin_name'] ?? 'Unknown';

try {
    // Use prepared statement for safety
    $stmt = $conn->prepare("DELETE FROM tblloads WHERE id = ?");
    $stmt->execute([$id]);

    $_SESSION['load_message'] = "Load #$id deleted successfully by " . htmlspecialchars($user_name) . "!";
} catch (Exception $e) {
    $_SESSION['load_message'] = 'Error deleting load: ' . $e->getMessage();
}

header('Location: loads.php');
exit();
