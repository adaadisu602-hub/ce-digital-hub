<?php
/**
 * AJAX Auth Action Endpoint
 * Handles login, register, forgot-password via JSON POST
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

header('Content-Type: application/json');

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$action = trim($_POST['action'] ?? '');

// ─────────────────────────────────────────────
// ACTION: login
// ─────────────────────────────────────────────
if ($action === 'login') {
    if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
        $role = $_SESSION['role'];
        echo json_encode(['success' => true, 'redirect' => getBaseUrlPath() . "/dashboard/{$role}/dashboard.php"]);
        exit;
    }

    // Lockout check
    if (isset($_SESSION['login_lockout_until']) && $_SESSION['login_lockout_until'] > time()) {
        $sec = $_SESSION['login_lockout_until'] - time();
        echo json_encode(['success' => false, 'message' => "Account locked. Try again in {$sec} seconds.", 'lockout' => true]);
        exit;
    }

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Email and password are required.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && $user['status'] === 'inactive') {
            echo json_encode(['success' => false, 'message' => 'This account is inactive. Contact the administrator.']);
            exit;
        }

        if ($user && password_verify($password, $user['password_hash'])) {
            unset($_SESSION['login_attempts'], $_SESSION['login_lockout_until']);
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role']    = $user['role'];
            $_SESSION['name']    = $user['name'];
            $_SESSION['email']   = $user['email'];

            $role = $user['role'];
            echo json_encode(['success' => true, 'redirect' => getBaseUrlPath() . "/dashboard/{$role}/dashboard.php"]);
        } else {
            $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
            if ($_SESSION['login_attempts'] >= 5) {
                $_SESSION['login_lockout_until'] = time() + 60;
                echo json_encode(['success' => false, 'message' => 'Too many failed attempts. Locked for 60 seconds.', 'lockout' => true]);
            } else {
                $remaining = 5 - $_SESSION['login_attempts'];
                echo json_encode(['success' => false, 'message' => "Invalid credentials. {$remaining} attempt(s) remaining."]);
            }
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'A server error occurred. Please try again.']);
    }
    exit;
}

// ─────────────────────────────────────────────
// ACTION: register (student self-registration only)
// ─────────────────────────────────────────────
if ($action === 'register') {
    $name     = trim(substr($_POST['name'] ?? '', 0, 100));
    $email    = trim(substr($_POST['email'] ?? '', 0, 150));
    $password = substr($_POST['password'] ?? '', 0, 200);
    $confirm  = substr($_POST['confirm_password'] ?? '', 0, 200);

    if (empty($name) || empty($email) || empty($password) || empty($confirm)) {
        echo json_encode(['success' => false, 'message' => 'All fields are required.']);
        exit;
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
        exit;
    }
    if (strlen($password) < 8) {
        echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters long.']);
        exit;
    }
    if ($password !== $confirm) {
        echo json_encode(['success' => false, 'message' => 'Passwords do not match.']);
        exit;
    }

    try {
        $chk = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $chk->execute([$email]);
        if ($chk->fetch()) {
            echo json_encode(['success' => false, 'message' => 'An account with this email already exists.']);
            exit;
        }

        $pdo->beginTransaction();
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $ins  = $pdo->prepare("INSERT INTO users (name, email, password_hash, role, status) VALUES (?, ?, ?, 'student', 'active')");
        $ins->execute([$name, $email, $hash]);
        $new_user_id = $pdo->lastInsertId();

        // Create student profile
        $roll  = 'STUD-' . strtoupper(bin2hex(random_bytes(3)));
        $batch = date('Y') . '-' . (date('Y') + 4);
        $pdo->prepare("INSERT INTO students (user_id, roll_no, batch, semester, program) VALUES (?, ?, ?, 1, 'Computer Engineering')")
            ->execute([$new_user_id, $roll, $batch]);

        // Log
        $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'INSERT', 'users', ?, ?)")
            ->execute([$new_user_id, $new_user_id, "New student self-registration: {$email}"]);

        $pdo->commit();

        // Auto-login after registration
        session_regenerate_id(true);
        $_SESSION['user_id'] = $new_user_id;
        $_SESSION['role']    = 'student';
        $_SESSION['name']    = $name;
        $_SESSION['email']   = $email;

        echo json_encode(['success' => true, 'redirect' => getBaseUrlPath() . '/dashboard/student/dashboard.php', 'message' => 'Account created successfully!']);
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Registration failed. Please try again.']);
    }
    exit;
}

// ─────────────────────────────────────────────
// ACTION: forgot_password
// ─────────────────────────────────────────────
if ($action === 'forgot_password') {
    $email = trim($_POST['email'] ?? '');

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT id, name FROM users WHERE email = ? AND status = 'active' LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user) {
            // Return success even if email not found (security: don't reveal existence)
            echo json_encode(['success' => true, 'message' => 'If that email exists, a reset link has been sent.']);
            exit;
        }

        // Invalidate old tokens for this user
        $pdo->prepare("UPDATE password_resets SET used = 1 WHERE user_id = ?")->execute([$user['id']]);

        $token     = bin2hex(random_bytes(32));
        $expires   = date('Y-m-d H:i:s', time() + 3600); // 1 hour
        $pdo->prepare("INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)")
            ->execute([$user['id'], $token, $expires]);

        $reset_link = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http')
            . '://' . $_SERVER['HTTP_HOST']
            . getBaseUrlPath() . '/public/reset-password.php?token=' . $token;

        /*
         * TODO: Send real email via PHPMailer / SMTP here.
         * Example with PHPMailer:
         *
         * require 'vendor/autoload.php';
         * $mail = new PHPMailer\PHPMailer\PHPMailer(true);
         * $mail->isSMTP();
         * $mail->Host       = 'smtp.yourdomain.com';
         * $mail->SMTPAuth   = true;
         * $mail->Username   = 'noreply@yourdomain.com';
         * $mail->Password   = 'your_smtp_password';
         * $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
         * $mail->Port       = 587;
         * $mail->setFrom('noreply@yourdomain.com', 'CE Department');
         * $mail->addAddress($email, $user['name']);
         * $mail->Subject = 'Password Reset — CE Department Portal';
         * $mail->Body    = "Click this link to reset your password (expires in 1 hour):\n\n{$reset_link}";
         * $mail->send();
         */

        // ── Remove dev_mode: return only generic success message ──
        echo json_encode([
            'success' => true,
            'message' => 'If that email exists in our system, a password reset link has been sent.',
        ]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Server error. Please try again.']);
    }
    exit;
}

// Unknown action
echo json_encode(['success' => false, 'message' => 'Unknown action.']);
