<?php
/**
 * Unified Dashboard Header Shell — Luxury Redesign with Full Dark Mode Support
 */
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

// Verify user is authenticated and authorized for the specific dashboard path
$script_name = $_SERVER['SCRIPT_NAME'] ?? '';
if (strpos($script_name, '/dashboard/admin/') !== false) {
    require_login(['admin']);
} elseif (strpos($script_name, '/dashboard/faculty/') !== false) {
    require_login(['faculty']);
} elseif (strpos($script_name, '/dashboard/student/') !== false) {
    require_login(['student']);
} else {
    require_login();
}

// ── CSRF verification for all dashboard POST requests ──────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];
$user_name = $_SESSION['name'];

// Fetch user profile photo dynamically
try {
    $stmt = $pdo->prepare("SELECT profile_photo FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$user_id]);
    $user_row = $stmt->fetch();
    $profile_photo = $user_row['profile_photo'] ?? 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=150&q=80';
} catch (PDOException $e) {
    $profile_photo = 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=150&q=80';
}

// Fetch recent notifications from activity_log
$notifications = [];
try {
    $notif_stmt = $pdo->prepare("
        SELECT action, description, target_table, created_at 
        FROM activity_log 
        WHERE user_id = ? 
        ORDER BY created_at DESC 
        LIMIT 8
    ");
    $notif_stmt->execute([$user_id]);
    $notifications = $notif_stmt->fetchAll();
} catch (PDOException $e) {
    $notifications = [];
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) : 'Dashboard'; ?> | CE Department Portal</title>

    <!-- ═══════════════════════════════════════════════════
         ANTI-FOUC: Apply theme before any render
         ═══════════════════════════════════════════════════ -->
    <script>
        (function() {
            var theme = localStorage.getItem('theme');
            if (theme === 'dark' || (!theme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        })();
    </script>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: '#4F46E5',
                        primaryHover: '#4338CA',
                        success: '#10B981',
                        warning: '#F59E0B',
                        danger: '#EF4444',
                        sidebarBg: '#111827',
                        darkCard: '#1F2937',
                        darkBorder: '#374151',
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    },
                    keyframes: {
                        'slide-in-left': {
                            '0%': { transform: 'translateX(-20px)', opacity: '0' },
                            '100%': { transform: 'translateX(0)', opacity: '1' }
                        },
                        'slide-in-up': {
                            '0%': { transform: 'translateY(20px)', opacity: '0' },
                            '100%': { transform: 'translateY(0)', opacity: '1' }
                        },
                        'fade-in': {
                            '0%': { opacity: '0' },
                            '100%': { opacity: '1' }
                        },
                        'count-up': {
                            '0%': { transform: 'translateY(10px)', opacity: '0' },
                            '100%': { transform: 'translateY(0)', opacity: '1' }
                        },
                        'pill-slide': {
                            '0%': { transform: 'scaleX(0)', opacity: '0' },
                            '100%': { transform: 'scaleX(1)', opacity: '1' }
                        }
                    },
                    animation: {
                        'slide-in-left': 'slide-in-left 0.4s ease-out forwards',
                        'slide-in-up': 'slide-in-up 0.4s ease-out forwards',
                        'fade-in': 'fade-in 0.3s ease-out forwards',
                        'count-up': 'count-up 0.5s ease-out forwards',
                    }
                }
            }
        }
    </script>

    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- GSAP CDN for premium animations -->
    <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js"></script>
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        /* Smooth theme transitions */
        *, *::before, *::after {
            transition-property: background-color, border-color, color, fill, stroke, box-shadow;
            transition-duration: 300ms;
            transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
        }
        /* Disable transition on elements that shouldn't animate (transforms etc.) */
        .no-transition, .no-transition * {
            transition: none !important;
        }

        /* Sidebar active pill indicator */
        .sidebar-link-active {
            position: relative;
        }
        .sidebar-link-active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 3px;
            background: #4F46E5;
            border-radius: 0 4px 4px 0;
        }

        /* Tooltip on collapsed sidebar */
        .sidebar-tooltip {
            display: none;
            position: absolute;
            left: calc(100% + 12px);
            top: 50%;
            transform: translateY(-50%);
            background: #1F2937;
            color: #E2E8F0;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 11px;
            white-space: nowrap;
            z-index: 100;
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
            pointer-events: none;
        }
        .sidebar-tooltip::before {
            content: '';
            position: absolute;
            right: 100%;
            top: 50%;
            transform: translateY(-50%);
            border: 5px solid transparent;
            border-right-color: #1F2937;
        }

        /* sidebar-collapsed kept for backwards compat but no longer primary toggle */
        .sidebar-collapsed .sidebar-label { display: none; }
        .sidebar-collapsed .sidebar-branding-text { display: none; }
        .sidebar-collapsed .sidebar-footer-text { display: none; }

        /* When sidebar is zero-width hide overflow cleanly */
        #sidebar-panel { overflow: hidden; }

        /* Search input focus glow */
        .search-input:focus {
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.25);
        }

        /* Stat card glow effect — opacity:1 ensures cards are always visible
           even if GSAP animation doesn't complete */
        .stat-card { opacity: 1 !important; }
        .stat-card-indigo { box-shadow: 0 4px 24px rgba(99, 102, 241, 0.35); }
        .stat-card-sky { box-shadow: 0 4px 24px rgba(14, 165, 233, 0.35); }
        .stat-card-emerald { box-shadow: 0 4px 24px rgba(16, 185, 129, 0.35); }
        .stat-card-amber { box-shadow: 0 4px 24px rgba(245, 158, 11, 0.35); }
        .stat-card-rose { box-shadow: 0 4px 24px rgba(239, 68, 68, 0.35); }

        /* Chart container in dark mode */
        .dark .chart-card {
            background: #1F2937;
            border-color: #374151;
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar { width: 5px; height: 5px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #334155; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #475569; }
        .dark ::-webkit-scrollbar-thumb { background: #4B5563; }

        /* ── Sidebar transition ── */
        #sidebar-panel {
            transition: width 0.28s cubic-bezier(0.4,0,0.2,1),
                        transform 0.28s cubic-bezier(0.4,0,0.2,1);
            overflow: hidden;
            min-height: 100vh;
            flex-shrink: 0;
        }
        /* Hide sidebar content when collapsed to zero */
        #sidebar-panel[style*="width: 0"] .sidebar-label,
        #sidebar-panel[style*="width: 0"] .sidebar-branding-text,
        #sidebar-panel[style*="width: 0"] .sidebar-footer-text,
        #sidebar-panel[style*="width: 0px"] .sidebar-label,
        #sidebar-panel[style*="width: 0px"] .sidebar-branding-text,
        #sidebar-panel[style*="width: 0px"] .sidebar-footer-text {
            opacity: 0;
            pointer-events: none;
        }
        /* Hamburger line animation */
        #sidebar-hamburger .ham-line {
            transition: transform 0.28s cubic-bezier(0.4,0,0.2,1),
                        opacity 0.22s ease,
                        width 0.28s ease;
        }
        /* Backdrop fade */
        #sidebar-backdrop {
            transition: opacity 0.25s ease;
        }

        /* Responsive table wrapper — every table auto-scrolls on mobile */
        .table-responsive { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }

        /* ── Dashboard main content padding on mobile ── */
        @media (max-width: 767px) {
            main { padding: 1rem !important; }
            .space-y-8 > * + * { margin-top: 1.25rem !important; }
            /* Stack grid columns on small phones */
            .grid.grid-cols-2 { grid-template-columns: 1fr 1fr; }
            /* Collapse lg:col-span layouts on mobile */
            [class*="lg:col-span"] { grid-column: span 1 / -1 !important; }
        }
        @media (max-width: 480px) {
            .grid.grid-cols-2 { grid-template-columns: 1fr; }
        }

        /* ── Sidebar: ensure smooth transition on all devices ── */
        #sidebar-panel { transition: transform 0.3s ease, width 0.3s ease; }

        /* ── Topbar: shrink user name on very small screens ── */
        @media (max-width: 359px) {
            #profile-menu-button .hidden.sm\\:flex { display: none !important; }
        }

        /* Floating label for forms */
        .floating-group { position: relative; }
        .floating-input:focus ~ .floating-label,
        .floating-input:not(:placeholder-shown) ~ .floating-label {
            top: -0.5rem;
            left: 0.75rem;
            font-size: 0.7rem;
            color: #4F46E5;
            background: white;
            padding: 0 0.25rem;
            font-weight: 600;
        }
        .dark .floating-input:focus ~ .floating-label,
        .dark .floating-input:not(:placeholder-shown) ~ .floating-label {
            background: #1F2937;
        }
        .floating-label {
            position: absolute;
            left: 1rem;
            top: 0.875rem;
            transition: 0.2s ease all;
            pointer-events: none;
            color: #94a3b8;
            font-size: 0.8rem;
        }

        /* Shake animation for form validation errors */
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            20% { transform: translateX(-6px); }
            40% { transform: translateX(6px); }
            60% { transform: translateX(-4px); }
            80% { transform: translateX(4px); }
        }
        .shake { animation: shake 0.4s ease-in-out; }

        /* Table row hover highlight */
        tbody tr:hover td { background-color: rgba(79, 70, 229, 0.04); }
        .dark tbody tr:hover td { background-color: rgba(79, 70, 229, 0.08); }

        /* Notification dropdown fade-in */
        @keyframes dropdown-in {
            from { opacity: 0; transform: translateY(-8px) scale(0.97); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .dropdown-animate { animation: dropdown-in 0.18s ease-out forwards; }

        /* Button hover scale */
        .btn-hover:hover { transform: translateY(-1px); }
        .btn-hover:active { transform: translateY(0); }

        /* Icon button hover circle */
        .icon-btn:hover { background-color: rgba(79, 70, 229, 0.1); }
        .dark .icon-btn:hover { background-color: rgba(79, 70, 229, 0.15); }

        /* ── Universal Dark Mode for dashboard inner pages ─────────────────
           These rules ensure any page that uses the shared header/footer
           gets correct dark mode styling without needing to update every
           individual page file.
           ──────────────────────────────────────────────────────────────── */

        /* Headings */
        .dark h1, .dark h2, .dark h3, .dark h4, .dark h5, .dark h6 {
            color: #f1f5f9;
        }

        /* Text color overrides for hardcoded classes */
        .dark .text-slate-900  { color: #f1f5f9 !important; }
        .dark .text-slate-800  { color: #e2e8f0 !important; }
        .dark .text-slate-700  { color: #cbd5e1 !important; }
        .dark .text-slate-600  { color: #94a3b8 !important; }
        .dark .text-slate-500  { color: #64748b !important; }
        .dark .text-slate-400  { color: #475569; }

        /* Background overrides */
        .dark .bg-white        { background-color: #1f2937 !important; }
        .dark .bg-slate-50     { background-color: #111827 !important; }
        .dark .bg-slate-100    { background-color: #1f2937 !important; }
        .dark .bg-slate-200    { background-color: #374151 !important; }

        /* Border overrides */
        .dark .border-slate-200  { border-color: #374151 !important; }
        .dark .border-slate-100  { border-color: #374151 !important; }

        /* Input / form controls */
        .dark input[type="text"],
        .dark input[type="email"],
        .dark input[type="password"],
        .dark input[type="number"],
        .dark input[type="date"],
        .dark input[type="search"],
        .dark input[type="tel"],
        .dark input[type="url"],
        .dark select,
        .dark textarea {
            background-color: #374151 !important;
            border-color: #4b5563 !important;
            color: #e2e8f0 !important;
        }
        .dark input::placeholder,
        .dark textarea::placeholder {
            color: #6b7280 !important;
        }
        .dark input:focus,
        .dark select:focus,
        .dark textarea:focus {
            border-color: #4f46e5 !important;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.25) !important;
        }

        /* Tables */
        .dark table thead { background-color: #111827 !important; }
        .dark table thead th { color: #9ca3af !important; }
        .dark table tbody tr { background-color: #1f2937 !important; }
        .dark table tbody tr:nth-child(even) { background-color: #1a2535 !important; }
        .dark table tbody tr:hover td { background-color: rgba(79, 70, 229, 0.08) !important; }
        .dark table tbody td { color: #d1d5db !important; border-color: #374151 !important; }
        .dark .divide-slate-100 > * { border-color: #374151 !important; }
        .dark .divide-slate-200 > * { border-color: #374151 !important; }

        /* Dividers */
        .dark .border-slate-100,
        .dark .border-b.border-slate-100 { border-color: #374151 !important; }

        /* Card backgrounds – specific BG patterns */
        .dark .bg-emerald-50 { background-color: rgba(16,185,129,0.1) !important; }
        .dark .bg-indigo-50  { background-color: rgba(79,70,229,0.1)  !important; }
        .dark .bg-sky-50     { background-color: rgba(14,165,233,0.1) !important; }
        .dark .bg-rose-50    { background-color: rgba(239,68,68,0.1)  !important; }
        .dark .bg-amber-50   { background-color: rgba(245,158,11,0.1) !important; }
        .dark .bg-red-50     { background-color: rgba(239,68,68,0.08) !important; }
        .dark .bg-green-50   { background-color: rgba(16,185,129,0.08) !important; }

        /* Alert text colors in dark */
        .dark .text-emerald-700 { color: #6ee7b7 !important; }
        .dark .text-red-700     { color: #fca5a5 !important; }
        .dark .text-indigo-700  { color: #a5b4fc !important; }
        .dark .text-amber-700   { color: #fcd34d !important; }
        .dark .border-emerald-200 { border-color: rgba(16,185,129,0.3) !important; }
        .dark .border-red-200     { border-color: rgba(239,68,68,0.3)  !important; }
        .dark .border-indigo-100  { border-color: rgba(79,70,229,0.3)  !important; }

        /* Status badges */
        .dark .bg-emerald-50.text-emerald-700 { color: #6ee7b7 !important; }
        .dark .bg-indigo-50.text-primary      { color: #a5b4fc !important; }
        .dark .bg-rose-50.text-rose-700       { color: #fca5a5 !important; }
        .dark .text-rose-600 { color: #fca5a5 !important; }

        /* Primary button unchanged (colored gradient) */
        .dark .bg-primary     { background-color: #4F46E5 !important; }
        .dark .hover\:bg-primaryHover:hover { background-color: #4338CA !important; }

        /* Prose/bio boxes */
        .dark .whitespace-pre-line.bg-slate-50 {
            background-color: #111827 !important;
            border-color: #374151 !important;
            color: #cbd5e1 !important;
        }
    </style>
</head>
<body class="h-full flex overflow-hidden font-sans bg-slate-50 text-slate-800 dark:bg-gray-900 dark:text-slate-200" id="dashboard-body">

    <!-- ═══════════════════════════════════════════════════
         SIDEBAR COMPONENT
         ═══════════════════════════════════════════════════ -->
    <?php require_once __DIR__ . '/sidebar.php'; ?>

    <!-- Main Content Frame Wrapper -->
    <div class="flex-1 flex flex-col min-w-0 overflow-hidden">

        <!-- ═══════════════════════════════════════════════════
             TOPBAR COMPONENT
             ═══════════════════════════════════════════════════ -->
        <?php require_once __DIR__ . '/topbar.php'; ?>

        <!-- Scrollable content panel -->
        <main class="flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8 bg-slate-50 dark:bg-gray-900">
