<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once '../config/database.php';

class DriverApplicationAPI {
    private $conn;
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }
    
    public function submitApplication() {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Only POST method is allowed');
            }
            
            // Start session if not already started
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            
            // Debug logging for session variables
            error_log("Driver Application API - Session variables: " . print_r($_SESSION, true));
            // Determine creator info from session
            $created_by = null;
            $created_by_name = null;
            $created_by_type = null;
            if (isset($_SESSION['user_type'])) {
                $created_by_type = $_SESSION['user_type'];
                $created_by = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? null;
                
                // For safety users, try multiple session variables for the name
                if ($created_by_type === 'safety') {
                    $created_by_name = $_SESSION['user_name'] ?? $_SESSION['admin_name'] ?? 'Unknown';
                } else {
                    $created_by_name = $_SESSION['user_name'] ?? $_SESSION['admin_name'] ?? 'Unknown';
                }
                
                // If still unknown, try to fetch from database
                if ($created_by_name === 'Unknown' && $created_by) {
                    try {
                        $stmt = $this->conn->prepare("SELECT name FROM tbluser WHERE id = ?");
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
            
            // Debug logging for final creator values
            error_log("Driver Application API - Final creator values: created_by=$created_by, created_by_name=$created_by_name, created_by_type=$created_by_type");
            
            $required_fields = [
                'first_name', 'last_name', 'email', 'phone', 'dob',
                'cdl_number', 'cdl_state', 'cdl_class', 'medical_expiry',
                'cdl_expiry',
                'consent_background', 'consent_drug_test', 'consent_terms', 'consent_accurate'
            ];
            
            foreach ($required_fields as $field) {
                if (!isset($_POST[$field]) || empty($_POST[$field])) {
                    throw new Exception("Missing required field: $field");
                }
            }
            
            if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
                throw new Exception('Invalid email format');
            }
            
            $valid_cdl_classes = ['A', 'B', 'C'];
            if (!in_array($_POST['cdl_class'], $valid_cdl_classes)) {
                throw new Exception('Invalid CDL class');
            }
            
            if (!isset($_POST['consent_background']) || !isset($_POST['consent_drug_test']) || 
                !isset($_POST['consent_terms']) || !isset($_POST['consent_accurate'])) {
                throw new Exception('All consent fields must be checked');
            }
            
            $consent_background = isset($_POST['consent_background']) ? 1 : 0;
            $consent_drug_test = isset($_POST['consent_drug_test']) ? 1 : 0;
            $consent_terms = isset($_POST['consent_terms']) ? 1 : 0;
            $consent_accurate = isset($_POST['consent_accurate']) ? 1 : 0;
            
            $application_number = $this->generateApplicationNumber();
            
            $upload_paths = $this->handleFileUploads();
            
            $query = "INSERT INTO driver_applications (
                application_number, first_name, last_name, email, phone, 
                date_of_birth, cdl_number, cdl_state, cdl_class, medical_expiry, cdl_expiry,
                cdl_copy_file, medical_cert_file, resume_file,
                clearinghouse_file, drug_alcohol_file, employer_responses_file,
                consent_background, consent_drug_test, consent_terms, consent_accurate,
                status, notes, created_by, created_by_name, created_by_type
            ) VALUES (
                :application_number, :first_name, :last_name, :email, :phone,
                :date_of_birth, :cdl_number, :cdl_state, :cdl_class, :medical_expiry, :cdl_expiry,
                :cdl_copy_file, :medical_cert_file, :resume_file,
                :clearinghouse_file, :drug_alcohol_file, :employer_responses_file,
                :consent_background, :consent_drug_test, :consent_terms, :consent_accurate,
                'Pending', 'Application submitted successfully', :created_by, :created_by_name, :created_by_type
            )";
            
            $stmt = $this->conn->prepare($query);
            
            $stmt->bindParam(':application_number', $application_number);
            $stmt->bindParam(':first_name', $_POST['first_name']);
            $stmt->bindParam(':last_name', $_POST['last_name']);
            $stmt->bindParam(':email', $_POST['email']);
            $stmt->bindParam(':phone', $_POST['phone']);
            $stmt->bindParam(':date_of_birth', $_POST['dob']);
            $stmt->bindParam(':cdl_number', $_POST['cdl_number']);
            $stmt->bindParam(':cdl_state', $_POST['cdl_state']);
            $stmt->bindParam(':cdl_class', $_POST['cdl_class']);
            $stmt->bindParam(':medical_expiry', $_POST['medical_expiry']);
            $stmt->bindParam(':cdl_expiry', $_POST['cdl_expiry']);
            $stmt->bindParam(':cdl_copy_file', $upload_paths['cdl_copy']);
            $stmt->bindParam(':medical_cert_file', $upload_paths['medical_cert']);
            $stmt->bindParam(':resume_file', $upload_paths['resume']);
            $stmt->bindParam(':clearinghouse_file', $upload_paths['clearinghouse_file']);
            $stmt->bindParam(':drug_alcohol_file', $upload_paths['drug_alcohol_file']);
            $stmt->bindParam(':employer_responses_file', $upload_paths['employer_responses_file']);
            $stmt->bindParam(':consent_background', $consent_background);
            $stmt->bindParam(':consent_drug_test', $consent_drug_test);
            $stmt->bindParam(':consent_terms', $consent_terms);
            $stmt->bindParam(':consent_accurate', $consent_accurate);
            $stmt->bindParam(':created_by', $created_by);
            $stmt->bindParam(':created_by_name', $created_by_name);
            $stmt->bindParam(':created_by_type', $created_by_type);
            
            if ($stmt->execute()) {
                $application_id = $this->conn->lastInsertId();
                
                $this->logActivity("New driver application submitted: $application_number");
                
                return [
                    'success' => true,
                    'message' => 'Application submitted successfully',
                    'application_number' => $application_number,
                    'application_id' => $application_id
                ];
            } else {
                throw new Exception('Failed to save application to database');
            }
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    public function getApplications() {
        try {
            $status = isset($_GET['status']) ? $_GET['status'] : null;
            if ($status) {
                $query = "SELECT * FROM driver_applications WHERE status = :status ORDER BY created_at DESC";
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(':status', $status);
            } else {
                $query = "SELECT * FROM driver_applications ORDER BY created_at DESC";
                $stmt = $this->conn->prepare($query);
            }
            $stmt->execute();
            
            $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'success' => true,
                'applications' => $applications
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    
    
    public function updateApplicationStatus($application_id, $status, $notes = null) {
        try {
            // Prevent hiring unless current status is Approved
            if ($status === 'Hired') {
                $stmt = $this->conn->prepare("SELECT status FROM driver_applications WHERE id = :id");
                $stmt->execute([':id' => $application_id]);
                $current = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$current || $current['status'] !== 'Approved') {
                    return [
                        'success' => false,
                        'message' => 'Applicant must complete all screening steps and be approved before being hired.'
                    ];
                }
            }
            $query = "UPDATE driver_applications SET status = :status";
            $params = [':status' => $status, ':id' => $application_id];
            if ($notes !== null) {
                $query .= ", notes = :notes";
                $params[':notes'] = $notes;
            }
            if ($status === 'Hired') {
                $query .= ", hired_at = NOW()";
            }
            $query .= " WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            if ($stmt->execute($params)) {
                if (in_array($status, ['Approved', 'Hired'])) {
                    $checkQuery = "SELECT id FROM dqf_management WHERE application_id = :application_id";
                    $checkStmt = $this->conn->prepare($checkQuery);
                    $checkStmt->bindParam(':application_id', $application_id);
                    $checkStmt->execute();
                    if (!$checkStmt->fetch()) {
                        $insertQuery = "INSERT INTO dqf_management (application_id) VALUES (:application_id)";
                        $insertStmt = $this->conn->prepare($insertQuery);
                        $insertStmt->bindParam(':application_id', $application_id);
                        $insertStmt->execute();
                    }
                }
                return [
                    'success' => true,
                    'message' => 'Application status updated successfully'
                ];
            } else {
                throw new Exception('Failed to update application status');
            }
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    public function deleteApplication($application_id) {
        try {
            // Check for related claims
            $claimCheck = $this->conn->prepare('SELECT COUNT(*) FROM claims WHERE driver_id = :id');
            $claimCheck->bindParam(':id', $application_id);
            $claimCheck->execute();
            if ($claimCheck->fetchColumn() > 0) {
                return [
                    'success' => false,
                    'message' => 'Cannot delete driver: there are existing claims for this driver. Please delete all related claims first.'
                ];
            }
            
            $query = "SELECT cdl_copy_file, medical_cert_file, resume_file, clearinghouse_file, drug_alcohol_file, employer_responses_file FROM driver_applications WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $application_id);
            $stmt->execute();
            
            $application = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($application) {
                $uploadDir = '../uploads/applications/';
                $fields = [
                    'cdl_copy_file',
                    'medical_cert_file',
                    'resume_file',
                    'clearinghouse_file',
                    'drug_alcohol_file',
                    'employer_responses_file'
                ];
                foreach ($fields as $field) {
                    if (!empty($application[$field])) {
                        $filePath = $uploadDir . basename($application[$field]);
                        if (file_exists($filePath)) {
                            @unlink($filePath);
                        }
                    }
                }
            }
            
            $query = "DELETE FROM driver_applications WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $application_id);
            
            if ($stmt->execute()) {
                return [
                    'success' => true,
                    'message' => 'Application deleted successfully'
                ];
            } else {
                throw new Exception('Failed to delete application');
            }
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    public function getApplicationById($application_id) {
        try {
            $query = "SELECT * FROM driver_applications WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $application_id);
            $stmt->execute();
            
            $application = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($application) {
                return [
                    'success' => true,
                    'application' => $application
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Application not found'
                ];
            }
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    public function updateApplication() {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Only POST method is allowed');
            }
            // Prevent hiring unless current status is Approved
            if (isset($_POST['status']) && $_POST['status'] === 'Hired') {
                $stmt = $this->conn->prepare("SELECT status FROM driver_applications WHERE id = :id");
                $stmt->execute([':id' => $_POST['application_id']]);
                $current = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$current || $current['status'] !== 'Approved') {
                    throw new Exception('Applicant must complete all screening steps and be approved before being hired.');
                }
            }
            $required_fields = [
                'application_id', 'first_name', 'last_name', 'email', 'phone', 'dob',
                'cdl_number', 'cdl_state', 'cdl_class', 'medical_expiry', 'cdl_expiry'
            ];
            foreach ($required_fields as $field) {
                if (!isset($_POST[$field]) || empty($_POST[$field])) {
                    throw new Exception("Missing required field: $field");
                }
            }
            if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
                throw new Exception('Invalid email format');
            }
            $valid_cdl_classes = ['A', 'B', 'C'];
            if (!in_array($_POST['cdl_class'], $valid_cdl_classes)) {
                throw new Exception('Invalid CDL class');
            }
            $consent_background = isset($_POST['consent_background']) ? 1 : 0;
            $consent_drug_test = isset($_POST['consent_drug_test']) ? 1 : 0;
            $consent_terms = isset($_POST['consent_terms']) ? 1 : 0;
            $consent_accurate = isset($_POST['consent_accurate']) ? 1 : 0;
            $query = "SELECT cdl_copy_file, medical_cert_file, resume_file, clearinghouse_file, drug_alcohol_file, employer_responses_file FROM driver_applications WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $_POST['application_id']);
            $stmt->execute();
            $current = $stmt->fetch(PDO::FETCH_ASSOC);
            $upload_paths = $this->handleFileUploads($current);
            $query = "UPDATE driver_applications SET 
                first_name = :first_name,
                last_name = :last_name,
                email = :email,
                phone = :phone,
                date_of_birth = :date_of_birth,
                cdl_number = :cdl_number,
                cdl_state = :cdl_state,
                cdl_class = :cdl_class,
                medical_expiry = :medical_expiry,
                cdl_expiry = :cdl_expiry,
                cdl_copy_file = :cdl_copy_file,
                medical_cert_file = :medical_cert_file,
                resume_file = :resume_file,
                clearinghouse_file = :clearinghouse_file,
                drug_alcohol_file = :drug_alcohol_file,
                employer_responses_file = :employer_responses_file,
                consent_background = :consent_background,
                consent_drug_test = :consent_drug_test,
                consent_terms = :consent_terms,
                consent_accurate = :consent_accurate,
                status = :status,
                notes = :notes,\n" .
                (isset($_POST['status']) && $_POST['status'] === 'Hired' ? " hired_at = IFNULL(hired_at, NOW())," : "") .
                " updated_at = CURRENT_TIMESTAMP\n                WHERE id = :application_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':application_id', $_POST['application_id']);
            $stmt->bindParam(':first_name', $_POST['first_name']);
            $stmt->bindParam(':last_name', $_POST['last_name']);
            $stmt->bindParam(':email', $_POST['email']);
            $stmt->bindParam(':phone', $_POST['phone']);
            $stmt->bindParam(':date_of_birth', $_POST['dob']);
            $stmt->bindParam(':cdl_number', $_POST['cdl_number']);
            $stmt->bindParam(':cdl_state', $_POST['cdl_state']);
            $stmt->bindParam(':cdl_class', $_POST['cdl_class']);
            $stmt->bindParam(':medical_expiry', $_POST['medical_expiry']);
            $stmt->bindParam(':cdl_expiry', $_POST['cdl_expiry']);
            $stmt->bindParam(':cdl_copy_file', $upload_paths['cdl_copy']);
            $stmt->bindParam(':medical_cert_file', $upload_paths['medical_cert']);
            $stmt->bindParam(':resume_file', $upload_paths['resume']);
            $stmt->bindParam(':clearinghouse_file', $upload_paths['clearinghouse_file']);
            $stmt->bindParam(':drug_alcohol_file', $upload_paths['drug_alcohol_file']);
            $stmt->bindParam(':employer_responses_file', $upload_paths['employer_responses_file']);
            $stmt->bindParam(':consent_background', $consent_background);
            $stmt->bindParam(':consent_drug_test', $consent_drug_test);
            $stmt->bindParam(':consent_terms', $consent_terms);
            $stmt->bindParam(':consent_accurate', $consent_accurate);
            $stmt->bindParam(':status', $_POST['status']);
            $stmt->bindParam(':notes', $_POST['notes']);
            if ($stmt->execute()) {
                $this->logActivity("Driver application updated: ID {$_POST['application_id']}");
                return [
                    'success' => true,
                    'message' => 'Application updated successfully'
                ];
            } else {
                throw new Exception('Failed to update application in database');
            }
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    private function generateApplicationNumber() {
        $prefix = 'APP';
        $year = date('Y');
        $month = date('m');
        $this->conn->beginTransaction();
        try {
            $query = "SELECT application_number FROM driver_applications WHERE YEAR(created_at) = :year AND MONTH(created_at) = :month ORDER BY application_number DESC LIMIT 1 FOR UPDATE";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':year', $year);
            $stmt->bindParam(':month', $month);
            $stmt->execute();
            $lastAppNum = $stmt->fetchColumn();

            if ($lastAppNum) {
                $parts = explode('-', $lastAppNum);
                $lastSeq = isset($parts[2]) ? intval($parts[2]) : 0;
                $nextSeq = $lastSeq + 1;
            } else {
                $nextSeq = 1;
            }
            $newAppNum = $prefix . '-' . $year . $month . '-' . str_pad($nextSeq, 3, '0', STR_PAD_LEFT);
            $this->conn->commit();
            return $newAppNum;
        } catch (Exception $e) {
            $this->conn->rollBack();
            throw $e;
        }
    }
    
    private function handleFileUploads($current = null) {
        $upload_paths = [
            'cdl_copy' => $current['cdl_copy_file'] ?? null,
            'medical_cert' => $current['medical_cert_file'] ?? null,
            'resume' => $current['resume_file'] ?? null,
            'clearinghouse_file' => $current['clearinghouse_file'] ?? null,
            'drug_alcohol_file' => $current['drug_alcohol_file'] ?? null,
            'employer_responses_file' => $current['employer_responses_file'] ?? null
        ];
        $upload_dir = '../uploads/applications/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        if (isset($_FILES['cdl_copy']) && $_FILES['cdl_copy']['error'] === UPLOAD_ERR_OK) {
            $upload_paths['cdl_copy'] = $this->uploadFile($_FILES['cdl_copy'], $upload_dir, 'cdl');
        }
        if (isset($_FILES['medical_cert']) && $_FILES['medical_cert']['error'] === UPLOAD_ERR_OK) {
            $upload_paths['medical_cert'] = $this->uploadFile($_FILES['medical_cert'], $upload_dir, 'medical');
        }
        if (isset($_FILES['resume']) && $_FILES['resume']['error'] === UPLOAD_ERR_OK) {
            $upload_paths['resume'] = $this->uploadFile($_FILES['resume'], $upload_dir, 'resume');
        }
        if (isset($_FILES['clearinghouse_file']) && $_FILES['clearinghouse_file']['error'] === UPLOAD_ERR_OK) {
            $upload_paths['clearinghouse_file'] = $this->uploadFile($_FILES['clearinghouse_file'], $upload_dir, 'clearinghouse');
        }
        if (isset($_FILES['drug_alcohol_file']) && $_FILES['drug_alcohol_file']['error'] === UPLOAD_ERR_OK) {
            $upload_paths['drug_alcohol_file'] = $this->uploadFile($_FILES['drug_alcohol_file'], $upload_dir, 'drug_alcohol');
        }
        if (isset($_FILES['employer_responses_file']) && $_FILES['employer_responses_file']['error'] === UPLOAD_ERR_OK) {
            $upload_paths['employer_responses_file'] = $this->uploadFile($_FILES['employer_responses_file'], $upload_dir, 'employer_responses');
        }
        return $upload_paths;
    }
    
    private function uploadFile($file, $upload_dir, $type) {
        $allowed_types = [
            'cdl' => ['pdf', 'jpg', 'jpeg', 'png'],
            'medical' => ['pdf', 'jpg', 'jpeg', 'png'],
            'resume' => ['pdf', 'doc', 'docx'],
            'clearinghouse' => ['pdf', 'doc', 'docx'],
            'drug_alcohol' => ['pdf', 'doc', 'docx'],
            'employer_responses' => ['pdf', 'doc', 'docx']
        ];
        $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($file_extension, $allowed_types[$type])) {
            throw new Exception("Invalid file type for $type. Allowed: " . implode(', ', $allowed_types[$type]));
        }
        $max_size = 10 * 1024 * 1024; 
        if ($file['size'] > $max_size) {
            throw new Exception("File size too large. Maximum size: 10MB");
        }
        $filename = $type . '_' . time() . '_' . uniqid() . '.' . $file_extension;
        $filepath = $upload_dir . $filename;
        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            return 'uploads/applications/' . $filename;
        } else {
            throw new Exception("Failed to upload $type file");
        }
    }
    
    private function logActivity($message) {
        $log_file = '../logs/user_activity.log';
        $timestamp = date('Y-m-d H:i:s');
        $log_entry = "[$timestamp] $message" . PHP_EOL;
        
        file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
    }
}

$api = new DriverApplicationAPI();

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'submit':
        echo json_encode($api->submitApplication());
        break;
        
    case 'list':
        echo json_encode($api->getApplications());
        break;
        
    case 'update_status':
        $application_id = $_POST['application_id'] ?? null;
        $status = $_POST['status'] ?? null;
        $notes = $_POST['notes'] ?? null;
        
        if (!$application_id || !$status) {
            echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
            exit;
        }
        
        if (isset($_POST['status']) && $_POST['status'] === 'Approved') {
            $application_id = $_POST['application_id'];
            $database = new Database();
            $conn = $database->getConnection();
            $stmt = $conn->prepare("SELECT status FROM driver_applications WHERE id = ?");
            $stmt->execute([$application_id]);
            $currentStatus = $stmt->fetchColumn();
            if ($currentStatus !== 'Road Test Completed') {
                echo json_encode(['success' => false, 'message' => 'Applicant must complete the road test before approval.']);
                exit;
            }
        }

        echo json_encode($api->updateApplicationStatus($application_id, $status, $notes));
        break;
        
    case 'delete_application':
        $application_id = $_POST['application_id'] ?? null;
        
        if (!$application_id) {
            echo json_encode(['success' => false, 'message' => 'Missing application ID']);
            exit;
        }
        
        echo json_encode($api->deleteApplication($application_id));
        break;
        
    case 'get_application':
        $application_id = $_GET['application_id'] ?? null;
        
        if (!$application_id) {
            echo json_encode(['success' => false, 'message' => 'Missing required parameter']);
        } else {
            echo json_encode($api->getApplicationById($application_id));
        }
        break;
        
    case 'update_application':
        echo json_encode($api->updateApplication());
        break;
        
    case 'stats':
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        exit;
        
    case 'list_tbluser_drivers':
        try {
            $db = (new Database())->getConnection();
            $stmt = $db->prepare("SELECT id, name FROM tbluser WHERE (account_type = 'driver' OR user_type = 'driver') AND status = 'active' ORDER BY name");
            $stmt->execute();
            $drivers = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'drivers' => $drivers]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
?> 