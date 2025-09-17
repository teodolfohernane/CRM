<?php
session_start();
require_once '../config/db_connect.php';

function respond($success, $message)
{
    if (
        isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
    ) {
        header('Content-Type: application/json');
        echo json_encode(['success' => $success, 'message' => $message]);
        exit;
    }
}

if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    respond(false, "Unauthorized access.");
    header("Location: sign-in.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $id = intval($_POST['id']);
    $stmt = $conn->prepare("DELETE FROM quicklinks WHERE id=?");
    if ($stmt->execute([$id])) {
        if ($stmt->rowCount() > 0) {
            respond(true, "Quicklink deleted!");
        } else {
            respond(false, "No quicklink found with that ID.");
        }
    } else {
        respond(false, "Failed to delete quicklink.");
    }
    header("Location: ../quicklinks.view.php");
    exit();
}
// fallback for non-AJAX or GET
header("Location: ../quicklinks.view.php");
exit();