<?php
require_once '../../config/db_connect.php';

header('Content-Type: application/json');
$response = ['success' => false, 'error' => 'An unknown error occurred.'];

if (isset($_POST['id'])) {
    $policy_id = $_POST['id'];

    if (empty($policy_id)) {
        $response['error'] = 'Policy ID is required.';
    } else {
        try {
            $stmt = $conn->prepare("DELETE FROM insurance_policies WHERE id = ?");
            if ($stmt->execute([$policy_id])) {
                if ($stmt->rowCount() > 0) {
                    $response['success'] = true;
                    unset($response['error']);
                } else {
                    $response['error'] = 'Policy not found or already deleted.';
                }
            } else {
                $response['error'] = 'Failed to execute deletion.';
            }
        } catch (PDOException $e) {
            $response['error'] = 'Database error: ' . $e->getMessage();
        }
    }
} else {
    $response['error'] = 'No policy ID provided.';
}

echo json_encode($response);
