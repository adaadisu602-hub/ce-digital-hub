<?php
/**
 * Standalone Login/Register/Reset Page
 * Also rendered inside the modal on landing page via AJAX for consistent logic
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    $role = $_SESSION['role'];
    header("Location: " . getBaseUrlPath() . "/dashboard/{$role}/dashboard.php");
    exit;
}

$error_msg  = '';
$lockout_sec = 0;

if (isset($_SESSION['login_lockout_until']) && $_SESSION['login_lockout_until'] > time()) {
    $lockout_sec = $_SESSION['login_lockout_until'] - time();
    $error_msg   = "Account portal locked. Try again in {$lockout_sec} seconds.";
} elseif (isset($_GET['timeout']) && $_GET['timeout'] == 1) {
    $error_msg = "Session expired due to inactivity. Please sign in again.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $lockout_sec <= 0) {
    unset($_SESSION['user_id'], $_SESSION['role'], $_SESSION['name']);
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error_msg = "Please enter both email and password.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && $user['status'] === 'inactive') {
                $error_msg = "Account is inactive. Contact administrator.";
            } elseif ($user && password_verify($password, $user['password_hash'])) {
                unset($_SESSION['login_attempts'], $_SESSION['login_lockout_until']);
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role']    = $user['role'];
                $_SESSION['name']    = $user['name'];
                $_SESSION['email']   = $user['email'];
                $role = $user['role'];
                header("Location: " . getBaseUrlPath() . "/dashboard/{$role}/dashboard.php");
                exit;
            } else {
                $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
                if ($_SESSION['login_attempts'] >= 5) {
                    $_SESSION['login_lockout_until'] = time() + 60;
                    $lockout_sec = 60;
                    $error_msg   = "Too many failed attempts. Locked for 60 seconds.";
                } else {
                    $remaining = 5 - $_SESSION['login_attempts'];
                    $error_msg = "Invalid credentials. {$remaining} attempt(s) remaining.";
                }
            }
        } catch (PDOException $e) {
            $error_msg = "Server error. Please try again.";
        }
    }
}
$base = getBaseUrlPath();
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In | CE Department Portal</title>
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
<body class="min-h-screen flex bg-slate-50 dark:bg-gray-950 text-slate-800 dark:text-slate-200">

    <!-- Left decorative panel (desktop) -->
    <div class="hidden lg:flex lg:w-1/2 relative overflow-hidden
                bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-950">
        <div class="absolute inset-0 opacity-20"
             style="background-image: radial-gradient(circle at 30% 50%, rgba(99,102,241,0.4) 0%, transparent 60%),
                                      radial-gradient(circle at 80% 20%, rgba(14,165,233,0.3) 0%, transparent 50%);"></div>
        <div class="absolute inset-0"
             style="background-image: linear-gradient(to right,#1e293b 1px,transparent 1px),
                                      linear-gradient(to bottom,#1e293b 1px,transparent 1px);
                    background-size: 3rem 3rem; opacity: 0.15;"></div>
        <div class="relative z-10 flex flex-col justify-center px-16 space-y-8">
            <div>
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 flex items-center justify-center shadow-2xl mb-6">
                    <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 17.25v1.007a3 3 0 01-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0115 18.257V17.25m6-12V15a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 15V5.25m18 0A2.25 2.25 0 0018.75 3H5.25A2.25 2.25 0 003 5.25m18 0V12a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 12V5.25"/>
                    </svg>
                </div>
                <h2 class="text-3xl font-extrabold text-white leading-tight">CE Department<br>Academic Portal</h2>
                <p class="text-slate-400 text-sm mt-3 font-light leading-relaxed max-w-xs">
                    Your gateway to courses, grades, attendance, and academic resources.
                </p>
            </div>
            <div class="space-y-3">
                <?php foreach (['Student portal — view grades & assignments', 'Faculty portal — manage courses & students', 'Admin portal — full system control'] as $feat): ?>
                <div class="flex items-center gap-3 text-sm text-slate-400">
                    <span class="w-5 h-5 rounded-full bg-indigo-500/20 border border-indigo-500/30 flex items-center justify-center shrink-0">
                        <i class="bi bi-check text-indigo-400 text-xs"></i>
                    </span>
                    <?php echo htmlspecialchars($feat); ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Right: Auth forms -->
    <div class="flex-1 flex items-center justify-center p-8">
        <div class="w-full max-w-md space-y-6">

            <!-- Top nav -->
            <div class="flex items-center justify-between">
                <a href="index.php" class="text-xs text-slate-400 dark:text-gray-500 hover:text-indigo-500 transition-colors">
                    <i class="bi bi-arrow-left mr-1"></i>Back to site
                </a>
                <button onclick="toggleTheme()" class="p-2 rounded-xl text-slate-400 hover:text-slate-700 dark:hover:text-yellow-300 hover:bg-slate-100 dark:hover:bg-gray-800 transition-all focus:outline-none">
                    <i class="bi bi-sun-fill text-sm hidden dark:block text-yellow-400"></i>
                    <i class="bi bi-moon-stars-fill text-sm block dark:hidden text-indigo-500"></i>
                </button>
            </div>

            <!-- Tab switcher -->
            <div class="flex gap-1 p-1 bg-slate-100 dark:bg-gray-800 rounded-2xl">
                <button type="button" id="tab-login-btn"
                        class="flex-1 py-2 rounded-xl text-xs font-semibold transition-all
                               bg-white dark:bg-gray-700 text-slate-800 dark:text-slate-200 shadow-sm"
                        onclick="switchTab('login')">Sign In</button>
                <button type="button" id="tab-register-btn"
                        class="flex-1 py-2 rounded-xl text-xs font-semibold transition-all text-slate-500 dark:text-gray-400"
                        onclick="switchTab('register')">Create Account</button>
            </div>

            <!-- ── LOGIN FORM ── -->
            <div id="panel-login" class="space-y-5">
                <div>
                    <h1 class="text-xl font-bold text-slate-900 dark:text-white">Welcome back</h1>
                    <p class="text-xs text-slate-500 dark:text-gray-400 mt-0.5 font-light">Sign in to your academic portal account.</p>
                </div>

                <?php if (!empty($error_msg)): ?>
                <div class="flex items-start gap-3 p-4 rounded-2xl text-xs
                            <?php echo $lockout_sec > 0
                                ? 'bg-amber-50 dark:bg-amber-900/20 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-700/40'
                                : 'bg-red-50 dark:bg-red-900/20 text-red-700 dark:text-red-300 border border-red-200 dark:border-red-700/40'; ?>">
                    <i class="bi <?php echo $lockout_sec > 0 ? 'bi-clock-fill' : 'bi-exclamation-triangle-fill'; ?> text-sm shrink-0 mt-0.5"></i>
                    <span class="font-light leading-relaxed"><?php echo htmlspecialchars($error_msg); ?></span>
                </div>
                <?php endif; ?>

                <form action="login.php" method="POST" id="login-form" class="space-y-4" novalidate>
                    <div class="space-y-1.5">
                        <label class="block text-[10px] font-bold text-slate-500 dark:text-gray-400 uppercase tracking-wider">Email Address</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                                <i class="bi bi-envelope-fill text-xs"></i>
                            </span>
                            <input type="email" name="email" required placeholder="yourname@ce.edu"
                                   <?php echo $lockout_sec > 0 ? 'disabled' : ''; ?>
                                   class="w-full pl-9 pr-4 py-3 rounded-xl border text-xs font-light
                                          bg-slate-50 dark:bg-gray-800 border-slate-200 dark:border-gray-700
                                          text-slate-800 dark:text-slate-200 placeholder-slate-400 dark:placeholder-gray-500
                                          focus:outline-none focus:border-indigo-400 dark:focus:border-indigo-500
                                          focus:ring-2 focus:ring-indigo-500/20 transition-all
                                          disabled:opacity-50 disabled:cursor-not-allowed">
                        </div>
                    </div>
                    <div class="space-y-1.5">
                        <div class="flex justify-between items-center">
                            <label class="block text-[10px] font-bold text-slate-500 dark:text-gray-400 uppercase tracking-wider">Password</label>
                            <button type="button" onclick="switchTab('forgot')"
                                    class="text-[10px] text-indigo-500 dark:text-indigo-400 hover:underline font-semibold focus:outline-none">
                                Forgot password?
                            </button>
                        </div>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                                <i class="bi bi-lock-fill text-xs"></i>
                            </span>
                            <input type="password" name="password" id="login-pass" required placeholder="••••••••"
                                   <?php echo $lockout_sec > 0 ? 'disabled' : ''; ?>
                                   class="w-full pl-9 pr-12 py-3 rounded-xl border text-xs font-light
                                          bg-slate-50 dark:bg-gray-800 border-slate-200 dark:border-gray-700
                                          text-slate-800 dark:text-slate-200 placeholder-slate-400 dark:placeholder-gray-500
                                          focus:outline-none focus:border-indigo-400 dark:focus:border-indigo-500
                                          focus:ring-2 focus:ring-indigo-500/20 transition-all
                                          disabled:opacity-50 disabled:cursor-not-allowed">
                            <button type="button" id="toggle-login-pass"
                                    class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 dark:text-gray-500 hover:text-slate-600 transition-colors">
                                <i class="bi bi-eye text-sm" id="toggle-login-icon"></i>
                            </button>
                        </div>
                    </div>
                    <button type="submit" <?php echo $lockout_sec > 0 ? 'disabled' : ''; ?>
                            class="w-full py-3 rounded-xl text-sm font-semibold text-white
                                   bg-gradient-to-r from-indigo-500 to-violet-600
                                   hover:from-indigo-600 hover:to-violet-700 transition-all
                                   shadow-md shadow-indigo-500/25 hover:-translate-y-0.5
                                   flex items-center justify-center gap-2 disabled:opacity-60 disabled:cursor-not-allowed disabled:transform-none">
                        <i class="bi bi-box-arrow-in-right text-base"></i>Sign In
                    </button>
                </form>
            </div>

            <!-- ── REGISTER FORM ── -->
            <div id="panel-register" class="space-y-5 hidden">
                <div>
                    <h1 class="text-xl font-bold text-slate-900 dark:text-white">Create account</h1>
                    <p class="text-xs text-slate-500 dark:text-gray-400 mt-0.5 font-light">
                        Student self-registration. Faculty/Admin accounts are created by admins only.
                    </p>
                </div>
                <div id="register-alert" class="hidden"></div>
                <form id="register-form" class="space-y-4" novalidate>
                    <div class="space-y-1.5">
                        <label class="block text-[10px] font-bold text-slate-500 dark:text-gray-400 uppercase tracking-wider">Full Name</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none"><i class="bi bi-person-fill text-xs"></i></span>
                            <input type="text" name="name" id="reg-name" required placeholder="Your full name"
                                   class="w-full pl-9 pr-4 py-3 rounded-xl border text-xs font-light bg-slate-50 dark:bg-gray-800 border-slate-200 dark:border-gray-700 text-slate-800 dark:text-slate-200 placeholder-slate-400 dark:placeholder-gray-500 focus:outline-none focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 transition-all">
                        </div>
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-[10px] font-bold text-slate-500 dark:text-gray-400 uppercase tracking-wider">Email Address</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none"><i class="bi bi-envelope-fill text-xs"></i></span>
                            <input type="email" name="email" id="reg-email" required placeholder="yourname@ce.edu"
                                   class="w-full pl-9 pr-4 py-3 rounded-xl border text-xs font-light bg-slate-50 dark:bg-gray-800 border-slate-200 dark:border-gray-700 text-slate-800 dark:text-slate-200 placeholder-slate-400 dark:placeholder-gray-500 focus:outline-none focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 transition-all">
                        </div>
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-[10px] font-bold text-slate-500 dark:text-gray-400 uppercase tracking-wider">Password</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none"><i class="bi bi-lock-fill text-xs"></i></span>
                            <input type="password" name="password" id="reg-pass" required placeholder="Min. 8 characters"
                                   class="w-full pl-9 pr-4 py-3 rounded-xl border text-xs font-light bg-slate-50 dark:bg-gray-800 border-slate-200 dark:border-gray-700 text-slate-800 dark:text-slate-200 placeholder-slate-400 dark:placeholder-gray-500 focus:outline-none focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 transition-all">
                        </div>
                        <div class="flex gap-1 mt-1">
                            <div class="strength-bar flex-1 bg-slate-200 dark:bg-gray-700" id="rstr-1"></div>
                            <div class="strength-bar flex-1 bg-slate-200 dark:bg-gray-700" id="rstr-2"></div>
                            <div class="strength-bar flex-1 bg-slate-200 dark:bg-gray-700" id="rstr-3"></div>
                            <div class="strength-bar flex-1 bg-slate-200 dark:bg-gray-700" id="rstr-4"></div>
                        </div>
                        <p id="reg-strength-text" class="text-[10px] text-slate-400 font-light"></p>
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-[10px] font-bold text-slate-500 dark:text-gray-400 uppercase tracking-wider">Confirm Password</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none"><i class="bi bi-shield-lock-fill text-xs"></i></span>
                            <input type="password" name="confirm_password" id="reg-confirm" required placeholder="Repeat password"
                                   class="w-full pl-9 pr-4 py-3 rounded-xl border text-xs font-light bg-slate-50 dark:bg-gray-800 border-slate-200 dark:border-gray-700 text-slate-800 dark:text-slate-200 placeholder-slate-400 dark:placeholder-gray-500 focus:outline-none focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 transition-all">
                        </div>
                    </div>
                    <button type="submit"
                            class="w-full py-3 rounded-xl text-sm font-semibold text-white
                                   bg-gradient-to-r from-indigo-500 to-violet-600 hover:from-indigo-600 hover:to-violet-700
                                   transition-all shadow-md shadow-indigo-500/25 hover:-translate-y-0.5
                                   flex items-center justify-center gap-2">
                        <i class="bi bi-person-plus-fill text-base"></i>Create Account
                    </button>
                </form>
            </div>

            <!-- ── FORGOT PASSWORD FORM ── -->
            <div id="panel-forgot" class="space-y-5 hidden">
                <div>
                    <h1 class="text-xl font-bold text-slate-900 dark:text-white">Forgot password?</h1>
                    <p class="text-xs text-slate-500 dark:text-gray-400 mt-0.5 font-light">Enter your email and we'll send a reset link.</p>
                </div>
                <div id="forgot-alert" class="hidden"></div>
                <form id="forgot-form" class="space-y-4">
                    <div class="space-y-1.5">
                        <label class="block text-[10px] font-bold text-slate-500 dark:text-gray-400 uppercase tracking-wider">Email Address</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none"><i class="bi bi-envelope-fill text-xs"></i></span>
                            <input type="email" name="email" id="forgot-email" required placeholder="yourname@ce.edu"
                                   class="w-full pl-9 pr-4 py-3 rounded-xl border text-xs font-light bg-slate-50 dark:bg-gray-800 border-slate-200 dark:border-gray-700 text-slate-800 dark:text-slate-200 placeholder-slate-400 dark:placeholder-gray-500 focus:outline-none focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 transition-all">
                        </div>
                    </div>
                    <button type="submit"
                            class="w-full py-3 rounded-xl text-sm font-semibold text-white
                                   bg-gradient-to-r from-indigo-500 to-violet-600 hover:from-indigo-600 hover:to-violet-700
                                   transition-all shadow-md shadow-indigo-500/25 hover:-translate-y-0.5
                                   flex items-center justify-center gap-2">
                        <i class="bi bi-send-fill text-base"></i>Send Reset Link
                    </button>
                    <button type="button" onclick="switchTab('login')"
                            class="w-full py-2.5 rounded-xl text-xs font-semibold text-slate-500 dark:text-gray-400
                                   bg-slate-100 dark:bg-gray-800 hover:bg-slate-200 dark:hover:bg-gray-700 transition-all">
                        <i class="bi bi-arrow-left mr-1"></i>Back to Sign In
                    </button>
                </form>
            </div>

        </div>
    </div>

    <script>
    function toggleTheme() {
        const isDark = document.documentElement.classList.toggle('dark');
        localStorage.setItem('theme', isDark ? 'dark' : 'light');
    }

    function switchTab(tab) {
        ['login','register','forgot'].forEach(p => {
            document.getElementById('panel-' + p).classList.add('hidden');
        });
        document.getElementById('panel-' + tab).classList.remove('hidden');

        // Tab button states
        ['login','register'].forEach(t => {
            const btn = document.getElementById('tab-' + t + '-btn');
            if (!btn) return;
            if (t === tab) {
                btn.classList.add('bg-white', 'dark:bg-gray-700', 'text-slate-800', 'dark:text-slate-200', 'shadow-sm');
                btn.classList.remove('text-slate-500', 'dark:text-gray-400');
            } else {
                btn.classList.remove('bg-white', 'dark:bg-gray-700', 'text-slate-800', 'dark:text-slate-200', 'shadow-sm');
                btn.classList.add('text-slate-500', 'dark:text-gray-400');
            }
        });
    }

    // Password visibility toggle
    document.getElementById('toggle-login-pass')?.addEventListener('click', function() {
        const inp = document.getElementById('login-pass');
        const icon = document.getElementById('toggle-login-icon');
        inp.type = inp.type === 'password' ? 'text' : 'password';
        icon.className = inp.type === 'password' ? 'bi bi-eye text-sm' : 'bi bi-eye-slash text-sm';
    });

    // Strength checker
    function checkPwStrength(val) {
        let s = 0;
        if (val.length >= 8) s++;
        if (val.length >= 12) s++;
        if (/[A-Z]/.test(val) && /[0-9]/.test(val)) s++;
        if (/[^A-Za-z0-9]/.test(val)) s++;
        return Math.min(s, 4);
    }
    const strLevels = [
        { cls: 'bg-red-400', label: 'Weak', lc: 'text-red-400' },
        { cls: 'bg-amber-400', label: 'Fair', lc: 'text-amber-400' },
        { cls: 'bg-yellow-400', label: 'Good', lc: 'text-yellow-500' },
        { cls: 'bg-emerald-400', label: 'Strong', lc: 'text-emerald-500' },
    ];
    function updateStrength(inputId, barPrefix, textId) {
        const inp = document.getElementById(inputId);
        if (!inp) return;
        inp.addEventListener('input', function() {
            const s = this.value.length > 0 ? checkPwStrength(this.value) : 0;
            for (let i = 1; i <= 4; i++) {
                const b = document.getElementById(barPrefix + i);
                if (!b) continue;
                b.className = 'strength-bar flex-1 ' + (this.value.length > 0 && i <= s ? strLevels[s-1].cls : 'bg-slate-200 dark:bg-gray-700');
            }
            const t = document.getElementById(textId);
            if (t) {
                t.textContent = this.value.length > 0 && s > 0 ? 'Strength: ' + strLevels[s-1].label : '';
                t.className = 'text-[10px] font-medium ' + (this.value.length > 0 && s > 0 ? strLevels[s-1].lc : 'text-slate-400');
            }
        });
    }
    updateStrength('reg-pass', 'rstr-', 'reg-strength-text');

    function showAlert(containerId, type, msg) {
        const el = document.getElementById(containerId);
        if (!el) return;
        const isSuccess = type === 'success';
        el.className = 'flex items-start gap-3 p-4 rounded-2xl text-xs ' +
            (isSuccess
                ? 'bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-700/40'
                : 'bg-red-50 dark:bg-red-900/20 text-red-700 dark:text-red-300 border border-red-200 dark:border-red-700/40');
        el.innerHTML = `<i class="bi ${isSuccess ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill'} text-sm shrink-0"></i><span class="font-light leading-relaxed">${msg}</span>`;
    }

    // Register form AJAX
    document.getElementById('register-form')?.addEventListener('submit', async function(e) {
        e.preventDefault();
        const btn = this.querySelector('button[type="submit"]');
        btn.disabled = true;
        btn.innerHTML = '<span class="inline-block w-3 h-3 border-2 border-white/30 border-t-white rounded-full animate-spin mr-1.5"></span>Creating...';
        const fd = new FormData(this);
        fd.append('action', 'register');
        try {
            const res = await fetch('<?php echo $base; ?>/api/auth-action.php', { method: 'POST', body: fd });
            const data = await res.json();
            if (data.success) {
                showAlert('register-alert', 'success', data.message || 'Account created!');
                setTimeout(() => { window.location.href = data.redirect; }, 1000);
            } else {
                showAlert('register-alert', 'error', data.message);
                this.classList.add('shake'); setTimeout(() => this.classList.remove('shake'), 500);
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-person-plus-fill text-base"></i>Create Account';
            }
        } catch { showAlert('register-alert', 'error', 'Network error. Please try again.'); btn.disabled = false; btn.innerHTML = '<i class="bi bi-person-plus-fill text-base"></i>Create Account'; }
    });

    // Forgot password AJAX
    document.getElementById('forgot-form')?.addEventListener('submit', async function(e) {
        e.preventDefault();
        const btn = this.querySelector('button[type="submit"]');
        btn.disabled = true;
        btn.innerHTML = '<span class="inline-block w-3 h-3 border-2 border-white/30 border-t-white rounded-full animate-spin mr-1.5"></span>Sending...';
        const fd = new FormData(this);
        fd.append('action', 'forgot_password');
        try {
            const res = await fetch('<?php echo $base; ?>/api/auth-action.php', { method: 'POST', body: fd });
            const data = await res.json();
            let msg = data.message;
            if (data.dev_mode && data.reset_link) {
                msg += `<br><br><strong>Dev Reset Link:</strong><br><a href="${data.reset_link}" class="underline break-all">${data.reset_link}</a>`;
            }
            showAlert('forgot-alert', data.success ? 'success' : 'error', msg);
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-send-fill text-base"></i>Send Reset Link';
        } catch { showAlert('forgot-alert', 'error', 'Network error.'); btn.disabled = false; btn.innerHTML = '<i class="bi bi-send-fill text-base"></i>Send Reset Link'; }
    });
    </script>
</body>
</html>
