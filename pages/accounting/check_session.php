<?php
// Set session timeout to a longer duration (8 hours) - MUST be before session_start()
ini_set('session.gc_maxlifetime', 28800);
ini_set('session.cookie_lifetime', 28800);

session_start();
header('Content-Type: application/json');
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$action = $_POST['action'] ?? 'check_session';

// Handle session extension
if ($action === 'extend_session') {
    if (isset($_SESSION['admin_id'])) {
        $_SESSION['last_activity'] = time();
        echo json_encode(['valid' => true, 'message' => 'Session extended']);
        exit();
    } else {
        echo json_encode(['valid' => false, 'message' => 'Session expired']);
        exit();
    }
}

// Check if user is logged in and has valid session
if (!isset($_SESSION['admin_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'accounting') {
    echo json_encode(['valid' => false, 'message' => 'Session expired']);
    exit();
}

// Check for session timeout (8 hours)
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 28800)) {
    session_destroy();
    echo json_encode(['valid' => false, 'message' => 'Session timeout']);
    exit();
}

// Check for session warning (30 minutes before expiry)
$timeLeft = 28800 - (time() - $_SESSION['last_activity']);
if ($timeLeft <= 1800 && $timeLeft > 0) { // 30 minutes or less remaining
    $minutesLeft = ceil($timeLeft / 60);
    echo json_encode([
        'valid' => true,
        'warning' => true,
        'timeLeft' => $minutesLeft,
        'message' => 'Session warning'
    ]);
    exit();
}

// Update last activity
$_SESSION['last_activity'] = time();

// Session is valid
echo json_encode(['valid' => true, 'message' => 'Session active']);
