<?php
require_once '../config/database.php';

// Ensure session is started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$database = new Database();
$conn = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $id = intval($_POST['id'] ?? 0);
    if ($id > 0) {
        // Fetch evidence_files and dashcam_footage before deleting
        $stmt = $conn->prepare('SELECT evidence_files, dashcam_footage FROM claims WHERE id = ?');
        $stmt->execute([$id]);
        $claim = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($claim) {
            $upload_dir = __DIR__ . '/../uploads/claims/';
            // Delete evidence files
            if (!empty($claim['evidence_files'])) {
                $files = json_decode($claim['evidence_files'], true);
                if (is_array($files)) {
                    foreach ($files as $file) {
                        $file_path = $upload_dir . $file;
                        if (is_file($file_path)) {
                            @unlink($file_path);
                        }
                    }
                }
            }
            // Delete dashcam footage
            if (!empty($claim['dashcam_footage'])) {
                $dashcam_path = $upload_dir . $claim['dashcam_footage'];
                if (is_file($dashcam_path)) {
                    @unlink($dashcam_path);
                }
            }
        }
        // --- Delete related records in other tables and their uploaded files ---
        // 1. Delete files from claim_filings (claims_sent)
        $stmt = $conn->prepare('SELECT claims_sent FROM claim_filings WHERE claim_id = ?');
        $stmt->execute([$id]);
        $filings = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $claims_upload_dir = __DIR__ . '/../uploads/claims/';
        foreach ($filings as $filing) {
            if (!empty($filing['claims_sent'])) {
                $file_path = $claims_upload_dir . $filing['claims_sent'];
                if (is_file($file_path)) {
                    @unlink($file_path);
                }
            }
        }
        // 2. Delete files from final_resolutions (settlement_docs)
        $stmt = $conn->prepare('SELECT settlement_docs FROM final_resolutions WHERE claim_id = ?');
        $stmt->execute([$id]);
        $resolutions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $resolutions_upload_dir = __DIR__ . '/../uploads/resolutions/';
        foreach ($resolutions as $resolution) {
            if (!empty($resolution['settlement_docs'])) {
                $file_path = $resolutions_upload_dir . $resolution['settlement_docs'];
                if (is_file($file_path)) {
                    @unlink($file_path);
                }
            }
        }
        // (Add more file cleanup here if you add more file-upload fields in other tables)
        // Now delete related records
        $conn->prepare('DELETE FROM claim_filings WHERE claim_id = ?')->execute([$id]);
        $conn->prepare('DELETE FROM followups WHERE claim_id = ?')->execute([$id]);
        $conn->prepare('DELETE FROM post_incident_checklists WHERE claim_id = ?')->execute([$id]);
        $conn->prepare('DELETE FROM final_resolutions WHERE claim_id = ?')->execute([$id]);
        // Now delete the claim
        $stmt = $conn->prepare('DELETE FROM claims WHERE id = ?');
        echo json_encode(['success' => $stmt->execute([$id])]);
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid claim ID.']);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update') {
    $required = ['driver_id', 'incident_date', 'incident_time', 'location', 'claim_type', 'claim_amount', 'vehicle_id', 'insurance_provider', 'policy_number', 'status', 'claim_number', 'description', 'id'];
    $missing = array_filter($required, fn($f) => !isset($_POST[$f]));
    if ($missing) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Missing: ' . implode(', ', $missing)]);
        exit;
    }

    $stmt = $conn->prepare('UPDATE claims SET driver_id=?, incident_date=?, incident_time=?, location=?, claim_type=?, claim_amount=?, vehicle_id=?, insurance_provider=?, policy_number=?, status=?, claim_number=?, description=?, updated_at=NOW() WHERE id=?');
    $result = $stmt->execute([
        $_POST['driver_id'],
        $_POST['incident_date'],
        $_POST['incident_time'],
        $_POST['location'],
        $_POST['claim_type'],
        $_POST['claim_amount'],
        $_POST['vehicle_id'],
        $_POST['insurance_provider'],
        $_POST['policy_number'],
        $_POST['status'],
        $_POST['claim_number'],
        $_POST['description'],
        intval($_POST['id'])
    ]);

    echo json_encode(['success' => $result]);
    exit;
}

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'file_claim'
) {
    $claim_id = intval($_POST['claim_id'] ?? 0);
    if ($claim_id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid claim ID.']);
        exit;
    }

    $insurance_provider = $_POST['insurance_provider'] ?? '';
    $insurance_claim_number = $_POST['insurance_claim_number'] ?? '';
    $adjuster_messages = $_POST['adjuster_messages'] ?? '';
    $file_name = null;
    if (!empty($_FILES['claims_sent']['tmp_name'])) {
        $upload_dir = '../uploads/claims/';
        if (!is_dir($upload_dir))
            mkdir($upload_dir, 0777, true);
        $ext = pathinfo($_FILES['claims_sent']['name'], PATHINFO_EXTENSION);
        $file_name = uniqid('claimfile_') . '.' . $ext;
        move_uploaded_file($_FILES['claims_sent']['tmp_name'], $upload_dir . $file_name);
    }
    $notes = $adjuster_messages ? "\n[Adjuster] $adjuster_messages" : '';
    // Determine filed_by, filed_by_name, filed_by_type: Prefer session, fallback to POST, error if missing
    $filed_by = null;
    $filed_by_name = null;
    $filed_by_type = null;
    if (isset($_SESSION['user_type'])) {
        $filed_by_type = $_SESSION['user_type'];
        $filed_by = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? $_SESSION['id'] ?? null;
        $filed_by_name = $_SESSION['user_name'] ?? 'Unknown';
    }
    if (!$filed_by && !empty($_POST['filed_by'])) {
        $filed_by = $_POST['filed_by'];
        $filed_by_name = $_POST['filed_by_name'] ?? 'Unknown';
        $filed_by_type = $_POST['filed_by_type'] ?? null;
    }
    if (!$filed_by) {
        throw new Exception("Missing field: filed_by (not found in session or POST)");
    }
    $status = 'Filed';
    try {
        $stmt = $conn->prepare('INSERT INTO claim_filings (claim_id, insurance_provider, insurance_claim_number, adjuster_messages, claims_sent, filed_by, filed_by_name, filed_by_type, status, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $result = $stmt->execute([
            $claim_id,
            $insurance_provider,
            $insurance_claim_number,
            $adjuster_messages,
            $file_name,
            $filed_by,
            $filed_by_name,
            $filed_by_type,
            $status,
            $notes
        ]);
        if ($result) {
            $stmt2 = $conn->prepare('UPDATE claims SET status=?, insurance_provider=?, insurance_claim_number=?, notes=CONCAT(IFNULL(notes, ""), ?), updated_at=NOW() WHERE id=?');
            $result2 = $stmt2->execute(['filed', $insurance_provider, $insurance_claim_number, $notes, $claim_id]);
            echo json_encode(['success' => $result2, 'file' => $file_name]);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to log claim filing.']);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $conn->prepare('SELECT c.*, u.name as driver_name FROM claims c LEFT JOIN tbluser u ON c.driver_id = u.id WHERE c.id=?');
    $stmt->execute([$id]);
    $claim = $stmt->fetch(PDO::FETCH_ASSOC);
    echo json_encode($claim ? ['success' => true, 'claim' => $claim] : ['success' => false, 'error' => 'Not found']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Handle fetching specific claims by IDs
    if (isset($_GET['ids']) && !empty($_GET['ids'])) {
        $ids = array_map('intval', explode(',', $_GET['ids']));
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        $sql = "SELECT 
            c.id,
            u.name AS driver_name,
            c.insurance_provider AS insurance_provider_name,
            c.incident_date,
            c.incident_time,
            c.location,
            c.claim_type,
            c.claim_amount,
            c.vehicle_id,
            c.policy_number,
            c.deductible,
            c.police_report,
            c.parties_involved,
            c.description,
            c.witnesses,
            c.evidence_files,
            c.dashcam_footage,
            c.status,
            c.claim_number,
            c.insurance_claim_number,
            c.notes
        FROM claims c
        LEFT JOIN tbluser u ON c.driver_id = u.id
        WHERE c.id IN ($placeholders)
        ORDER BY c.created_at DESC";
        $stmt = $conn->prepare($sql);
        $stmt->execute($ids);
        echo json_encode(['success' => true, 'claims' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        exit;
    }
    
    // Original filtering logic
    $conditions = [];
    $params = [];
    foreach (['claim_type', 'status', 'from', 'to'] as $f) {
        if (!empty($_GET[$f])) {
            if ($f === 'status' && strpos($_GET[$f], ',') !== false) {
                $statuses = array_map('trim', explode(',', $_GET[$f]));
                $in = implode(',', array_fill(0, count($statuses), '?'));
                $conditions[] = "c.status IN ($in)";
                foreach ($statuses as $s) $params[] = $s;
            } else {
                $field = $f === 'from' ? 'c.incident_date >= ?' : ($f === 'to' ? 'c.incident_date <= ?' : "c.$f = ?");
                $conditions[] = $field;
                $params[] = $_GET[$f];
            }
        }
    }
    $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
    $sql = "SELECT 
    c.id,
    u.name AS driver_name,
    c.insurance_provider AS insurance_provider_name,
    c.incident_date,
    c.incident_time,
    c.location,
    c.claim_type,
    c.claim_amount,
    c.vehicle_id,
    c.policy_number,
    c.deductible,
    c.police_report,
    c.parties_involved,
    c.description,
    c.witnesses,
    c.evidence_files,
    c.dashcam_footage,
    c.status,
    c.claim_number,
    c.insurance_claim_number,
    c.notes
FROM claims c
LEFT JOIN tbluser u ON c.driver_id = u.id
$where ORDER BY c.created_at DESC";
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    echo json_encode(['success' => true, 'claims' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    $id = intval($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';
    if ($id <= 0 || !$status) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Missing id or status']);
        exit;
    }
    $stmt = $conn->prepare('UPDATE claims SET status=?, updated_at=NOW() WHERE id=?');
    $result = $stmt->execute([$status, $id]);
    echo json_encode(['success' => $result]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $fields = ['driver_id', 'incident_date', 'incident_time', 'location', 'claim_type', 'claim_amount', 'vehicle_id', 'insurance_provider', 'policy_number', 'deductible', 'parties_involved', 'description'];
        foreach ($fields as $f) {
            if (empty($_POST[$f]))
                throw new Exception("Missing field: $f");
        }

        $upload_dir = '../uploads/claims/';
        if (!is_dir($upload_dir))
            mkdir($upload_dir, 0777, true);

        $evidence = [];
        if (!empty($_FILES['evidence_files']['tmp_name'])) {
            foreach ($_FILES['evidence_files']['tmp_name'] as $i => $tmp) {
                $ext = pathinfo($_FILES['evidence_files']['name'][$i], PATHINFO_EXTENSION);
                $fn = uniqid('evidence_') . '.' . $ext;
                if (move_uploaded_file($tmp, $upload_dir . $fn))
                    $evidence[] = $fn;
            }
        }

        $dashcam = null;
        if (!empty($_FILES['dashcam_footage']['tmp_name'])) {
            $ext = pathinfo($_FILES['dashcam_footage']['name'], PATHINFO_EXTENSION);
            $fn = uniqid('dashcam_') . '.' . $ext;
            if (move_uploaded_file($_FILES['dashcam_footage']['tmp_name'], $upload_dir . $fn))
                $dashcam = $fn;
        }

        // Generate a unique claim number
        $datePart = date('Ymd');
        $randomPart = strtoupper(substr(uniqid(), -4));
        $claim_number = "CLM-$datePart-$randomPart";

        $notes = $_POST['notes'] ?? ''; // Assuming 'notes' is a new field
        // Determine created_by, created_by_name, created_by_type: Prefer session, fallback to POST, error if missing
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
                    $stmt = $conn->prepare("SELECT name FROM tbluser WHERE id = ?");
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
        if (!$created_by && !empty($_POST['created_by'])) {
            $created_by = $_POST['created_by'];
            $created_by_name = $_POST['created_by_name'] ?? 'Unknown';
            $created_by_type = $_POST['created_by_type'] ?? null;
        }
        if (!$created_by) {
            throw new Exception("Missing field: created_by (not found in session or POST)");
        }
        $stmt = $conn->prepare("INSERT INTO claims (driver_id, incident_date, incident_time, location, claim_type, claim_amount, vehicle_id, insurance_provider, policy_number, deductible, claim_number, police_report, parties_involved, description, witnesses, evidence_files, dashcam_footage, status, notes, created_by, created_by_name, created_by_type, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'submitted', ?, ?, ?, ?, NOW())");
        $stmt->execute([
            $_POST['driver_id'],
            $_POST['incident_date'],
            $_POST['incident_time'],
            $_POST['location'],
            $_POST['claim_type'],
            $_POST['claim_amount'],
            $_POST['vehicle_id'],
            $_POST['insurance_provider'],
            $_POST['policy_number'],
            $_POST['deductible'],
            $claim_number,
            $_POST['police_report'] ?? null,
            $_POST['parties_involved'],
            $_POST['description'],
            $_POST['witnesses'] ?? null,
            json_encode($evidence),
            $dashcam,
            $notes,
            $created_by,
            $created_by_name,
            $created_by_type
        ]);

        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// --- METHOD NOT ALLOWED ---
http_response_code(405);
echo json_encode(['success' => false, 'error' => 'Method not allowed']);
exit;
