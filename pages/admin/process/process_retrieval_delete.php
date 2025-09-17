<?php
session_start();
require_once '../config/db_connect.php';

// Security: Only allow admin access
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: sign-in.php");
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id']) || !isset($_GET['log_id']) || !is_numeric($_GET['log_id'])) {
    header("Location: ../retrieval.view.php");
    exit();
}

$file_id = intval($_GET['id']);
$log_id = intval($_GET['log_id']);

// Permanently delete the file and its log
$stmt = $conn->prepare("DELETE FROM tbl_files WHERE id = ?");
$stmt->execute([$file_id]);
$stmt = $conn->prepare("DELETE FROM tbl_file_deletion_log WHERE id = ?");
$stmt->execute([$log_id]);

header("Location: ../retrieval.view.php");
exit();