<?php
session_start();
require_once '../config/db_connect.php';

// Check if user is logged in and is admin
if(!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

$type = $_GET['type'] ?? '';

try {
    switch($type) {
        case 'carriers':
            $stmt = $conn->query("SELECT DISTINCT carrier FROM tblloads WHERE carrier IS NOT NULL ORDER BY carrier");
            $carriers = $stmt->fetchAll(PDO::FETCH_COLUMN);
            echo json_encode($carriers);
            break;
            
        case 'companies':
            $stmt = $conn->query("SELECT DISTINCT company FROM tblloads WHERE company IS NOT NULL ORDER BY company");
            $companies = $stmt->fetchAll(PDO::FETCH_COLUMN);
            echo json_encode($companies);
            break;
            
        case 'shippers':
            $stmt = $conn->query("SELECT DISTINCT origin FROM tblloads WHERE origin IS NOT NULL ORDER BY origin");
            $shippers = $stmt->fetchAll(PDO::FETCH_COLUMN);
            echo json_encode($shippers);
            break;
            
        case 'receivers':
            $stmt = $conn->query("SELECT DISTINCT destination FROM tblloads WHERE destination IS NOT NULL ORDER BY destination");
            $receivers = $stmt->fetchAll(PDO::FETCH_COLUMN);
            echo json_encode($receivers);
            break;
            
        case 'trucks':
            $stmt = $conn->query("SELECT DISTINCT truck_number FROM tblloads WHERE truck_number IS NOT NULL ORDER BY truck_number");
            $trucks = $stmt->fetchAll(PDO::FETCH_COLUMN);
            echo json_encode($trucks);
            break;
            
        case 'trailers':
            $stmt = $conn->query("SELECT DISTINCT trailer_number FROM tblloads WHERE trailer_number IS NOT NULL ORDER BY trailer_number");
            $trailers = $stmt->fetchAll(PDO::FETCH_COLUMN);
            echo json_encode($trailers);
            break;
            
        case 'drivers':
            $stmt = $conn->query("SELECT id, name FROM tbldrivers WHERE status = 'Active' ORDER BY name");
            $drivers = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($drivers);
            break;
            
        case 'factoring_companies':
            $stmt = $conn->query("SELECT DISTINCT factoring_company FROM tblloads WHERE factoring_company IS NOT NULL ORDER BY factoring_company");
            $factoring_companies = $stmt->fetchAll(PDO::FETCH_COLUMN);
            echo json_encode($factoring_companies);
            break;
            
        default:
            throw new Exception("Invalid type");
    }
} catch(Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?> 