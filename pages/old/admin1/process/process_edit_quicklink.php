<?php
session_start();
require_once '../config/db_connect.php';

if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: sign-in.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id']);
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $link = trim($_POST['link']);

    // Handle image upload if a new image is provided
    $image = null;
    if (isset($_FILES['image']) && $_FILES['image']['size'] > 0) {
        $targetDir = "../uploads/quicklinks/";
        $fileName = uniqid() . '_' . basename($_FILES["image"]["name"]);
        $targetFile = $targetDir . $fileName;
        if (move_uploaded_file($_FILES["image"]["tmp_name"], $targetFile)) {
            $image = $fileName;
        }
    }

    // Update query
    if ($image) {
        $stmt = $conn->prepare("UPDATE quicklinks SET name=?, description=?, link=?, image=? WHERE id=?");
        $stmt->execute([$name, $description, $link, $image, $id]);
    } else {
        $stmt = $conn->prepare("UPDATE quicklinks SET name=?, description=?, link=? WHERE id=?");
        $stmt->execute([$name, $description, $link, $id]);
    }

    header("Location: ../quicklinks.view.php");
    exit();
}
?>