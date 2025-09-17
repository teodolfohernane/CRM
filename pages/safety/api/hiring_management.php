<?php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS, PUT');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once '../config/database.php';

class HiringManagementAPI
{
    private $conn;

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // Screening Management
    public function getScreeningData()
    {
        try {
            error_log("getScreeningData called");

            $query = "SELECT 
                        da.id as application_id,
                        da.application_number,
                        da.first_name,
                        da.last_name,
                        da.email,
                        da.phone,
                        da.date_of_birth,
                        da.cdl_number,
                        da.cdl_state,
                        da.cdl_class,
                        da.medical_expiry,
                        da.cdl_copy_file,
                        da.medical_cert_file,
                        da.resume_file,
                        da.consent_background,
                        da.consent_drug_test,
                        da.consent_terms,
                        da.consent_accurate,
                        da.status,
                        da.notes,
                        da.created_at as application_date,
                        da.updated_at,
                        sr.id as screening_id,
                        sr.mvr_status,
                        sr.psp_status,
                        sr.drug_test_status,
                        sr.background_check_status,
                        sr.interview_scheduled,
                        sr.interview_completed,
                        sr.internal_admin_notes,
                        sr.created_at as screening_created_at,
                        sr.updated_at as screening_updated_at
                      FROM driver_applications da 
                      LEFT JOIN screening_records sr ON da.id = sr.application_id 
                      WHERE da.status IN ('Pending', 'Under Review', 'Interviewed', 'Road Test Scheduled', 'Road Test Completed')
                      ORDER BY da.created_at DESC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();

            $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

            error_log("getScreeningData found " . count($applications) . " applications");

            return [
                'success' => true,
                'applications' => $applications
            ];
        } catch (Exception $e) {
            error_log("getScreeningData error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    public function updateScreeningStatus($application_id, $data)
    {
        try {
            $checkQuery = "SELECT id FROM screening_records WHERE application_id = :application_id";
            $checkStmt = $this->conn->prepare($checkQuery);
            $checkStmt->bindParam(':application_id', $application_id);
            $checkStmt->execute();

            if ($checkStmt->fetch()) {
                $query = "UPDATE screening_records SET 
                         mvr_status = :mvr_status, psp_status = :psp_status, 
                         drug_test_status = :drug_test_status, background_check_status = :background_check_status,
                         interview_scheduled = :interview_scheduled, interview_completed = :interview_completed,
                         internal_admin_notes = :internal_admin_notes
                         WHERE application_id = :application_id";
            } else {
                $query = "INSERT INTO screening_records 
                         (application_id, mvr_status, psp_status, drug_test_status, background_check_status,
                          interview_scheduled, interview_completed, internal_admin_notes)
                         VALUES 
                         (:application_id, :mvr_status, :psp_status, :drug_test_status, :background_check_status,
                          :interview_scheduled, :interview_completed, :internal_admin_notes)";
            }

            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':application_id', $application_id);
            $stmt->bindParam(':mvr_status', $data['mvr_status']);
            $stmt->bindParam(':psp_status', $data['psp_status']);
            $stmt->bindParam(':drug_test_status', $data['drug_test_status']);
            $stmt->bindParam(':background_check_status', $data['background_check_status']);
            $stmt->bindParam(':interview_scheduled', $data['interview_scheduled']);
            $stmt->bindParam(':interview_completed', $data['interview_completed']);
            $stmt->bindParam(':internal_admin_notes', $data['internal_admin_notes']);

            if ($stmt->execute()) {
                return [
                    'success' => true,
                    'message' => 'Screening status updated successfully'
                ];
            } else {
                throw new Exception('Failed to update screening status');
            }
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    public function getRoadTestData()
    {
        try {
            $scheduledQuery = "SELECT rts.*, da.first_name, da.last_name, da.cdl_number FROM road_test_scheduling rts LEFT JOIN driver_applications da ON rts.application_id = da.id WHERE rts.status = 'Scheduled' ORDER BY rts.test_date ASC, rts.test_time ASC";
            $scheduledStmt = $this->conn->prepare($scheduledQuery);
            $scheduledStmt->execute();
            $scheduled = $scheduledStmt->fetchAll(PDO::FETCH_ASSOC);

            $query = "SELECT da.*, rte.* FROM driver_applications da 
                      LEFT JOIN road_test_evaluations rte ON da.id = rte.application_id 
                      WHERE da.status IN ('Road Test Scheduled', 'Road Test Completed')
                      ORDER BY rte.test_date DESC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $roadTests = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return [
                'success' => true,
                'scheduled' => $scheduled,
                'roadTests' => $roadTests
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    public function submitRoadTestEvaluation($data)
    {
        try {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $created_by = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? null;
            
            // For safety users, try multiple session variables for the name
            if (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'safety') {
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
            
            $created_by_type = $_SESSION['user_type'] ?? null;

            $total_score = ($data['braking_score'] + $data['maneuvering_score'] +
                $data['backing_score'] + $data['traffic_score'] + $data['safety_score']) / 5;
            $query = "INSERT INTO road_test_evaluations 
                     (application_id, evaluator_name, test_date, test_time, braking_score, 
                      maneuvering_score, backing_score, traffic_score, safety_score, 
                      total_score, result, evaluation_notes, created_by, created_by_name, created_by_type)
                     VALUES 
                     (:application_id, :evaluator_name, :test_date, :test_time, :braking_score,
                      :maneuvering_score, :backing_score, :traffic_score, :safety_score,
                      :total_score, :result, :evaluation_notes, :created_by, :created_by_name, :created_by_type)";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':application_id', $data['application_id']);
            $stmt->bindParam(':evaluator_name', $data['evaluator_name']);
            $stmt->bindParam(':test_date', $data['test_date']);
            $stmt->bindParam(':test_time', $data['test_time']);
            $stmt->bindParam(':braking_score', $data['braking_score']);
            $stmt->bindParam(':maneuvering_score', $data['maneuvering_score']);
            $stmt->bindParam(':backing_score', $data['backing_score']);
            $stmt->bindParam(':traffic_score', $data['traffic_score']);
            $stmt->bindParam(':safety_score', $data['safety_score']);
            $stmt->bindParam(':total_score', $total_score);
            $stmt->bindParam(':result', $data['result']);
            $stmt->bindParam(':evaluation_notes', $data['evaluation_notes']);
            $stmt->bindParam(':created_by', $created_by);
            $stmt->bindParam(':created_by_name', $created_by_name);
            $stmt->bindParam(':created_by_type', $created_by_type);
            if ($stmt->execute()) {
                $status = $data['result'] === 'Pass' ? 'Road Test Completed' : 'Road Test Completed';
                $this->updateApplicationStatus($data['application_id'], $status);
                $updateSched = $this->conn->prepare("UPDATE road_test_scheduling SET status = 'Completed', updated_at = NOW() WHERE application_id = :application_id AND test_date = :test_date");
                $updateSched->bindParam(':application_id', $data['application_id']);
                $updateSched->bindParam(':test_date', $data['test_date']);
                $updateSched->execute();
                return [
                    'success' => true,
                    'message' => 'Road test evaluation submitted successfully'
                ];
            } else {
                throw new Exception('Failed to submit road test evaluation');
            }
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    public function getOrientationData()
    {
        try {
            $query = "SELECT da.*, ot.* FROM driver_applications da
                      INNER JOIN orientation_tracking ot ON da.id = ot.application_id
                      ORDER BY ot.orientation_date DESC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();

            $orientations = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return [
                'success' => true,
                'orientations' => $orientations
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    public function createOrientation($data)
    {
        try {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $created_by = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? null;
            
            // For safety users, try multiple session variables for the name
            if (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'safety') {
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
            
            $created_by_type = $_SESSION['user_type'] ?? null;

            // Check if orientation already exists for this application
            $checkQuery = "SELECT id FROM orientation_tracking WHERE application_id = :application_id";
            $checkStmt = $this->conn->prepare($checkQuery);
            $checkStmt->bindParam(':application_id', $data['application_id']);
            $checkStmt->execute();
            
            if ($checkStmt->fetch()) {
                return [
                    'success' => false,
                    'message' => 'An orientation record already exists for this driver. Please update the existing record instead.'
                ];
            }

            $query = "INSERT INTO orientation_tracking 
                     (application_id, orientation_date, orientation_leader, logbook_training,
                      cargo_securement, hours_of_service, safety_procedures, company_policies,
                      equipment_training, orientation_notes, created_by, created_by_name, created_by_type)
                     VALUES 
                     (:application_id, :orientation_date, :orientation_leader, :logbook_training,
                      :cargo_securement, :hours_of_service, :safety_procedures, :company_policies,
                      :equipment_training, :orientation_notes, :created_by, :created_by_name, :created_by_type)";

            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':application_id', $data['application_id']);
            $stmt->bindParam(':orientation_date', $data['orientation_date']);
            $stmt->bindParam(':orientation_leader', $data['orientation_leader']);
            $stmt->bindParam(':logbook_training', $data['logbook_training']);
            $stmt->bindParam(':cargo_securement', $data['cargo_securement']);
            $stmt->bindParam(':hours_of_service', $data['hours_of_service']);
            $stmt->bindParam(':safety_procedures', $data['safety_procedures']);
            $stmt->bindParam(':company_policies', $data['company_policies']);
            $stmt->bindParam(':equipment_training', $data['equipment_training']);
            $stmt->bindParam(':orientation_notes', $data['orientation_notes']);
            $stmt->bindParam(':created_by', $created_by);
            $stmt->bindParam(':created_by_name', $created_by_name);
            $stmt->bindParam(':created_by_type', $created_by_type);

            if ($stmt->execute()) {
                return [
                    'success' => true,
                    'message' => 'Orientation created successfully'
                ];
            } else {
                throw new Exception('Failed to create orientation');
            }
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    public function updateOrientation($data)
    {
        try {
            if (!isset($data['id'])) {
                throw new Exception('Missing orientation record ID');
            }
            $fields = [
                'logbook_training',
                'cargo_securement',
                'hours_of_service',
                'safety_procedures',
                'company_policies',
                'equipment_training',
                'orientation_notes'
            ];
            $setParts = [];
            $params = [];
            foreach ($fields as $field) {
                if (isset($data[$field])) {
                    $setParts[] = "$field = :$field";
                    $params[":$field"] = $field === 'orientation_notes' ? $data[$field] : ($data[$field] ? 1 : 0);
                }
            }
            if (empty($setParts)) {
                throw new Exception('No fields to update');
            }
            $params[':id'] = $data['id'];
            $setClause = implode(', ', $setParts);
            $query = "UPDATE orientation_tracking SET $setClause, updated_at = CURRENT_TIMESTAMP WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            if ($stmt->execute($params)) {
                return [
                    'success' => true,
                    'message' => 'Orientation updated successfully'
                ];
            } else {
                throw new Exception('Failed to update orientation');
            }
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    public function getDQFData()
    {
        try {
            $query = "SELECT da.*, dqf.* FROM driver_applications da
                      LEFT JOIN dqf_management dqf ON da.id = dqf.application_id
                      WHERE da.status IN ('Approved', 'Hired')
                      ORDER BY da.created_at DESC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $dqfRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);
            return [
                'success' => true,
                'dqfRecords' => $dqfRecords
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    public function updateDQF($data)
    {
        try {
            $checkQuery = "SELECT id FROM dqf_management WHERE application_id = :application_id";
            $checkStmt = $this->conn->prepare($checkQuery);
            $checkStmt->bindParam(':application_id', $data['application_id']);
            $checkStmt->execute();

            if ($checkStmt->fetch()) {
                $query = "UPDATE dqf_management SET 
                         cdl_status = :cdl_status, cdl_expiry_date = :cdl_expiry_date,
                         medical_cert_status = :medical_cert_status, medical_cert_expiry = :medical_cert_expiry,
                         drug_test_status = :drug_test_status, drug_test_date = :drug_test_date,
                         background_check_status = :background_check_status, background_check_date = :background_check_date,
                         annual_review_status = :annual_review_status, annual_review_date = :annual_review_date,
                         notes = :notes
                         WHERE application_id = :application_id";
            } else {
                $query = "INSERT INTO dqf_management 
                         (application_id, cdl_status, cdl_expiry_date, medical_cert_status, medical_cert_expiry,
                          drug_test_status, drug_test_date, background_check_status, background_check_date,
                          annual_review_status, annual_review_date, notes)
                         VALUES 
                         (:application_id, :cdl_status, :cdl_expiry_date, :medical_cert_status, :medical_cert_expiry,
                          :drug_test_status, :drug_test_date, :background_check_status, :background_check_date,
                          :annual_review_status, :annual_review_date, :notes)";
            }

            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':application_id', $data['application_id']);
            $stmt->bindParam(':cdl_status', $data['cdl_status']);
            $stmt->bindParam(':cdl_expiry_date', $data['cdl_expiry']);
            $stmt->bindParam(':medical_cert_status', $data['medical_cert_status']);
            $stmt->bindParam(':medical_cert_expiry', $data['medical_expiry']);
            $stmt->bindParam(':drug_test_status', $data['drug_test_status']);
            $stmt->bindParam(':drug_test_date', $data['drug_test_date']);
            $stmt->bindParam(':background_check_status', $data['background_check_status']);
            $stmt->bindParam(':background_check_date', $data['background_check_date']);
            $stmt->bindParam(':annual_review_status', $data['annual_review_status']);
            $stmt->bindParam(':annual_review_date', $data['annual_review_date']);
            $stmt->bindParam(':notes', $data['notes']);

            if ($stmt->execute()) {
                return [
                    'success' => true,
                    'message' => 'DQF updated successfully'
                ];
            } else {
                throw new Exception('Failed to update DQF');
            }
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    public function getProbationData()
    {
        try {
            $query = "SELECT 
                        da.id as driver_id,
                        da.first_name,
                        da.last_name,
                        da.status,
                        da.hired_at,
                        da.application_date,
                        pe.id as evaluation_id,
                        pe.evaluation_type,
                        pe.evaluation_date,
                        pe.evaluator,
                        pe.safety_performance_score,
                        pe.job_knowledge_score,
                        pe.attendance_score,
                        pe.teamwork_score,
                        pe.overall_rating,
                        pe.evaluation_comments,
                        pe.recommendation,
                        pe.created_by_name,
                        pe.created_by_type
                      FROM driver_applications da 
                      LEFT JOIN probation_evaluations pe ON da.id = pe.driver_id 
                      WHERE da.status = 'Hired'
                      ORDER BY pe.evaluation_date DESC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();

            $probationRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return [
                'success' => true,
                'probationRecords' => $probationRecords
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    public function submitProbationEvaluation($data)
    {
        try {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            
            // For safety users, try multiple session variables for the name
            if (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'safety') {
                $evaluator = $_SESSION['user_name'] ?? $_SESSION['admin_name'] ?? 'Unknown';
                $created_by_name = $_SESSION['user_name'] ?? $_SESSION['admin_name'] ?? 'Unknown';
            } else {
                $evaluator = $_SESSION['user_name'] ?? $_SESSION['admin_name'] ?? 'Unknown';
                $created_by_name = $_SESSION['user_name'] ?? $_SESSION['admin_name'] ?? 'Unknown';
            }
            
            $created_by = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? null;
            
            // If still unknown, try to fetch from database
            if ($created_by_name === 'Unknown' && $created_by) {
                try {
                    $stmt = $this->conn->prepare("SELECT name FROM tbluser WHERE id = ?");
                    $stmt->execute([$created_by]);
                    $user = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($user && $user['name']) {
                        $created_by_name = $user['name'];
                        $evaluator = $user['name'];
                    }
                } catch (Exception $e) {
                    // Log error but continue with 'Unknown'
                    error_log("Failed to fetch user name from database: " . $e->getMessage());
                }
            }
            
            $created_by_type = $_SESSION['user_type'] ?? null;

            // Check for duplicate evaluation
            $checkQuery = "SELECT id FROM probation_evaluations WHERE driver_id = :driver_id AND evaluation_type = :evaluation_type";
            $checkStmt = $this->conn->prepare($checkQuery);
            $checkStmt->bindParam(':driver_id', $data['driver_id']);
            $checkStmt->bindParam(':evaluation_type', $data['evaluation_type']);
            $checkStmt->execute();
            
            if ($checkStmt->fetch()) {
                return [
                    'success' => false,
                    'message' => 'A ' . $data['evaluation_type'] . '-day evaluation already exists for this driver.'
                ];
            }

            $overall_rating = ($data['safety_performance_score'] + $data['job_knowledge_score'] +
                $data['attendance_score'] + $data['teamwork_score']) / 4;

            $query = "INSERT INTO probation_evaluations 
                     (driver_id, evaluation_type, evaluation_date, evaluator,
                      safety_performance_score, job_knowledge_score, attendance_score, teamwork_score,
                      overall_rating, evaluation_comments, recommendation, created_by, created_by_name, created_by_type)
                     VALUES 
                     (:driver_id, :evaluation_type, :evaluation_date, :evaluator,
                      :safety_performance_score, :job_knowledge_score, :attendance_score, :teamwork_score,
                      :overall_rating, :evaluation_comments, :recommendation, :created_by, :created_by_name, :created_by_type)";

            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':driver_id', $data['driver_id']);
            $stmt->bindParam(':evaluation_type', $data['evaluation_type']);
            $stmt->bindParam(':evaluation_date', $data['evaluation_date']);
            $stmt->bindParam(':evaluator', $evaluator);
            $stmt->bindParam(':safety_performance_score', $data['safety_performance_score']);
            $stmt->bindParam(':job_knowledge_score', $data['job_knowledge_score']);
            $stmt->bindParam(':attendance_score', $data['attendance_score']);
            $stmt->bindParam(':teamwork_score', $data['teamwork_score']);
            $stmt->bindParam(':overall_rating', $overall_rating);
            $stmt->bindParam(':evaluation_comments', $data['evaluation_comments']);
            $stmt->bindParam(':recommendation', $data['recommendation']);
            $stmt->bindParam(':created_by', $created_by);
            $stmt->bindParam(':created_by_name', $created_by_name);
            $stmt->bindParam(':created_by_type', $created_by_type);

            if ($stmt->execute()) {
                return [
                    'success' => true,
                    'message' => 'Probation evaluation submitted successfully'
                ];
            } else {
                throw new Exception('Failed to submit probation evaluation');
            }
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    public function getEvaluationHistory($driver_id)
    {
        try {
            $query = "SELECT * FROM probation_evaluations WHERE driver_id = :driver_id ORDER BY evaluation_date DESC";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':driver_id', $driver_id);
            $stmt->execute();

            $evaluations = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return [
                'success' => true,
                'evaluations' => $evaluations
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    public function scheduleInterview()
    {
        try {
            error_log("scheduleInterview called with POST data: " . print_r($_POST, true));

            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Only POST method is allowed');
            }

            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $created_by = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? null;
            
            // For safety users, try multiple session variables for the name
            if (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'safety') {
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
            
            $created_by_type = $_SESSION['user_type'] ?? null;

            $required_fields = [
                'application_id',
                'interview_date',
                'interview_time',
                'interview_type',
                'interviewer'
            ];

            foreach ($required_fields as $field) {
                if (!isset($_POST[$field]) || empty($_POST[$field])) {
                    throw new Exception("Missing required field: $field");
                }
            }

            error_log("Application ID received: " . $_POST['application_id']);

            $interview_date = $_POST['interview_date'];
            $interview_time = $_POST['interview_time'];
            $interview_datetime = $interview_date . ' ' . $interview_time . ':00';

            if (!strtotime($interview_datetime)) {
                throw new Exception('Invalid interview date/time format');
            }

            if (strtotime($interview_datetime) <= time()) {
                throw new Exception('Interview must be scheduled for a future date/time');
            }

            $appCheckQuery = "SELECT id FROM driver_applications WHERE id = :application_id";
            $appCheckStmt = $this->conn->prepare($appCheckQuery);
            $appCheckStmt->bindParam(':application_id', $_POST['application_id']);
            $appCheckStmt->execute();

            if (!$appCheckStmt->fetch()) {
                throw new Exception('Application not found with ID: ' . $_POST['application_id']);
            }

            // Check if interview is already scheduled for this application
            $checkQuery = "SELECT id FROM screening_records WHERE application_id = :application_id AND interview_scheduled IS NOT NULL";
            $checkStmt = $this->conn->prepare($checkQuery);
            $checkStmt->bindParam(':application_id', $_POST['application_id']);
            $checkStmt->execute();

            if ($checkStmt->fetch()) {
                return [
                    'success' => false,
                    'message' => 'An interview is already scheduled for this application.'
                ];
            }

            // Check if screening record exists (for UPDATE vs INSERT)
            $checkQuery = "SELECT id FROM screening_records WHERE application_id = :application_id";
            $checkStmt = $this->conn->prepare($checkQuery);
            $checkStmt->bindParam(':application_id', $_POST['application_id']);
            $checkStmt->execute();

            if ($checkStmt->fetch()) {
                $query = "UPDATE screening_records SET 
                         interview_scheduled = :interview_scheduled,
                         internal_admin_notes = :internal_admin_notes,
                         interviewer = :interviewer,
                         interview_type = :interview_type,
                         created_by = :created_by,
                         created_by_name = :created_by_name,
                         created_by_type = :created_by_type,
                         updated_at = CURRENT_TIMESTAMP
                         WHERE application_id = :application_id";
            } else {
                $query = "INSERT INTO screening_records (application_id, interview_scheduled, internal_admin_notes, interviewer, interview_type, created_by, created_by_name, created_by_type) 
                          VALUES (:application_id, :interview_scheduled, :internal_admin_notes, :interviewer, :interview_type, :created_by, :created_by_name, :created_by_type)";
            }

            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':application_id', $_POST['application_id']);
            $stmt->bindParam(':interview_scheduled', $interview_datetime);
            $stmt->bindParam(':internal_admin_notes', $_POST['internal_admin_notes']);
            $stmt->bindParam(':interviewer', $_POST['interviewer']);
            $stmt->bindParam(':interview_type', $_POST['interview_type']);
            $stmt->bindParam(':created_by', $created_by);
            $stmt->bindParam(':created_by_name', $created_by_name);
            $stmt->bindParam(':created_by_type', $created_by_type);

            $executeResult = $stmt->execute();
            error_log("Interview scheduling execute result: " . ($executeResult ? 'true' : 'false'));
            
            if ($executeResult) {
                $this->updateApplicationStatus($_POST['application_id'], 'Under Review');

                $this->logActivity("Interview scheduled for application ID {$_POST['application_id']} on $interview_datetime");

                // TODO: Send notifications if enabled
                if (isset($_POST['send_email_notification']) && $_POST['send_email_notification'] == '1') {
                    $this->sendInterviewEmailNotification($_POST['application_id'], $interview_datetime);
                }

                if (isset($_POST['send_sms_notification']) && $_POST['send_sms_notification'] == '1') {
                    $this->sendInterviewSMSNotification($_POST['application_id'], $interview_datetime);
                }

                return [
                    'success' => true,
                    'message' => 'Interview scheduled successfully',
                    'interview_datetime' => $interview_datetime
                ];
            } else {
                $errorInfo = $stmt->errorInfo();
                error_log("Interview scheduling failed: " . print_r($errorInfo, true));
                throw new Exception('Failed to schedule interview: ' . $errorInfo[2]);
            }

        } catch (Exception $e) {
            error_log("scheduleInterview error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    public function completeInterview()
    {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Only POST method is allowed');
            }

            if (!isset($_POST['application_id']) || empty($_POST['application_id'])) {
                throw new Exception('Missing required field: application_id');
            }

            $application_id = $_POST['application_id'];
            $interview_result = $_POST['interview_result'] ?? 'Completed';
            $interview_notes = $_POST['interview_notes'] ?? '';

            $query = "UPDATE screening_records SET 
                     interview_completed = CURRENT_TIMESTAMP,
                     internal_admin_notes = CONCAT(COALESCE(internal_admin_notes, ''), '\n\nInterview Completed: ', :interview_result, '\n', :interview_notes),
                     updated_at = CURRENT_TIMESTAMP
                     WHERE application_id = :application_id";

            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':application_id', $application_id);
            $stmt->bindParam(':interview_result', $interview_result);
            $stmt->bindParam(':interview_notes', $interview_notes);

            if ($stmt->execute()) {
                $new_status = 'Interviewed';
                if ($interview_result === 'Fail') {
                    $new_status = 'Rejected';
                }
                $this->updateApplicationStatus($application_id, $new_status);

                $this->logActivity("Interview completed for application ID $application_id with result: $interview_result");

                return [
                    'success' => true,
                    'message' => 'Interview marked as completed successfully',
                    'new_status' => $new_status
                ];
            } else {
                throw new Exception('Failed to complete interview');
            }

        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    private function sendInterviewEmailNotification($application_id, $interview_datetime)
    {
        try {
            $query = "SELECT first_name, last_name, email FROM driver_applications WHERE id = :application_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':application_id', $application_id);
            $stmt->execute();

            $applicant = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($applicant) {
                $this->logActivity("Email notification sent to {$applicant['email']} for interview on $interview_datetime");
            }
        } catch (Exception $e) {
            $this->logActivity("Failed to send email notification: " . $e->getMessage());
        }
    }

    private function sendInterviewSMSNotification($application_id, $interview_datetime)
    {
        try {
            $query = "SELECT first_name, last_name, phone FROM driver_applications WHERE id = :application_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':application_id', $application_id);
            $stmt->execute();

            $applicant = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($applicant) {
                $this->logActivity("SMS notification sent to {$applicant['phone']} for interview on $interview_datetime");
            }
        } catch (Exception $e) {
            $this->logActivity("Failed to send SMS notification: " . $e->getMessage());
        }
    }

    private function updateApplicationStatus($application_id, $status)
    {
        $query = "UPDATE driver_applications SET status = :status WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':id', $application_id);
        $result = $stmt->execute();
        if ($result && in_array($status, ['Approved', 'Hired'])) {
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
        return $result;
    }

    private function logActivity($message)
    {
        try {
            $log_file = '../logs/user_activity.log';
            $timestamp = date('Y-m-d H:i:s');
            $log_entry = "[$timestamp] Hiring Management: $message" . PHP_EOL;

            if (!is_dir('../logs')) {
                mkdir('../logs', 0755, true);
            }

            file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
        } catch (Exception $e) {
            error_log("Failed to log activity: " . $e->getMessage());
        }
    }

    public function scheduleRoadTest($data)
    {
        try {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $created_by = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? null;
            
            // For safety users, try multiple session variables for the name
            if (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'safety') {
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
            
            $created_by_type = $_SESSION['user_type'] ?? null;

            $required = ['application_id', 'test_date', 'test_time', 'evaluator', 'test_location', 'vehicle_type'];
            foreach ($required as $field) {
                if (!isset($data[$field]) || empty($data[$field])) {
                    throw new Exception("Missing required field: $field");
                }
            }
            // Before inserting, check for existing scheduled road test for this application
            $checkQuery = "SELECT COUNT(*) FROM road_test_scheduling WHERE application_id = :application_id AND status = 'Scheduled'";
            $checkStmt = $this->conn->prepare($checkQuery);
            $checkStmt->bindParam(':application_id', $data['application_id']);
            $checkStmt->execute();
            if ($checkStmt->fetchColumn() > 0) {
                return [
                    'success' => false,
                    'message' => 'A road test is already scheduled.'
                ];
            }
            $query = "INSERT INTO road_test_scheduling (application_id, test_date, test_time, evaluator, test_location, vehicle_type, notes, status, created_by, created_by_name, created_by_type, created_at, updated_at) VALUES (:application_id, :test_date, :test_time, :evaluator, :test_location, :vehicle_type, :notes, 'Scheduled', :created_by, :created_by_name, :created_by_type, NOW(), NOW())";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':application_id', $data['application_id']);
            $stmt->bindParam(':test_date', $data['test_date']);
            $stmt->bindParam(':test_time', $data['test_time']);
            $stmt->bindParam(':evaluator', $data['evaluator']);
            $stmt->bindParam(':test_location', $data['test_location']);
            $stmt->bindParam(':vehicle_type', $data['vehicle_type']);
            $stmt->bindParam(':notes', $data['notes']);
            $stmt->bindParam(':created_by', $created_by);
            $stmt->bindParam(':created_by_name', $created_by_name);
            $stmt->bindParam(':created_by_type', $created_by_type);
            if ($stmt->execute()) {
                $this->logActivity("Road test scheduled for application ID {$data['application_id']} on {$data['test_date']} {$data['test_time']}");
                return [
                    'success' => true,
                    'message' => 'Road test scheduled successfully'
                ];
            } else {
                throw new Exception('Failed to schedule road test');
            }
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    public function rescheduleRoadTest($data)
    {
        try {
            $required = ['id', 'test_date', 'test_time', 'evaluator', 'test_location', 'vehicle_type'];
            foreach ($required as $field) {
                if (!isset($data[$field]) || empty($data[$field])) {
                    throw new Exception("Missing required field: $field");
                }
            }
            $query = "UPDATE road_test_scheduling SET test_date = :test_date, test_time = :test_time, evaluator = :evaluator, test_location = :test_location, vehicle_type = :vehicle_type, notes = :notes, updated_at = NOW() WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $data['id']);
            $stmt->bindParam(':test_date', $data['test_date']);
            $stmt->bindParam(':test_time', $data['test_time']);
            $stmt->bindParam(':evaluator', $data['evaluator']);
            $stmt->bindParam(':test_location', $data['test_location']);
            $stmt->bindParam(':vehicle_type', $data['vehicle_type']);
            $stmt->bindParam(':notes', $data['notes']);
            if ($stmt->execute()) {
                $this->logActivity("Road test rescheduled for scheduling ID {$data['id']} to {$data['test_date']} {$data['test_time']}");
                return [
                    'success' => true,
                    'message' => 'Road test rescheduled successfully'
                ];
            } else {
                throw new Exception('Failed to reschedule road test');
            }
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
}

$api = new HiringManagementAPI();

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'get_screening':
        echo json_encode($api->getScreeningData());
        break;

    case 'update_screening':
        $application_id = $_POST['application_id'] ?? null;
        if (!$application_id) {
            echo json_encode(['success' => false, 'message' => 'Missing application_id']);
        } else {
            echo json_encode($api->updateScreeningStatus($application_id, $_POST));
        }
        break;

    case 'get_road_tests':
        echo json_encode($api->getRoadTestData());
        break;

    case 'submit_road_test':
        echo json_encode($api->submitRoadTestEvaluation($_POST));
        break;

    case 'get_orientation':
        echo json_encode($api->getOrientationData());
        break;

    case 'create_orientation':
        echo json_encode($api->createOrientation($_POST));
        break;

    case 'get_dqf':
        echo json_encode($api->getDQFData());
        break;

    case 'update_dqf':
        echo json_encode($api->updateDQF($_POST));
        break;

    case 'get_probation':
        echo json_encode($api->getProbationData());
        break;

    case 'submit_probation':
        echo json_encode($api->submitProbationEvaluation($_POST));
        break;

    case 'get_evaluation_history':
        $driver_id = $_GET['driver_id'] ?? null;
        if ($driver_id) {
            echo json_encode($api->getEvaluationHistory($driver_id));
        } else {
            echo json_encode(['success' => false, 'message' => 'Driver ID is required']);
        }
        break;

    case 'schedule_interview':
        echo json_encode($api->scheduleInterview());
        break;

    case 'complete_interview':
        echo json_encode($api->completeInterview());
        break;

    case 'schedule_road_test':
        echo json_encode($api->scheduleRoadTest($_POST));
        break;

    case 'reschedule_road_test':
        echo json_encode($api->rescheduleRoadTest($_POST));
        break;

    case 'update_orientation':
        echo json_encode($api->updateOrientation($_POST));
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
?>