<?php


session_start();
header('Content-Type: application/json');
require_once '../config/db_connect.php';

if (
    (isset($_SESSION['admin_id']) || isset($_SESSION['user_id']))
) {
    if (isset($_SESSION['admin_id'])) {
        $admin_id = $_SESSION['admin_id'];
        $stmt = $conn->prepare("SELECT name, email, profile_photo FROM tbladmin WHERE id = ?");
        $stmt->execute([$admin_id]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($admin) {
            echo json_encode([
                'status' => 'success',
                'admin' => $admin,
            ]);
            exit;
        }
    }


    if (isset($_SESSION['admin_id'])) {
        $user_id = $_SESSION['admin_id'];
        $stmt = $conn->prepare("SELECT name, email, profile_photo FROM tbluser WHERE id = ? AND user_type = 'admin'");
        $stmt->execute([$user_id]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($admin) {
            echo json_encode([
                'status' => 'success',
                'admin' => $admin,

            ]);
            exit;
        }
    }
}

http_response_code(204);
exit;