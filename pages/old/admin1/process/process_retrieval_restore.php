<?php
session_start();
require_once '../config/db_connect.php';

// Security: Only allow admin access
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: sign-in.php");
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: ../retrieval.view.php");
    exit();
}

$file_id = intval($_GET['id']);

// Restore the file
$stmt = $conn->prepare("UPDATE tbl_files SET is_deleted = 0 WHERE id = ?");
$stmt->execute([$file_id]);
$stmt = $conn->prepare("UPDATE tbl_file_deletion_log SET restored_at = NOW() WHERE file_id = ?");
$stmt->execute([$file_id]);

header("Location: ../retrieval.view.php");
exit();