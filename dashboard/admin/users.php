<?php
/**
 * Admin Users Management Page
 */
$page_title = "Users Management";
require_once __DIR__ . '/../../includes/dashboard-header.php';

// Verify Admin privileges
require_login(['admin']);

$success_msg = "";
$error_msg = "";

// 1. Process Post operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ADD USER
    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'student';

        if (empty($name) || empty($email) || empty($password)) {
            $error_msg = "Name, Email, and Password are required fields.";
        } else {
            try {
                $pdo->beginTransaction();

                // Check unique email
                $chk = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
                $chk->execute([$email]);
                if ($chk->fetch()) {
                    throw new Exception("Email address is already in use.");
                }

                $hash = password_hash($password, PASSWORD_BCRYPT);
                $ins = $pdo->prepare("INSERT INTO users (name, email, password_hash, role, status) VALUES (?, ?, ?, ?, 'active')");
                $ins->execute([$name, $email, $hash, $role]);
                $new_user_id = $pdo->lastInsertId();

                // Insert into student/faculty table with defaults
                if ($role === 'student') {
                    $stud_ins = $pdo->prepare("INSERT INTO students (user_id, roll_no, batch, semester, program) VALUES (?, ?, ?, 1, 'Computer Engineering')");
                    $roll = 'STUD-' . bin2hex(random_bytes(3));
                    $batch = date('Y') . '-' . (date('Y') + 4);
                    $stud_ins->execute([$new_user_id, $roll, $batch]);
                } elseif ($role === 'faculty') {
                    $fac_ins = $pdo->prepare("INSERT INTO faculty (user_id, designation, department) VALUES (?, 'Assistant Professor', 'Computer Engineering')");
                    $fac_ins->execute([$new_user_id]);
                }

                // Log Activity
                $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'INSERT', 'users', ?, ?)");
                $desc = "Admin created user account $email with role $role";
                $log_stmt->execute([$user_id, $new_user_id, $desc]);

                $pdo->commit();
                $success_msg = "User $email created successfully.";

            } catch (Exception $e) {
                $pdo->rollBack();
                $error_msg = $e->getMessage();
            }
        }
    }

    // UPDATE USER DETAILS
    elseif ($action === 'edit_update') {
        $edit_user_id = (int)$_POST['user_id'];
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = $_POST['role'] ?? 'student';
        $status = $_POST['status'] ?? 'active';

        if (empty($name) || empty($email)) {
            $error_msg = "Name and Email are required.";
        } else {
            try {
                $pdo->beginTransaction();

                // Check unique email elsewhere
                $chk = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1");
                $chk->execute([$email, $edit_user_id]);
                if ($chk->fetch()) {
                    throw new Exception("Email address is already in use by another account.");
                }

                // Get original role
                $orig_stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
                $orig_stmt->execute([$edit_user_id]);
                $old_role = $orig_stmt->fetchColumn();

                // Update users
                $upd = $pdo->prepare("UPDATE users SET name = ?, email = ?, role = ?, status = ? WHERE id = ?");
                $upd->execute([$name, $email, $role, $status, $edit_user_id]);

                // Adjust child tables if role changed
                if ($old_role !== $role) {
                    // Delete old references
                    $pdo->prepare("DELETE FROM students WHERE user_id = ?")->execute([$edit_user_id]);
                    $pdo->prepare("DELETE FROM faculty WHERE user_id = ?")->execute([$edit_user_id]);

                    if ($role === 'student') {
                        $roll = 'STUD-' . bin2hex(random_bytes(3));
                        $batch = date('Y') . '-' . (date('Y') + 4);
                        $pdo->prepare("INSERT INTO students (user_id, roll_no, batch, semester, program) VALUES (?, ?, ?, 1, 'Computer Engineering')")->execute([$edit_user_id, $roll, $batch]);
                    } elseif ($role === 'faculty') {
                        $pdo->prepare("INSERT INTO faculty (user_id, designation, department) VALUES (?, 'Assistant Professor', 'Computer Engineering')")->execute([$edit_user_id]);
                    }
                }

                // Log Activity
                $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'UPDATE', 'users', ?, ?)");
                $desc = "Admin updated user details for $email";
                $log_stmt->execute([$user_id, $edit_user_id, $desc]);

                $pdo->commit();
                $success_msg = "User details updated successfully.";

            } catch (Exception $e) {
                $pdo->rollBack();
                $error_msg = $e->getMessage();
            }
        }
    }

    // DIRECT PASSWORD RESET
    elseif ($action === 'reset_password') {
        $reset_user_id = (int)$_POST['user_id'];
        $new_password = $_POST['new_password'] ?? '';

        if (strlen($new_password) < 8) {
            $error_msg = "Password must be at least 8 characters long.";
        } else {
            try {
                $hash = password_hash($new_password, PASSWORD_BCRYPT);
                $upd = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                $upd->execute([$hash, $reset_user_id]);

                // Log Activity
                $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'UPDATE', 'users', ?, ?)");
                $desc = "Admin reset password for user ID: $reset_user_id";
                $log_stmt->execute([$user_id, $reset_user_id, $desc]);

                $success_msg = "Password reset successfully.";
            } catch (PDOException $e) {
                $error_msg = "Failed to reset password.";
            }
        }
    }

    // ACTIVATE / DEACTIVATE (Destructive action confirmation modal trigger)
    elseif ($action === 'toggle_status') {
        $target_user_id = (int)$_POST['target_user_id'];
        $status = $_POST['status'] === 'active' ? 'active' : 'inactive';

        try {
            if ($target_user_id === $user_id) {
                throw new Exception("You cannot deactivate your own logged-in administrator account.");
            }

            $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE id = ?");
            $stmt->execute([$status, $target_user_id]);

            // Log Activity
            $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'UPDATE', 'users', ?, ?)");
            $desc = "Admin updated status of user ID $target_user_id to $status";
            $log_stmt->execute([$user_id, $target_user_id, $desc]);

            $success_msg = "User status updated to $status.";
        } catch (Exception $e) {
            $error_msg = $e->getMessage();
        }
    }

    // DELETE USER (Cascade deletes tables automatically via FK)
    elseif ($action === 'delete') {
        $delete_id = (int)$_POST['delete_id'];

        try {
            if ($delete_id === $user_id) {
                throw new Exception("You cannot delete your own active administrator account.");
            }

            $pdo->beginTransaction();

            $stmt = $pdo->prepare("SELECT email FROM users WHERE id = ? LIMIT 1");
            $stmt->execute([$delete_id]);
            $email = $stmt->fetchColumn();

            if ($email) {
                $del = $pdo->prepare("DELETE FROM users WHERE id = ?");
                $del->execute([$delete_id]);

                // Log Activity
                $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'DELETE', 'users', ?, ?)");
                $desc = "Admin deleted user account $email";
                $log_stmt->execute([$user_id, $delete_id, $desc]);

                $pdo->commit();
                $success_msg = "User $email deleted successfully.";
            } else {
                throw new Exception("User not found.");
            }

        } catch (Exception $e) {
            $pdo->rollBack();
            $error_msg = $e->getMessage();
        }
    }

    // BULK CSV USERS IMPORT
    elseif ($action === 'csv_import') {
        $file = $_FILES['csv_file'] ?? null;
        if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
            $error_msg = "Please select a valid CSV file.";
        } else {
            $tmp_path = $file['tmp_name'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

            if ($ext !== 'csv') {
                $error_msg = "Only CSV files are supported.";
            } else {
                try {
                    $pdo->beginTransaction();
                    $handle = fopen($tmp_path, 'r');
                    
                    // Header row: name, email, password, role
                    $headers = fgetcsv($handle);
                    
                    $row_count = 0;
                    $imported = 0;
                    $warnings = [];

                    while (($row = fgetcsv($handle)) !== false) {
                        $row_count++;
                        if (count($row) < 4) continue;

                        $name = trim($row[0]);
                        $email = trim($row[1]);
                        $plain_pass = trim($row[2]);
                        $role = strtolower(trim($row[3]));

                        if (!in_array($role, ['student', 'faculty', 'admin'])) {
                            $role = 'student';
                        }

                        // Check unique email
                        $chk = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
                        $chk->execute([$email]);
                        if ($chk->fetch()) {
                            $warnings[] = "Row $row_count: Email '$email' is already in use.";
                            continue;
                        }

                        $hash = password_hash($plain_pass, PASSWORD_BCRYPT);
                        $ins = $pdo->prepare("INSERT INTO users (name, email, password_hash, role, status) VALUES (?, ?, ?, ?, 'active')");
                        $ins->execute([$name, $email, $hash, $role]);
                        $new_id = $pdo->lastInsertId();

                        // Add matching child table details
                        if ($role === 'student') {
                            $roll = 'STUD-' . bin2hex(random_bytes(3));
                            $batch = date('Y') . '-' . (date('Y') + 4);
                            $pdo->prepare("INSERT INTO students (user_id, roll_no, batch, semester, program) VALUES (?, ?, ?, 1, 'Computer Engineering')")->execute([$new_id, $roll, $batch]);
                        } elseif ($role === 'faculty') {
                            $pdo->prepare("INSERT INTO faculty (user_id, designation, department) VALUES (?, 'Assistant Professor', 'Computer Engineering')")->execute([$new_id]);
                        }
                        $imported++;
                    }
                    fclose($handle);

                    if (!empty($warnings)) {
                        $error_msg = "Completed with issues: " . implode(" | ", $warnings);
                    }

                    // Log Activity
                    $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'INSERT', 'users', ?, ?)");
                    $desc = "Admin imported $imported users via CSV";
                    $log_stmt->execute([$user_id, 0, $desc]);

                    $pdo->commit();
                    if (empty($error_msg)) {
                        $success_msg = "Successfully imported $imported users.";
                    }

                } catch (Exception $e) {
                    $pdo->rollBack();
                    $error_msg = "CSV parsing failed: " . $e->getMessage();
                }
            }
        }
    }
}

// 2. Paginated Fetching
$role_filter = $_GET['role'] ?? 'all';
$search_query = trim($_GET['search'] ?? '');
$page = (int)($_GET['page'] ?? 1);
if ($page < 1) $page = 1;

$limit = 10;
$offset = ($page - 1) * $limit;

$params = [];
$where_clauses = [];

if ($role_filter !== 'all') {
    $where_clauses[] = "role = ?";
    $params[] = $role_filter;
}

if (!empty($search_query)) {
    $where_clauses[] = "(name LIKE ? OR email LIKE ?)";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
}

$where_sql = "";
if (!empty($where_clauses)) {
    $where_sql = "WHERE " . implode(" AND ", $where_clauses);
}

// Get Total Count
$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM users $where_sql");
$count_stmt->execute($params);
$total_rows = $count_stmt->fetchColumn();
$total_pages = ceil($total_rows / $limit);

// Get Users List
$select_sql = "SELECT id, name, email, role, status, created_at FROM users $where_sql ORDER BY id DESC LIMIT $limit OFFSET $offset";
$select_stmt = $pdo->prepare($select_sql);
$select_stmt->execute($params);
$users_list = $select_stmt->fetchAll();

// Handle Edit Details fetching
$edit_mode = false;
$edit_user = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$edit_id]);
    $edit_user = $stmt->fetch();
    if ($edit_user) {
        $edit_mode = true;
    }
}
?>

<div class="space-y-8">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-slate-900">Users Directory</h1>
            <p class="text-sm text-slate-500 font-light mt-1">Manage portal students, faculty, and administrative system accounts.</p>
        </div>
        
        <div class="flex gap-3">
            <button onclick="document.getElementById('csv-panel').classList.toggle('hidden')" class="px-4 py-2 border border-slate-200 hover:bg-slate-50 rounded-xl text-xs font-semibold text-slate-600 flex items-center gap-1.5 transition-all">
                <i class="bi bi-filetype-csv text-sm"></i>CSV Import
            </button>
        </div>
    </div>

    <!-- Alerts -->
    <?php if (!empty($success_msg)): ?>
        <div class="p-4 rounded-xl text-xs bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-start gap-2.5 max-w-5xl">
            <i class="bi bi-check-circle-fill text-sm"></i>
            <span class="font-light leading-relaxed"><?php echo htmlspecialchars($success_msg); ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($error_msg)): ?>
        <div class="p-4 rounded-xl text-xs bg-red-50 text-red-700 border border-red-200 flex items-start gap-2.5 max-w-5xl">
            <i class="bi bi-exclamation-octagon-fill text-sm"></i>
            <span class="font-light leading-relaxed"><?php echo htmlspecialchars($error_msg); ?></span>
        </div>
    <?php endif; ?>

    <!-- Bulk Import CSV hidden box -->
    <div id="csv-panel" class="hidden bg-slate-50 border border-slate-200 p-6 rounded-2xl max-w-2xl space-y-4">
        <h3 class="text-xs font-bold text-slate-700 uppercase tracking-wider"><i class="bi bi-filetype-csv mr-1.5"></i>CSV Users Bulk Uploader</h3>
        <p class="text-[11px] text-slate-500 font-light leading-relaxed">
            CSV columns header format: <code class="font-mono bg-white p-1 text-[10px] border rounded">name, email, password, role</code>.<br>
            Role must be: <code class="font-mono bg-white p-1 text-[10px] border rounded">student</code>, <code class="font-mono bg-white p-1 text-[10px] border rounded">faculty</code>, or <code class="font-mono bg-white p-1 text-[10px] border rounded">admin</code>.
        </p>
        <form action="users.php" method="POST" enctype="multipart/form-data" class="flex flex-col sm:flex-row gap-4 items-end">
            <input type="hidden" name="action" value="csv_import">
            <div class="flex-grow space-y-1">
                <label class="block text-[9px] font-bold text-slate-400 uppercase tracking-wider">Choose CSV spreadsheet</label>
                <input type="file" name="csv_file" class="w-full text-xs border border-slate-200 rounded-xl p-2 bg-white" accept=".csv" required>
            </div>
            <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-semibold text-white bg-primary hover:bg-primaryHover transition-all shadow-sm">
                Import Accounts
            </button>
        </form>
    </div>

    <!-- Filter and Search controls bar -->
    <div class="bg-white border border-slate-200 p-4 rounded-2xl shadow-sm flex flex-wrap gap-4 items-center justify-between">
        <form action="users.php" method="GET" class="flex flex-wrap gap-4 items-center">
            <!-- Search -->
            <div class="relative w-60">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                    <i class="bi bi-search text-xs"></i>
                </span>
                <input type="text" name="search" placeholder="Search name or email..." class="w-full pl-9 pr-4 py-2 border border-slate-200 rounded-xl text-xs font-light focus:outline-none focus:border-primary transition-all bg-slate-50" value="<?php echo htmlspecialchars($search_query); ?>">
            </div>

            <!-- Role select filter -->
            <select name="role" onchange="this.form.submit()" class="px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50 focus:outline-none">
                <option value="all" <?php echo $role_filter === 'all' ? 'selected' : ''; ?>>All Roles</option>
                <option value="student" <?php echo $role_filter === 'student' ? 'selected' : ''; ?>>Students</option>
                <option value="faculty" <?php echo $role_filter === 'faculty' ? 'selected' : ''; ?>>Faculty</option>
                <option value="admin" <?php echo $role_filter === 'admin' ? 'selected' : ''; ?>>Admins</option>
            </select>
        </form>
    </div>

    <!-- Main directory layout -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Left: Users table directory (2/3 width) -->
        <div class="lg:col-span-2 bg-white border border-slate-200 rounded-2xl p-6 shadow-sm flex flex-col justify-between">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs font-light">
                    <thead class="bg-slate-50 text-slate-500 font-semibold uppercase tracking-wider">
                        <tr>
                            <th class="px-6 py-3.5">User Details</th>
                            <th class="px-6 py-3.5 text-center">Role</th>
                            <th class="px-6 py-3.5 text-center">Status</th>
                            <th class="px-6 py-3.5 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-600 bg-white">
                        <?php if (empty($users_list)): ?>
                            <tr>
                                <td colspan="4" class="px-6 py-4 text-center text-slate-400">No users found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($users_list as $u): ?>
                                <tr>
                                    <td class="px-6 py-4">
                                        <div class="flex flex-col">
                                            <span class="font-semibold text-slate-800"><?php echo htmlspecialchars($u['name']); ?></span>
                                            <span class="text-[10px] text-slate-400 font-light mt-0.5"><?php echo htmlspecialchars($u['email']); ?></span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wide <?php echo $u['role'] === 'admin' ? 'bg-rose-50 text-rose-700' : ($u['role'] === 'faculty' ? 'bg-emerald-50 text-emerald-700' : 'bg-indigo-50 text-primary'); ?>">
                                            <?php echo htmlspecialchars($u['role']); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <!-- Status Toggle Form -->
                                        <form action="users.php?role=<?php echo $role_filter; ?>&search=<?php echo urlencode($search_query); ?>&page=<?php echo $page; ?>" method="POST" class="inline" onsubmit="return confirm('Toggle status for this user?');">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="target_user_id" value="<?php echo $u['id']; ?>">
                                            <input type="hidden" name="status" value="<?php echo $u['status'] === 'active' ? 'inactive' : 'active'; ?>">
                                            <button type="submit" class="px-2.5 py-1 rounded-full text-[10px] font-bold border transition-all <?php echo $u['status'] === 'active' ? 'bg-emerald-50 text-emerald-700 border-emerald-100' : 'bg-rose-50 text-rose-700 border-rose-100'; ?>">
                                                <?php echo ucfirst($u['status']); ?>
                                            </button>
                                        </form>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <div class="flex gap-2 justify-center">
                                            <a href="users.php?edit=<?php echo $u['id']; ?>&role=<?php echo $role_filter; ?>&search=<?php echo urlencode($search_query); ?>&page=<?php echo $page; ?>" class="px-2.5 py-1 rounded-lg text-[10px] font-semibold text-white bg-primary hover:bg-primaryHover transition-all shadow-sm">
                                                Manage
                                            </a>
                                            <form action="users.php?role=<?php echo $role_filter; ?>&search=<?php echo urlencode($search_query); ?>&page=<?php echo $page; ?>" method="POST" onsubmit="return confirm('Delete this user permanently from database? This deletes all coursework, grades, and enrollments cascade.');" class="inline">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="delete_id" value="<?php echo $u['id']; ?>">
                                                <button type="submit" class="px-2.5 py-1 rounded-lg text-[10px] font-bold text-rose-600 bg-rose-50 border border-rose-100 hover:bg-rose-100 transition-all">
                                                    Delete
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination list -->
            <?php if ($total_pages > 1): ?>
                <div class="pt-6 border-t border-slate-100 flex items-center justify-between">
                    <span class="text-xs text-slate-400 font-light">Page <?php echo $page; ?> of <?php echo $total_pages; ?></span>
                    <div class="flex gap-1">
                        <?php if ($page > 1): ?>
                            <a href="users.php?role=<?php echo $role_filter; ?>&search=<?php echo urlencode($search_query); ?>&page=<?php echo $page - 1; ?>" class="px-3 py-1.5 border border-slate-200 rounded-lg text-[10px] font-semibold text-slate-600 hover:bg-slate-50">Previous</a>
                        <?php endif; ?>
                        <?php if ($page < $total_pages): ?>
                            <a href="users.php?role=<?php echo $role_filter; ?>&search=<?php echo urlencode($search_query); ?>&page=<?php echo $page + 1; ?>" class="px-3 py-1.5 border border-slate-200 rounded-lg text-[10px] font-semibold text-slate-600 hover:bg-slate-50">Next</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Right: Action CRUD panel (1/3 width) -->
        <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm h-fit space-y-6">
            <?php if ($edit_mode): ?>
                <!-- Edit User -->
                <div class="space-y-4">
                    <h3 class="text-sm font-bold text-slate-800 border-b border-slate-100 pb-2">Edit Account details</h3>
                    <form action="users.php" method="POST" class="space-y-3">
                        <input type="hidden" name="action" value="edit_update">
                        <input type="hidden" name="user_id" value="<?php echo $edit_user['id']; ?>">

                        <div class="space-y-1">
                            <label for="name" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Display Name</label>
                            <input type="text" name="name" id="name" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" value="<?php echo htmlspecialchars($edit_user['name']); ?>" required>
                        </div>

                        <div class="space-y-1">
                            <label for="email" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Email Address</label>
                            <input type="email" name="email" id="email" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" value="<?php echo htmlspecialchars($edit_user['email']); ?>" required>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div class="space-y-1">
                                <label for="role" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Role</label>
                                <select name="role" id="role" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50">
                                    <option value="student" <?php echo $edit_user['role'] === 'student' ? 'selected' : ''; ?>>Student</option>
                                    <option value="faculty" <?php echo $edit_user['role'] === 'faculty' ? 'selected' : ''; ?>>Faculty</option>
                                    <option value="admin" <?php echo $edit_user['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                </select>
                            </div>
                            <div class="space-y-1">
                                <label for="status" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Status</label>
                                <select name="status" id="status" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50">
                                    <option value="active" <?php echo $edit_user['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                                    <option value="inactive" <?php echo $edit_user['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                </select>
                            </div>
                        </div>

                        <div class="pt-2 flex gap-2">
                            <button type="submit" class="flex-grow py-2 rounded-xl text-xs font-semibold text-white bg-primary hover:bg-primaryHover transition-all shadow-sm">Update User</button>
                            <a href="users.php" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 transition-all text-center">Cancel</a>
                        </div>
                    </form>
                </div>

                <!-- Reset Password section -->
                <div class="border-t border-slate-100 pt-4 space-y-4">
                    <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Reset Account Password</h3>
                    <form action="users.php" method="POST" class="space-y-3" onsubmit="return confirm('Reset password for this user?');">
                        <input type="hidden" name="action" value="reset_password">
                        <input type="hidden" name="user_id" value="<?php echo $edit_user['id']; ?>">

                        <div class="space-y-1">
                            <label for="new_password" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">New Password <span class="font-light normal-case">(min. 8 characters)</span></label>
                            <input type="password" name="new_password" id="new_password" minlength="8" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" placeholder="Min. 8 characters" required>
                        </div>

                        <button type="submit" class="w-full py-2 rounded-xl text-xs font-semibold text-rose-600 bg-rose-50 border border-rose-100 hover:bg-rose-100 transition-all">
                            Override Password
                        </button>
                    </form>
                </div>

            <?php else: ?>
                <!-- Add User -->
                <h3 class="text-sm font-bold text-slate-800 border-b border-slate-100 pb-2">Add New Account</h3>
                <form action="users.php" method="POST" class="space-y-4">
                    <input type="hidden" name="action" value="add">

                    <div class="space-y-1">
                        <label for="name" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Full Name</label>
                        <input type="text" name="name" id="name" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" placeholder="e.g. John Doe" required>
                    </div>

                    <div class="space-y-1">
                        <label for="email" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Email Address</label>
                        <input type="email" name="email" id="email" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" placeholder="e.g. john@ce.edu" required>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-1">
                            <label for="password" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Password</label>
                            <input type="password" name="password" id="password" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" placeholder="••••••••" required>
                        </div>
                        <div class="space-y-1">
                            <label for="role" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">System Role</label>
                            <select name="role" id="role" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50">
                                <option value="student">Student</option>
                                <option value="faculty">Faculty</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                    </div>

                    <button type="submit" class="w-full py-2.5 rounded-xl text-xs font-semibold text-white bg-primary hover:bg-primaryHover transition-all shadow-sm">
                        Create User
                    </button>
                </form>
            <?php endif; ?>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../../includes/dashboard-footer.php'; ?>
