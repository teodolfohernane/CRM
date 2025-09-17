<?php


session_start();
require_once '../config/db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access. Please login again.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit();
}

try {
    $created_by_id = $_SESSION['admin_id'];
    $created_by_name = null;

    // Get the user's name for display purposes only
    $admin_stmt = $conn->prepare("SELECT name FROM tbladmin WHERE id = ?");
    $admin_stmt->execute([$created_by_id]);
    $created_by_name = $admin_stmt->fetchColumn();

    // If not found in tbladmin, check tbluser
    if (!$created_by_name) {
        $user_stmt = $conn->prepare("SELECT name FROM tbluser WHERE id = ?");
        $user_stmt->execute([$created_by_id]);
        $created_by_name = $user_stmt->fetchColumn();
    }

    if (!$created_by_name) {
        echo json_encode(['success' => false, 'message' => 'Unable to identify the user.']);
        exit();
    }

    // Validate required fields
    if (
        empty($_POST['load_number']) || empty($_POST['carrier']) || empty($_POST['company']) ||
        empty($_POST['load_date']) || empty($_POST['origin']) || empty($_POST['destination']) ||
        empty($_POST['driver_id'])
    ) {
        echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
        exit();
    }

    // Check if load number already exists
    $check_stmt = $conn->prepare("SELECT COUNT(*) FROM tblloads WHERE load_number = ?");
    $check_stmt->execute([$_POST['load_number']]);
    if ($check_stmt->fetchColumn() > 0) {
        echo json_encode(['success' => false, 'message' => 'Load number already exists. Please use a different load number.']);
        exit();
    }

    // Check if driver exists
    $driver_stmt = $conn->prepare("SELECT COUNT(*) FROM tbluser WHERE id = ? AND user_type = 'driver'");
    $driver_stmt->execute([$_POST['driver_id']]);
    if ($driver_stmt->fetchColumn() == 0) {
        echo json_encode(['success' => false, 'message' => 'Selected driver not found.']);
        exit();
    }

    $stmt = $conn->prepare("
        INSERT INTO tblloads (
            load_number, work_order_number, carrier, company, load_date, 
            origin, destination, dispatcher, loaded_miles, deadhead_miles, 
            pickup_time, dropoff_time, truck_number, trailer_number, driver_id, 
            ship_date, delivery_date, customer, weight, rate_amount, rate_per_mile, 
            factoring_company, eta, notes, status, created_by, created_at
        ) VALUES (
            :load_number, :work_order_number, :carrier, :company, :load_date,
            :origin, :destination, :dispatcher, :loaded_miles, :deadhead_miles,
            :pickup_time, :dropoff_time, :truck_number, :trailer_number, :driver_id,
            :ship_date, :delivery_date, :customer, :weight, :rate_amount, :rate_per_mile,
            :factoring_company, :eta, :notes, 'pending', :created_by, NOW()
        )
    ");

    $result = $stmt->execute([
        ':load_number' => trim($_POST['load_number']),
        ':work_order_number' => !empty($_POST['work_order_number']) ? trim($_POST['work_order_number']) : '',
        ':carrier' => trim($_POST['carrier']),
        ':company' => trim($_POST['company']),
        ':load_date' => $_POST['load_date'],
        ':origin' => trim($_POST['origin']),
        ':destination' => trim($_POST['destination']),
        ':dispatcher' => !empty($_POST['dispatcher']) ? trim($_POST['dispatcher']) : '',
        ':loaded_miles' => !empty($_POST['loaded_miles']) ? floatval($_POST['loaded_miles']) : 0,
        ':deadhead_miles' => !empty($_POST['deadhead_miles']) ? floatval($_POST['deadhead_miles']) : 0,
        ':pickup_time' => !empty($_POST['pickup_time']) ? $_POST['pickup_time'] : null,
        ':dropoff_time' => !empty($_POST['dropoff_time']) ? $_POST['dropoff_time'] : null,
        ':truck_number' => !empty($_POST['truck_number']) ? trim($_POST['truck_number']) : '',
        ':trailer_number' => !empty($_POST['trailer_number']) ? trim($_POST['trailer_number']) : '',
        ':driver_id' => intval($_POST['driver_id']),
        ':ship_date' => !empty($_POST['ship_date']) ? $_POST['ship_date'] : $_POST['load_date'],
        ':delivery_date' => !empty($_POST['delivery_date']) ? $_POST['delivery_date'] : $_POST['load_date'],
        ':customer' => !empty($_POST['customer']) ? trim($_POST['customer']) : '',
        ':weight' => !empty($_POST['weight']) ? floatval($_POST['weight']) : 0,
        ':rate_amount' => !empty($_POST['rate_amount']) ? floatval($_POST['rate_amount']) : 0,
        ':rate_per_mile' => !empty($_POST['rate_per_mile']) ? floatval($_POST['rate_per_mile']) : 0,
        ':factoring_company' => !empty($_POST['factoring_company']) ? trim($_POST['factoring_company']) : '',
        ':eta' => !empty($_POST['eta']) ? $_POST['eta'] : null,
        ':notes' => !empty($_POST['notes']) ? trim($_POST['notes']) : '',
        ':created_by' => $created_by_id  // Store the ID (integer), not the name
    ]);

    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Load #' . $_POST['load_number'] . ' has been successfully added by ' . $created_by_name . '!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to save load to database.']);
    }

} catch (PDOException $e) {
    // Log the actual error for debugging
    error_log("Load creation PDO error: " . $e->getMessage());

    // Check for specific database errors
    if ($e->getCode() == 23000) {
        echo json_encode(['success' => false, 'message' => 'Duplicate entry detected. Please check load number or other unique fields.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error occurred. Please try again.']);
    }
} catch (Exception $e) {
    // Log the actual error for debugging
    error_log("General error in load creation: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An unexpected error occurred. Please try again.']);
}
?>