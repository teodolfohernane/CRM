<?php

// Set session to persist until explicit logout (30 days)
ini_set('session.gc_maxlifetime', 2592000);  
ini_set('session.cookie_lifetime', 2592000);  
ini_set('session.cache_expire', 0);             
ini_set('session.use_strict_mode', 1);           
ini_set('session.use_cookies', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 0);            

// Set session cookie parameters BEFORE starting the session
session_set_cookie_params([
    'lifetime' => 2592000,  
    'path' => '/',
    'domain' => '',
    'secure' => isset($_SERVER['HTTPS']),
    'httponly' => true,
    'samesite' => 'Lax'
]);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Mark that persistent session is set
if (!isset($_SESSION['persistent_session_set'])) {
    $_SESSION['persistent_session_set'] = true;
}
