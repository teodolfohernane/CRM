<?php
require_once __DIR__ . '/../../../config/db_connect.php';

header('Content-Type: application/json');

$response = ['success' => false, 'total_gross' => 0];
$driver_id = $_GET['driver_id'] ?? 0;

if ($driver_id) {
    try {
        $stmt = $conn->prepare(
            "SELECT SUM(rate_amount) as total_gross 
             FROM tblloads 
             WHERE driver_id = :driver_id AND status = 'Confirmed'"
        );
        $stmt->execute([':driver_id' => $driver_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($result && $result['total_gross'] !== null) {
            $response['success'] = true;
            $response['total_gross'] = (float)$result['total_gross'];
        } else {
            $response['success'] = true; // Still success, just no loads found
            $response['total_gross'] = 0;
        }
    } catch (PDOException $e) {
        $response['message'] = 'Database error: ' . $e->getMessage();
        error_log($response['message']);
    }
}

echo json_encode($response);
exit();
