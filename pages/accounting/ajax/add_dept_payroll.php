<?php
require_once '../../../config/db_connect.php';
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_POST['user_id'];
    $settlement_week = $_POST['settlement_week'];
    $department = $_POST['department'];
    $pay = $_POST['pay'];
    $reimbursement = $_POST['reimbursement'] ?? 0;
    // Handle file upload
    $paystub_path = null;
    if (isset($_FILES['paystub']) && $_FILES['paystub']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['paystub']['name'], PATHINFO_EXTENSION);
        $filename = 'paystub_' . time() . '_' . uniqid() . '.' . $ext;
        $relative_dir = 'uploads/payroll_attachments/';
        $relative_path = $relative_dir . $filename;
        $absolute_dir = realpath(__DIR__ . '/../../../uploads/payroll_attachments');
        if ($absolute_dir === false) {
            // Try to create the directory if it doesn't exist
            $base_uploads = realpath(__DIR__ . '/../../../uploads');
            if ($base_uploads !== false) {
                mkdir($base_uploads . '/payroll_attachments', 0777, true);
                $absolute_dir = realpath(__DIR__ . '/../../../uploads/payroll_attachments');
            }
        }
        if ($absolute_dir !== false) {
            $target = $absolute_dir . DIRECTORY_SEPARATOR . $filename;
            if (move_uploaded_file($_FILES['paystub']['tmp_name'], $target)) {
                $paystub_path = $relative_path;
            }
        }
    }
    // Insert main payroll record
    $stmt = $conn->prepare("INSERT INTO dept_payroll (user_id, settlement_week, department, pay, reimbursement, paystub) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$user_id, $settlement_week, $department, $pay, $reimbursement, $paystub_path]);
    $payroll_id = $conn->lastInsertId();
    // Insert deductions
    if (!empty($_POST['deductions'])) {
        foreach ($_POST['deductions'] as $ded) {
            if (!empty($ded['description']) && is_numeric($ded['amount'])) {
                $stmt = $conn->prepare("INSERT INTO dept_payroll_deductions (payroll_id, description, amount) VALUES (?, ?, ?)");
                $stmt->execute([$payroll_id, $ded['description'], $ded['amount']]);
            }
        }
    }
    echo json_encode(['success' => true]);
    exit;
}
echo json_encode(['success' => false, 'message' => 'Invalid request']);
