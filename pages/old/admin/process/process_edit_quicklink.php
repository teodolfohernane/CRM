<?php
session_start();
require_once '../config/db_connect.php';

function respond($success, $message) {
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id']);
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $link = trim($_POST['link']);

    // Handle image upload if a new image is provided
    $image = null;
    if (isset($_FILES['image']) && $_FILES['image']['size'] > 0) {
        $targetDir = "../../../uploads/quicklinks/";
        $fileName = uniqid() . '_' . basename($_FILES["image"]["name"]);
        $targetFile = $targetDir . $fileName;
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed)) {
            respond(false, "Invalid image format.");
            header("Location: ../quicklinks.view.php");
            exit();
        }
        if (move_uploaded_file($_FILES["image"]["tmp_name"], $targetFile)) {
            $image = $fileName;
        } else {
            respond(false, "Image upload failed.");
            header("Location: ../quicklinks.view.php");
            exit();
        }
    }

    // Update query
    try {
        if ($image) {
            $stmt = $conn->prepare("UPDATE quicklinks SET name=?, description=?, link=?, image=? WHERE id=?");
            $stmt->execute([$name, $description, $link, $image, $id]);
        } else {
            $stmt = $conn->prepare("UPDATE quicklinks SET name=?, description=?, link=? WHERE id=?");
            $stmt->execute([$name, $description, $link, $id]);
        }
        respond(true, "Quicklink updated!");
        header("Location: ../quicklinks.view.php");
        exit();
    } catch (Exception $e) {
        respond(false, "Database error: " . $e->getMessage());
        header("Location: ../quicklinks.view.php");
        exit();
    }
}
respond(false, "Invalid request.");
?>