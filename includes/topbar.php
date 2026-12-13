<?php
/**
 * Unified Top Bar — Luxury Redesign with Notification Panel + Dark Mode Toggle
 */

// Role badge colors
$badge_color = 'bg-slate-700/60 text-slate-300 border-slate-600/40';
if ($user_role === 'admin') {
    $badge_color = 'bg-rose-900/50 text-rose-300 border-rose-700/40';
} elseif ($user_role === 'faculty') {
    $badge_color = 'bg-emerald-900/50 text-emerald-300 border-emerald-700/40';
} elseif ($user_role === 'student') {
    $badge_color = 'bg-indigo-900/50 text-indigo-300 border-indigo-700/40';
}

// Notification icon mapping
function notif_icon($action) {
    $map = [
        'INSERT' => ['icon' => 'bi-plus-circle-fill', 'color' => 'text-emerald-400'],
        'UPDATE' => ['icon' => 'bi-pencil-fill', 'color' => 'text-indigo-400'],
        'DELETE' => ['icon' => 'bi-trash-fill', 'color' => 'text-rose-400'],
    ];
    return $map[strtoupper($action)] ?? ['icon' => 'bi-bell-fill', 'color' => 'text-slate-400'];
}

$notif_count = count($notifications);
?>

<header class="h-16 bg-gray-900 border-b border-gray-800 relative
               flex items-center justify-between px-5 shrink-0 z-30
               shadow-sm">

    <!-- ─── Left: Hamburger (all devices) + Search ─── -->
    <div class="flex items-center gap-3">
        <!-- ── Unified Hamburger — works on ALL screen sizes ── -->
        <button type="button" id="sidebar-hamburger"
                class="p-2 rounded-xl text-slate-400
                       hover:bg-slate-800 hover:text-slate-200
                       focus:outline-none transition-all group"
                aria-label="Toggle Sidebar" aria-expanded="true">
            <span class="flex flex-col gap-[5px] w-5">
                <span class="ham-line block h-[2px] w-5 bg-slate-400 rounded-full transition-all duration-300 group-hover:bg-slate-200 origin-center"></span>
                <span class="ham-line block h-[2px] w-5 bg-slate-400 rounded-full transition-all duration-300 group-hover:bg-slate-200"></span>
                <span class="ham-line block h-[2px] w-3.5 bg-slate-400 rounded-full transition-all duration-300 group-hover:bg-slate-200"></span>
            </span>
        </button>

        <!-- Search bar — hidden on mobile, shown sm+ -->
        <div class="relative hidden sm:block w-48 md:w-64">
            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center
                         text-slate-500 pointer-events-none">
                <i class="bi bi-search text-xs"></i>
            </span>
            <input type="text" id="topbar-search" placeholder="Quick search..."
                   class="search-input w-full pl-9 pr-4 py-2 rounded-xl text-xs font-light
                          bg-slate-800 border border-slate-700
                          text-slate-200 placeholder-slate-500
                          focus:outline-none focus:border-indigo-500
                          focus:ring-2 focus:ring-indigo-500/20 transition-all">
            <!-- Search results dropdown -->
            <div id="search-results-dropdown"
                 class="absolute top-full left-0 mt-1 w-full bg-gray-800
                        border border-gray-700 rounded-xl shadow-xl
                        hidden z-50 overflow-hidden">
                <div id="search-results-inner" class="max-h-64 overflow-y-auto py-1 text-xs text-slate-300"></div>
            </div>
        </div>

        <!-- Mobile search icon button — only shows < sm -->
        <button type="button" id="mobile-search-btn"
                class="sm:hidden p-2 rounded-xl text-slate-400 hover:bg-slate-800 hover:text-slate-200 focus:outline-none transition-all"
                aria-label="Search">
            <i class="bi bi-search text-base leading-none"></i>
        </button>
        <!-- Mobile search bar — shown when mobile-search-btn is clicked -->
        <div id="mobile-search-bar" class="hidden absolute top-16 left-0 right-0 px-4 py-3 bg-gray-900 border-b border-gray-800 z-40 sm:hidden">
            <div class="relative">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-500 pointer-events-none">
                    <i class="bi bi-search text-xs"></i>
                </span>
                <input type="text" id="topbar-search-mobile" placeholder="Quick search..."
                       class="w-full pl-8 pr-4 py-2.5 rounded-xl text-xs bg-slate-800 border border-slate-700
                              text-slate-200 placeholder-slate-500 focus:outline-none focus:border-indigo-500 transition-all">
            </div>
        </div>
    </div>

    <!-- ─── Right: Theme Toggle + Notifications + Profile ─── -->
    <div class="flex items-center gap-2">

        <!-- Theme Toggle Button -->
        <button type="button" id="theme-toggle-btn" onclick="toggleTheme()"
                class="icon-btn p-2.5 rounded-xl text-slate-400
                       hover:text-yellow-300 hover:bg-slate-800
                       focus:outline-none transition-all relative group"
                aria-label="Toggle Theme">
            <!-- Sun icon (shown in dark mode → switch to light) -->
            <i id="theme-sun-icon"
               class="bi bi-sun-fill text-base text-yellow-400 hidden dark:block
                      transition-transform duration-500"
               style="transform: rotate(0deg);"></i>
            <!-- Moon icon (shown in light mode → switch to dark) -->
            <i id="theme-moon-icon"
               class="bi bi-moon-stars-fill text-base text-indigo-400 block dark:hidden
                      transition-transform duration-500"
               style="transform: rotate(0deg);"></i>
            <span class="absolute -bottom-8 left-1/2 -translate-x-1/2 bg-gray-900 text-white
                         text-[10px] px-2 py-1 rounded-md whitespace-nowrap opacity-0
                         group-hover:opacity-100 transition-opacity pointer-events-none z-50">
                Toggle theme
            </span>
        </button>

        <!-- Notification Bell -->
        <div class="relative" id="notif-container">
            <button type="button" id="notif-btn"
                    class="icon-btn relative p-2.5 rounded-xl text-slate-400
                           hover:text-slate-200 hover:bg-slate-800
                           focus:outline-none transition-all"
                    aria-label="View notifications">
                <i class="bi bi-bell-fill text-base leading-none"></i>
                <?php if ($notif_count > 0): ?>
                    <span class="absolute top-1.5 right-1.5 w-2 h-2 bg-red-500 rounded-full
                                 ring-2 ring-gray-900 animate-pulse"></span>
                <?php endif; ?>
            </button>

            <!-- Notification Dropdown Panel -->
            <div id="notif-dropdown"
                 class="dropdown-animate absolute right-0 mt-2 w-80 max-w-[calc(100vw-2rem)] bg-gray-800
                        border border-gray-700 rounded-2xl shadow-2xl
                        hidden z-50 overflow-hidden">
                <!-- Header -->
                <div class="px-4 py-3 border-b border-gray-700 flex items-center justify-between">
                    <div>
                        <span class="text-xs font-bold text-slate-200">Recent Activity</span>
                        <?php if ($notif_count > 0): ?>
                            <span class="ml-2 px-1.5 py-0.5 rounded-md bg-indigo-900/40
                                         text-indigo-300 text-[9px] font-bold">
                                <?php echo $notif_count; ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <span class="text-[10px] text-gray-500 font-light">Your actions</span>
                </div>

                <!-- Notification items list -->
                <div class="max-h-72 overflow-y-auto divide-y divide-gray-700/60">
                    <?php if (empty($notifications)): ?>
                        <div class="px-4 py-8 text-center">
                            <i class="bi bi-bell-slash text-2xl text-gray-600 block mb-2"></i>
                            <p class="text-xs text-gray-500 font-light">No recent activity</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($notifications as $notif):
                            $ni = notif_icon($notif['action']);
                        ?>
                            <div class="flex items-start gap-3 px-4 py-3
                                        hover:bg-gray-700/50 transition-colors">
                                <div class="w-7 h-7 rounded-lg bg-gray-700 flex items-center justify-center shrink-0 mt-0.5">
                                    <i class="bi <?php echo $ni['icon']; ?> text-xs <?php echo $ni['color']; ?>"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-[11px] text-slate-300 font-medium leading-tight truncate">
                                        <?php echo htmlspecialchars($notif['description'] ?? $notif['action'] . ' on ' . $notif['target_table']); ?>
                                    </p>
                                    <span class="text-[10px] text-gray-500 font-light">
                                        <?php echo date('M d · h:i A', strtotime($notif['created_at'])); ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Footer -->
                <?php
                $activity_url = '#';
                if ($user_role === 'admin') $activity_url = 'activity-log.php';
                ?>
                <div class="px-4 py-2.5 border-t border-gray-700">
                    <a href="<?php echo $activity_url; ?>"
                       class="block text-center text-[11px] font-semibold text-indigo-400
                              hover:text-indigo-300 transition-colors">
                        View all activity →
                    </a>
                </div>
            </div>
        </div>

        <!-- Divider -->
        <span class="h-6 w-px bg-gray-700 hidden sm:block mx-1"></span>

        <!-- Profile Dropdown -->
        <div class="relative" id="profile-dropdown-container">
            <button type="button" id="profile-menu-button"
                    class="flex items-center gap-3 focus:outline-none hover:bg-slate-800
                           p-2 rounded-xl transition-all text-left">
                <!-- Name + role pill (desktop only) -->
                <div class="hidden sm:flex flex-col items-end">
                    <span class="text-xs font-semibold text-slate-200 leading-none">
                        <?php echo htmlspecialchars($user_name); ?>
                    </span>
                    <span class="text-[9px] font-bold border rounded px-1.5 py-0.5 uppercase tracking-wider mt-1
                                 <?php echo $badge_color; ?>">
                        <?php echo htmlspecialchars($user_role); ?>
                    </span>
                </div>
                <!-- Avatar -->
                <div class="relative flex items-center gap-1.5">
                    <img src="<?php echo htmlspecialchars($profile_photo); ?>"
                         alt="User Avatar"
                         class="w-9 h-9 rounded-xl object-cover border-2 border-gray-700
                                shadow-sm bg-gray-700">
                    <i class="bi bi-chevron-down text-[10px] text-gray-500"></i>
                </div>
            </button>

            <!-- Profile Dropdown Menu -->
            <div id="profile-dropdown-menu"
                 class="dropdown-animate absolute right-0 mt-2 w-52 bg-gray-800
                        border border-gray-700 rounded-2xl shadow-2xl py-1.5 hidden z-50">
                <!-- User info header -->
                <div class="px-4 py-3 border-b border-gray-700">
                    <p class="text-xs font-semibold text-slate-200 truncate">
                        <?php echo htmlspecialchars($user_name); ?>
                    </p>
                    <p class="text-[10px] text-gray-500 font-light truncate mt-0.5">
                        <?php echo htmlspecialchars($_SESSION['email'] ?? strtolower(str_replace(' ', '.', $user_name)) . '@ce.edu'); ?>
                    </p>
                </div>
                <a href="profile.php"
                   class="flex items-center gap-2.5 px-4 py-2.5 text-xs text-slate-300
                          hover:bg-gray-700 hover:text-white transition-all">
                    <i class="bi bi-person-badge text-sm text-gray-500"></i>
                    <span>View Profile</span>
                </a>
                <a href="profile.php?action=edit"
                   class="flex items-center gap-2.5 px-4 py-2.5 text-xs text-slate-300
                          hover:bg-gray-700 hover:text-white transition-all">
                    <i class="bi bi-pencil-square text-sm text-gray-500"></i>
                    <span>Edit Profile</span>
                </a>
                <a href="../change-password.php"
                   class="flex items-center gap-2.5 px-4 py-2.5 text-xs text-slate-300
                          hover:bg-gray-700 hover:text-white transition-all">
                    <i class="bi bi-shield-lock text-sm text-gray-500"></i>
                    <span>Update Password</span>
                </a>
                <div class="border-t border-gray-700 my-1"></div>
                <a href="../../public/logout.php"
                   class="flex items-center gap-2.5 px-4 py-2.5 text-xs text-rose-400
                          hover:bg-rose-950/30 hover:text-rose-300 transition-all font-semibold">
                    <i class="bi bi-box-arrow-right text-sm"></i>
                    <span>Sign Out</span>
                </a>
            </div>
        </div>
    </div>
</header>

<script>
    // ── Global toggleTheme function ──────────────────────────────
    function toggleTheme() {
        const isDark = document.documentElement.classList.toggle('dark');
        localStorage.setItem('theme', isDark ? 'dark' : 'light');
        window.dispatchEvent(new CustomEvent('theme-changed', { detail: { theme: isDark ? 'dark' : 'light' } }));

        // Animate icons
        const sun = document.getElementById('theme-sun-icon');
        const moon = document.getElementById('theme-moon-icon');
        if (sun) { sun.style.transform = 'rotate(360deg)'; setTimeout(() => { sun.style.transform = 'rotate(0deg)'; }, 500); }
        if (moon) { moon.style.transform = 'rotate(-30deg)'; setTimeout(() => { moon.style.transform = 'rotate(0deg)'; }, 500); }
    }

    document.addEventListener('DOMContentLoaded', function() {

        // ── Unified Hamburger — all screen sizes ─────────────────
        const hamburger    = document.getElementById('sidebar-hamburger');
        const sidebarPanel = document.getElementById('sidebar-panel');
        const backdrop     = document.getElementById('sidebar-backdrop');
        const hamLines     = hamburger ? hamburger.querySelectorAll('.ham-line') : [];
        const STORAGE_KEY  = 'sidebar_visible';
        const isMobile     = () => window.innerWidth < 768;

        // Determine initial open state
        let isOpen = isMobile() ? false : (localStorage.getItem(STORAGE_KEY) !== '0');

        function setHamIcon(open) {
            if (!hamLines.length) return;
            if (open) {
                hamLines[0].style.cssText = 'transform:rotate(45deg) translate(5px,5px); width:20px;';
                hamLines[1].style.cssText = 'opacity:0; transform:scaleX(0);';
                hamLines[2].style.cssText = 'transform:rotate(-45deg) translate(5px,-5px); width:20px;';
            } else {
                hamLines[0].style.cssText = 'transform:none; width:20px;';
                hamLines[1].style.cssText = 'opacity:1; transform:none;';
                hamLines[2].style.cssText = 'transform:none; width:14px;';
            }
            if (hamburger) hamburger.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        function applySidebar(open) {
            if (!sidebarPanel) return;
            if (open) {
                if (isMobile()) {
                    // Overlay mode on phone/tablet
                    sidebarPanel.style.position = 'fixed';
                    sidebarPanel.style.top      = '0';
                    sidebarPanel.style.left     = '0';
                    sidebarPanel.style.height   = '100vh';
                    sidebarPanel.style.width    = '256px';
                    sidebarPanel.style.transform = 'translateX(0)';
                    sidebarPanel.style.zIndex   = '50';
                    backdrop.classList.remove('hidden');
                } else {
                    // Push mode on desktop
                    sidebarPanel.style.position  = 'relative';
                    sidebarPanel.style.height    = '';
                    sidebarPanel.style.width     = '256px';
                    sidebarPanel.style.transform = 'translateX(0)';
                    sidebarPanel.style.zIndex    = '';
                    backdrop.classList.add('hidden');
                }
            } else {
                // Completely hidden — zero width, pushed off screen
                sidebarPanel.style.width     = '0px';
                sidebarPanel.style.transform = 'translateX(-100%)';
                sidebarPanel.style.position  = isMobile() ? 'fixed' : 'relative';
                sidebarPanel.style.zIndex    = isMobile() ? '50' : '';
                backdrop.classList.add('hidden');
            }
            setHamIcon(open);
            if (!isMobile()) localStorage.setItem(STORAGE_KEY, open ? '1' : '0');
        }

        // Initial render
        applySidebar(isOpen);

        // Toggle on hamburger click
        if (hamburger) {
            hamburger.addEventListener('click', () => {
                isOpen = !isOpen;
                applySidebar(isOpen);
            });
        }

        // Close on backdrop click
        if (backdrop) {
            backdrop.addEventListener('click', () => {
                isOpen = false;
                applySidebar(false);
            });
        }

        // Adapt on resize (phone ↔ desktop)
        window.addEventListener('resize', () => {
            if (isMobile()) {
                isOpen = false; // always close on mobile resize
            } else {
                isOpen = (localStorage.getItem(STORAGE_KEY) !== '0');
            }
            applySidebar(isOpen);
        });

        // Mobile search toggle

        // ── Profile Dropdown — show on hover ───────────────────
        const profileBtn = document.getElementById('profile-menu-button');
        const profileMenu = document.getElementById('profile-dropdown-menu');
        const profileContainer = document.getElementById('profile-dropdown-container');

        if (profileContainer && profileMenu) {
            let hideTimer;

            profileContainer.addEventListener('mouseenter', function() {
                clearTimeout(hideTimer);
                document.getElementById('notif-dropdown')?.classList.add('hidden');
                profileMenu.classList.remove('hidden');
                profileMenu.classList.add('dropdown-animate');
            });

            profileContainer.addEventListener('mouseleave', function() {
                // Small delay so menu stays if cursor briefly leaves button
                hideTimer = setTimeout(function() {
                    profileMenu.classList.add('hidden');
                }, 150);
            });

            profileMenu.addEventListener('mouseenter', function() {
                clearTimeout(hideTimer);
            });

            profileMenu.addEventListener('mouseleave', function() {
                hideTimer = setTimeout(function() {
                    profileMenu.classList.add('hidden');
                }, 150);
            });
        }

        // ── Notification Bell Dropdown ──────────────────────────
        const notifBtn = document.getElementById('notif-btn');
        const notifDropdown = document.getElementById('notif-dropdown');
        const notifContainer = document.getElementById('notif-container');

        if (notifBtn && notifDropdown) {
            notifBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                const isHidden = notifDropdown.classList.contains('hidden');
                // Close other dropdowns
                document.getElementById('profile-dropdown-menu')?.classList.add('hidden');
                notifDropdown.classList.toggle('hidden');
                if (isHidden) notifDropdown.classList.add('dropdown-animate');
            });
        }

        // ── Close all dropdowns on outside click ────────────────
        document.addEventListener('click', function(e) {
            if (profileContainer && !profileContainer.contains(e.target)) {
                profileMenu?.classList.add('hidden');
            }
            if (notifContainer && !notifContainer.contains(e.target)) {
                notifDropdown?.classList.add('hidden');
            }
        });

        // ── Mobile Search Toggle ─────────────────────────────────
        const mobileSearchBtn = document.getElementById('mobile-search-btn');
        const mobileSearchBar = document.getElementById('mobile-search-bar');
        const mobileSearchInput = document.getElementById('topbar-search-mobile');
        if (mobileSearchBtn && mobileSearchBar) {
            mobileSearchBtn.addEventListener('click', function() {
                mobileSearchBar.classList.toggle('hidden');
                if (!mobileSearchBar.classList.contains('hidden') && mobileSearchInput) {
                    mobileSearchInput.focus();
                }
            });
        }

        // ── Topbar Search ────────────────────────────────────────
        const searchInput = document.getElementById('topbar-search');
        const searchDropdown = document.getElementById('search-results-dropdown');
        const searchInner = document.getElementById('search-results-inner');

        if (searchInput && searchDropdown && searchInner) {
            let searchTimer;
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimer);
                const q = this.value.trim();
                if (q.length < 2) {
                    searchDropdown.classList.add('hidden');
                    return;
                }
                searchTimer = setTimeout(() => {
                    // Build search results from current page links
                    const links = document.querySelectorAll('a[href]');
                    const results = [];
                    links.forEach(link => {
                        const text = link.textContent.trim();
                        if (text.toLowerCase().includes(q.toLowerCase()) && text.length > 2 && text.length < 60) {
                            results.push({ text, href: link.href });
                        }
                    });
                    const uniqueResults = [...new Map(results.map(r => [r.text, r])).values()].slice(0, 6);

                    if (uniqueResults.length === 0) {
                        searchInner.innerHTML = '<div class="px-4 py-3 text-gray-400 text-center text-[11px]">No results found</div>';
                    } else {
                        searchInner.innerHTML = uniqueResults.map(r =>
                            `<a href="${r.href}" class="flex items-center gap-2 px-4 py-2.5
                                hover:bg-gray-700 transition-colors">
                                <i class="bi bi-search text-xs text-indigo-400"></i>
                                <span class="text-[11px] text-slate-300">${r.text}</span>
                            </a>`
                        ).join('');
                    }
                    searchDropdown.classList.remove('hidden');
                }, 200);
            });

            // Close search on outside click
            document.addEventListener('click', function(e) {
                if (!searchInput.contains(e.target) && !searchDropdown.contains(e.target)) {
                    searchDropdown.classList.add('hidden');
                }
            });

            // Keyboard navigation
            searchInput.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    searchDropdown.classList.add('hidden');
                    searchInput.blur();
                }
            });
        }

    });
</script>
