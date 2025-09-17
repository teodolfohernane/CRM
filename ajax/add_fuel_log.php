<?php
require_once '../config/db_connect.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    exit;
}

$driver_id = $_POST['driver_id'] ?? null;
$truck_id = $_POST['truck_id_fuel'] ?? null;
$fuel_date = $_POST['fuel_date'] ?? null;
$gallons = $_POST['gallons'] ?? null;
$cost_per_gallon = $_POST['cost_per_gallon'] ?? null;
$odometer = $_POST['odometer'] ?? null;
$notes = $_POST['fuel_notes'] ?? null;
$jurisdiction = $_POST['jurisdiction'] ?? null;
$mpg = $_POST['mpg'] ?? null;

// Validate required fields
if (!$driver_id || !$fuel_date || !$gallons || !$cost_per_gallon) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required fields']);
    exit;
}

// Handle file upload
$receipt_path = null;
if (isset($_FILES['fuel_receipt']) && $_FILES['fuel_receipt']['error'] === UPLOAD_ERR_OK) {
    $file = $_FILES['fuel_receipt'];
    if ($file['size'] > 50 * 1024 * 1024) { // 50MB
        echo json_encode(['status' => 'error', 'message' => 'File size exceeds 50MB limit']);
        exit;
    }
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];
    if (!in_array(strtolower($ext), $allowed)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid file type']);
        exit;
    }
    $upload_dir = '../uploads/fuel_receipts/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    $filename = uniqid('fuel_') . '.' . $ext;
    $target = $upload_dir . $filename;
    if (!move_uploaded_file($file['tmp_name'], $target)) {
        echo json_encode(['status' => 'error', 'message' => 'Failed to upload file']);
        exit;
    }
    $receipt_path = 'uploads/fuel_receipts/' . $filename;
}

session_start();
$created_by = $_SESSION['admin_id'] ?? $_SESSION['accounting_id'] ?? null;
$role = $_SESSION['user_type'] ?? null;

try {
    $stmt = $conn->prepare("INSERT INTO tblfuel_logs (driver_id, truck_id, fuel_date, gallons, cost_per_gallon, odometer, jurisdiction, mpg, notes, receipt_path, created_by, role) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$driver_id, $truck_id, $fuel_date, $gallons, $cost_per_gallon, $odometer, $jurisdiction, $mpg, $notes, $receipt_path, $created_by, $role]);
    echo json_encode(['status' => 'success', 'message' => 'Fuel log saved successfully']);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
