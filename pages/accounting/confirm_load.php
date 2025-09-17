<?php
session_start();
require_once '../../config/db_connect.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['load_message'] = 'Invalid load ID.';
    header('Location: loads.php');
    exit();
}

$id = (int)$_GET['id'];

// Determine user id, type, and name for confirmation
if (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin') {
    $confirmed_by = $_SESSION['admin_id'];
    $confirmed_by_type = 'admin';
    $user_name = $_SESSION['admin_name'];
} else {
    $confirmed_by = $_SESSION['admin_id']; // This is user_id for accounting
    $confirmed_by_type = 'user';
    $user_name = $_SESSION['admin_name'];
}
if (!isset($_SESSION['admin_id'])) {
    $_SESSION['load_message'] = 'You must be logged in to confirm a load.';
    header('Location: loads.php');
    exit();
}

try {
    $stmt = $conn->prepare("UPDATE tblloads SET status = 'Confirmed', confirmed_date = NOW(), confirmed_by = ?, confirmed_by_type = ? WHERE id = ?");
    $stmt->execute([$confirmed_by, $confirmed_by_type, $id]);
    $_SESSION['load_message'] = 'Load confirmed successfully by ' . htmlspecialchars($user_name) . '!';
} catch (Exception $e) {
    $_SESSION['load_message'] = 'Error confirming load: ' . $e->getMessage();
}
header('Location: loads.php');
exit();
