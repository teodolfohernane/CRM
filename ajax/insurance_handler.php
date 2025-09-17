<?php
session_start();
require_once '../config/db_connect.php';

// Check if user is logged in and is admin
if(!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized access']);
    exit();
}

$action = $_POST['action'] ?? '';

switch($action) {
    case 'add_policy':
        addPolicy($conn);
        break;
    case 'edit_policy':
        editPolicy($conn);
        break;
    case 'delete_policy':
        deletePolicy($conn);
        break;
    case 'get_policy':
        getPolicy($conn);
        break;
    case 'get_payments':
        getPayments($conn);
        break;
    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action']);
        exit();
}

function addPolicy($conn) {
    try {
        $conn->beginTransaction();

        // Handle file upload if present
        $document_path = null;
        if (isset($_FILES['policy_document']) && $_FILES['policy_document']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/insurance/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $file_extension = strtolower(pathinfo($_FILES['policy_document']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
            
            if (!in_array($file_extension, $allowed_extensions)) {
                throw new Exception('Invalid file type');
            }

            $filename = uniqid() . '.' . $file_extension;
            $document_path = 'uploads/insurance/' . $filename;
            
            if (!move_uploaded_file($_FILES['policy_document']['tmp_name'], $upload_dir . $filename)) {
                throw new Exception('Failed to upload file');
            }
        }

        // Insert policy
        $stmt = $conn->prepare("INSERT INTO tblinsurance (
            driver_id, provider, policy_type, policy_number, start_date, end_date,
            premium_amount, notes, document_path
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

        $stmt->execute([
            $_POST['driver_id'],
            $_POST['provider'] === 'other' ? $_POST['other_provider'] : $_POST['provider'],
            $_POST['policy_type'] === 'other' ? $_POST['other_type'] : $_POST['policy_type'],
            $_POST['policy_number'] ?? null,
            $_POST['start_date'],
            $_POST['end_date'] ?: null,
            $_POST['premium_amount'],
            $_POST['notes'] ?? null,
            $document_path
        ]);

        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Policy added successfully']);
    } catch (Exception $e) {
        $conn->rollBack();
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}

function editPolicy($conn) {
    try {
        $conn->beginTransaction();

        // Get current policy
        $stmt = $conn->prepare("SELECT document_path FROM tblinsurance WHERE id = ?");
        $stmt->execute([$_POST['policy_id']]);
        $current_policy = $stmt->fetch();

        // Handle file upload if present
        $document_path = $current_policy['document_path'];
        if (isset($_FILES['policy_document']) && $_FILES['policy_document']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/insurance/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            // Delete old file if exists
            if ($document_path && file_exists('../' . $document_path)) {
                unlink('../' . $document_path);
            }

            $file_extension = strtolower(pathinfo($_FILES['policy_document']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
            
            if (!in_array($file_extension, $allowed_extensions)) {
                throw new Exception('Invalid file type');
            }

            $filename = uniqid() . '.' . $file_extension;
            $document_path = 'uploads/insurance/' . $filename;
            
            if (!move_uploaded_file($_FILES['policy_document']['tmp_name'], $upload_dir . $filename)) {
                throw new Exception('Failed to upload file');
            }
        }

        // Update policy
        $stmt = $conn->prepare("UPDATE tblinsurance SET 
            driver_id = ?,
            provider = ?,
            policy_type = ?,
            policy_number = ?,
            start_date = ?,
            end_date = ?,
            premium_amount = ?,
            notes = ?,
            document_path = ?
            WHERE id = ?");

        $stmt->execute([
            $_POST['driver_id'],
            $_POST['provider'] === 'other' ? $_POST['other_provider'] : $_POST['provider'],
            $_POST['policy_type'] === 'other' ? $_POST['other_type'] : $_POST['policy_type'],
            $_POST['policy_number'] ?? null,
            $_POST['start_date'],
            $_POST['end_date'] ?: null,
            $_POST['premium_amount'],
            $_POST['notes'] ?? null,
            $document_path,
            $_POST['policy_id']
        ]);

        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Policy updated successfully']);
    } catch (Exception $e) {
        $conn->rollBack();
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}

function deletePolicy($conn) {
    try {
        $conn->beginTransaction();

        // Get policy document path
        $stmt = $conn->prepare("SELECT document_path FROM tblinsurance WHERE id = ?");
        $stmt->execute([$_POST['policy_id']]);
        $policy = $stmt->fetch();

        // Delete policy (cascade will handle related records)
        $stmt = $conn->prepare("DELETE FROM tblinsurance WHERE id = ?");
        $stmt->execute([$_POST['policy_id']]);

        // Delete document file if exists
        if ($policy['document_path'] && file_exists('../' . $policy['document_path'])) {
            unlink('../' . $policy['document_path']);
        }

        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Policy deleted successfully']);
    } catch (Exception $e) {
        $conn->rollBack();
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}

function getPolicy($conn) {
    try {
        $stmt = $conn->prepare("SELECT * FROM tblinsurance WHERE id = ?");
        $stmt->execute([$_POST['policy_id']]);
        $policy = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$policy) {
            throw new Exception('Policy not found');
        }

        echo json_encode(['success' => true, 'policy' => $policy]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}

function getPayments($conn) {
    try {
        $stmt = $conn->prepare("
            SELECT pd.*, p.payroll_period_start, p.payroll_period_end
            FROM tblpayroll_deductions pd
            JOIN tblpayroll p ON pd.payroll_id = p.id
            WHERE pd.driver_id = (
                SELECT driver_id FROM tblinsurance WHERE id = ?
            )
            AND pd.deduction_type = 'insurance'
            AND pd.payroll_period BETWEEN (
                SELECT start_date FROM tblinsurance WHERE id = ?
            ) AND COALESCE(
                (SELECT end_date FROM tblinsurance WHERE id = ?),
                CURDATE()
            )
            ORDER BY pd.payroll_period DESC
        ");
        
        $stmt->execute([
            $_POST['policy_id'],
            $_POST['policy_id'],
            $_POST['policy_id']
        ]);
        
        $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'payments' => $payments]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}
?> 