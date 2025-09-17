<?php
header('Content-Type: application/json');
require_once '../config/database.php';

$database = new Database();
$conn = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $claim_id = isset($_GET['claim_id']) ? intval($_GET['claim_id']) : null;
    if ($claim_id) {
        $sql = "SELECT cf.*, c.claim_type, c.id as claim_id, da.first_name, da.last_name
                FROM claim_filings cf
                LEFT JOIN claims c ON cf.claim_id = c.id
                LEFT JOIN driver_applications da ON c.driver_id = da.id
                WHERE cf.claim_id = ?
                ORDER BY cf.filed_at DESC, cf.id DESC LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$claim_id]);
        $filings = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'filings' => $filings]);
        exit;
    } else {
        $sql = "SELECT cf.*, c.claim_type, c.id as claim_id, da.first_name, da.last_name
                FROM claim_filings cf
                LEFT JOIN claims c ON cf.claim_id = c.id
                LEFT JOIN driver_applications da ON c.driver_id = da.id
                ORDER BY cf.filed_at DESC";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $filings = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'filings' => $filings]);
        exit;
    }
}

http_response_code(405);
echo json_encode(['success' => false, 'error' => 'Method not allowed']);
exit;