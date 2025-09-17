<?php
session_start();
require_once '../config/db_connect.php';

if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: sign-in.php");
    exit();
}

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("DELETE FROM quicklinks WHERE id=?");
    $stmt->execute([$id]);
}

header("Location: ../quicklinks.view.php");
exit();
?>