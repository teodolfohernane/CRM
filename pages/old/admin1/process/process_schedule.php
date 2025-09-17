<?php

session_start();
require_once '../config/db_connect.php';

header('Content-Type: application/json');

$user_id = $_SESSION['admin_id'] ?? null;
$user_type = $_SESSION['user_type'] ?? null;

if (!$user_id || !$user_type) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($pdo)) {
    $pdo = $conn;
}

$action = $data['action'] ?? 'add';

if ($action === 'add') {
    if (
        !$data ||
        empty($data['date']) ||
        empty($data['title']) ||
        empty($data['status'])
    ) {
        echo json_encode(['success' => false, 'error' => 'Missing data']);
        exit;
    }
    $stmt = $pdo->prepare("INSERT INTO schedules (user_id, user_type, title, status, date, all_day) VALUES (?, ?, ?, ?, ?, ?)");
    if (
        $stmt->execute([
            $user_id,
            $user_type,
            $data['title'],
            $data['status'],
            $data['date'],
            intval($data['all_day'])
        ])
    ) {
        echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
    } else {
        echo json_encode(['success' => false, 'error' => 'DB error']);
    }
    exit;
}

if ($action === 'update') {
    if (
        !$data ||
        empty($data['id']) ||
        empty($data['date']) ||
        empty($data['title']) ||
        empty($data['status'])
    ) {
        echo json_encode(['success' => false, 'error' => 'Missing data']);
        exit;
    }
    $stmt = $pdo->prepare("UPDATE schedules SET title = ?, status = ?, date = ?, all_day = ? WHERE id = ? AND user_id = ? AND user_type = ?");
    if (
        $stmt->execute([
            $data['title'],
            $data['status'],
            $data['date'],
            intval($data['all_day']),
            $data['id'],
            $user_id,
            $user_type
        ])
    ) {
        echo json_encode(['success' => true, 'id' => $data['id']]);
    } else {
        echo json_encode(['success' => false, 'error' => 'DB error']);
    }
    exit;
}

if ($action === 'delete') {
    if (empty($data['id'])) {
        echo json_encode(['success' => false, 'error' => 'Missing ID']);
        exit;
    }
    $stmt = $pdo->prepare("DELETE FROM schedules WHERE id = ? AND user_id = ? AND user_type = ?");
    if ($stmt->execute([$data['id'], $user_id, $user_type])) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'DB error']);
    }
    exit;
}

echo json_encode(['success' => false, 'error' => 'Invalid action']);