<?php
/**
 * Role-Based Dynamic Sidebar — Luxury Redesign with Collapsible + Sliding Pill
 */
$current_file = basename($_SERVER['PHP_SELF']);

$menu_items = [];
if ($user_role === 'student') {
    $menu_items = [
        ['label' => 'Dashboard',    'url' => 'dashboard.php',   'icon' => 'bi-grid-1x2-fill'],
        ['label' => 'Profile',      'url' => 'profile.php',     'icon' => 'bi-person-circle'],
        ['label' => 'My Courses',   'url' => 'courses.php',     'icon' => 'bi-book-fill'],
        ['label' => 'Grades',       'url' => 'grades.php',      'icon' => 'bi-trophy-fill'],
        ['label' => 'Attendance',   'url' => 'attendance.php',  'icon' => 'bi-calendar2-check-fill'],
        ['label' => 'Assignments',  'url' => 'assignments.php', 'icon' => 'bi-file-earmark-code-fill'],
        ['label' => 'My Memories',  'url' => 'memories.php',    'icon' => 'bi-camera-fill'],
        ['label' => 'Notices',      'url' => 'notices.php',     'icon' => 'bi-bell-fill'],
    ];
} elseif ($user_role === 'faculty') {
    $menu_items = [
        ['label' => 'Dashboard',        'url' => 'dashboard.php',       'icon' => 'bi-grid-1x2-fill'],
        ['label' => 'My Students',      'url' => 'students.php',        'icon' => 'bi-people-fill'],
        ['label' => 'My Courses',       'url' => 'courses.php',         'icon' => 'bi-book-fill'],
        ['label' => 'Lectures',         'url' => 'lectures.php',        'icon' => 'bi-play-circle-fill'],
        ['label' => 'Grades',           'url' => 'grades.php',          'icon' => 'bi-trophy-fill'],
        ['label' => 'Attendance',       'url' => 'attendance.php',      'icon' => 'bi-calendar2-check-fill'],
        ['label' => 'Course Materials', 'url' => 'materials.php',       'icon' => 'bi-journal-code'],
        ['label' => 'Announcements',    'url' => 'announcements.php',   'icon' => 'bi-megaphone-fill'],
    ];
} elseif ($user_role === 'admin') {
    $menu_items = [
        ['label' => 'Dashboard',         'url' => 'dashboard.php',    'icon' => 'bi-grid-1x2-fill'],
        ['label' => 'Users',             'url' => 'users.php',        'icon' => 'bi-people-fill'],
        ['label' => 'Faculty',           'url' => 'faculty-manage.php','icon' => 'bi-person-badge-fill'],
        ['label' => 'Courses',           'url' => 'courses.php',      'icon' => 'bi-book-fill'],
        ['label' => 'Programs',          'url' => 'programs.php',     'icon' => 'bi-mortarboard-fill'],
        ['label' => 'Grades',            'url' => 'grades.php',       'icon' => 'bi-trophy-fill'],
        ['label' => 'Attendance',        'url' => 'attendance.php',   'icon' => 'bi-calendar2-check-fill'],
        ['label' => 'Media Library',     'url' => 'media.php',        'icon' => 'bi-images'],
        ['label' => 'Content',           'url' => 'content.php',      'icon' => 'bi-pencil-square'],
        ['label' => 'Messages',          'url' => 'messages.php',     'icon' => 'bi-chat-left-dots-fill'],
        ['label' => 'Settings',          'url' => 'settings.php',     'icon' => 'bi-gear-wide-connected'],
        ['label' => 'Activity Log',      'url' => 'activity-log.php', 'icon' => 'bi-journal-text'],
    ];
}
?>

<!-- Mobile Sidebar Backdrop -->
<div id="sidebar-backdrop" class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-40 hidden transition-all duration-300"></div>

<!-- Left Sidebar Panel -->
<aside id="sidebar-panel"
       class="inset-y-0 left-0 w-64 bg-gray-900 dark:bg-gray-950 text-slate-300 z-50
              transform transition-all duration-300 ease-in-out flex flex-col justify-between shrink-0
              border-r border-gray-800"
       style="position: relative; width: 256px;">

    <div class="flex flex-col flex-grow overflow-hidden">
        <!-- ── Logo Branding Header ── -->
        <div class="h-20 bg-gray-950 flex items-center px-5 border-b border-gray-800 shrink-0">
            <!-- Logo area: full + icon-only states -->
            <a href="<?php echo getBaseUrlPath(); ?>/public/index.php"
               class="flex items-center gap-3 group w-full overflow-hidden">
                <div class="w-9 h-9 rounded-xl overflow-hidden shadow-lg shrink-0
                            group-hover:scale-105 transition-transform duration-200">
                    <img src="<?php echo getBaseUrlPath(); ?>/public/assets/images/logo.jpg.png" alt="CE Dept Logo" class="w-full h-full object-contain">
                </div>
                <div class="flex flex-col overflow-hidden sidebar-branding-text">
                    <span class="text-sm font-extrabold tracking-tight text-white
                                 group-hover:text-indigo-400 transition-colors duration-200 truncate">COMP ENG</span>
                    <span class="text-[9px] uppercase font-bold tracking-widest text-slate-500 -mt-0.5">Control Panel</span>
                </div>
            </a>
            <!-- Desktop collapse toggle removed — use hamburger in topbar -->

        </div>

        <!-- ── Role Badge ── -->
        <div class="px-5 py-3 border-b border-gray-800 shrink-0 sidebar-branding-text">
            <?php
            $role_colors = [
                'admin'   => 'bg-rose-900/40 text-rose-300 border-rose-700/40',
                'faculty' => 'bg-emerald-900/40 text-emerald-300 border-emerald-700/40',
                'student' => 'bg-indigo-900/40 text-indigo-300 border-indigo-700/40',
            ];
            $rc = $role_colors[$user_role] ?? 'bg-slate-800 text-slate-300 border-slate-700';
            ?>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border text-[9px] font-bold uppercase tracking-widest <?php echo $rc; ?>">
                <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                <?php echo htmlspecialchars($user_role); ?> portal
            </div>
        </div>

        <!-- ── Navigation Items ── -->
        <nav class="flex-1 px-3 py-4 space-y-0.5 overflow-y-auto" id="sidebar-nav">
            <?php foreach ($menu_items as $idx => $item): ?>
                <?php $is_active = ($current_file === $item['url']); ?>
                <a href="<?php echo htmlspecialchars($item['url']); ?>"
                   class="sidebar-nav-item relative flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl text-sm
                          transition-all duration-200 group
                          <?php echo $is_active
                              ? 'bg-indigo-600 text-white font-semibold shadow-md shadow-indigo-600/30 sidebar-link-active'
                              : 'text-slate-400 hover:bg-gray-800 hover:text-slate-100 font-light'; ?>"
                   style="animation-delay: <?php echo $idx * 40; ?>ms;">
                    <i class="bi <?php echo htmlspecialchars($item['icon']); ?>
                               text-base shrink-0
                               <?php echo $is_active ? 'text-white' : 'text-slate-500 group-hover:text-indigo-400'; ?>
                               transition-colors duration-200"></i>
                    <span class="sidebar-label truncate"><?php echo htmlspecialchars($item['label']); ?></span>
                    <!-- Tooltip (shows in collapsed mode) -->
                    <span class="sidebar-tooltip"><?php echo htmlspecialchars($item['label']); ?></span>
                    <!-- Active indicator dot -->
                    <?php if ($is_active): ?>
                        <span class="ml-auto w-1.5 h-1.5 rounded-full bg-indigo-300 sidebar-label"></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>

    <!-- ── Sidebar Footer ── -->
    <div class="p-3 border-t border-gray-800 bg-gray-950/60 space-y-0.5 shrink-0">
        <a href="<?php echo getBaseUrlPath(); ?>/dashboard/change-password.php"
           class="sidebar-nav-item relative flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs
                  text-slate-400 hover:text-slate-100 hover:bg-gray-800 transition-all font-light
                  <?php echo ($current_file === 'change-password.php') ? 'bg-gray-800 text-slate-200' : ''; ?>">
            <i class="bi bi-shield-lock-fill text-sm text-slate-500 shrink-0"></i>
            <span class="sidebar-label sidebar-footer-text">Update Password</span>
            <span class="sidebar-tooltip">Update Password</span>
        </a>
        <a href="<?php echo getBaseUrlPath(); ?>/public/logout.php"
           class="sidebar-nav-item relative flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs
                  text-rose-400 hover:text-rose-300 hover:bg-rose-950/30 transition-all font-semibold">
            <i class="bi bi-box-arrow-right text-sm shrink-0"></i>
            <span class="sidebar-label sidebar-footer-text">Sign Out</span>
            <span class="sidebar-tooltip">Sign Out</span>
        </a>
    </div>
</aside>



