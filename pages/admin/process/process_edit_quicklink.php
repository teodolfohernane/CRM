<?php
session_start();
require_once '../config/db_connect.php';

// --- LOG FUNCTION ---
function log_user_action($conn, $admin_id, $admin_type, $action, $description, $module = 'quicklink management')
{
    $stmt = $conn->prepare("INSERT INTO tbl_user_logs (user_id, user_type, log_action, log_description, log_module, log_time) VALUES (?, ?, ?, ?, ?, NOW())");
    $stmt->execute([$admin_id, $admin_type, $action, $description, $module]);
}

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

if (!isset($_SESSION['admin_id'])) {
    respond(false, "Unauthorized access.");
    header("Location: sign-in.php");
    exit();
}

$user_id = $_SESSION['admin_id'];
$user_type = $_SESSION['user_type'] ?? 'unknown';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id']);
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $link = trim($_POST['link']);

    // Get current quicklink data for comparison and logging
    $stmt = $conn->prepare("SELECT name, description, link, image FROM quicklinks WHERE id = ?");
    $stmt->execute([$id]);
    $current_data = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$current_data) {
        log_user_action($conn, $user_id, $user_type, 'error', "Attempted to edit non-existent quicklink with ID: {$id}.", 'quicklink management');
        respond(false, "Quicklink not found.");
        header("Location: ../quicklinks.view.php");
        exit();
    }

    // Track what changed for logging
    $changes = [];
    if ($current_data['name'] !== $name) {
        $changes[] = "name from '{$current_data['name']}' to '{$name}'";
    }
    if ($current_data['description'] !== $description) {
        $changes[] = "description from '{$current_data['description']}' to '{$description}'";
    }
    if ($current_data['link'] !== $link) {
        $changes[] = "link from '{$current_data['link']}' to '{$link}'";
    }

    // Handle image upload if a new image is provided
    $image = null;
    $image_uploaded = false;
    if (isset($_FILES['image']) && $_FILES['image']['size'] > 0) {
        $targetDir = "../../../uploads/quicklinks/";
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0777, true);
        }
        $fileName = uniqid() . '_' . basename($_FILES["image"]["name"]);
        $targetFile = $targetDir . $fileName;
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed)) {
            log_user_action($conn, $user_id, $user_type, 'error', "Attempted to upload invalid image format '{$ext}' for quicklink '{$current_data['name']}'. Valid formats: " . implode(', ', $allowed), 'quicklink management');
            respond(false, "Invalid image format.");
            header("Location: ../quicklinks.view.php");
            exit();
        }
        if (move_uploaded_file($_FILES["image"]["tmp_name"], $targetFile)) {
            $image = $fileName;
            $image_uploaded = true;
            $old_image = $current_data['image'] ?: 'no image';
            $changes[] = "image from '{$old_image}' to '{$fileName}'";
        } else {
            log_user_action($conn, $user_id, $user_type, 'error', "Failed to upload image for quicklink '{$current_data['name']}'. File upload error.", 'quicklink management');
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

        // --- LOGGING ---
        if (!empty($changes)) {
            $change_description = implode(', ', $changes);
            $desc = "Updated quicklink '{$current_data['name']}': {$change_description}.";
            log_user_action($conn, $user_id, $user_type, 'edit', $desc, 'quicklink management');
        } else {
            $desc = "Attempted to update quicklink '{$current_data['name']}' but no changes were made.";
            log_user_action($conn, $user_id, $user_type, 'view', $desc, 'quicklink management');
        }

        respond(true, "Quicklink updated!");
        header("Location: ../quicklinks.view.php");
        exit();
    } catch (Exception $e) {
        // Log database error
        $desc = "Failed to update quicklink '{$current_data['name']}'. Database error: " . $e->getMessage();
        log_user_action($conn, $user_id, $user_type, 'error', $desc, 'quicklink management');
        
        respond(false, "Database error: " . $e->getMessage());
        header("Location: ../quicklinks.view.php");
        exit();
    }
}

// Log invalid request attempt
log_user_action($conn, $user_id, $user_type, 'error', "Invalid request method for quicklink edit. Expected POST.", 'quicklink management');
respond(false, "Invalid request.");
?>