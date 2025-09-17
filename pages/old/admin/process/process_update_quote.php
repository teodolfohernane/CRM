<?php
session_start();
require_once '../config/db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    echo json_encode(['status' => 'error', 'message' => 'Not authenticated.']);
    exit();
}

$action = $_POST['action'] ?? 'update';

$quote = trim($_POST['quote'] ?? '');
$author = trim($_POST['author'] ?? '');
$id = intval($_POST['id'] ?? 0);

$imageFileName = null;
if (isset($_FILES['quote_image']) && $_FILES['quote_image']['error'] === UPLOAD_ERR_OK) {
    $ext = strtolower(pathinfo($_FILES['quote_image']['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (in_array($ext, $allowed)) {
        $imageFileName = uniqid('quote_') . '.' . $ext;
        $targetDir = '../../../uploads/quote-bg/';
        if (!is_dir($targetDir))
            mkdir($targetDir, 0777, true);
        move_uploaded_file($_FILES['quote_image']['tmp_name'], $targetDir . $imageFileName);
    }
}

if (empty($quote) || empty($author)) {
    echo json_encode(['status' => 'error', 'message' => 'Quote and author are required.']);
    exit();
}

if ($action === 'add') {
    $sql = "INSERT INTO tblquote (quote, author, image, created_at) VALUES (?, ?, ?, NOW())";
    $params = [$quote, $author, $imageFileName];
    $stmt = $conn->prepare($sql);
    if ($stmt->execute($params)) {
        echo json_encode(['status' => 'success', 'message' => 'Quote added successfully!']);
        exit();
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to add quote.']);
        exit();
    }
} else {
    // Default: update
    if ($id) {
        if ($imageFileName) {
            $sql = "UPDATE tblquote SET quote = ?, author = ?, image = ? WHERE id = ?";
            $params = [$quote, $author, $imageFileName, $id];
        } else {
            $sql = "UPDATE tblquote SET quote = ?, author = ? WHERE id = ?";
            $params = [$quote, $author, $id];
        }
        $stmt = $conn->prepare($sql);
        if ($stmt->execute($params)) {
            echo json_encode(['status' => 'success', 'message' => 'Quote updated successfully!']);
            exit();
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to update quote.']);
            exit();
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Quote ID is required for update.']);
        exit();
    }
}