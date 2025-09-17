<?php

session_start();
header('Content-Type: application/json');

if (
    (isset($_SESSION['admin_id']) || isset($_SESSION['user_id'])) &&
    isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin'
) {
    require_once '../config/db_connect.php';


    if (isset($_SESSION['admin_id'])) {
        $admin_id = $_SESSION['admin_id'];
        $stmt = $conn->prepare("SELECT id, name, email, profile_photo FROM tbladmin WHERE id = ?");
        $stmt->execute([$admin_id]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($admin) {
            echo json_encode([
                'status' => 'success',
                'admin' => $admin,
                'source' => 'tbladmin'
            ]);
            exit;
        }
    }


    if (isset($_SESSION['admin_id']) && isset($_SESSION['admin_id'])) {
        $user_id = $_SESSION['admin_id'];
        $stmt = $conn->prepare("SELECT id, name, email, profile_photo FROM tbluser WHERE id = ? AND user_type = 'admin'");
        $stmt->execute([$user_id]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($admin) {
            echo json_encode([
                'status' => 'success',
                'admin' => $admin,
                'source' => 'tbluser'
            ]);
            exit;
        }
    }
}

// echo json_encode([
//     'status' => 'error',a
//     'message' => 'Not logged in'
// ]);
exit;