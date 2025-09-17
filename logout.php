<?php
session_start();

require_once 'session.php';
require_once 'config/db_connect.php';

$userId = $_SESSION['admin_id'] ?? $_SESSION['driver_id'] ?? null;
$sessionRowId = $_SESSION['session_row_id'] ?? null;

if ($userId && $sessionRowId) {
    log_session_duration($conn, $sessionRowId);
    log_session_history($sessionRowId, 'logout', 'inactive');
}

$_SESSION = array();

// Destroy the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// Redirect to sign-in page
header("Location: pages/sign-in.php");
exit();