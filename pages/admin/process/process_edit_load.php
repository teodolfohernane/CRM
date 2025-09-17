<?php

session_start();
require_once '../config/db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit();
}

try {
    // Validate required fields
    if (
        empty($_POST['load_id']) || empty($_POST['load_number']) ||
        empty($_POST['carrier']) || empty($_POST['company']) ||
        empty($_POST['load_date']) || empty($_POST['origin']) ||
        empty($_POST['destination']) || empty($_POST['driver_id'])
    ) {
        echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
        exit();
    }

    // Check if load exists and is pending
    $check_stmt = $conn->prepare("SELECT status FROM tblloads WHERE id = ?");
    $check_stmt->execute([$_POST['load_id']]);
    $load_status = $check_stmt->fetchColumn();

    if (!$load_status) {
        echo json_encode(['success' => false, 'message' => 'Load not found.']);
        exit();
    }

    if (strtolower($load_status) !== 'pending') {
        echo json_encode(['success' => false, 'message' => 'Only pending loads can be edited.']);
        exit();
    }

    // Check if load number already exists (excluding current load)
    $check_stmt = $conn->prepare("SELECT COUNT(*) FROM tblloads WHERE load_number = ? AND id != ?");
    $check_stmt->execute([$_POST['load_number'], $_POST['load_id']]);
    if ($check_stmt->fetchColumn() > 0) {
        echo json_encode(['success' => false, 'message' => 'Load number already exists.']);
        exit();
    }

    $stmt = $conn->prepare("
        UPDATE tblloads SET 
            load_number = :load_number,
            work_order_number = :work_order_number,
            carrier = :carrier,
            company = :company,
            load_date = :load_date,
            origin = :origin,
            destination = :destination,
            dispatcher = :dispatcher,
            loaded_miles = :loaded_miles,
            deadhead_miles = :deadhead_miles,
            pickup_time = :pickup_time,
            dropoff_time = :dropoff_time,
            truck_number = :truck_number,
            trailer_number = :trailer_number,
            driver_id = :driver_id,
            ship_date = :ship_date,
            delivery_date = :delivery_date,
            customer = :customer,
            weight = :weight,
            rate_amount = :rate_amount,
            rate_per_mile = :rate_per_mile,
            factoring_company = :factoring_company,
            eta = :eta,
            notes = :notes,
            updated_at = NOW()
        WHERE id = :load_id
    ");

    $result = $stmt->execute([
        ':load_number' => trim($_POST['load_number']),
        ':work_order_number' => trim($_POST['work_order_number'] ?? ''),
        ':carrier' => trim($_POST['carrier']),
        ':company' => trim($_POST['company']),
        ':load_date' => $_POST['load_date'],
        ':origin' => trim($_POST['origin']),
        ':destination' => trim($_POST['destination']),
        ':dispatcher' => trim($_POST['dispatcher'] ?? ''),
        ':loaded_miles' => floatval($_POST['loaded_miles'] ?? 0),
        ':deadhead_miles' => floatval($_POST['deadhead_miles'] ?? 0),
        ':pickup_time' => $_POST['pickup_time'] ?: null,
        ':dropoff_time' => $_POST['dropoff_time'] ?: null,
        ':truck_number' => trim($_POST['truck_number'] ?? ''),
        ':trailer_number' => trim($_POST['trailer_number'] ?? ''),
        ':driver_id' => intval($_POST['driver_id']),
        ':ship_date' => $_POST['ship_date'] ?: $_POST['load_date'],
        ':delivery_date' => $_POST['delivery_date'] ?: $_POST['load_date'],
        ':customer' => trim($_POST['customer'] ?? ''),
        ':weight' => floatval($_POST['weight'] ?? 0),
        ':rate_amount' => floatval($_POST['rate_amount'] ?? 0),
        ':rate_per_mile' => floatval($_POST['rate_per_mile'] ?? 0),
        ':factoring_company' => trim($_POST['factoring_company'] ?? ''),
        ':eta' => $_POST['eta'] ?: null,
        ':notes' => trim($_POST['notes'] ?? ''),
        ':load_id' => intval($_POST['load_id'])
    ]);

    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Load updated successfully!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update load.']);
    }

} catch (PDOException $e) {
    error_log("Load update error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred.']);
} catch (Exception $e) {
    error_log("General error in load update: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An unexpected error occurred.']);
}
?>