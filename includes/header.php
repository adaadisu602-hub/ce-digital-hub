<?php
/**
 * Consolidated Scrolling Landing Page Header Template
 */
require_once __DIR__ . '/db.php';
$site_title = getSiteContent($pdo, 'home', 'hero_title', 'Computer Engineering Department');

// Fetch dynamic branding configurations
$accent_color = '#4F46E5';
$banner_text = '';
try {
    $settings_check = $pdo->query("SHOW TABLES LIKE 'settings'")->fetch();
    if ($settings_check) {
        $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1");
        
        $stmt->execute(['theme_accent_color']);
        $db_color = $stmt->fetchColumn();
        if ($db_color) {
            $accent_color = $db_color;
        }

        $stmt->execute(['banner_text']);
        $db_banner = $stmt->fetchColumn();
        if ($db_banner) {
            $banner_text = $db_banner;
        }
    }
} catch (PDOException $e) {
    // Ignore
}
?>
<!DOCTYPE html>
<html lang="en" class="<?php echo isset($_GET['instant']) ? '' : 'scroll-smooth'; ?> bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Official website of the Computer Engineering Department. Pioneering computing innovation and structural academic excellence.">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) . " | " . htmlspecialchars($site_title) : htmlspecialchars($site_title); ?></title>
    
    <!-- Theme Bootstrapper (Inline to prevent Flash of Wrong Theme) -->
    <script>
        // Landing page is always dark — ignore user preference
        var isLandingPage = <?php echo (isset($page_title) && $page_title === 'Home') ? 'true' : 'false'; ?>;

        if (isLandingPage) {
            document.documentElement.classList.add('dark');
        } else if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }

        function toggleTheme() {
            if (isLandingPage) return; // theme toggle disabled on landing page
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.theme = isDark ? 'dark' : 'light';
            window.dispatchEvent(new CustomEvent('theme-changed', { detail: { theme: isDark ? 'dark' : 'light' } }));
        }
    </script>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: '<?php echo htmlspecialchars($accent_color); ?>',     /* Dynamic Theme Accent */
                        primaryHover: '<?php echo htmlspecialchars($accent_color); ?>d9',
                        success: '#10B981',
                        warning: '#F59E0B',
                        danger: '#EF4444',
                        darkBg: '#0F172A',
                        slateCard: '#1E293B'
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        poppins: ['Poppins', 'sans-serif']
                    }
                }
            }
        }
    </script>
    
    <!-- Bootstrap 5 CSS (Icons, Modals, Toasts ONLY) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    
    <!-- Google Fonts: Inter & Poppins -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">

    <!-- AOS (Animate On Scroll) Library CSS -->
    <?php if (!isset($_GET['instant'])): ?>
        <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <?php endif; ?>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <style>
        /* Custom scrollbar */
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
        html.dark ::-webkit-scrollbar-track { background: #0f172a; }
        html.dark ::-webkit-scrollbar-thumb { background: #334155; }
        html.dark ::-webkit-scrollbar-thumb:hover { background: #475569; }

        /* Faculty cards: show overlay on tap (touch-active) as well as hover */
        .group.touch-active .translate-y-\[70\%\] { transform: translateY(0) !important; }
        .group.touch-active .opacity-0 { opacity: 1 !important; }

        /* Prevent horizontal overflow globally */
        body { overflow-x: hidden; }

        /* Tables scroll horizontally on mobile */
        .table-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }

        /* Hero heading: smaller on very small phones */
        @media (max-width: 380px) {
            .font-poppins.text-4xl { font-size: 1.75rem !important; }
        }

        /* Contact section: stack columns on mobile */
        @media (max-width: 767px) {
            #contact .grid.grid-cols-1.lg\\:grid-cols-12 > div { grid-column: span 12 / span 12 !important; }
        }

        /* Glassmorphism custom styling utilities */
        .glass-card {
            background: rgba(30, 41, 59, 0.45);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.06);
        }
        /* Light mode override — solid white card so text is readable */
        html:not(.dark) .glass-card {
            background: #ffffff;
            backdrop-filter: none;
            -webkit-backdrop-filter: none;
            border: 1px solid #e2e8f0;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
        }
        .glass-nav {
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
        }
        
        /* Smooth transition on background and text colors for theme changes */
        *, *::before, *::after {
            transition-property: background-color, border-color, text-decoration-color, fill, stroke, color;
            transition-duration: 300ms;
            transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        /* Floating labels inputs style */
        .floating-group {
            position: relative;
        }
        .floating-input:focus ~ .floating-label,
        .floating-input:not(:placeholder-shown) ~ .floating-label {
            top: -0.5rem;
            left: 0.75rem;
            font-size: 0.75rem;
            color: <?php echo htmlspecialchars($accent_color); ?>;
            background-color: #1e293b;
            padding: 0 0.25rem;
        }
        html.dark .floating-input:focus ~ .floating-label,
        html.dark .floating-input:not(:placeholder-shown) ~ .floating-label {
            background-color: #1e293b;
        }
        .floating-label {
            position: absolute;
            left: 1rem;
            top: 0.875rem;
            transition: 0.2s ease all;
            pointer-events: none;
            color: #94a3b8;
        }
    </style>
</head>
<body class="font-sans text-slate-700 bg-white dark:text-slate-300 dark:bg-slate-950 overflow-x-hidden">
    
    <?php if (!empty($banner_text)): ?>
        <div id="site-banner" class="bg-primary text-white text-center py-2 px-4 text-[10px] sm:text-xs font-semibold tracking-wide shadow-md z-50 fixed top-0 left-0 w-full">
            <i class="bi bi-megaphone-fill mr-2"></i> <?php echo htmlspecialchars($banner_text); ?>
        </div>
        <!-- Push content down by banner height -->
        <div class="h-[36px]"></div>
    <?php endif; ?>
    
    <!-- Fixed/Sticky Navigation Bar -->
    <nav id="main-navbar" class="fixed <?php echo !empty($banner_text) ? 'top-[36px]' : 'top-0'; ?> left-0 w-full z-40 transition-all duration-300 bg-transparent border-b border-transparent py-4">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center">
                <!-- Branding / Logo -->
                <div class="flex items-center">
                    <a href="index.php#home" class="flex items-center gap-3 group">
                        <div class="w-10 h-10 rounded-xl overflow-hidden shadow-md transform group-hover:scale-105 transition-transform duration-300">
                            <img src="<?php echo getBaseUrlPath(); ?>/public/assets/images/logo.jpg.png" alt="CE Dept Logo" class="w-full h-full object-contain">
                        </div>
                        <div class="flex flex-col">
                            <span class="text-base sm:text-lg font-extrabold tracking-tight text-slate-800 dark:text-white group-hover:text-primary transition-colors duration-300 font-poppins">COMP ENG</span>
                            <span class="text-[9px] uppercase font-bold tracking-widest text-slate-500 dark:text-slate-500 -mt-1.5">Department</span>
                        </div>
                    </a>
                </div>

                <!-- Desktop Navigation Menu -->
                <div class="hidden md:flex items-center space-x-6 lg:space-x-8">
                    <a href="index.php#home" class="nav-link text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 hover:text-primary dark:hover:text-white transition-colors">Home</a>
                    <a href="index.php#about" class="nav-link text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 hover:text-primary dark:hover:text-white transition-colors">About</a>
                    <a href="index.php#programs" class="nav-link text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 hover:text-primary dark:hover:text-white transition-colors">Programs</a>
                    <a href="index.php#faculty" class="nav-link text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 hover:text-primary dark:hover:text-white transition-colors">Faculty</a>
                    <a href="index.php#gallery" class="nav-link text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 hover:text-primary dark:hover:text-white transition-colors">Gallery</a>
                    <a href="index.php#events" class="nav-link text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 hover:text-primary dark:hover:text-white transition-colors">Events</a>
                    <a href="index.php#contact" class="nav-link text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 hover:text-primary dark:hover:text-white transition-colors">Contact</a>
                </div>

                <!-- Portal Action -->
                <div class="hidden md:flex items-center gap-4">
                    <?php if (!isset($page_title) || $page_title !== 'Home'): ?>
                    <button type="button" onclick="toggleTheme()" class="p-2 rounded-xl text-slate-600 dark:text-slate-400 hover:text-primary dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800/40 transition-all flex items-center justify-center focus:outline-none" aria-label="Toggle Theme">
                        <i class="bi bi-sun-fill text-lg hidden dark:block text-yellow-400 transition-transform duration-500" id="nav-sun-icon"></i>
                        <i class="bi bi-moon-stars-fill text-lg block dark:hidden text-indigo-500 transition-transform duration-500" id="nav-moon-icon"></i>
                    </button>
                    <?php endif; ?>
                    <button type="button" onclick="openAuthModal('login')" class="btn-hover-fuchsia px-5 py-2 rounded-full text-xs font-bold text-white bg-gradient-to-r from-emerald-500 to-green-500 hover:brightness-110 transition-all transform hover:scale-[1.03] shadow-md shadow-emerald-500/20">JOIN NOW</button>
                </div>

                <!-- Mobile Hamburger Menu Button -->
                <div class="flex items-center md:hidden">
                    <button type="button" id="mobile-menu-toggle-btn" class="inline-flex items-center justify-center p-2 rounded-lg text-slate-600 dark:text-slate-400 hover:text-primary dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800/50 focus:outline-none transition-all" aria-expanded="false">
                        <span class="sr-only">Open main menu</span>
                        <i class="bi bi-list text-2xl" id="hamburger-icon"></i>
                        <i class="bi bi-x-lg text-xl hidden" id="x-icon"></i>
                    </button>
                </div>
            </div>
        </div>
    </nav>

    <!-- Mobile Full-Screen Glassmorphic Overlay Menu -->
    <div class="fixed inset-0 z-35 bg-white/95 dark:bg-slate-950/80 backdrop-blur-2xl hidden flex-col justify-center items-center space-y-6 md:hidden transition-all duration-300" id="mobile-overlay-menu">
        <a href="index.php#home" class="mobile-nav-link text-lg font-bold tracking-wider text-slate-700 dark:text-slate-300 hover:text-primary dark:hover:text-white transition-colors">Home</a>
        <a href="index.php#about" class="mobile-nav-link text-lg font-bold tracking-wider text-slate-700 dark:text-slate-300 hover:text-primary dark:hover:text-white transition-colors">About</a>
        <a href="index.php#programs" class="mobile-nav-link text-lg font-bold tracking-wider text-slate-700 dark:text-slate-300 hover:text-primary dark:hover:text-white transition-colors">Programs</a>
        <a href="index.php#faculty" class="mobile-nav-link text-lg font-bold tracking-wider text-slate-700 dark:text-slate-300 hover:text-primary dark:hover:text-white transition-colors">Faculty</a>
        <a href="index.php#gallery" class="mobile-nav-link text-lg font-bold tracking-wider text-slate-700 dark:text-slate-300 hover:text-primary dark:hover:text-white transition-colors">Gallery</a>
        <a href="index.php#events" class="mobile-nav-link text-lg font-bold tracking-wider text-slate-700 dark:text-slate-300 hover:text-primary dark:hover:text-white transition-colors">Events</a>
        <a href="index.php#contact" class="mobile-nav-link text-lg font-bold tracking-wider text-slate-700 dark:text-slate-300 hover:text-primary dark:hover:text-white transition-colors">Contact</a>
        <?php if (!isset($page_title) || $page_title !== 'Home'): ?>
        <button type="button" onclick="toggleTheme()" class="flex items-center justify-center gap-2 px-6 py-2.5 rounded-full border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-300 text-xs font-bold uppercase tracking-wider bg-slate-100 dark:bg-slate-900/30 w-48 hover:text-primary dark:hover:text-white focus:outline-none" aria-label="Toggle Theme">
            <span class="dark:hidden flex items-center gap-2"><i class="bi bi-moon-fill text-indigo-500"></i> Dark Mode</span>
            <span class="hidden dark:flex items-center gap-2"><i class="bi bi-sun-fill text-yellow-400"></i> Light Mode</span>
        </button>
        <?php endif; ?>
        <button type="button" onclick="openAuthModal('login')" class="btn-hover-fuchsia px-8 py-3 rounded-full text-sm font-bold text-white bg-gradient-to-r from-indigo-500 to-sky-500 hover:brightness-110 transition-all shadow-md shadow-indigo-500/20 w-48 text-center">Portal Login</button>
    </div>

    <!-- Mobile Nav toggler script -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const toggleBtn = document.getElementById('mobile-menu-toggle-btn');
            const overlayMenu = document.getElementById('mobile-overlay-menu');
            const hamburgerIcon = document.getElementById('hamburger-icon');
            const xIcon = document.getElementById('x-icon');

            if(toggleBtn && overlayMenu) {
                function toggleOverlay() {
                    const isOpen = overlayMenu.classList.contains('hidden');
                    if (isOpen) {
                        overlayMenu.classList.remove('hidden');
                        overlayMenu.classList.add('flex');
                        hamburgerIcon.classList.add('hidden');
                        xIcon.classList.remove('hidden');
                        document.body.classList.add('overflow-hidden');
                    } else {
                        overlayMenu.classList.add('hidden');
                        overlayMenu.classList.remove('flex');
                        hamburgerIcon.classList.remove('hidden');
                        xIcon.classList.add('hidden');
                        document.body.classList.remove('overflow-hidden');
                    }
                }

                toggleBtn.addEventListener('click', toggleOverlay);
                
                // Close menu when mobile links are clicked
                const mobileLinks = document.querySelectorAll('.mobile-nav-link');
                mobileLinks.forEach(link => {
                    link.addEventListener('click', () => {
                        overlayMenu.classList.add('hidden');
                        overlayMenu.classList.remove('flex');
                        hamburgerIcon.classList.remove('hidden');
                        xIcon.classList.add('hidden');
                        document.body.classList.remove('overflow-hidden');
                    });
                });
            }
        });
    </script>

    <!-- ═══════════════════════════════════════════════════════════
         AUTH MODAL — Login / Register / Forgot Password
         Opens over the landing page with glassmorphism backdrop.
         Fully responsive: centered card on desktop, fullscreen on mobile.
         ═══════════════════════════════════════════════════════════ -->
    <div id="auth-modal-overlay"
         class="fixed inset-0 z-[9999] hidden items-center justify-center p-4
                bg-slate-950/70 backdrop-blur-md"
         role="dialog" aria-modal="true" aria-label="Authentication">

        <!-- Modal Card -->
        <div id="auth-modal-card"
             class="relative w-full max-w-md max-h-[90vh] overflow-y-auto
                    bg-slate-900/95 backdrop-blur-xl
                    border border-slate-700/50 rounded-3xl shadow-2xl
                    md:rounded-3xl rounded-none md:max-h-[90vh] max-h-screen
                    transform transition-all duration-300 scale-95 opacity-0"
             id="auth-modal-card">

            <!-- Close button -->
            <button type="button" onclick="closeAuthModal()"
                    class="absolute top-4 right-4 z-10 w-8 h-8 rounded-xl
                           bg-slate-800/80 text-slate-400 hover:text-white hover:bg-slate-700
                           flex items-center justify-center transition-all focus:outline-none"
                    aria-label="Close modal">
                <i class="bi bi-x-lg text-xs"></i>
            </button>

            <div class="p-7 space-y-6">

                <!-- Brand header -->
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl overflow-hidden shadow-lg shrink-0">
                        <img src="<?php echo getBaseUrlPath(); ?>/public/assets/images/logo.jpg.png" alt="CE Dept Logo" class="w-full h-full object-contain">
                    </div>
                    <div>
                        <span class="text-sm font-extrabold text-white tracking-tight">CE Department Portal</span>
                        <span class="block text-[10px] text-slate-500 font-light">Academic Management System</span>
                    </div>
                </div>

                <!-- Tab switcher (Login / Register) -->
                <div id="auth-tab-bar" class="flex gap-1 p-1 bg-slate-800/60 rounded-2xl">
                    <button type="button" id="modal-tab-login"
                            onclick="switchModalPanel('login')"
                            class="flex-1 py-2 rounded-xl text-xs font-semibold transition-all
                                   bg-slate-700 text-white shadow-sm">
                        Sign In
                    </button>
                    <button type="button" id="modal-tab-register"
                            onclick="switchModalPanel('register')"
                            class="flex-1 py-2 rounded-xl text-xs font-semibold transition-all
                                   text-slate-400 hover:text-slate-200">
                        Create Account
                    </button>
                </div>

                <!-- ── LOGIN PANEL ── -->
                <div id="modal-panel-login" class="space-y-4">
                    <div>
                        <h2 class="text-lg font-bold text-white">Welcome back</h2>
                        <p class="text-xs text-slate-400 font-light mt-0.5">Sign in to your academic portal.</p>
                    </div>
                    <div id="modal-login-alert" class="hidden"></div>
                    <form id="modal-login-form" class="space-y-4" novalidate>
                        <div class="space-y-1.5">
                            <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Email Address</label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-500 pointer-events-none">
                                    <i class="bi bi-envelope-fill text-xs"></i>
                                </span>
                                <input type="email" name="email" required placeholder="yourname@ce.edu"
                                       class="w-full pl-9 pr-4 py-3 rounded-xl border text-xs font-light
                                              bg-slate-800/70 border-slate-700 text-slate-200
                                              placeholder-slate-500
                                              focus:outline-none focus:border-indigo-500
                                              focus:ring-2 focus:ring-indigo-500/25 transition-all">
                            </div>
                        </div>
                        <div class="space-y-1.5">
                            <div class="flex justify-between items-center">
                                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Password</label>
                                <button type="button" onclick="switchModalPanel('forgot')"
                                        class="text-[10px] text-indigo-400 hover:text-indigo-300 font-semibold focus:outline-none transition-colors">
                                    Forgot password?
                                </button>
                            </div>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-500 pointer-events-none">
                                    <i class="bi bi-lock-fill text-xs"></i>
                                </span>
                                <input type="password" name="password" id="modal-login-pass" required placeholder="••••••••"
                                       class="w-full pl-9 pr-12 py-3 rounded-xl border text-xs font-light
                                              bg-slate-800/70 border-slate-700 text-slate-200
                                              placeholder-slate-500
                                              focus:outline-none focus:border-indigo-500
                                              focus:ring-2 focus:ring-indigo-500/25 transition-all">
                                <button type="button" id="modal-toggle-pass"
                                        class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-500 hover:text-slate-300 transition-colors">
                                    <i class="bi bi-eye text-sm" id="modal-toggle-icon"></i>
                                </button>
                            </div>
                        </div>
                        <button type="submit"
                                class="w-full py-3 rounded-xl text-sm font-semibold text-white
                                       hover:-translate-y-0.5 transition-all overflow-hidden relative
                                       flex items-center justify-center gap-2"
                                style="background: #16a34a;
                                       box-shadow: 0 4px 15px rgba(22,163,74,0.4);">
                            <span class="absolute inset-0 pointer-events-none" style="background: linear-gradient(135deg, #22c55e 0%, #22c55e 33%, #eab308 33%, #eab308 66%, #ef4444 66%, #ef4444 100%); clip-path: ellipse(120% 100% at 50% 0%);"></span>
                            <span class="absolute inset-0 pointer-events-none" style="background: linear-gradient(135deg, #16a34a 0%, #16a34a 33%, #ca8a04 33%, #ca8a04 66%, #dc2626 66%, #dc2626 100%); clip-path: ellipse(110% 85% at 50% 100%); opacity: 0.5;"></span>
                            <span class="relative z-10 flex items-center gap-2">
                                <i class="bi bi-box-arrow-in-right text-base"></i>Sign In
                            </span>
                        </button>
                    </form>
                </div>

                <!-- ── REGISTER PANEL ── -->
                <div id="modal-panel-register" class="space-y-4 hidden">
                    <div>
                        <h2 class="text-lg font-bold text-white">Create account</h2>
                        <p class="text-xs text-slate-400 font-light mt-0.5">
                            Student self-registration. Faculty/Admin accounts via admin panel only.
                        </p>
                    </div>

                    <!-- Step indicator -->
                    <div class="flex items-center gap-2">
                        <div class="flex items-center gap-1.5">
                            <div id="reg-step-dot-1" class="w-7 h-7 rounded-full flex items-center justify-center text-[10px] font-bold transition-all" style="background:#22c55e; color:#fff;">1</div>
                            <span id="reg-step-lbl-1" class="text-[10px] font-semibold" style="color:#22c55e;">Your Info</span>
                        </div>
                        <div class="flex-1 h-0.5 rounded" id="reg-step-line" style="background:#334155;"></div>
                        <div class="flex items-center gap-1.5">
                            <div id="reg-step-dot-2" class="w-7 h-7 rounded-full flex items-center justify-center text-[10px] font-bold transition-all" style="background:#334155; color:#94a3b8;">2</div>
                            <span id="reg-step-lbl-2" class="text-[10px] font-semibold text-slate-500">Password</span>
                        </div>
                    </div>

                    <div id="modal-register-alert" class="hidden"></div>

                    <form id="modal-register-form" novalidate>

                        <!-- STEP 1: Name & Email -->
                        <div id="reg-step-1" class="space-y-3">
                            <div class="space-y-1.5">
                                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Full Name</label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-500 pointer-events-none"><i class="bi bi-person-fill text-xs"></i></span>
                                    <input type="text" name="name" id="reg-name-input" required placeholder="Your full name"
                                           class="w-full pl-9 pr-4 py-3 rounded-xl border text-xs font-light bg-slate-800/70 border-slate-700 text-slate-200 placeholder-slate-500 focus:outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/25 transition-all">
                                </div>
                            </div>
                            <div class="space-y-1.5">
                                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Email Address</label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-500 pointer-events-none"><i class="bi bi-envelope-fill text-xs"></i></span>
                                    <input type="email" name="email" id="reg-email-input" required placeholder="yourname@ce.edu"
                                           class="w-full pl-9 pr-4 py-3 rounded-xl border text-xs font-light bg-slate-800/70 border-slate-700 text-slate-200 placeholder-slate-500 focus:outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/25 transition-all">
                                </div>
                            </div>
                            <button type="button" onclick="regNextStep()"
                                    class="w-full py-3 rounded-xl text-sm font-semibold text-white flex items-center justify-center gap-2 hover:-translate-y-0.5 transition-all mt-2"
                                    style="background: linear-gradient(135deg,#22c55e,#16a34a); box-shadow: 0 4px 15px rgba(34,197,94,0.35);">
                                Continue <i class="bi bi-arrow-right"></i>
                            </button>
                        </div>

                        <!-- STEP 2: Password -->
                        <div id="reg-step-2" class="space-y-3 hidden">
                            <!-- Show entered email as reference -->
                            <div class="flex items-center gap-2 px-3 py-2 rounded-xl bg-slate-800/50 border border-slate-700">
                                <i class="bi bi-person-check-fill text-emerald-400 text-xs"></i>
                                <span id="reg-step2-email-display" class="text-[11px] text-slate-300 truncate"></span>
                                <button type="button" onclick="regPrevStep()" class="ml-auto text-[10px] text-indigo-400 hover:text-indigo-300 font-semibold focus:outline-none">Edit</button>
                            </div>
                            <div class="space-y-1.5">
                                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Password</label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-500 pointer-events-none"><i class="bi bi-lock-fill text-xs"></i></span>
                                    <input type="password" name="password" id="modal-reg-pass" required placeholder="Min. 8 characters"
                                           class="w-full pl-9 pr-4 py-3 rounded-xl border text-xs font-light bg-slate-800/70 border-slate-700 text-slate-200 placeholder-slate-500 focus:outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-500/25 transition-all">
                                </div>
                                <div class="flex gap-1 mt-1">
                                    <div class="h-0.5 flex-1 rounded bg-slate-700 transition-all duration-300" id="mstr-1"></div>
                                    <div class="h-0.5 flex-1 rounded bg-slate-700 transition-all duration-300" id="mstr-2"></div>
                                    <div class="h-0.5 flex-1 rounded bg-slate-700 transition-all duration-300" id="mstr-3"></div>
                                    <div class="h-0.5 flex-1 rounded bg-slate-700 transition-all duration-300" id="mstr-4"></div>
                                </div>
                                <p id="modal-strength-text" class="text-[10px] text-slate-500 font-light"></p>
                            </div>
                            <div class="space-y-1.5">
                                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Confirm Password</label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-500 pointer-events-none"><i class="bi bi-shield-lock-fill text-xs"></i></span>
                                    <input type="password" name="confirm_password" id="modal-reg-confirm" required placeholder="Repeat password"
                                           class="w-full pl-9 pr-4 py-3 rounded-xl border text-xs font-light bg-slate-800/70 border-slate-700 text-slate-200 placeholder-slate-500 focus:outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-500/25 transition-all">
                                </div>
                                <p id="modal-match-text" class="text-[10px] font-light hidden"></p>
                            </div>
                            <button type="submit"
                                    class="w-full py-3 rounded-xl text-sm font-semibold text-white
                                           hover:-translate-y-0.5 transition-all overflow-hidden relative
                                           flex items-center justify-center gap-2"
                                    style="background: #eab308; box-shadow: 0 4px 15px rgba(234,179,8,0.4);">
                                <span class="absolute inset-0 pointer-events-none" style="background: linear-gradient(135deg, #ef4444 0%, #ef4444 33%, #eab308 33%, #eab308 66%, #22c55e 66%, #22c55e 100%); clip-path: ellipse(120% 100% at 50% 0%);"></span>
                                <span class="absolute inset-0 pointer-events-none" style="background: linear-gradient(135deg, #dc2626 0%, #dc2626 33%, #ca8a04 33%, #ca8a04 66%, #16a34a 66%, #16a34a 100%); clip-path: ellipse(110% 85% at 50% 100%); opacity: 0.5;"></span>
                                <span class="relative z-10 flex items-center gap-2">
                                    <i class="bi bi-person-plus-fill text-base"></i>Create Account
                                </span>
                            </button>
                            <button type="button" onclick="regPrevStep()"
                                    class="w-full py-2 rounded-xl text-xs font-semibold text-slate-400 hover:text-slate-200 bg-slate-800/60 hover:bg-slate-700/60 transition-all">
                                <i class="bi bi-arrow-left mr-1"></i>Back
                            </button>
                        </div>

                    </form>
                </div>

                <!-- ── FORGOT PASSWORD PANEL ── -->
                <div id="modal-panel-forgot" class="space-y-4 hidden">
                    <div>
                        <h2 class="text-lg font-bold text-white">Forgot password?</h2>
                        <p class="text-xs text-slate-400 font-light mt-0.5">Enter your email to receive a reset link.</p>
                    </div>
                    <div id="modal-forgot-alert" class="hidden"></div>
                    <form id="modal-forgot-form" class="space-y-4">
                        <div class="space-y-1.5">
                            <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Email Address</label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-500 pointer-events-none"><i class="bi bi-envelope-fill text-xs"></i></span>
                                <input type="email" name="email" required placeholder="yourname@ce.edu"
                                       class="w-full pl-9 pr-4 py-3 rounded-xl border text-xs font-light bg-slate-800/70 border-slate-700 text-slate-200 placeholder-slate-500 focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/25 transition-all">
                            </div>
                        </div>
                        <button type="submit"
                                class="w-full py-3 rounded-xl text-sm font-semibold text-white
                                       hover:-translate-y-0.5 transition-all overflow-hidden relative
                                       flex items-center justify-center gap-2"
                                style="background: #ef4444;
                                       box-shadow: 0 4px 15px rgba(239,68,68,0.4);">
                            <span class="absolute inset-0 pointer-events-none" style="background: linear-gradient(135deg, #eab308 0%, #eab308 33%, #22c55e 33%, #22c55e 66%, #ef4444 66%, #ef4444 100%); clip-path: ellipse(120% 100% at 50% 0%);"></span>
                            <span class="absolute inset-0 pointer-events-none" style="background: linear-gradient(135deg, #ca8a04 0%, #ca8a04 33%, #16a34a 33%, #16a34a 66%, #dc2626 66%, #dc2626 100%); clip-path: ellipse(110% 85% at 50% 100%); opacity: 0.5;"></span>
                            <span class="relative z-10 flex items-center gap-2">
                                <i class="bi bi-send-fill text-base"></i>Send Reset Link
                            </span>
                        </button>
                        <button type="button" onclick="switchModalPanel('login')"
                                class="w-full py-2.5 rounded-xl text-xs font-semibold text-slate-400
                                       hover:text-slate-200 bg-slate-800/60 hover:bg-slate-700/60 transition-all">
                            <i class="bi bi-arrow-left mr-1"></i>Back to Sign In
                        </button>
                    </form>
                </div>

            </div><!-- /p-7 -->
        </div><!-- /modal-card -->
    </div><!-- /modal-overlay -->

    <!-- Modal JS -->
    <script>
    (function() {
        const BASE = '<?php echo getBaseUrlPath(); ?>';

        // ── Open / Close ──────────────────────────────────────────
        window.openAuthModal = function(panel) {
            panel = panel || 'login';
            const overlay = document.getElementById('auth-modal-overlay');
            const card    = document.getElementById('auth-modal-card');
            overlay.classList.remove('hidden');
            overlay.classList.add('flex');
            document.body.classList.add('overflow-hidden');
            // Animate in
            requestAnimationFrame(() => {
                card.classList.remove('scale-95', 'opacity-0');
                card.classList.add('scale-100', 'opacity-100');
            });
            switchModalPanel(panel);
        };

        window.closeAuthModal = function() {
            const overlay = document.getElementById('auth-modal-overlay');
            const card    = document.getElementById('auth-modal-card');
            card.classList.remove('scale-100', 'opacity-100');
            card.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                overlay.classList.add('hidden');
                overlay.classList.remove('flex');
                document.body.classList.remove('overflow-hidden');
            }, 200);
        };

        // Close on backdrop click
        document.getElementById('auth-modal-overlay').addEventListener('click', function(e) {
            if (e.target === this) closeAuthModal();
        });

        // Close on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeAuthModal();
        });

        // ── Register Step Wizard ─────────────────────────────────
        window.regNextStep = function() {
            const name  = document.getElementById('reg-name-input');
            const email = document.getElementById('reg-email-input');

            if (!name || !name.value.trim()) {
                name.focus(); name.style.borderColor = '#ef4444'; return;
            }
            if (!email || !email.value.trim() || !email.value.includes('@')) {
                email.focus(); email.style.borderColor = '#ef4444'; return;
            }
            name.style.borderColor = ''; email.style.borderColor = '';

            const display = document.getElementById('reg-step2-email-display');
            if (display) display.textContent = name.value.trim() + ' · ' + email.value.trim();

            document.getElementById('reg-step-1').classList.add('hidden');
            document.getElementById('reg-step-2').classList.remove('hidden');
            document.getElementById('reg-step-dot-2').style.cssText = 'background:#eab308;color:#fff;';
            document.getElementById('reg-step-lbl-2').style.color = '#eab308';
            document.getElementById('reg-step-line').style.background = '#eab308';
        };

        window.regPrevStep = function() {
            document.getElementById('reg-step-2').classList.add('hidden');
            document.getElementById('reg-step-1').classList.remove('hidden');
            document.getElementById('reg-step-dot-2').style.cssText = 'background:#334155;color:#94a3b8;';
            document.getElementById('reg-step-lbl-2').style.color = '#64748b';
            document.getElementById('reg-step-line').style.background = '#334155';
        };

        // ── Panel switcher ────────────────────────────────────────
        window.switchModalPanel = function(panel) {
            ['login','register','forgot'].forEach(p => {
                document.getElementById('modal-panel-' + p)?.classList.add('hidden');
            });
            document.getElementById('modal-panel-' + panel)?.classList.remove('hidden');

            // Reset register wizard to step 1 when opening register tab
            if (panel === 'register') {
                const s1 = document.getElementById('reg-step-1');
                const s2 = document.getElementById('reg-step-2');
                if (s1) s1.classList.remove('hidden');
                if (s2) s2.classList.add('hidden');
                const dot2 = document.getElementById('reg-step-dot-2');
                const lbl2 = document.getElementById('reg-step-lbl-2');
                const line = document.getElementById('reg-step-line');
                if (dot2) dot2.style.cssText = 'background:#334155;color:#94a3b8;';
                if (lbl2) lbl2.style.color = '#64748b';
                if (line) line.style.background = '#334155';
            }

            // Tab button styling
            ['login','register'].forEach(t => {
                const btn = document.getElementById('modal-tab-' + t);
                if (!btn) return;
                if (t === panel) {
                    btn.classList.add('bg-slate-700','text-white','shadow-sm');
                    btn.classList.remove('text-slate-400');
                } else {
                    btn.classList.remove('bg-slate-700','text-white','shadow-sm');
                    btn.classList.add('text-slate-400');
                }
            });

            // Show/hide tab bar for forgot panel
            const tabBar = document.getElementById('auth-tab-bar');
            tabBar && (tabBar.style.display = panel === 'forgot' ? 'none' : '');
        };

        // ── Alert helper ─────────────────────────────────────────
        function showModalAlert(id, type, msg) {
            const el = document.getElementById(id);
            if (!el) return;
            const ok = type === 'success';
            el.className = 'flex items-start gap-2.5 p-3.5 rounded-2xl text-xs ' +
                (ok ? 'bg-emerald-900/40 text-emerald-300 border border-emerald-700/40'
                    : 'bg-red-900/40 text-red-300 border border-red-700/40');
            el.innerHTML = `<i class="bi ${ok ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill'} text-sm shrink-0 mt-0.5"></i><span class="font-light leading-relaxed">${msg}</span>`;
        }

        // ── Password visibility toggle ────────────────────────────
        document.getElementById('modal-toggle-pass')?.addEventListener('click', function() {
            const inp  = document.getElementById('modal-login-pass');
            const icon = document.getElementById('modal-toggle-icon');
            inp.type = inp.type === 'password' ? 'text' : 'password';
            icon.className = inp.type === 'password' ? 'bi bi-eye text-sm' : 'bi bi-eye-slash text-sm';
        });

        // ── Password strength ─────────────────────────────────────
        function pwStrength(v) {
            let s = 0;
            if (v.length >= 8) s++;
            if (v.length >= 12) s++;
            if (/[A-Z]/.test(v) && /[0-9]/.test(v)) s++;
            if (/[^A-Za-z0-9]/.test(v)) s++;
            return Math.min(s, 4);
        }
        const strCls = ['bg-red-400','bg-amber-400','bg-yellow-400','bg-emerald-400'];
        const strLbl = ['Weak','Fair','Good','Strong'];
        const strTxt = ['text-red-400','text-amber-400','text-yellow-500','text-emerald-400'];

        document.getElementById('modal-reg-pass')?.addEventListener('input', function() {
            const s = this.value.length ? pwStrength(this.value) : 0;
            for (let i = 1; i <= 4; i++) {
                const b = document.getElementById('mstr-' + i);
                if (b) b.className = 'h-0.5 flex-1 rounded transition-all duration-300 ' +
                    (this.value.length && i <= s ? strCls[s-1] : 'bg-slate-700');
            }
            const t = document.getElementById('modal-strength-text');
            if (t) {
                t.textContent = this.value.length && s ? 'Strength: ' + strLbl[s-1] : '';
                t.className = 'text-[10px] font-medium ' + (this.value.length && s ? strTxt[s-1] : 'text-slate-500');
            }
            checkModalMatch();
        });

        function checkModalMatch() {
            const p = document.getElementById('modal-reg-pass')?.value;
            const c = document.getElementById('modal-reg-confirm')?.value;
            const t = document.getElementById('modal-match-text');
            if (!t || !c) return;
            t.classList.remove('hidden');
            if (p === c) {
                t.textContent = '✓ Passwords match';
                t.className = 'text-[10px] font-medium text-emerald-400';
            } else {
                t.textContent = '✗ Passwords do not match';
                t.className = 'text-[10px] font-medium text-red-400';
            }
        }
        document.getElementById('modal-reg-confirm')?.addEventListener('input', checkModalMatch);

        // ── LOGIN via AJAX ────────────────────────────────────────
        document.getElementById('modal-login-form')?.addEventListener('submit', async function(e) {
            e.preventDefault();
            const btn = this.querySelector('button[type="submit"]');
            const origHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="inline-block w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full animate-spin mr-2"></span>Signing in...';

            const fd = new FormData(this);
            fd.append('action', 'login');
            try {
                const res  = await fetch(BASE + '/api/auth-action.php', { method: 'POST', body: fd });
                const data = await res.json();
                if (data.success) {
                    showModalAlert('modal-login-alert', 'success', 'Login successful! Redirecting...');
                    setTimeout(() => { window.location.href = data.redirect; }, 700);
                } else {
                    showModalAlert('modal-login-alert', 'error', data.message);
                    const card = document.getElementById('auth-modal-card');
                    card.classList.add('shake-modal');
                    setTimeout(() => card.classList.remove('shake-modal'), 500);
                    btn.disabled = false;
                    btn.innerHTML = origHtml;
                }
            } catch {
                showModalAlert('modal-login-alert', 'error', 'Network error. Please try again.');
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        });

        // ── REGISTER via AJAX ─────────────────────────────────────
        document.getElementById('modal-register-form')?.addEventListener('submit', async function(e) {
            e.preventDefault();
            const btn = this.querySelector('button[type="submit"]');
            const origHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="inline-block w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full animate-spin mr-2"></span>Creating...';

            const fd = new FormData(this);
            fd.append('action', 'register');
            try {
                const res  = await fetch(BASE + '/api/auth-action.php', { method: 'POST', body: fd });
                const data = await res.json();
                if (data.success) {
                    showModalAlert('modal-register-alert', 'success', data.message || 'Account created! Redirecting...');
                    setTimeout(() => { window.location.href = data.redirect; }, 900);
                } else {
                    showModalAlert('modal-register-alert', 'error', data.message);
                    btn.disabled = false;
                    btn.innerHTML = origHtml;
                }
            } catch {
                showModalAlert('modal-register-alert', 'error', 'Network error. Please try again.');
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        });

        // ── FORGOT PASSWORD via AJAX ──────────────────────────────
        document.getElementById('modal-forgot-form')?.addEventListener('submit', async function(e) {
            e.preventDefault();
            const btn = this.querySelector('button[type="submit"]');
            const origHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="inline-block w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full animate-spin mr-2"></span>Sending...';

            const fd = new FormData(this);
            fd.append('action', 'forgot_password');
            try {
                const res  = await fetch(BASE + '/api/auth-action.php', { method: 'POST', body: fd });
                const data = await res.json();
                let msg = data.message;
                if (data.dev_mode && data.reset_link) {
                    msg += `<br><br><span class="font-bold">Dev Reset Link:</span><br><a href="${data.reset_link}" class="underline break-all text-indigo-300" target="_blank">${data.reset_link}</a>`;
                }
                showModalAlert('modal-forgot-alert', data.success ? 'success' : 'error', msg);
                btn.disabled = false;
                btn.innerHTML = origHtml;
            } catch {
                showModalAlert('modal-forgot-alert', 'error', 'Network error. Please try again.');
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        });

        // ── Theme toggle icon animation ───────────────────────────
        window.toggleTheme = function() {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
            window.dispatchEvent(new CustomEvent('theme-changed', { detail: { theme: isDark ? 'dark' : 'light' } }));
            const sun  = document.getElementById('nav-sun-icon');
            const moon = document.getElementById('nav-moon-icon');
            if (sun)  { sun.style.transform  = 'rotate(360deg)'; setTimeout(() => sun.style.transform  = '', 500); }
            if (moon) { moon.style.transform = 'rotate(-30deg)'; setTimeout(() => moon.style.transform = '', 500); }
        };

    })();
    </script>

    <!-- Nav link cursor-follow spotlight -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const navContainer = document.querySelector('#main-navbar .hidden.md\\:flex.items-center.space-x-6');
            if (!navContainer) return;

            // Create the sliding pill element
            const pill = document.createElement('span');
            pill.id = 'nav-hover-pill';
            pill.style.cssText = `
                position: absolute;
                height: 32px;
                border-radius: 8px;
                background: rgba(234,179,8,0.22);
                backdrop-filter: blur(4px);
                pointer-events: none;
                transition: left 0.22s cubic-bezier(.4,0,.2,1), width 0.22s cubic-bezier(.4,0,.2,1), opacity 0.18s ease;
                opacity: 0;
                top: 50%;
                transform: translateY(-50%);
                z-index: 0;
            `;
            navContainer.style.position = 'relative';
            navContainer.prepend(pill);

            const links = navContainer.querySelectorAll('.nav-link');

            links.forEach(link => {
                link.addEventListener('mouseenter', () => {
                    const containerRect = navContainer.getBoundingClientRect();
                    const linkRect = link.getBoundingClientRect();
                    pill.style.opacity = '1';
                    pill.style.left = (linkRect.left - containerRect.left) + 'px';
                    pill.style.width = linkRect.width + 'px';
                });
            });

            navContainer.addEventListener('mouseleave', () => {
                pill.style.opacity = '0';
            });
        });
    </script>

    <style>
        /* Modal card shake on invalid login */
        @keyframes shake-modal {
            0%,100% { transform: translateX(0) scale(1); }
            20%      { transform: translateX(-8px) scale(1); }
            40%      { transform: translateX(8px) scale(1); }
            60%      { transform: translateX(-5px) scale(1); }
            80%      { transform: translateX(5px) scale(1); }
        }
        .shake-modal { animation: shake-modal 0.45s ease-in-out; }

        /* ── Stat card glassmorphism hover effects ── */
        .stat-glass-card:hover {
            transform: translateY(-8px);
        }
        .stat-green:hover {
            border-color: rgba(16,185,129,0.55) !important;
            box-shadow: 0 8px 32px rgba(0,0,0,0.35),
                        0 16px 40px rgba(16,185,129,0.30) !important;
        }
        .stat-blue:hover {
            border-color: rgba(56,145,255,0.55) !important;
            box-shadow: 0 8px 32px rgba(0,0,0,0.35),
                        0 16px 40px rgba(56,145,255,0.30) !important;
        }
        .stat-purple:hover {
            border-color: rgba(168,85,247,0.55) !important;
            box-shadow: 0 8px 32px rgba(0,0,0,0.35),
                        0 16px 40px rgba(168,85,247,0.30) !important;
        }
        .stat-gold:hover {
            border-color: rgba(245,179,1,0.55) !important;
            box-shadow: 0 8px 32px rgba(0,0,0,0.35),
                        0 16px 40px rgba(245,179,1,0.30) !important;
        }

        /* ── Nav link hover pill ── */
        .nav-link {
            position: relative;
            padding: 0.35rem 0.65rem;
            border-radius: 0.5rem;
            z-index: 1;
        }
        .nav-link::before {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: 0.5rem;
            background: rgba(234, 179, 8, 0.22);
            transform: scale(0.7);
            opacity: 0;
            transition: transform 0.2s ease, opacity 0.2s ease;
            z-index: -1;
        }
        .nav-link:hover::before,
        .nav-link.active::before {
            transform: scale(1);
            opacity: 1;
        }
        .nav-link:hover {
            color: #fbbf24 !important;
        }

        /* Fuchsia hover effect for all action buttons */
        .btn-hover-fuchsia {
            transition: background-color 0.25s ease, background-image 0.25s ease, box-shadow 0.25s ease;
        }
        .btn-hover-fuchsia:hover {
            background-image: linear-gradient(to right, #a21caf, #c026d3) !important;
            box-shadow: 0 4px 20px rgba(192, 38, 211, 0.35) !important;
        }

        /* Send Message wave button */
        .send-wave-btn {
            background: #16a34a;
        }
        @keyframes wave-shift {
            0%   { clip-path: ellipse(120% 100% at 50% 0%); }
            50%  { clip-path: ellipse(130% 120% at 48% 5%); }
            100% { clip-path: ellipse(120% 100% at 50% 0%); }
        }
        .send-wave-btn:hover span:first-of-type {
            animation: wave-shift 1.8s ease-in-out infinite;
        }
    </style>

    <!-- Main Content Area -->
    <main class="flex-grow">
