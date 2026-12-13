<?php
/**
 * Database Connection Helper (PDO-based)
 */

require_once __DIR__ . '/../config/config.php';

try {
    $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // Log full error server-side, never expose credentials or DB details to browser
    error_log('DB connection failed: ' . $e->getMessage());
    http_response_code(503);
    die("Service temporarily unavailable. Please try again later.");
}

/**
 * Get the base URL path up to the ce-department-website root.
 * Shared helper used by header, auth, sidebar, and API files.
 *
 * @return string  e.g. "/computerengineer/ce-department-website"
 */
if (!function_exists('getBaseUrlPath')) {
    function getBaseUrlPath() {
        $script_name = $_SERVER['SCRIPT_NAME'] ?? '';
        if (preg_match('/(.*ce-department-website)/', $script_name, $matches)) {
            return $matches[1];
        }
        // Live server: site is at domain root
        return '';
    }
}

/**
 * Helper to fetch site content values dynamically.
 * Helps keep pages 100% dynamic as requested.
 *
 * @param PDO $pdo The PDO connection
 * @param string $page_key The page identifier (e.g., 'home', 'about')
 * @param string $section_key The section identifier (e.g., 'hero_title')
 * @param string $default Fallback content if not found
 * @return string
 */
function getSiteContent($pdo, $page_key, $section_key, $default = '') {
    try {
        $stmt = $pdo->prepare("SELECT content_value FROM site_content WHERE page_key = ? AND section_key = ? LIMIT 1");
        $stmt->execute([$page_key, $section_key]);
        $row = $stmt->fetch();
        return $row ? $row['content_value'] : $default;
    } catch (PDOException $e) {
        return $default;
    }
}
