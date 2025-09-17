<?php
require_once __DIR__ . '/../config/db_connect.php';
header('Content-Type: application/json');
try {
    if (empty($_POST['id'])) {
        throw new Exception('Missing payroll ID.');
    }
    $id = intval($_POST['id']);
    $stmt = $conn->prepare('UPDATE dept_payroll SET status = ? WHERE id = ?');
    $stmt->execute(['finalized', $id]);
    echo json_encode(['success' => true, 'message' => 'Payroll finalized.']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
