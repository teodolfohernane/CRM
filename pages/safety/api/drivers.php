<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // Get all active drivers
    $query = "SELECT id, driver_number, first_name, last_name, CONCAT(first_name, ' ', last_name) as full_name 
             FROM driver_applications 
             WHERE status = 'hired' 
             ORDER BY first_name, last_name"
    ;
    $stmt = $db->prepare($query);
    $stmt->execute();
    $drivers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($drivers);
}
?>