<?php
// Set session timeout to a longer duration (8 hours) - MUST be before session_start()
ini_set('session.gc_maxlifetime', 28800);
ini_set('session.cookie_lifetime', 28800);

session_start();
require_once '../../config/db_connect.php';

// Extend session lifetime on each request
if (isset($_SESSION['admin_id'])) {
    $_SESSION['last_activity'] = time();
}

// Check for session timeout (8 hours)
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 28800)) {
    session_destroy();
    header('Location: ../sign-in.php?timeout=1');
    exit();
}

if (!isset($_SESSION['admin_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'accounting') {
    session_destroy();
    header('Location: ../sign-in.php');
    exit();
}

// Handle AJAX process action first
if (
    isset($_POST['action']) && $_POST['action'] === 'process' &&
    isset($_POST['id']) && is_numeric($_POST['id'])
) {
    $id = (int)$_POST['id'];
    try {
        $stmt = $conn->prepare("UPDATE tblloads SET status = 'Processed' WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['load_message'] = 'Load processed successfully!';
        echo json_encode(['success' => true, 'message' => 'Load processed successfully!']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $required = [
        'carrier',
        'company',
        'load_date',
        'load_number',
        'truck_number',
        'driver_id',
        'weight'
    ];
    $missing = [];
    foreach ($required as $field) {
        if (empty($_POST[$field])) {
            $missing[] = $field;
        }
    }
    if ($missing) {
        $_SESSION['load_message'] = 'Missing required fields: ' . implode(', ', $missing);
        header('Location: loads.php');
        exit();
    }

    // Determine created_by: only set if user_type is admin, else NULL
    $created_by = (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin') ? $_SESSION['admin_id'] : null;

    try {
        $stmt = $conn->prepare("INSERT INTO tblloads (
            load_number, carrier, company, load_date, origin, destination, loaded_miles, deadhead_miles, pickup_time, dropoff_time, truck_number, trailer_number, driver_id, weight, rate_amount, rate_per_mile, factoring_company, status, notes, created_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', ?, ?)");
        $stmt->execute([
            $_POST['load_number'],
            $_POST['carrier'],
            $_POST['company'],
            $_POST['load_date'],
            $_POST['origin'] ?? null,
            $_POST['destination'] ?? null,
            $_POST['loaded_miles'] ?? null,
            $_POST['deadhead_miles'] ?? null,
            $_POST['pickup_time'] ?? null,
            $_POST['dropoff_time'] ?? null,
            $_POST['truck_number'],
            $_POST['trailer_number'] ?? null,
            $_POST['driver_id'],
            $_POST['weight'] ?? null,
            $_POST['rate_amount'] !== '' ? $_POST['rate_amount'] : null,
            $_POST['rate_per_mile'] !== '' ? $_POST['rate_per_mile'] : null,
            $_POST['factoring_company'] ?? null,
            $_POST['notes'] ?? null,
            $created_by
        ]);
        $_SESSION['load_message'] = 'Load added successfully!';
    } catch (Exception $e) {
        $_SESSION['load_message'] = 'Error adding load: ' . $e->getMessage();
    }
    header('Location: loads.php');
    exit();
} else {
    header('Location: loads.php');
    exit();
}
