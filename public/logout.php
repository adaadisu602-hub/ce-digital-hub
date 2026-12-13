<?php
/**
 * Logout Page
 * Destroys session and redirects to Login page.
 */

require_once __DIR__ . '/../includes/auth.php';

// Unset all session variables
$_SESSION = array();

// If it's desired to kill the session, also delete the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// Redirect to landing page
$landing_url = getBaseUrlPath() . '/public/index.php';
header("Location: " . $landing_url);
exit;
