<?php
/**
 * Admin Programs Management Page
 */
$page_title = "Programs Management";
require_once __DIR__ . '/../../includes/dashboard-header.php';

// Verify Admin privileges
require_login(['admin']);

$success_msg = "";
$error_msg = "";

// 1. Process Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Action: ADD PROGRAM
    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        $degree_level = trim($_POST['degree_level'] ?? '');
        $duration = trim($_POST['duration'] ?? '');
        $eligibility = trim($_POST['eligibility'] ?? '');
        $curriculum = trim($_POST['curriculum_overview'] ?? '');
        $brochure_file = $_FILES['brochure_file'] ?? null;

        if (empty($name) || empty($slug)) {
            $error_msg = "Program Name and URL Slug are required.";
        } else {
            try {
                $pdo->beginTransaction();

                // Check unique slug
                $chk = $pdo->prepare("SELECT id FROM programs WHERE slug = ? LIMIT 1");
                $chk->execute([$slug]);
                if ($chk->fetch()) {
                    throw new Exception("URL slug '$slug' is already taken.");
                }

                $brochure_file_id = null;

                // Handle brochure upload
                if ($brochure_file && $brochure_file['error'] === UPLOAD_ERR_OK) {
                    $file_tmp = $brochure_file['tmp_name'];
                    $file_name = basename($brochure_file['name']);
                    $file_size = $brochure_file['size'];
                    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

                    if ($file_ext !== 'pdf') {
                        throw new Exception("Only PDF files are allowed for program brochures.");
                    }

                    if ($file_size > 5 * 1024 * 1024) {
                        throw new Exception("Brochure file size exceeds 5MB.");
                    }

                    // Verify MIME type
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $mime_type = finfo_file($finfo, $file_tmp);
                    finfo_close($finfo);

                    if ($mime_type !== 'application/pdf') {
                        throw new Exception("Invalid file content type.");
                    }

                    $random_name = bin2hex(random_bytes(16)) . '.pdf';
                    $upload_dir = __DIR__ . '/../../uploads/documents/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }

                    if (move_uploaded_file($file_tmp, $upload_dir . $random_name)) {
                        $relative_path = '../uploads/documents/' . $random_name;
                        
                        $ins_media = $pdo->prepare("INSERT INTO media (uploader_id, owner_type, file_name, file_path, file_type, mime_type, file_size, title, status) VALUES (?, 'brochure', ?, ?, 'document', ?, ?, ?, 'approved')");
                        $ins_media->execute([$user_id, $file_name, $relative_path, $mime_type, $file_size, "$name Brochure"]);
                        $brochure_file_id = $pdo->lastInsertId();
                    }
                }

                $stmt = $pdo->prepare("INSERT INTO programs (name, slug, degree_level, duration, eligibility, curriculum_overview, brochure_file_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$name, $slug, $degree_level, $duration, $eligibility, $curriculum, $brochure_file_id]);
                $new_prog_id = $pdo->lastInsertId();

                // Log Activity
                $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'INSERT', 'programs', ?, ?)");
                $desc = "Admin created program: $name";
                $log_stmt->execute([$user_id, $new_prog_id, $desc]);

                $pdo->commit();
                $success_msg = "Program $name created successfully.";

            } catch (Exception $e) {
                $pdo->rollBack();
                $error_msg = $e->getMessage();
            }
        }
    }

    // Action: EDIT UPDATE PROGRAM
    elseif ($action === 'edit_update') {
        $program_id = (int)$_POST['program_id'];
        $name = trim($_POST['name'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        $degree_level = trim($_POST['degree_level'] ?? '');
        $duration = trim($_POST['duration'] ?? '');
        $eligibility = trim($_POST['eligibility'] ?? '');
        $curriculum = trim($_POST['curriculum_overview'] ?? '');
        $brochure_file = $_FILES['brochure_file'] ?? null;

        if (empty($name) || empty($slug)) {
            $error_msg = "Program Name and URL Slug are required.";
        } else {
            try {
                $pdo->beginTransaction();

                // Check unique slug elsewhere
                $chk = $pdo->prepare("SELECT id FROM programs WHERE slug = ? AND id != ? LIMIT 1");
                $chk->execute([$slug, $program_id]);
                if ($chk->fetch()) {
                    throw new Exception("URL slug '$slug' is already taken.");
                }

                // Get original details
                $orig_stmt = $pdo->prepare("SELECT brochure_file_id FROM programs WHERE id = ?");
                $orig_stmt->execute([$program_id]);
                $brochure_file_id = $orig_stmt->fetchColumn();

                // Handle brochure upload
                if ($brochure_file && $brochure_file['error'] === UPLOAD_ERR_OK) {
                    $file_tmp = $brochure_file['tmp_name'];
                    $file_name = basename($brochure_file['name']);
                    $file_size = $brochure_file['size'];
                    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

                    if ($file_ext !== 'pdf') {
                        throw new Exception("Only PDF brochures are allowed.");
                    }

                    if ($file_size > 5 * 1024 * 1024) {
                        throw new Exception("Brochure file size exceeds 5MB.");
                    }

                    // Verify MIME
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $mime_type = finfo_file($finfo, $file_tmp);
                    finfo_close($finfo);

                    if ($mime_type !== 'application/pdf') {
                        throw new Exception("Invalid PDF brochure contents.");
                    }

                    $random_name = bin2hex(random_bytes(16)) . '.pdf';
                    $upload_dir = __DIR__ . '/../../uploads/documents/';

                    if (move_uploaded_file($file_tmp, $upload_dir . $random_name)) {
                        $relative_path = '../uploads/documents/' . $random_name;
                        
                        $ins_media = $pdo->prepare("INSERT INTO media (uploader_id, owner_type, file_name, file_path, file_type, mime_type, file_size, title, status) VALUES (?, 'brochure', ?, ?, 'document', ?, ?, ?, 'approved')");
                        $ins_media->execute([$user_id, $file_name, $relative_path, $mime_type, $file_size, "$name Brochure"]);
                        $brochure_file_id = $pdo->lastInsertId();

                        // Optionally delete old brochure from disk/media
                        // (can implement, keeping DB clean)
                    }
                }

                $upd = $pdo->prepare("UPDATE programs SET name = ?, slug = ?, degree_level = ?, duration = ?, eligibility = ?, curriculum_overview = ?, brochure_file_id = ? WHERE id = ?");
                $upd->execute([$name, $slug, $degree_level, $duration, $eligibility, $curriculum, $brochure_file_id, $program_id]);

                // Log Activity
                $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'UPDATE', 'programs', ?, ?)");
                $desc = "Admin updated program: $name";
                $log_stmt->execute([$user_id, $program_id, $desc]);

                $pdo->commit();
                $success_msg = "Program $name updated successfully.";

            } catch (Exception $e) {
                $pdo->rollBack();
                $error_msg = $e->getMessage();
            }
        }
    }

    // Action: DELETE PROGRAM
    elseif ($action === 'delete') {
        $delete_id = (int)$_POST['delete_id'];

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("SELECT name, brochure_file_id FROM programs WHERE id = ? LIMIT 1");
            $stmt->execute([$delete_id]);
            $prog = $stmt->fetch();

            if ($prog) {
                // Delete brochure file from disk/media if exists
                if ($prog['brochure_file_id']) {
                    $media_stmt = $pdo->prepare("SELECT file_path FROM media WHERE id = ?");
                    $media_stmt->execute([$prog['brochure_file_id']]);
                    $path = $media_stmt->fetchColumn();
                    if ($path) {
                        $full_path = __DIR__ . '/../../' . str_replace('../', '', $path);
                        if (file_exists($full_path)) {
                            unlink($full_path);
                        }
                    }
                    $pdo->prepare("DELETE FROM media WHERE id = ?")->execute([$prog['brochure_file_id']]);
                }

                $del = $pdo->prepare("DELETE FROM programs WHERE id = ?");
                $del->execute([$delete_id]);

                // Log Activity
                $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'DELETE', 'programs', ?, ?)");
                $desc = "Admin deleted program " . $prog['name'];
                $log_stmt->execute([$user_id, $delete_id, $desc]);

                $pdo->commit();
                $success_msg = "Program deleted successfully.";
            } else {
                throw new Exception("Program not found.");
            }

        } catch (Exception $e) {
            $pdo->rollBack();
            $error_msg = $e->getMessage();
        }
    }
}

// 2. Fetch list of all programs
$programs_list = [];
try {
    $stmt = $pdo->query("SELECT p.*, m.file_name FROM programs p LEFT JOIN media m ON p.brochure_file_id = m.id ORDER BY p.id ASC");
    $programs_list = $stmt->fetchAll();
} catch (PDOException $e) {
    // Isolated
}

// Handle GET Edit check
$edit_mode = false;
$edit_program = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    try {
        $stmt = $pdo->prepare("SELECT * FROM programs WHERE id = ? LIMIT 1");
        $stmt->execute([$edit_id]);
        $edit_program = $stmt->fetch();
        if ($edit_program) {
            $edit_mode = true;
        }
    } catch (PDOException $e) {
        // Isolated
    }
}
?>

<div class="space-y-8">
    <div>
        <h1 class="text-3xl font-bold tracking-tight text-slate-900">Programs Management</h1>
        <p class="text-sm text-slate-500 font-light mt-1">Configure degree levels, curriculum summaries, and brochures. Edits reflect instantly on the public website.</p>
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

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Left: Programs List (2/3 width) -->
        <div class="lg:col-span-2 bg-white border border-slate-200 rounded-2xl p-6 shadow-sm flex flex-col">
            <h3 class="text-sm font-bold text-slate-800 mb-4 border-b border-slate-100 pb-2">Academic Programs Offered</h3>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs font-light">
                    <thead class="bg-slate-50 text-slate-500 font-semibold uppercase tracking-wider">
                        <tr>
                            <th class="px-6 py-3.5">Degree</th>
                            <th class="px-6 py-3.5">Program Name</th>
                            <th class="px-6 py-3.5">Duration</th>
                            <th class="px-6 py-3.5">Brochure File</th>
                            <th class="px-6 py-3.5 text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-600 bg-white">
                        <?php if (empty($programs_list)): ?>
                            <tr>
                                <td colspan="5" class="px-6 py-4 text-center text-slate-400">No programs registered.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($programs_list as $p): ?>
                                <tr>
                                    <td class="px-6 py-4 font-semibold text-slate-800"><?php echo htmlspecialchars($p['degree_level']); ?></td>
                                    <td class="px-6 py-4">
                                        <div class="flex flex-col">
                                            <span class="font-semibold text-slate-900"><?php echo htmlspecialchars($p['name']); ?></span>
                                            <span class="text-[10px] text-slate-400 font-mono mt-0.5">/programs.php?slug=<?php echo htmlspecialchars($p['slug']); ?></span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($p['duration']); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php if (!empty($p['brochure_file_id'])): ?>
                                            <span class="text-emerald-500 font-semibold"><i class="bi bi-file-earmark-check mr-1"></i>Attached</span>
                                        <?php else: ?>
                                            <span class="text-slate-400 italic">None</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <div class="flex gap-2 justify-center">
                                            <a href="programs.php?edit=<?php echo $p['id']; ?>" class="px-2 py-1 rounded-lg text-[10px] font-semibold text-white bg-primary hover:bg-primaryHover transition-all shadow-sm">
                                                Edit
                                            </a>
                                            <form action="programs.php" method="POST" onsubmit="return confirm('Delete program <?php echo htmlspecialchars($p['name']); ?> permanently?');" class="inline">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="delete_id" value="<?php echo $p['id']; ?>">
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
        </div>

        <!-- Right: CRUD Form Panel (1/3 width) -->
        <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm h-fit">
            <?php if ($edit_mode): ?>
                <h3 class="text-sm font-bold text-slate-800 mb-4 border-b border-slate-100 pb-2">Edit Program Details</h3>
                <form action="programs.php" method="POST" enctype="multipart/form-data" class="space-y-4">
                    <input type="hidden" name="action" value="edit_update">
                    <input type="hidden" name="program_id" value="<?php echo $edit_program['id']; ?>">

                    <div class="space-y-1">
                        <label for="name" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Program Name</label>
                        <input type="text" name="name" id="name" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" value="<?php echo htmlspecialchars($edit_program['name']); ?>" required>
                    </div>

                    <div class="space-y-1">
                        <label for="slug" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">URL Slug</label>
                        <input type="text" name="slug" id="slug" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" value="<?php echo htmlspecialchars($edit_program['slug']); ?>" placeholder="e.g. bachelor-computer-engineering" required>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-1">
                            <label for="degree_level" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Degree Level</label>
                            <input type="text" name="degree_level" id="degree_level" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" value="<?php echo htmlspecialchars($edit_program['degree_level']); ?>" placeholder="e.g. Undergraduate" required>
                        </div>
                        <div class="space-y-1">
                            <label for="duration" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Duration</label>
                            <input type="text" name="duration" id="duration" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" value="<?php echo htmlspecialchars($edit_program['duration']); ?>" placeholder="e.g. 4 Years" required>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label for="eligibility" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Eligibility Criteria</label>
                        <textarea name="eligibility" id="eligibility" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50"><?php echo htmlspecialchars($edit_program['eligibility'] ?? ''); ?></textarea>
                    </div>

                    <div class="space-y-1">
                        <label for="curriculum_overview" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Curriculum Overview</label>
                        <textarea name="curriculum_overview" id="curriculum_overview" rows="4" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50"><?php echo htmlspecialchars($edit_program['curriculum_overview'] ?? ''); ?></textarea>
                    </div>

                    <div class="space-y-1">
                        <label for="brochure_file" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Upload New Brochure (PDF only)</label>
                        <input type="file" name="brochure_file" id="brochure_file" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" accept=".pdf">
                    </div>

                    <div class="pt-2 flex gap-2">
                        <button type="submit" class="flex-grow py-2.5 rounded-xl text-xs font-semibold text-white bg-primary hover:bg-primaryHover transition-all shadow-sm">Save Changes</button>
                        <a href="programs.php" class="px-4 py-2.5 rounded-xl text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 transition-all text-center">Cancel</a>
                    </div>
                </form>
            <?php else: ?>
                <h3 class="text-sm font-bold text-slate-800 mb-4 border-b border-slate-100 pb-2">Add New Program</h3>
                <form action="programs.php" method="POST" enctype="multipart/form-data" class="space-y-4">
                    <input type="hidden" name="action" value="add">

                    <div class="space-y-1">
                        <label for="name" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Program Name</label>
                        <input type="text" name="name" id="name" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" placeholder="e.g. Bachelor of Computer Engineering" required>
                    </div>

                    <div class="space-y-1">
                        <label for="slug" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">URL Slug</label>
                        <input type="text" name="slug" id="slug" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" placeholder="e.g. bachelor-computer-engineering" required>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-1">
                            <label for="degree_level" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Degree Level</label>
                            <input type="text" name="degree_level" id="degree_level" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" placeholder="Undergraduate" required>
                        </div>
                        <div class="space-y-1">
                            <label for="duration" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Duration</label>
                            <input type="text" name="duration" id="duration" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" placeholder="4 Years" required>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label for="eligibility" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Eligibility Criteria</label>
                        <textarea name="eligibility" id="eligibility" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" placeholder="High school requirements..."></textarea>
                    </div>

                    <div class="space-y-1">
                        <label for="curriculum_overview" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Curriculum Overview</label>
                        <textarea name="curriculum_overview" id="curriculum_overview" rows="4" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" placeholder="List of courses and semesters..."></textarea>
                    </div>

                    <div class="space-y-1">
                        <label for="brochure_file" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Upload Brochure (PDF only)</label>
                        <input type="file" name="brochure_file" id="brochure_file" class="w-full text-xs border border-slate-200 rounded-xl p-2 bg-slate-50" accept=".pdf">
                    </div>

                    <button type="submit" class="w-full py-2.5 rounded-xl text-xs font-semibold text-white bg-primary hover:bg-primaryHover transition-all shadow-sm">
                        Create Program
                    </button>
                </form>
            <?php endif; ?>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../../includes/dashboard-footer.php'; ?>
