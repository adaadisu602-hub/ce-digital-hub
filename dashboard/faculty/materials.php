<?php
/**
 * Faculty Course Materials Management Page
 */
$page_title = "Course Materials";
require_once __DIR__ . '/../../includes/dashboard-header.php';

// Fetch faculty_id
$faculty_id = 0;
try {
    $stmt = $pdo->prepare("SELECT id FROM faculty WHERE user_id = ? LIMIT 1");
    $stmt->execute([$user_id]);
    $faculty_id = $stmt->fetchColumn();
} catch (PDOException $e) {
    $faculty_id = 0;
}

if ($faculty_id <= 0) {
    echo "<div class='text-red-500 text-sm'>Failed to load faculty profile.</div>";
    require_once __DIR__ . '/../../includes/dashboard-footer.php';
    exit;
}

$success_msg = "";
$error_msg = "";

// 1. Process Material Operations (Upload, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Action: UPLOAD COURSE MATERIAL
    if ($action === 'upload') {
        $course_id = (int)$_POST['course_id'];
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $file = $_FILES['material_file'] ?? null;

        try {
            $pdo->beginTransaction();

            // Verify course ownership
            $course_chk = $pdo->prepare("SELECT course_code FROM courses WHERE id = ? AND faculty_id = ? LIMIT 1");
            $course_chk->execute([$course_id, $faculty_id]);
            $course_code = $course_chk->fetchColumn();

            if (!$course_code) {
                throw new Exception("Unauthorized attempt. You do not instruct this course.");
            }

            if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
                throw new Exception("Please select a valid file to upload.");
            }

            $file_tmp = $file['tmp_name'];
            $file_name = basename($file['name']);
            $file_size = $file['size'];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

            $allowed_doc = ['pdf', 'zip', 'doc', 'docx'];
            $allowed_video = ['mp4', 'mov', 'avi'];
            
            $file_type = '';
            $max_size = 5 * 1024 * 1024; // 5MB limit
            $sub_folder = 'documents';

            if (in_array($file_ext, $allowed_doc)) {
                $file_type = 'document';
                $max_size = 5 * 1024 * 1024;
                $sub_folder = 'documents';
            } elseif (in_array($file_ext, $allowed_video)) {
                $file_type = 'video';
                $max_size = 25 * 1024 * 1024; // 25MB limit
                $sub_folder = 'videos';
            } else {
                throw new Exception("Unsupported file type. Allowed: PDF, ZIP, DOC, DOCX, MP4, MOV, AVI.");
            }

            if ($file_size > $max_size) {
                $lbl = $file_type === 'video' ? '25MB' : '5MB';
                throw new Exception("File size exceeds maximum allowed limit of $lbl.");
            }

            // Verify Mime Type
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime_type = finfo_file($finfo, $file_tmp);
            finfo_close($finfo);

            // Generate randomized name
            $random_name = bin2hex(random_bytes(16)) . '.' . $file_ext;
            $upload_dir = __DIR__ . '/../../uploads/' . $sub_folder . '/';
            
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }

            if (move_uploaded_file($file_tmp, $upload_dir . $random_name)) {
                $relative_path = '../uploads/' . $sub_folder . '/' . $random_name;

                // Insert into media
                $stmt = $pdo->prepare("
                    INSERT INTO media (uploader_id, owner_type, related_id, file_name, file_path, file_type, mime_type, file_size, title, description, status) 
                    VALUES (?, 'course_material', ?, ?, ?, ?, ?, ?, ?, ?, 'approved')
                ");
                $stmt->execute([$user_id, $course_id, $file_name, $relative_path, $file_type, $mime_type, $file_size, $title, $description]);
                $media_id = $pdo->lastInsertId();

                // Log Activity
                $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'INSERT', 'media', ?, ?)");
                $desc = "Faculty uploaded course material for course $course_code: $title";
                $log_stmt->execute([$user_id, $media_id, $desc]);

                $pdo->commit();
                $success_msg = "Material uploaded successfully.";
            } else {
                throw new Exception("Failed to write course material file to storage.");
            }

        } catch (Exception $e) {
            $pdo->rollBack();
            $error_msg = $e->getMessage();
        }
    }

    // Action: DELETE COURSE MATERIAL
    elseif ($action === 'delete') {
        $delete_id = (int)$_POST['delete_id'];

        try {
            $pdo->beginTransaction();

            // Verify ownership
            $stmt = $pdo->prepare("
                SELECT m.id, m.file_path, m.title, c.course_code FROM media m 
                JOIN courses c ON m.related_id = c.id 
                WHERE m.id = ? AND c.faculty_id = ? AND m.owner_type = 'course_material' 
                LIMIT 1
            ");
            $stmt->execute([$delete_id, $faculty_id]);
            $media = $stmt->fetch();

            if (!$media) {
                throw new Exception("Unauthorized delete attempt or file not found.");
            }

            // Remove file from disk
            $full_path = __DIR__ . '/../../' . str_replace('../', '', $media['file_path']);
            if (file_exists($full_path)) {
                unlink($full_path);
            }

            // Delete database record
            $pdo->prepare("DELETE FROM media WHERE id = ?")->execute([$delete_id]);

            // Log Activity
            $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'DELETE', 'media', ?, ?)");
            $desc = "Faculty deleted course material: " . $media['title'];
            $log_stmt->execute([$user_id, $delete_id, $desc]);

            $pdo->commit();
            $success_msg = "Material deleted successfully.";

        } catch (Exception $e) {
            $pdo->rollBack();
            $error_msg = $e->getMessage();
        }
    }
}

// 2. Fetch list of faculty's courses (for selectors)
$faculty_courses = [];
try {
    $stmt = $pdo->prepare("SELECT id, course_code, course_name FROM courses WHERE faculty_id = ? ORDER BY course_code ASC");
    $stmt->execute([$faculty_id]);
    $faculty_courses = $stmt->fetchAll();
} catch (PDOException $e) {
    // Isolated
}

// 3. Fetch all course materials listed under this faculty's courses
$materials = [];
try {
    $stmt = $pdo->prepare("
        SELECT m.id, m.title, m.description, m.file_name, m.file_path, m.file_type, m.uploaded_at, c.course_code 
        FROM media m
        JOIN courses c ON m.related_id = c.id
        WHERE c.faculty_id = ? AND m.owner_type = 'course_material'
        ORDER BY c.course_code ASC, m.id DESC
    ");
    $stmt->execute([$faculty_id]);
    $materials = $stmt->fetchAll();
} catch (PDOException $e) {
    // Isolated
}
?>

<div class="space-y-8">
    <div>
        <h1 class="text-3xl font-bold tracking-tight text-slate-900">Course Materials</h1>
        <p class="text-sm text-slate-500 font-light mt-1">Upload files, slides, assignment brief outlines, and syllabus guides for your students.</p>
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
        
        <!-- Left: Materials list grouped by course (2/3 width) -->
        <div class="lg:col-span-2 bg-white border border-slate-200 rounded-2xl p-6 shadow-sm flex flex-col">
            <h3 class="text-sm font-bold text-slate-800 mb-4 border-b border-slate-100 pb-2">Active Course Resources</h3>
            <div class="overflow-x-auto flex-grow">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs font-light">
                    <thead class="bg-slate-50 text-slate-500 font-semibold uppercase tracking-wider">
                        <tr>
                            <th class="px-6 py-3.5">Course</th>
                            <th class="px-6 py-3.5">Material Title / Description</th>
                            <th class="px-6 py-3.5">File Format</th>
                            <th class="px-6 py-3.5 text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-600 bg-white">
                        <?php if (empty($materials)): ?>
                            <tr>
                                <td colspan="4" class="px-6 py-4 text-center text-slate-400">No course materials uploaded yet. Upload resource guides on the right.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($materials as $m): ?>
                                <tr>
                                    <td class="px-6 py-4 font-semibold text-slate-900"><?php echo htmlspecialchars($m['course_code']); ?></td>
                                    <td class="px-6 py-4">
                                        <div class="flex flex-col">
                                            <span class="font-semibold text-slate-800"><?php echo htmlspecialchars($m['title']); ?></span>
                                            <span class="text-[10px] text-slate-400 font-light mt-0.5"><?php echo htmlspecialchars($m['description'] ?? ''); ?></span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <a href="<?php echo htmlspecialchars($m['file_path']); ?>" class="text-primary hover:underline font-semibold" download>
                                            <i class="bi bi-download mr-1"></i><?php echo htmlspecialchars($m['file_name']); ?>
                                        </a>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <form action="materials.php" method="POST" onsubmit="return confirm('Delete this material permanently from server storage?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="delete_id" value="<?php echo $m['id']; ?>">
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg text-[10px] font-bold text-rose-600 bg-rose-50 border border-rose-100 hover:bg-rose-100 transition-all">
                                                Remove File
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Right: Upload panel (1/3 width) -->
        <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm h-fit">
            <h3 class="text-sm font-bold text-slate-800 mb-4 border-b border-slate-100 pb-2">Upload Resource Guide</h3>
            
            <form action="materials.php" method="POST" enctype="multipart/form-data" class="space-y-4">
                <input type="hidden" name="action" value="upload">

                <div class="space-y-1">
                    <label for="course_id" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Select Course</label>
                    <select name="course_id" id="course_id" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" required>
                        <option value="">-- Choose Course --</option>
                        <?php foreach ($faculty_courses as $fc): ?>
                            <option value="<?php echo $fc['id']; ?>"><?php echo htmlspecialchars($fc['course_code']) . ' - ' . htmlspecialchars($fc['course_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="space-y-1">
                    <label for="title" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Material Title</label>
                    <input type="text" name="title" id="title" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" placeholder="e.g. Lab sheet 1" required>
                </div>

                <div class="space-y-1">
                    <label for="description" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Description</label>
                    <textarea name="description" id="description" rows="3" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" placeholder="Topics covered..."></textarea>
                </div>

                <div class="space-y-1">
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Select File</label>
                    <input type="file" name="material_file" class="w-full text-xs border border-slate-200 rounded-xl p-2 bg-slate-50" accept=".pdf,.zip,.doc,.docx,.mp4,.mov,.avi" required>
                </div>

                <button type="submit" class="w-full py-2.5 rounded-xl text-xs font-semibold text-white bg-primary hover:bg-primaryHover transition-all shadow-sm">
                    Upload Material
                </button>
            </form>
            <div class="text-[9px] text-slate-400 mt-2">
                Limits: Documents (5MB), Videos (25MB).
            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../../includes/dashboard-footer.php'; ?>
