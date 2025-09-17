<?php

session_start();
require_once '../config/db_connect.php';


function uploadImage($file, $dir)
{
    if (!isset($file['tmp_name']) || !$file['tmp_name'])
        return '';
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($ext, $allowed))
        return false;
    $filename = uniqid() . '.' . $ext;
    $target = $dir . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $target))
        return false;
    return $filename;
}

// Add Birthday Greeting
if (isset($_POST['action']) && $_POST['action'] === 'add') {
    $user_id = intval($_POST['user_id'] ?? 0);
    $greeting = trim($_POST['greeting'] ?? '');
    $template_id = $_POST['template_id'] ?? null;
    $scheduled_at = $_POST['scheduled_at'] ?? date('Y-m-d H:i:s');
    $points_awarded = isset($_POST['points_awarded']) ? intval($_POST['points_awarded']) : 0;
    $destinations = $_POST['destination'] ?? [];
    $destination = implode(', ', $destinations);

    // Validate
    if (!$user_id || !$greeting) {
        header("Location:../birthday.view.php?msg=empty_fields");
        exit;
    }

    // Handle image upload
    $image = '';
    if (isset($_FILES['image']) && $_FILES['image']['tmp_name']) {
        $img = uploadImage($_FILES['image'], '../../../uploads/birthdays');
        if ($img === false) {
            header("Location: ../birthday.view.php?msg=invalid_image");
            exit;
        }
        $image = $img;
    }

    // Insert
    $stmt = $conn->prepare("INSERT INTO birthdays (user_id, greeting, template_id, image, destination, scheduled_at, status, points_awarded) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $status = (strtotime($scheduled_at) > time()) ? 'scheduled' : 'posted';
    $stmt->execute([$user_id, $greeting, $template_id ?: null, $image, $destination, $scheduled_at, $status, $points_awarded]);
    $msg = ($status === 'scheduled') ? 'scheduled' : 'added';
    header("Location: ../birthday.view.php?msg=$msg");
    exit;
}

// Add Template
if (isset($_POST['action']) && $_POST['action'] === 'add_template') {
    $title = trim($_POST['title'] ?? '');
    if (!$title) {
        header("Location: ../birthday.view.php?msg=empty_fields");
        exit;
    }
    $image = '';
    if (isset($_FILES['image']) && $_FILES['image']['tmp_name']) {
        $img = uploadImage($_FILES['image'], '../../../uploads/birthday_templates');
        if ($img === false) {
            header("Location: ../birthday.view.php?msg=invalid_image");
            exit;
        }
        $image = $img;
    }
    $stmt = $conn->prepare("INSERT INTO birthday_templates (title, image) VALUES (?, ?)");
    $stmt->execute([$title, $image]);
    header("Location: ../birthday.view.php?msg=added");
    exit;
}

// Delete Template
if (isset($_POST['action']) && $_POST['action'] === 'delete_template' && isset($_POST['id'])) {
    $id = intval($_POST['id']);
    // Optionally: delete image file from server
    $stmt = $conn->prepare("DELETE FROM birthday_templates WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: ../birthday.view.php?msg=deleted");
    exit;
}

// Delete Greeting
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    // Optionally: delete image file from server
    $stmt = $conn->prepare("DELETE FROM birthdays WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: ../birthday.view.php?msg=deleted");
    exit;
}

// Default fallback
header("Location:../birthday.view.php");
exit;