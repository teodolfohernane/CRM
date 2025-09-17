<?php
session_start();
require_once '../config/db_connect.php';

// Security: Only allow admin access
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    http_response_code(403);
    exit('Unauthorized');
}

$user_id = $_SESSION['admin_id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    $file_id = intval($_GET['id']);

    // Get folder_id for log
    $stmt = $conn->prepare("SELECT folder_id FROM tbl_files WHERE id = ? AND user_id = ?");
    $stmt->execute([$file_id, $user_id]);
    $folder_id = $stmt->fetchColumn();

    // Soft delete the file
    $stmt = $conn->prepare("UPDATE tbl_files SET is_deleted = 1, deleted_at = NOW() WHERE id = ? AND user_id = ?");
    $stmt->execute([$file_id, $user_id]);

    // Log the deletion
    $stmt = $conn->prepare("INSERT INTO tbl_file_deletion_log (file_id, folder_id, deleted_by) VALUES (?, ?, ?)");
    $stmt->execute([$file_id, $folder_id, $user_id]);

    // Redirect back to folder view
    header("Location: ../folder.view.php?folder_id=" . ($folder_id ?: ''));
    exit();
} else {
    http_response_code(400);
    exit('Invalid request');
}