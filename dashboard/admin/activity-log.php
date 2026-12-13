<?php
/**
 * Admin Security and Operations Audit Trails
 */
$page_title = "Audit Trails Log";
require_once __DIR__ . '/../../includes/dashboard-header.php';

// Verify Admin privileges
require_login(['admin']);

// 1. Paginated Audit logs
// Allowlist filter values to prevent SQL injection via interpolated WHERE clauses
$allowed_actions = ['all', 'INSERT', 'UPDATE', 'DELETE', 'LOGIN'];
$allowed_tables  = ['all', 'users', 'courses', 'grades', 'attendance', 'media', 'programs', 'site_content', 'announcements', 'enrollments', 'settings'];

$raw_action = $_GET['action_type'] ?? 'all';
$raw_table  = $_GET['table_name']  ?? 'all';

$action_filter = in_array($raw_action, $allowed_actions, true) ? $raw_action : 'all';
$table_filter  = in_array($raw_table,  $allowed_tables,  true) ? $raw_table  : 'all';
$search_query  = trim($_GET['search'] ?? '');
$page = (int)($_GET['page'] ?? 1);
if ($page < 1) $page = 1;

$limit = 15;
$offset = ($page - 1) * $limit;

$params = [];
$where_clauses = [];

if ($action_filter !== 'all') {
    $where_clauses[] = "l.action = ?";
    $params[] = $action_filter;
}

if ($table_filter !== 'all') {
    $where_clauses[] = "l.target_table = ?";
    $params[] = $table_filter;
}

if (!empty($search_query)) {
    $where_clauses[] = "(l.description LIKE ? OR u.name LIKE ?)";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
}

$where_sql = "";
if (!empty($where_clauses)) {
    $where_sql = "WHERE " . implode(" AND ", $where_clauses);
}

try {
    // Get total count
    $count_stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM activity_log l
        LEFT JOIN users u ON l.user_id = u.id
        $where_sql
    ");
    $count_stmt->execute($params);
    $total_rows = $count_stmt->fetchColumn();
    $total_pages = ceil($total_rows / $limit);

    // Get logs list
    $select_stmt = $pdo->prepare("
        SELECT l.id, l.action, l.target_table, l.description, l.created_at, u.name as actor_name 
        FROM activity_log l
        LEFT JOIN users u ON l.user_id = u.id
        $where_sql
        ORDER BY l.id DESC
        LIMIT $limit OFFSET $offset
    ");
    $select_stmt->execute($params);
    $logs_list = $select_stmt->fetchAll();

} catch (PDOException $e) {
    $total_rows = 0;
    $total_pages = 0;
    $logs_list = [];
}
?>

<div class="space-y-8">
    <div>
        <h1 class="text-3xl font-bold tracking-tight text-slate-900">Audit Trails</h1>
        <p class="text-sm text-slate-500 font-light mt-1">Review operations, logins, user updates, and grade overrides system-wide.</p>
    </div>

    <!-- Filters Bar -->
    <div class="bg-white border border-slate-200 p-4 rounded-2xl shadow-sm flex flex-wrap gap-4 items-center justify-between">
        <form action="activity-log.php" method="GET" class="flex flex-wrap gap-4 items-center">
            
            <!-- Search -->
            <div class="relative w-64">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                    <i class="bi bi-search text-xs"></i>
                </span>
                <input type="text" name="search" placeholder="Search actor or description..." class="w-full pl-9 pr-4 py-2 border border-slate-200 rounded-xl text-xs font-light focus:outline-none focus:border-primary transition-all bg-slate-50" value="<?php echo htmlspecialchars($search_query); ?>">
            </div>

            <!-- Action Select filter -->
            <select name="action_type" onchange="this.form.submit()" class="px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50 focus:outline-none">
                <option value="all" <?php echo $action_filter === 'all' ? 'selected' : ''; ?>>All Actions</option>
                <option value="INSERT" <?php echo $action_filter === 'INSERT' ? 'selected' : ''; ?>>Insert</option>
                <option value="UPDATE" <?php echo $action_filter === 'UPDATE' ? 'selected' : ''; ?>>Update</option>
                <option value="DELETE" <?php echo $action_filter === 'DELETE' ? 'selected' : ''; ?>>Delete</option>
                <option value="LOGIN" <?php echo $action_filter === 'LOGIN' ? 'selected' : ''; ?>>Login</option>
            </select>

            <!-- Table Target Filter -->
            <select name="table_name" onchange="this.form.submit()" class="px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50 focus:outline-none">
                <option value="all" <?php echo $table_filter === 'all' ? 'selected' : ''; ?>>All Modules</option>
                <option value="users" <?php echo $table_filter === 'users' ? 'selected' : ''; ?>>Users</option>
                <option value="courses" <?php echo $table_filter === 'courses' ? 'selected' : ''; ?>>Courses</option>
                <option value="grades" <?php echo $table_filter === 'grades' ? 'selected' : ''; ?>>Grades</option>
                <option value="attendance" <?php echo $table_filter === 'attendance' ? 'selected' : ''; ?>>Attendance</option>
                <option value="media" <?php echo $table_filter === 'media' ? 'selected' : ''; ?>>Media</option>
                <option value="programs" <?php echo $table_filter === 'programs' ? 'selected' : ''; ?>>Programs</option>
                <option value="site_content" <?php echo $table_filter === 'site_content' ? 'selected' : ''; ?>>CMS Content</option>
            </select>

        </form>
    </div>

    <!-- Audit logs table -->
    <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm flex flex-col justify-between">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs font-light">
                <thead class="bg-slate-50 text-slate-500 font-semibold uppercase tracking-wider">
                    <tr>
                        <th class="px-6 py-3.5">Log ID</th>
                        <th class="px-6 py-3.5">Actor</th>
                        <th class="px-6 py-3.5 text-center">Action</th>
                        <th class="px-6 py-3.5 text-center">Module</th>
                        <th class="px-6 py-3.5">Log Description</th>
                        <th class="px-6 py-3.5">Timestamp</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-600 bg-white">
                    <?php if (empty($logs_list)): ?>
                        <tr>
                            <td colspan="6" class="px-6 py-4 text-center text-slate-400">No activity logs recorded matching criteria.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs_list as $log): ?>
                            <?php 
                                $action_class = 'bg-slate-50 text-slate-600 border-slate-100';
                                if ($log['action'] === 'INSERT') {
                                    $action_class = 'bg-emerald-50 text-emerald-700 border-emerald-100';
                                } elseif ($log['action'] === 'UPDATE') {
                                    $action_class = 'bg-amber-50 text-amber-700 border-amber-100';
                                } elseif ($log['action'] === 'DELETE') {
                                    $action_class = 'bg-rose-50 text-rose-700 border-rose-100';
                                } elseif ($log['action'] === 'LOGIN') {
                                    $action_class = 'bg-indigo-50 text-primary border-indigo-100';
                                }
                            ?>
                            <tr>
                                <td class="px-6 py-4 font-mono font-semibold text-slate-400">#<?php echo $log['id']; ?></td>
                                <td class="px-6 py-4 font-semibold text-slate-800"><?php echo htmlspecialchars($log['actor_name'] ?? 'System/Anonymous'); ?></td>
                                <td class="px-6 py-4 text-center">
                                    <span class="px-2 py-0.5 border rounded text-[9px] font-bold uppercase tracking-wider <?php echo $action_class; ?>">
                                        <?php echo htmlspecialchars($log['action']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="px-2 py-0.5 border border-slate-150 rounded text-[9px] font-mono font-semibold uppercase text-slate-500">
                                        <?php echo htmlspecialchars($log['target_table']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 font-light text-slate-700"><?php echo htmlspecialchars($log['description']); ?></td>
                                <td class="px-6 py-4 font-mono text-slate-400 whitespace-nowrap"><?php echo date('Y-m-d H:i:s', strtotime($log['created_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="pt-6 border-t border-slate-100 flex items-center justify-between">
                <span class="text-xs text-slate-400 font-light">Page <?php echo $page; ?> of <?php echo $total_pages; ?></span>
                <div class="flex gap-1">
                    <?php if ($page > 1): ?>
                        <a href="activity-log.php?action_type=<?php echo $action_filter; ?>&table_name=<?php echo $table_filter; ?>&search=<?php echo urlencode($search_query); ?>&page=<?php echo $page - 1; ?>" class="px-3 py-1.5 border border-slate-200 rounded-lg text-[10px] font-semibold text-slate-600 hover:bg-slate-50">Previous</a>
                    <?php endif; ?>
                    <?php if ($page < $total_pages): ?>
                        <a href="activity-log.php?action_type=<?php echo $action_filter; ?>&table_name=<?php echo $table_filter; ?>&search=<?php echo urlencode($search_query); ?>&page=<?php echo $page + 1; ?>" class="px-3 py-1.5 border border-slate-200 rounded-lg text-[10px] font-semibold text-slate-600 hover:bg-slate-50">Next</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/dashboard-footer.php'; ?>
