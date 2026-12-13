<?php
/**
 * REST API: Submit Contact Inquiry
 */
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require_once __DIR__ . '/../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed. Only POST inquiries are accepted.']);
    exit;
}

// ── Rate limit: max 5 submissions per IP per 10 minutes ──────────────
session_start();
$ip_key = 'contact_rate_' . md5($_SERVER['REMOTE_ADDR'] ?? 'unknown');
$now    = time();
$window = 600; // 10 minutes
$max    = 5;
if (!isset($_SESSION[$ip_key])) $_SESSION[$ip_key] = [];
// Remove old entries outside window
$_SESSION[$ip_key] = array_filter($_SESSION[$ip_key], fn($t) => ($now - $t) < $window);
if (count($_SESSION[$ip_key]) >= $max) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Too many submissions. Please wait before trying again.']);
    exit;
}
$_SESSION[$ip_key][] = $now;

// Accept both urlencoded and JSON payloads
$data = $_POST;
if (empty($data)) {
    $json = file_get_contents('php://input');
    $decoded = json_decode($json, true);
    if (is_array($decoded)) {
        $data = $decoded;
    }
}

$name    = trim($data['name']    ?? '');
$email   = trim($data['email']   ?? '');
$subject = trim($data['subject'] ?? '');
$message = trim($data['message'] ?? '');

// Validation checks
if (empty($name) || empty($email) || empty($message)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'All fields (Name, Email, Message) are required.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Please provide a valid email address.']);
    exit;
}

try {
    $stmt = $pdo->prepare("INSERT INTO contact_messages (name, email, subject, message, status) VALUES (?, ?, ?, ?, 'new')");
    $stmt->execute([$name, $email, $subject, $message]);

    http_response_code(200);
    echo json_encode(['success' => true, 'message' => 'Thank you! Your message has been sent successfully. We will get back to you shortly.']);
} catch (PDOException $e) {
    http_response_code(500);
    // Never expose DB error details to users
    error_log('Contact submit error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error. Please try again later.']);
}
