<?php
session_start();
require_once '../config/db_connect.php';

function handle_image_upload($input_name, $old_image = null)
{
    $upload_dir = '../../../uploads/announcements/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    if (isset($_FILES[$input_name]) && $_FILES[$input_name]['error'] === UPLOAD_ERR_OK) {
        $tmp_name = $_FILES[$input_name]['tmp_name'];
        $ext = strtolower(pathinfo($_FILES[$input_name]['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']))
            return $old_image;
        $filename = uniqid('ann_', true) . '.' . $ext;
        $destination = $upload_dir . $filename;
        if (move_uploaded_file($tmp_name, $destination)) {
            if ($old_image && file_exists($upload_dir . $old_image)) {
                @unlink($upload_dir . $old_image);
            }
            return $filename;
        }
    }
    return $old_image;
}

// Detect AJAX request
$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $title = trim($_POST['title'] ?? '');
    $details = trim($_POST['details'] ?? '');
    $department = isset($_POST['department']) && $_POST['department'] !== '' ? trim($_POST['department']) : null;
    $user_type = isset($_POST['user_type']) && $_POST['user_type'] !== '' ? trim($_POST['user_type']) : null;

    if ($title === '' || $details === '') {
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Please fill all required fields.']);
            exit();
        }
        header("Location: ../announcement.view.php?msg=empty_fields");
        exit();
    }

    if ($_POST['action'] === 'add') {
        $image = handle_image_upload('image');
        $author = $_SESSION['admin_name'] ?? $_SESSION['username'] ?? 'Unknown';
        $stmt = $conn->prepare("INSERT INTO announcements (title, details, image, department, user_type, author, archived, created_at) VALUES (?, ?, ?, ?, ?, ?, 0, NOW())");
        $stmt->execute([$title, $details, $image, $department, $user_type, $author]);
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Announcement added!']);
            exit();
        }
        header("Location: ../announcement.view.php?msg=added");
        exit();
    }

    if ($_POST['action'] === 'update' && isset($_POST['id'])) {
        $id = intval($_POST['id']);
        $stmt = $conn->prepare("SELECT image FROM announcements WHERE id = ?");
        $stmt->execute([$id]);
        $old = $stmt->fetch();
        $old_image = $old ? $old['image'] : null;
        $image = handle_image_upload('image', $old_image);
        $author = $_SESSION['admin_name'] ?? $_SESSION['username'] ?? 'Unknown';
        $stmt = $conn->prepare("UPDATE announcements SET title=?, details=?, image=?, department=?, user_type=?, author=?, updated_at=NOW() WHERE id=?");
        $stmt->execute([$title, $details, $image, $department, $user_type, $author, $id]);
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Announcement updated!']);
            exit();
        }
        header("Location: ../announcement.view.php?msg=updated");
        exit();
    }
}

if (isset($_GET['action'], $_GET['id'])) {
    $id = intval($_GET['id']);
    if ($_GET['action'] === 'delete') {
        $stmt = $conn->prepare("SELECT image FROM announcements WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row && $row['image']) {
            $img_path = '../../../uploads/announcements/' . $row['image'];
            if (file_exists($img_path))
                @unlink($img_path);
        }
        $stmt = $conn->prepare("DELETE FROM announcements WHERE id = ?");
        $stmt->execute([$id]);
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Announcement deleted!']);
            exit();
        }
        header("Location: ../announcement.view.php?msg=deleted");
        exit();
    }
    if ($_GET['action'] === 'archive') {
        $stmt = $conn->prepare("UPDATE announcements SET archived=1 WHERE id=?");
        $stmt->execute([$id]);
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Announcement archived!']);
            exit();
        }
        header("Location: ../announcement.view.php?msg=archived");
        exit();
    }
    if ($_GET['action'] === 'unarchive') {
        $stmt = $conn->prepare("UPDATE announcements SET archived=0 WHERE id=?");
        $stmt->execute([$id]);
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Announcement unarchived!']);
            exit();
        }
        header("Location: ../announcement.view.php?archived=1&msg=unarchived");
        exit();
    }
}

// Default fallback
if ($isAjax) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit();
}
header("Location: ../announcement.view.php");
exit();