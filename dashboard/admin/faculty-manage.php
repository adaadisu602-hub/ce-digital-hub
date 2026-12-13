<?php
/**
 * Admin Faculty Management — Edit instructor cards shown on the landing page
 */
$page_title = "Faculty Management";
require_once __DIR__ . '/../../includes/dashboard-header.php';
require_login(['admin']);

$success_msg = "";
$error_msg   = "";

// ── Upload helper ─────────────────────────────────────────────────────────
function uploadFacultyPhoto($file, $old_path = '') {
    $allowed_ext  = ['jpg','jpeg','png','webp','gif'];
    $allowed_mime = ['image/jpeg','image/png','image/webp','image/gif'];
    $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $mime = mime_content_type($file['tmp_name']);

    if (!in_array($ext, $allowed_ext) || !in_array($mime, $allowed_mime)) {
        throw new Exception("Only JPG, PNG, WEBP or GIF images allowed.");
    }
    if ($file['size'] > 5 * 1024 * 1024) throw new Exception("Photo must be under 5MB.");

    $dir = __DIR__ . '/../../uploads/faculty/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);

    // Delete old file if exists
    if (!empty($old_path)) {
        $abs = __DIR__ . '/../../' . ltrim(str_replace('../', '', $old_path), '/');
        if (file_exists($abs) && strpos(realpath($abs), realpath(__DIR__ . '/../../uploads')) === 0) {
            @unlink($abs);
        }
    }

    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    move_uploaded_file($file['tmp_name'], $dir . $name);
    return 'uploads/faculty/' . $name;
}

// ── POST handlers ─────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ── ADD faculty member ─────────────────────────────────────────────
    if ($action === 'add') {
        $name         = trim($_POST['name'] ?? '');
        $email        = trim($_POST['email'] ?? '');
        $password     = $_POST['password'] ?? 'password';
        $designation  = trim($_POST['designation'] ?? 'Assistant Professor');
        $specialization = trim($_POST['specialization'] ?? '');
        $bio          = trim($_POST['bio'] ?? '');
        $phone        = trim($_POST['phone'] ?? '');

        if (empty($name) || empty($email)) {
            $error_msg = "Name and Email are required.";
        } else {
            try {
                $pdo->beginTransaction();

                // Check email unique
                $chk = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
                $chk->execute([$email]);
                if ($chk->fetch()) throw new Exception("Email already in use.");

                $hash = password_hash($password, PASSWORD_BCRYPT);
                $ins  = $pdo->prepare("INSERT INTO users (name, email, password_hash, role, status) VALUES (?, ?, ?, 'faculty', 'active')");
                $ins->execute([$name, $email, $hash]);
                $new_uid = $pdo->lastInsertId();

                // Upload photo
                $photo_path = '';
                if (!empty($_FILES['photo']['name'])) {
                    $photo_path = uploadFacultyPhoto($_FILES['photo']);
                }

                $fac = $pdo->prepare("INSERT INTO faculty (user_id, designation, department, specialization, bio, phone, photo) VALUES (?, ?, 'Computer Engineering', ?, ?, ?, ?)");
                $fac->execute([$new_uid, $designation, $specialization, $bio, $phone, $photo_path]);

                $pdo->commit();
                $success_msg = "Faculty member '$name' added successfully.";
            } catch (Exception $e) {
                $pdo->rollBack();
                $error_msg = $e->getMessage();
            }
        }
    }

    // ── EDIT faculty member ────────────────────────────────────────────
    elseif ($action === 'edit') {
        $fac_id       = (int)($_POST['fac_id'] ?? 0);
        $name         = trim($_POST['name'] ?? '');
        $email        = trim($_POST['email'] ?? '');
        $designation  = trim($_POST['designation'] ?? '');
        $specialization = trim($_POST['specialization'] ?? '');
        $bio          = trim($_POST['bio'] ?? '');
        $phone        = trim($_POST['phone'] ?? '');

        if ($fac_id <= 0 || empty($name)) {
            $error_msg = "Invalid data submitted.";
        } else {
            try {
                $pdo->beginTransaction();

                // Get current user_id and old photo
                $cur = $pdo->prepare("SELECT f.user_id, f.photo FROM faculty f WHERE f.id = ? LIMIT 1");
                $cur->execute([$fac_id]);
                $cur_row = $cur->fetch();
                if (!$cur_row) throw new Exception("Faculty not found.");

                // Update user
                $upd_u = $pdo->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
                $upd_u->execute([$name, $email, $cur_row['user_id']]);

                // Handle new photo upload
                $photo_path = $cur_row['photo'];
                if (!empty($_FILES['photo']['name'])) {
                    $photo_path = uploadFacultyPhoto($_FILES['photo'], $cur_row['photo']);
                }

                // Update faculty record
                $upd_f = $pdo->prepare("UPDATE faculty SET designation=?, specialization=?, bio=?, phone=?, photo=? WHERE id=?");
                $upd_f->execute([$designation, $specialization, $bio, $phone, $photo_path, $fac_id]);

                $pdo->commit();
                $success_msg = "Faculty member updated successfully.";
            } catch (Exception $e) {
                $pdo->rollBack();
                $error_msg = $e->getMessage();
            }
        }
    }

    // ── DELETE faculty member ──────────────────────────────────────────
    elseif ($action === 'delete') {
        $fac_id = (int)($_POST['fac_id'] ?? 0);
        if ($fac_id > 0) {
            try {
                $pdo->beginTransaction();

                // Get user_id and photo to clean up
                $cur = $pdo->prepare("SELECT user_id, photo FROM faculty WHERE id = ? LIMIT 1");
                $cur->execute([$fac_id]);
                $row = $cur->fetch();

                if ($row) {
                    // Delete photo file
                    if (!empty($row['photo'])) {
                        $abs = __DIR__ . '/../../' . ltrim($row['photo'], './');
                        if (file_exists($abs)) @unlink($abs);
                    }
                    // CASCADE will delete faculty row too
                    $del = $pdo->prepare("DELETE FROM users WHERE id = ?");
                    $del->execute([$row['user_id']]);
                }

                $pdo->commit();
                $success_msg = "Faculty member deleted.";
            } catch (Exception $e) {
                $pdo->rollBack();
                $error_msg = $e->getMessage();
            }
        }
    }
}

// ── Fetch all faculty with user data ──────────────────────────────────────
$faculty_list = [];
try {
    $faculty_list = $pdo->query("
        SELECT f.id, f.designation, f.specialization, f.bio, f.phone, f.photo,
               u.id AS user_id, u.name, u.email, u.status
        FROM faculty f
        JOIN users u ON f.user_id = u.id
        ORDER BY u.name ASC
    ")->fetchAll();
} catch (PDOException $e) {}

// ── Edit mode: preload data ───────────────────────────────────────────────
$edit_item = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    foreach ($faculty_list as $f) {
        if ($f['id'] == $edit_id) { $edit_item = $f; break; }
    }
}
?>

<div class="space-y-6">

    <!-- Page Header -->
    <div class="flex items-center justify-between flex-wrap gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Faculty Management</h1>
            <p class="text-sm text-slate-500 dark:text-gray-400 font-light mt-0.5">Manage instructor cards displayed on the public landing page.</p>
        </div>
        <a href="?add=1" class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 transition-all shadow-sm shadow-indigo-500/30 flex items-center gap-2">
            <i class="bi bi-person-plus-fill"></i> Add New Faculty
        </a>
    </div>

    <!-- Alerts -->
    <?php if (!empty($success_msg)): ?>
    <div class="p-4 rounded-xl text-xs bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-700/40 flex items-center gap-2">
        <i class="bi bi-check-circle-fill"></i> <?php echo htmlspecialchars($success_msg); ?>
    </div>
    <?php endif; ?>
    <?php if (!empty($error_msg)): ?>
    <div class="p-4 rounded-xl text-xs bg-red-50 dark:bg-red-900/20 text-red-700 dark:text-red-300 border border-red-200 dark:border-red-700/40 flex items-center gap-2">
        <i class="bi bi-exclamation-octagon-fill"></i> <?php echo htmlspecialchars($error_msg); ?>
    </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- ── ADD / EDIT FORM ── -->
        <?php if (isset($_GET['add']) || $edit_item): ?>
        <div class="bg-white dark:bg-gray-800 border border-slate-200 dark:border-gray-700 rounded-2xl p-6 shadow-sm">
            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-200 mb-5 pb-3 border-b border-slate-100 dark:border-gray-700">
                <i class="bi bi-<?php echo $edit_item ? 'pencil-square' : 'person-plus-fill'; ?> mr-1.5 text-indigo-500"></i>
                <?php echo $edit_item ? 'Edit Faculty Member' : 'Add New Faculty'; ?>
            </h3>
            <form method="POST" enctype="multipart/form-data" class="space-y-4">
                <input type="hidden" name="action" value="<?php echo $edit_item ? 'edit' : 'add'; ?>">
                <?php if ($edit_item): ?>
                <input type="hidden" name="fac_id" value="<?php echo $edit_item['id']; ?>">
                <?php endif; ?>

                <!-- Photo preview + upload -->
                <div class="flex items-center gap-4">
                    <div class="w-16 h-16 rounded-2xl overflow-hidden bg-slate-100 dark:bg-gray-700 border border-slate-200 dark:border-gray-600 shrink-0" id="photo-preview-wrap">
                        <?php if ($edit_item && !empty($edit_item['photo'])): ?>
                        <img src="<?php echo htmlspecialchars(getBaseUrlPath() . '/' . ltrim($edit_item['photo'], './')); ?>" id="photo-preview" class="w-full h-full object-cover">
                        <?php else: ?>
                        <div class="w-full h-full flex items-center justify-center text-slate-300 dark:text-gray-600" id="photo-preview">
                            <i class="bi bi-person-fill text-3xl"></i>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="flex-1">
                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Photo <span class="normal-case font-light">(JPG/PNG/WEBP, max 5MB)</span></label>
                        <input type="file" name="photo" accept="image/*" onchange="previewPhoto(this)"
                               class="w-full text-xs border border-slate-200 dark:border-gray-600 rounded-xl p-2 bg-slate-50 dark:bg-gray-700 text-slate-600 dark:text-slate-300">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="space-y-1">
                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Full Name *</label>
                        <input type="text" name="name" required value="<?php echo htmlspecialchars($edit_item['name'] ?? ''); ?>"
                               placeholder="Dr. Jane Smith"
                               class="w-full px-3 py-2.5 border border-slate-200 dark:border-gray-600 rounded-xl text-xs bg-slate-50 dark:bg-gray-700 text-slate-800 dark:text-slate-200 focus:outline-none focus:border-indigo-400">
                    </div>
                    <div class="space-y-1">
                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Email *</label>
                        <input type="email" name="email" required value="<?php echo htmlspecialchars($edit_item['email'] ?? ''); ?>"
                               placeholder="jane@ce.edu"
                               class="w-full px-3 py-2.5 border border-slate-200 dark:border-gray-600 rounded-xl text-xs bg-slate-50 dark:bg-gray-700 text-slate-800 dark:text-slate-200 focus:outline-none focus:border-indigo-400">
                    </div>
                </div>

                <?php if (!$edit_item): ?>
                <div class="space-y-1">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Password <span class="normal-case font-light">(default: password)</span></label>
                    <input type="text" name="password" value="password"
                           class="w-full px-3 py-2.5 border border-slate-200 dark:border-gray-600 rounded-xl text-xs bg-slate-50 dark:bg-gray-700 text-slate-800 dark:text-slate-200 focus:outline-none focus:border-indigo-400">
                </div>
                <?php endif; ?>

                <div class="space-y-1">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Designation</label>
                    <input type="text" name="designation" value="<?php echo htmlspecialchars($edit_item['designation'] ?? 'Assistant Professor'); ?>"
                           placeholder="Associate Professor"
                           class="w-full px-3 py-2.5 border border-slate-200 dark:border-gray-600 rounded-xl text-xs bg-slate-50 dark:bg-gray-700 text-slate-800 dark:text-slate-200 focus:outline-none focus:border-indigo-400">
                </div>

                <div class="space-y-1">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Specialization</label>
                    <input type="text" name="specialization" value="<?php echo htmlspecialchars($edit_item['specialization'] ?? ''); ?>"
                           placeholder="AI, Embedded Systems, VLSI..."
                           class="w-full px-3 py-2.5 border border-slate-200 dark:border-gray-600 rounded-xl text-xs bg-slate-50 dark:bg-gray-700 text-slate-800 dark:text-slate-200 focus:outline-none focus:border-indigo-400">
                </div>

                <div class="space-y-1">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Phone</label>
                    <input type="text" name="phone" value="<?php echo htmlspecialchars($edit_item['phone'] ?? ''); ?>"
                           placeholder="+251..."
                           class="w-full px-3 py-2.5 border border-slate-200 dark:border-gray-600 rounded-xl text-xs bg-slate-50 dark:bg-gray-700 text-slate-800 dark:text-slate-200 focus:outline-none focus:border-indigo-400">
                </div>

                <div class="space-y-1">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Bio / About</label>
                    <textarea name="bio" rows="3" placeholder="Short biography shown on hover..."
                              class="w-full px-3 py-2.5 border border-slate-200 dark:border-gray-600 rounded-xl text-xs bg-slate-50 dark:bg-gray-700 text-slate-800 dark:text-slate-200 focus:outline-none focus:border-indigo-400 resize-none"><?php echo htmlspecialchars($edit_item['bio'] ?? ''); ?></textarea>
                </div>

                <div class="flex gap-2 pt-1">
                    <button type="submit" class="flex-1 py-2.5 rounded-xl text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 transition-all shadow-sm">
                        <i class="bi bi-<?php echo $edit_item ? 'save2-fill' : 'person-plus-fill'; ?> mr-1.5"></i>
                        <?php echo $edit_item ? 'Save Changes' : 'Add Faculty'; ?>
                    </button>
                    <a href="faculty-manage.php" class="px-4 py-2.5 rounded-xl text-xs font-semibold text-slate-500 dark:text-slate-400 bg-slate-100 dark:bg-gray-700 hover:bg-slate-200 dark:hover:bg-gray-600 transition-all text-center">Cancel</a>
                </div>
            </form>
        </div>
        <?php endif; ?>

        <!-- ── FACULTY CARDS GRID ── -->
        <div class="<?php echo (isset($_GET['add']) || $edit_item) ? 'lg:col-span-2' : 'lg:col-span-3'; ?>">
            <?php if (empty($faculty_list)): ?>
            <div class="bg-white dark:bg-gray-800 border border-slate-200 dark:border-gray-700 rounded-2xl p-10 text-center shadow-sm">
                <i class="bi bi-people text-4xl text-slate-300 dark:text-gray-600 block mb-2"></i>
                <p class="text-sm text-slate-400 font-light">No faculty members yet. Click "Add New Faculty" to start.</p>
            </div>
            <?php else: ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 <?php echo (isset($_GET['add']) || $edit_item) ? '' : 'xl:grid-cols-3'; ?> gap-5">
                <?php foreach ($faculty_list as $fac): ?>
                <div class="bg-white dark:bg-gray-800 border border-slate-200 dark:border-gray-700 rounded-2xl overflow-hidden shadow-sm hover:shadow-md transition-all group">
                    <!-- Photo -->
                    <div class="relative h-48 bg-slate-100 dark:bg-gray-700 overflow-hidden">
                        <?php if (!empty($fac['photo'])): ?>
                        <img src="<?php echo htmlspecialchars(getBaseUrlPath() . '/' . ltrim($fac['photo'], './')); ?>" alt="<?php echo htmlspecialchars($fac['name']); ?>"
                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                        <?php else: ?>
                        <div class="w-full h-full flex items-center justify-center">
                            <i class="bi bi-person-fill text-5xl text-slate-300 dark:text-gray-600"></i>
                        </div>
                        <?php endif; ?>
                        <!-- Status badge -->
                        <span class="absolute top-3 right-3 px-2 py-0.5 rounded-full text-[9px] font-bold
                            <?php echo $fac['status'] === 'active'
                                ? 'bg-emerald-900/60 text-emerald-300 border border-emerald-700/40'
                                : 'bg-red-900/60 text-red-300 border border-red-700/40'; ?>">
                            <?php echo ucfirst($fac['status']); ?>
                        </span>
                    </div>

                    <!-- Info -->
                    <div class="p-4 space-y-2">
                        <div>
                            <h4 class="text-sm font-bold text-slate-800 dark:text-slate-200 leading-tight"><?php echo htmlspecialchars($fac['name']); ?></h4>
                            <p class="text-[10px] font-semibold text-indigo-500 dark:text-indigo-400 uppercase tracking-wider mt-0.5"><?php echo htmlspecialchars($fac['designation']); ?></p>
                        </div>
                        <?php if (!empty($fac['specialization'])): ?>
                        <p class="text-[10px] text-slate-400 dark:text-gray-500">
                            <i class="bi bi-cpu mr-1 text-slate-300 dark:text-gray-600"></i><?php echo htmlspecialchars($fac['specialization']); ?>
                        </p>
                        <?php endif; ?>
                        <p class="text-[10px] text-slate-400 dark:text-gray-500 truncate">
                            <i class="bi bi-envelope mr-1 text-slate-300 dark:text-gray-600"></i><?php echo htmlspecialchars($fac['email']); ?>
                        </p>
                        <?php if (!empty($fac['bio'])): ?>
                        <p class="text-[10px] text-slate-400 dark:text-gray-500 italic line-clamp-2"><?php echo htmlspecialchars($fac['bio']); ?></p>
                        <?php endif; ?>
                    </div>

                    <!-- Actions -->
                    <div class="px-4 pb-4 flex gap-2">
                        <a href="?edit=<?php echo $fac['id']; ?>" class="flex-1 py-2 rounded-xl text-[10px] font-bold text-center text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/20 hover:bg-indigo-100 dark:hover:bg-indigo-900/40 transition-all border border-indigo-200 dark:border-indigo-700/40">
                            <i class="bi bi-pencil-fill mr-1"></i>Edit
                        </a>
                        <form method="POST" onsubmit="return confirm('Delete <?php echo addslashes($fac['name']); ?>? This removes their account and photo permanently.');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="fac_id" value="<?php echo $fac['id']; ?>">
                            <button type="submit" class="px-4 py-2 rounded-xl text-[10px] font-bold text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-900/20 hover:bg-red-100 dark:hover:bg-red-900/40 transition-all border border-red-200 dark:border-red-700/40">
                                <i class="bi bi-trash-fill mr-1"></i>Delete
                            </button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<script>
function previewPhoto(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            const wrap = document.getElementById('photo-preview-wrap');
            wrap.innerHTML = `<img src="${e.target.result}" class="w-full h-full object-cover" id="photo-preview">`;
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php require_once __DIR__ . '/../../includes/dashboard-footer.php'; ?>
