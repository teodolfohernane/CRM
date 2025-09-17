<?php
session_start();
require_once '../../config/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $required = [
        'id',
        'carrier',
        'company',
        'load_date',
        'load_number',
        'truck_number',
        'driver_id',
    ];
    $missing = [];
    foreach ($required as $field) {
        if (!isset($_POST[$field]) || $_POST[$field] === '') {
            $missing[] = $field;
        }
    }
    if ($missing) {
        $_SESSION['load_message'] = 'Missing required fields: ' . implode(', ', $missing);
        header('Location: loads.php');
        exit();
    }

    try {
        $stmt = $conn->prepare("UPDATE tblloads SET
            load_number = ?, carrier = ?, company = ?, load_date = ?, origin = ?, destination = ?,
            loaded_miles = ?, deadhead_miles = ?, pickup_time = ?, dropoff_time = ?,
            truck_number = ?, trailer_number = ?, driver_id = ?, weight = ?, rate_amount = ?,
            rate_per_mile = ?, factoring_company = ?, notes = ?
            WHERE id = ?");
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
            $_POST['id']
        ]);
        $_SESSION['load_message'] = 'Load updated successfully!';
    } catch (Exception $e) {
        $_SESSION['load_message'] = 'Error updating load: ' . $e->getMessage();
    }
    header('Location: loads.php');
    exit();
} else {
    header('Location: loads.php');
    exit();
}
