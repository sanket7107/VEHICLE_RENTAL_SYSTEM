<?php
// Secure session helper
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// default session timeout (seconds)
if (!defined('SESSION_TIMEOUT')) define('SESSION_TIMEOUT', 1800); // 30 minutes

// track last activity and expire session after timeout
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT)) {
    // last request was more than timeout ago
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'], $params['secure'], $params['httponly']
        );
    }
    session_destroy();
    session_start();
}
$_SESSION['last_activity'] = time();

// Regenerate session id occasionally to prevent fixation
if (!isset($_SESSION['created'])) {
    $_SESSION['created'] = time();
} elseif (time() - $_SESSION['created'] > 600) { // regenerate every 10 minutes
    // Only regenerate if headers haven't been sent yet
    if (!headers_sent()) {
        session_regenerate_id(true);
        $_SESSION['created'] = time();
    } else {
        // Mark for regeneration on next request
        $_SESSION['regenerate_pending'] = true;
    }
}

// Check if we need to regenerate from a previous request
if (isset($_SESSION['regenerate_pending']) && $_SESSION['regenerate_pending'] === true && !headers_sent()) {
    session_regenerate_id(true);
    $_SESSION['created'] = time();
    unset($_SESSION['regenerate_pending']);
}

// Helper functions
function require_user_login() {
    if (empty($_SESSION['user_id'])) {
        header('Location: account.php');
        exit;
    }
}

function require_admin_login() {
    if (empty($_SESSION['uname']) || empty($_SESSION['pass'])) {
        header('Location: ../adminlogin.php');
        exit;
    }
}

function require_driver_login() {
    if (empty($_SESSION['driver_id'])) {
        header('Location: driver_login.php');
        exit;
    }
}

function require_provider_login() {
    if (empty($_SESSION['provider_id']) || empty($_SESSION['provider_name'])) {
        header('Location: provider_login.php');
        exit;
    }
}

// Generate CSRF token
function generate_csrf_token() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Verify CSRF token
function verify_csrf_token($token) {
    if (!isset($_SESSION['csrf_token']) || $token !== $_SESSION['csrf_token']) {
        return false;
    }
    return true;
}

// Get CSRF token for forms
function get_csrf_input() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(generate_csrf_token()) . '">';
}

// Logout and redirect
function logout_and_redirect($target = '/') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'], $params['secure'], $params['httponly']
        );
    }
    session_destroy();
    header('Location: ' . $target);
    exit;
}
