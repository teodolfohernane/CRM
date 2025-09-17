<?php
require_once '../config/db_connect.php';

function log_user_session($user_id, $user_type, $status)
{
    global $conn;
    $session_id = 'ASSET_SESS_' . session_id();
    $login_time = date('Y-m-d H:i:s');
    $stmt = $conn->prepare("INSERT INTO tbluser_sessions (user_id, user_type, session_id, status, last_activity, login_time) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$user_id, $user_type, $session_id, $status, $login_time, $login_time]);
    $_SESSION['session_row_id'] = $conn->lastInsertId();
}

function log_session_duration($pdo, $sessionRowId)
{
    if (!$sessionRowId) {
        return;
    }

    $query = "
        UPDATE tbluser_sessions
        SET 
            logout_time = NOW(),
            session_duration = TIMESTAMPDIFF(SECOND, login_time, NOW()),
            status = 'inactive'
        WHERE 
            id = ?
    ";

    $stmt = $pdo->prepare($query);
    $stmt->execute([$sessionRowId]);
}


function log_session_history($session_row_id, $action, $status)
{
    global $conn;
    $timestamp = date('Y-m-d H:i:s');
    $stmt = $conn->prepare("INSERT INTO tbluser_session_logs (session_id, action, status, timestamp) VALUES (?, ?, ?, ?)");
    $stmt->execute([$session_row_id, $action, $status, $timestamp]);
}