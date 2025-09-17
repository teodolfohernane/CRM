<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

switch($method) {
    case 'GET':
        if(isset($_GET['id'])) {
            $id = $_GET['id'];
            $query = "SELECT dm.*, CONCAT(d.first_name, ' ', d.last_name) as driver_name, d.driver_number 
                     FROM daily_monitoring dm 
                     LEFT JOIN drivers d ON dm.driver_id = d.id 
                     WHERE dm.id = ?";
            $stmt = $db->prepare($query);
            $stmt->execute([$id]);
            $monitoring = $stmt->fetch(PDO::FETCH_ASSOC);
            echo json_encode($monitoring);
        } else {
            $query = "SELECT dm.*, CONCAT(d.first_name, ' ', d.last_name) as driver_name, d.driver_number 
                     FROM daily_monitoring dm 
                     LEFT JOIN drivers d ON dm.driver_id = d.id 
                     ORDER BY dm.review_date DESC, dm.review_time DESC";
            $stmt = $db->prepare($query);
            $stmt->execute();
            $monitoring = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($monitoring);
        }
        break;

    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        
        // Get creator info from session or POST
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $created_by = null;
        $created_by_name = null;
        $created_by_type = null;
        if (isset($_SESSION['user_type'])) {
            $created_by_type = $_SESSION['user_type'];
            $created_by = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? $_SESSION['id'] ?? null;
            
            // For safety users, try multiple session variables for the name
            if ($created_by_type === 'safety') {
                $created_by_name = $_SESSION['user_name'] ?? $_SESSION['admin_name'] ?? 'Unknown';
            } else {
                $created_by_name = $_SESSION['user_name'] ?? $_SESSION['admin_name'] ?? 'Unknown';
            }
            
            // If still unknown, try to fetch from database
            if ($created_by_name === 'Unknown' && $created_by) {
                try {
                    $stmt = $db->prepare("SELECT name FROM tbluser WHERE id = ?");
                    $stmt->execute([$created_by]);
                    $user = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($user && $user['name']) {
                        $created_by_name = $user['name'];
                    }
                } catch (Exception $e) {
                    // Log error but continue with 'Unknown'
                    error_log("Failed to fetch user name from database: " . $e->getMessage());
                }
            }
        }
        if (!$created_by && !empty($data['created_by'])) {
            $created_by = $data['created_by'];
            $created_by_name = $data['created_by_name'] ?? 'Unknown';
            $created_by_type = $data['created_by_type'] ?? null;
        }

        $query = "INSERT INTO daily_monitoring (driver_id, shift, review_date, review_time, eld_reviewed, dashcam_reviewed, alerts_reviewed, notes, created_by, created_by_name, created_by_type) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $db->prepare($query);
        try {
            $stmt->execute([
                $data['driver_id'],
                $data['shift'],
                $data['review_date'],
                $data['review_time'],
                $data['eld_reviewed'] ? 1 : 0,
                $data['dashcam_reviewed'] ? 1 : 0,
                $data['alerts_reviewed'] ? 1 : 0,
                $data['notes'] ?? null,
                $created_by,
                $created_by_name,
                $created_by_type
            ]);
            echo json_encode(['success' => true, 'id' => $db->lastInsertId()]);
        } catch(PDOException $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'PUT':
        $data = json_decode(file_get_contents('php://input'), true);
        $id = $_GET['id'];
        
        $query = "UPDATE daily_monitoring 
                 SET driver_id = ?, shift = ?, review_date = ?, review_time = ?, 
                     eld_reviewed = ?, dashcam_reviewed = ?, alerts_reviewed = ?, notes = ? 
                 WHERE id = ?";
        $stmt = $db->prepare($query);
        
        try {
            $stmt->execute([
                $data['driver_id'],
                $data['shift'],
                $data['review_date'],
                $data['review_time'],
                $data['eld_reviewed'] ? 1 : 0,
                $data['dashcam_reviewed'] ? 1 : 0,
                $data['alerts_reviewed'] ? 1 : 0,
                $data['notes'] ?? null,
                $id
            ]);
            
            echo json_encode(['success' => true]);
        } catch(PDOException $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'DELETE':
        $id = $_GET['id'];
        
        $query = "DELETE FROM daily_monitoring WHERE id = ?";
        $stmt = $db->prepare($query);
        
        try {
            $stmt->execute([$id]);
            echo json_encode(['success' => true]);
        } catch(PDOException $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;
}
?> 