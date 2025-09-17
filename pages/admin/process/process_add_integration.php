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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $link = trim($_POST['link']);

    // Handle image upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $imgTmp = $_FILES['image']['tmp_name'];
        $imgName = basename($_FILES['image']['name']);
        $imgExt = strtolower(pathinfo($imgName, PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (!in_array($imgExt, $allowed)) {
            respond(false, "Invalid image format.");
            $_SESSION['error'] = "Invalid image format.";
            header("Location: ../quicklinks.view.php");
            exit;
        }

        $newImgName = uniqid('integration_', true) . '.' . $imgExt;
        $uploadDir = '../../../uploads/quicklinks/';
        $uploadPath = $uploadDir . $newImgName;

        if (!move_uploaded_file($imgTmp, $uploadPath)) {
            respond(false, "Image upload failed.");
            $_SESSION['error'] = "Image upload failed.";
            header("Location: ../quicklinks.view.php");
            exit;
        }
    } else {
        respond(false, "Image is required.");
        $_SESSION['error'] = "Image is required.";
        header("Location: ../quicklinks.view.php");
        exit;
    }

    // Insert into DB using PDO (no bind_param, but with placeholders)
    $sql = "INSERT INTO quicklinks (name, description, link, image) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if ($stmt->execute([$name, $description, $link, $newImgName])) {
        respond(true, "Integration added successfully!");
        $_SESSION['success'] = "Integration added successfully!";
    } else {
        respond(false, "Database error: " . implode(" ", $stmt->errorInfo()));
        $_SESSION['error'] = "Database error: " . implode(" ", $stmt->errorInfo());
    }
    header("Location: ../quicklinks.view.php");
    exit;
} else {
    header("Location: ../quicklinks.view.php");
    exit;
}