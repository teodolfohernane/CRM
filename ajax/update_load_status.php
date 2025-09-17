<?php
require_once '../config/db_connect.php';

header('Content-Type: application/json');

$response = [
    'status' => 'error',
    'message' => 'Invalid request.'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Support both form-data and JSON
    $input = null;
    if (isset($_POST['load_id']) && isset($_POST['status'])) {
        $input = [
            'load_id' => $_POST['load_id'],
            'status' => $_POST['status']
        ];
    } else {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (stripos($contentType, 'application/json') !== false) {
            $raw = file_get_contents('php://input');
            $json = json_decode($raw, true);
            if (isset($json['load_id']) && isset($json['status'])) {
                $input = [
                    'load_id' => $json['load_id'],
                    'status' => $json['status']
                ];
            }
        }
    }

    if ($input) {
        $loadId = $input['load_id'];
        $newStatus = $input['status'];

        // Validate status to prevent arbitrary updates
        $allowedStatuses = ['delivered', 'completed', 'open', 'covered', 'dispatched', 'loading', 'on route', 'unloading', 'in yard', 'deleted'];
        if (in_array(strtolower($newStatus), $allowedStatuses)) {
            try {
                $stmt = $conn->prepare("SELECT COUNT(*) FROM tbldispatch WHERE id = ?");
                $stmt->execute([$loadId]);
                $exists = $stmt->fetchColumn();
                if ($exists) {
                    $stmt = $conn->prepare("UPDATE tbldispatch SET load_status = ? WHERE id = ?");
                    $stmt->execute([$newStatus, $loadId]);
                    $response = [
                        'status' => 'success',
                        'message' => 'Load status updated successfully.'
                    ];
                } else {
                    $response = [
                        'status' => 'error',
                        'message' => 'Load not found.'
                    ];
                }
            } catch (PDOException $e) {
                $response = [
                    'status' => 'error',
                    'message' => 'Database error: ' . $e->getMessage()
                ];
            }
        } else {
            $response = [
                'status' => 'error',
                'message' => 'Invalid status provided.'
            ];
        }
    }
}

echo json_encode($response);
?> 