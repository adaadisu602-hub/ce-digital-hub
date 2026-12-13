<?php
/**
 * Shared Change-Password Page — Luxury Redesign with Dark Mode
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

require_login(['student', 'faculty', 'admin']);

$user_role = $_SESSION['role'];
$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['name'];

$success_msg = '';
$error_msg   = '';

$dashboard_url = getBaseUrlPath() . "/dashboard/{$user_role}/dashboard.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $current  = $_POST['current_password'] ?? '';
    $new_pass = $_POST['new_password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (empty($current) || empty($new_pass) || empty($confirm)) {
        $error_msg = "All fields are required.";
    } elseif ($new_pass !== $confirm) {
        $error_msg = "New password and confirmation do not match.";
    } elseif (strlen($new_pass) < 8) {
        $error_msg = "New password must be at least 8 characters.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ? LIMIT 1");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();

            if ($user && password_verify($current, $user['password_hash'])) {
                if (password_verify($new_pass, $user['password_hash'])) {
                    $error_msg = "New password cannot be the same as current password.";
                } else {
                    $hash = password_hash($new_pass, PASSWORD_BCRYPT);
                    $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?")->execute([$hash, $user_id]);
                    $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'UPDATE', 'users', ?, 'User updated account password.')")->execute([$user_id, $user_id]);
                    $success_msg = "Password updated successfully.";
                }
            } else {
                $error_msg = "Current password is incorrect.";
            }
        } catch (PDOException $e) {
            $error_msg = "Server error. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password | CE Department Portal</title>
    <script>
        (function() {
            var t = localStorage.getItem('theme');
            if (t === 'dark' || (!t && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: { extend: { colors: { primary: '#4F46E5', primaryHover: '#4338CA' } } }
        }
    </script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        @keyframes shake { 0%,100%{transform:translateX(0)} 20%{transform:translateX(-6px)} 40%{transform:translateX(6px)} 60%{transform:translateX(-4px)} 80%{transform:translateX(4px)} }
        .shake { animation: shake 0.4s ease-in-out; }
        .strength-bar { height: 3px; border-radius: 2px; transition: all 0.3s; }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4
             bg-slate-50 dark:bg-gray-950 text-slate-800 dark:text-slate-200">

    <div class="w-full max-w-md space-y-6">

        <!-- Back link -->
        <a href="<?php echo htmlspecialchars($dashboard_url); ?>"
           class="inline-flex items-center gap-2 text-xs text-slate-400 dark:text-gray-500
                  hover:text-indigo-500 dark:hover:text-indigo-400 transition-colors">
            <i class="bi bi-arrow-left"></i> Back to Dashboard
        </a>

        <!-- Card -->
        <div class="bg-white dark:bg-gray-900 border border-slate-200 dark:border-gray-800
                    rounded-3xl shadow-xl p-8 space-y-6">

            <!-- Header -->
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-indigo-50 dark:bg-indigo-900/30
                            flex items-center justify-center">
                    <i class="bi bi-shield-lock-fill text-lg text-indigo-500 dark:text-indigo-400"></i>
                </div>
                <div>
                    <h1 class="text-base font-bold text-slate-900 dark:text-white">Update Password</h1>
                    <p class="text-[11px] text-slate-500 dark:text-gray-400 font-light">
                        Signed in as
                        <strong class="text-slate-700 dark:text-slate-300"><?php echo htmlspecialchars($user_name); ?></strong>
                        · <?php echo ucfirst($user_role); ?>
                    </p>
                </div>
            </div>

            <!-- Alerts -->
            <?php if (!empty($success_msg)): ?>
            <div class="flex items-start gap-3 p-4 rounded-2xl text-xs
                        bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-300
                        border border-emerald-200 dark:border-emerald-700/40">
                <i class="bi bi-check-circle-fill text-sm shrink-0"></i>
                <span class="font-light"><?php echo htmlspecialchars($success_msg); ?></span>
            </div>
            <?php endif; ?>
            <?php if (!empty($error_msg)): ?>
            <div class="flex items-start gap-3 p-4 rounded-2xl text-xs
                        bg-red-50 dark:bg-red-900/20 text-red-700 dark:text-red-300
                        border border-red-200 dark:border-red-700/40">
                <i class="bi bi-exclamation-triangle-fill text-sm shrink-0"></i>
                <span class="font-light"><?php echo htmlspecialchars($error_msg); ?></span>
            </div>
            <?php endif; ?>

            <!-- Form -->
            <form action="change-password.php" method="POST" id="cp-form" class="space-y-4" novalidate>
                <?php csrf_field(); ?>

                <?php
                $input_cls = "w-full pl-9 pr-4 py-3 rounded-xl border text-xs font-light
                              bg-slate-50 dark:bg-gray-800 border-slate-200 dark:border-gray-700
                              text-slate-800 dark:text-slate-200 placeholder-slate-400 dark:placeholder-gray-500
                              focus:outline-none focus:border-indigo-400 dark:focus:border-indigo-500
                              focus:ring-2 focus:ring-indigo-500/20 transition-all";
                $label_cls = "block text-[10px] font-bold text-slate-500 dark:text-gray-400 uppercase tracking-wider mb-1.5";
                ?>

                <div>
                    <label class="<?php echo $label_cls; ?>">Current Password</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                            <i class="bi bi-shield-lock text-xs"></i>
                        </span>
                        <input type="password" name="current_password" required placeholder="Your current password"
                               class="<?php echo $input_cls; ?>">
                    </div>
                </div>

                <div>
                    <label class="<?php echo $label_cls; ?>">New Password</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                            <i class="bi bi-key-fill text-xs"></i>
                        </span>
                        <input type="password" name="new_password" id="cp-new" required placeholder="Min. 8 characters"
                               class="<?php echo $input_cls; ?>">
                    </div>
                    <div class="flex gap-1 mt-2">
                        <div class="strength-bar flex-1 bg-slate-200 dark:bg-gray-700" id="cps-1"></div>
                        <div class="strength-bar flex-1 bg-slate-200 dark:bg-gray-700" id="cps-2"></div>
                        <div class="strength-bar flex-1 bg-slate-200 dark:bg-gray-700" id="cps-3"></div>
                        <div class="strength-bar flex-1 bg-slate-200 dark:bg-gray-700" id="cps-4"></div>
                    </div>
                    <p id="cps-text" class="text-[10px] text-slate-400 font-light mt-1"></p>
                </div>

                <div>
                    <label class="<?php echo $label_cls; ?>">Confirm New Password</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                            <i class="bi bi-key text-xs"></i>
                        </span>
                        <input type="password" name="confirm_password" id="cp-confirm" required placeholder="Repeat new password"
                               class="<?php echo $input_cls; ?>">
                    </div>
                    <p id="cp-match" class="text-[10px] font-light mt-1 hidden"></p>
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="submit"
                            class="flex-1 py-3 rounded-xl text-sm font-semibold text-white
                                   bg-gradient-to-r from-indigo-500 to-violet-600
                                   hover:from-indigo-600 hover:to-violet-700 transition-all
                                   shadow-md shadow-indigo-500/25 hover:-translate-y-0.5
                                   flex items-center justify-center gap-2">
                        <i class="bi bi-check2-all text-base"></i>Update Password
                    </button>
                    <a href="<?php echo htmlspecialchars($dashboard_url); ?>"
                       class="px-5 py-3 rounded-xl text-sm font-semibold
                              text-slate-600 dark:text-slate-300
                              bg-slate-100 dark:bg-gray-800
                              hover:bg-slate-200 dark:hover:bg-gray-700 transition-all text-center">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
    function checkPwStr(v) {
        let s = 0;
        if (v.length >= 6) s++;
        if (v.length >= 12) s++;
        if (/[A-Z]/.test(v) && /[0-9]/.test(v)) s++;
        if (/[^A-Za-z0-9]/.test(v)) s++;
        return Math.min(s, 4);
    }
    const strCls = ['bg-red-400','bg-amber-400','bg-yellow-400','bg-emerald-400'];
    const strLbl = ['Weak','Fair','Good','Strong'];
    const strTxt = ['text-red-400','text-amber-400','text-yellow-500','text-emerald-400'];

    document.getElementById('cp-new')?.addEventListener('input', function() {
        const s = this.value.length ? checkPwStr(this.value) : 0;
        for (let i = 1; i <= 4; i++) {
            const b = document.getElementById('cps-' + i);
            if (b) b.className = 'strength-bar flex-1 ' + (this.value.length && i <= s ? strCls[s-1] : 'bg-slate-200 dark:bg-gray-700');
        }
        const t = document.getElementById('cps-text');
        if (t) {
            t.textContent = this.value.length && s ? 'Strength: ' + strLbl[s-1] : '';
            t.className = 'text-[10px] font-medium mt-1 ' + (this.value.length && s ? strTxt[s-1] : 'text-slate-400');
        }
    });

    function checkMatch() {
        const p = document.getElementById('cp-new').value;
        const c = document.getElementById('cp-confirm').value;
        const t = document.getElementById('cp-match');
        if (!c) { t.classList.add('hidden'); return; }
        t.classList.remove('hidden');
        if (p === c) {
            t.textContent = '✓ Passwords match';
            t.className = 'text-[10px] font-medium mt-1 text-emerald-500';
        } else {
            t.textContent = '✗ Passwords do not match';
            t.className = 'text-[10px] font-medium mt-1 text-red-400';
        }
    }
    document.getElementById('cp-confirm')?.addEventListener('input', checkMatch);

    document.getElementById('cp-form')?.addEventListener('submit', function(e) {
        const p = document.getElementById('cp-new').value;
        const c = document.getElementById('cp-confirm').value;
        if (p !== c) {
            e.preventDefault();
            this.classList.add('shake');
            setTimeout(() => this.classList.remove('shake'), 500);
        }
    });
    </script>
</body>
</html>
