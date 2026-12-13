<?php
/**
 * Role-Based Access Control (RBAC) Authentication Helper
 */

/**
 * Returns the absolute base URL path to the ce-department-website directory.
 * Defined first so it is available to the session timeout check below.
 *
 * @return string
 */
if (!function_exists('getBaseUrlPath')) {
    function getBaseUrlPath() {
        $script_name = $_SERVER['SCRIPT_NAME'] ?? '';
        // On shared hosting (InfinityFree etc.) the site is at the domain root
        // On local XAMPP it lives under /computerengineer/ce-department-website
        if (preg_match('/(.*ce-department-website)/', $script_name, $matches)) {
            return $matches[1];
        }
        // Live server: site is at domain root — return empty string
        return '';
    }
}

// Start session if not already active
if (session_status() === PHP_SESSION_NONE) {
    // Enable session security configurations
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    session_start();
}

// Inactivity Session Timeout (15 minutes = 900 seconds)
if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 900)) {
        session_unset();
        session_destroy();

        $login_url = getBaseUrlPath() . '/public/login.php?timeout=1';
        header("Location: " . $login_url);
        exit;
    }
    $_SESSION['last_activity'] = time();
}

/**
 * Verify user authentication status and authorization roles.
 * Redirects to login page if unauthenticated, or to access-denied if role is not authorized.
 *
 * @param array $allowed_roles Roles authorized to view the resource (e.g., ['admin', 'faculty'])
 * @return void
 */
function require_login($allowed_roles = []) {
    // If not authenticated, redirect to login
    if (!isset($_SESSION['user_id'])) {
        $login_url = getBaseUrlPath() . '/public/login.php';
        header("Location: " . $login_url);
        exit;
    }

    // If roles array is defined, check if user's role is permitted
    if (!empty($allowed_roles)) {
        $user_role = $_SESSION['role'] ?? '';
        if (!in_array($user_role, $allowed_roles)) {
            $access_denied_url = getBaseUrlPath() . '/public/access-denied.php';
            header("Location: " . $access_denied_url);
            exit;
        }
    }
}

/**
 * CSRF Protection Helpers
 * Usage:
 *   In forms:  <?php csrf_field(); ?>
 *   Verify:    csrf_verify();  // call at top of POST handler
 */

/** Generate or retrieve the current session CSRF token */
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Output a hidden CSRF input field */
function csrf_field(): void {
    echo '<input type="hidden" name="_csrf" value="' . htmlspecialchars(csrf_token()) . '">';
}

/**
 * Verify the CSRF token on POST requests.
 * Terminates with 403 if token is missing or invalid.
 */
function csrf_verify(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
    $token    = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $expected = $_SESSION['csrf_token'] ?? '';
    if (empty($expected) || !hash_equals($expected, $token)) {
        http_response_code(403);
        // Regenerate token so attacker can't keep retrying
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        die('Invalid request. Please refresh the page and try again.');
    }
}
