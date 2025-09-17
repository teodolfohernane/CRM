<?php
require_once __DIR__ . '/../../../config/db_connect.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

$response = ['notes' => []];

if (isset($_SESSION['user_id'])) {
    $current_user_id = $_SESSION['user_id'];

    try {
        // Find all active notes that are due and not dismissed
        $stmt = $conn->prepare(
            "SELECT id, content FROM tblusernotes
             WHERE user_id = :user_id
             AND status = 'active'
             AND notification_status = 'active'
             AND NOW() >= IF(
                 time_unit = 'minutes',
                 DATE_ADD(created_at, INTERVAL reminder_time MINUTE),
                 DATE_ADD(created_at, INTERVAL reminder_time HOUR)
             )
             ORDER BY created_at ASC"
        );

        $stmt->execute([':user_id' => $current_user_id]);
        $notes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($notes) {
            $response['notes'] = $notes;
        }
    } catch (PDOException $e) {
        // Silently log error, don't output to user
        error_log("Error fetching due notes: " . $e->getMessage());
    }
}

echo json_encode($response);
exit();
