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

$folder_id = intval($_GET['id']);

// Restore the folder
$stmt = $conn->prepare("UPDATE tbl_folders SET is_deleted = 0 WHERE id = ?");
$stmt->execute([$folder_id]);
// Restore all files in the folder
$stmt = $conn->prepare("UPDATE tbl_files SET is_deleted = 0 WHERE folder_id = ?");
$stmt->execute([$folder_id]);

header("Location: ../retrieval.view.php");
exit();