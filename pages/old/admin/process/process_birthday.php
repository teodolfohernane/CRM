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

// Helper: respond with JSON if AJAX, else redirect
function respond($success, $message, $redirect = '../birthday.view.php?msg=added')
{
    if (
        isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
    ) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => $success,
            'message' => $message
        ]);
        exit;
    } else {
        header("Location: $redirect");
        exit;
    }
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
        respond(false, 'Please fill in all required fields.', '../birthday.view.php?msg=empty_fields');
    }

    // Handle image upload
    $image = '';
    if (isset($_FILES['image']) && $_FILES['image']['tmp_name']) {
        $img = uploadImage($_FILES['image'], '../../../uploads/birthdays');
        if ($img === false) {
            respond(false, 'Invalid image.', '../birthday.view.php?msg=invalid_image');
        }
        $image = $img;
    }

    // Insert
    $stmt = $conn->prepare("INSERT INTO birthdays (user_id, greeting, template_id, image, destination, scheduled_at, status, points_awarded) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $status = (strtotime($scheduled_at) > time()) ? 'scheduled' : 'posted';
    $stmt->execute([$user_id, $greeting, $template_id ?: null, $image, $destination, $scheduled_at, $status, $points_awarded]);
    $msg = ($status === 'scheduled') ? 'Birthday greeting scheduled!' : 'Birthday greeting added!';
    respond(true, $msg, "../birthday.view.php?msg=" . ($status === 'scheduled' ? 'scheduled' : 'added'));
}

// Edit Birthday Greeting
if (isset($_POST['action']) && $_POST['action'] === 'edit' && isset($_POST['id'])) {
    $id = intval($_POST['id']);
    $user_id = intval($_POST['user_id'] ?? 0);
    $greeting = trim($_POST['greeting'] ?? '');
    $template_id = $_POST['template_id'] ?? null;
    $scheduled_at = $_POST['scheduled_at'] ?? date('Y-m-d H:i:s');
    $destinations = $_POST['destination'] ?? [];
    $destination = implode(', ', $destinations);

    // Validate
    if (!$user_id || !$greeting) {
        respond(false, 'Please fill in all required fields.', '../birthday.view.php?msg=empty_fields');
    }

    // Get old image
    $stmt = $conn->prepare("SELECT image FROM birthdays WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    $old_image = $row ? $row['image'] : '';

    // Handle image upload (replace if new uploaded, else keep old)
    $image = $old_image;
    if (isset($_FILES['image']) && $_FILES['image']['tmp_name']) {
        $img = uploadImage($_FILES['image'], '../../../uploads/birthdays');
        if ($img === false) {
            respond(false, 'Invalid image.', '../birthday.view.php?msg=invalid_image');
        }
        // Optionally delete old image file
        if ($old_image && file_exists('../../../uploads/birthdays/' . $old_image)) {
            @unlink('../../../uploads/birthdays/' . $old_image);
        }
        $image = $img;
    }

    // Update
    $status = (strtotime($scheduled_at) > time()) ? 'scheduled' : 'posted';
    $stmt = $conn->prepare("UPDATE birthdays SET user_id=?, greeting=?, template_id=?, image=?, destination=?, scheduled_at=?, status=? WHERE id=?");
    $stmt->execute([$user_id, $greeting, $template_id ?: null, $image, $destination, $scheduled_at, $status, $id]);
    $msg = ($status === 'scheduled') ? 'Birthday greeting scheduled!' : 'Birthday greeting updated!';
    respond(true, $msg, "../birthday.view.php?msg=" . ($status === 'scheduled' ? 'scheduled' : 'updated'));
}

// Add Template
if (isset($_POST['action']) && $_POST['action'] === 'add_template') {
    $title = trim($_POST['title'] ?? '');
    if (!$title) {
        respond(false, 'Please enter a template title.', '../birthday.view.php?msg=empty_fields');
    }
    $image = '';
    if (isset($_FILES['image']) && $_FILES['image']['tmp_name']) {
        $img = uploadImage($_FILES['image'], '../../../uploads/birthday_templates');
        if ($img === false) {
            respond(false, 'Invalid image.', '../birthday.view.php?msg=invalid_image');
        }
        $image = $img;
    }
    $stmt = $conn->prepare("INSERT INTO birthday_templates (title, image) VALUES (?, ?)");
    $stmt->execute([$title, $image]);
    respond(true, 'Template added!', '../birthday.view.php?msg=added');
}

// Delete Template
if (isset($_POST['action']) && $_POST['action'] === 'delete_template' && isset($_POST['id'])) {
    $id = intval($_POST['id']);
    // Optionally: delete image file from server
    $stmt = $conn->prepare("DELETE FROM birthday_templates WHERE id = ?");
    $stmt->execute([$id]);
    respond(true, 'Template deleted!', '../birthday.view.php?msg=deleted');
}

if (isset($_POST['action']) && $_POST['action'] === 'delete_birthday' && isset($_POST['id'])) {
    $id = intval($_POST['id']);
    // Optionally: delete image file from server
    $stmt = $conn->prepare("DELETE FROM birthdays WHERE id = ?");
    $stmt->execute([$id]);
    respond(true, 'Birthday greeting deleted!', '../birthday.view.php?msg=deleted');
}

// Default fallback
respond(false, 'Invalid request.', '../birthday.view.php');