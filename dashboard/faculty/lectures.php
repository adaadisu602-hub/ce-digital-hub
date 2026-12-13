<?php
/**
 * Faculty Lectures Control Page
 */
$page_title = "Lectures Control";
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

// 1. Process Actions (Create, Edit, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Action: ADD LECTURE
    if ($action === 'add') {
        $course_id = (int)$_POST['course_id'];
        $title = trim($_POST['title'] ?? '');
        $topic = trim($_POST['topic'] ?? '');
        $lecture_date = $_POST['lecture_date'] ?? '';
        $video_url = trim($_POST['video_url'] ?? '');
        $slides_file = $_FILES['slides_file'] ?? null;

        try {
            $pdo->beginTransaction();

            // Verify course belongs to this faculty
            $course_chk = $pdo->prepare("SELECT id FROM courses WHERE id = ? AND faculty_id = ? LIMIT 1");
            $course_chk->execute([$course_id, $faculty_id]);
            if (!$course_chk->fetchColumn()) {
                throw new Exception("Unauthorized attempt. You do not instruct this course.");
            }

            $slides_file_id = null;

            // Handle slide upload if provided
            if ($slides_file && $slides_file['error'] === UPLOAD_ERR_OK) {
                $file_tmp = $slides_file['tmp_name'];
                $file_name = basename($slides_file['name']);
                $file_size = $slides_file['size'];
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

                $allowed_extensions = ['pdf', 'zip', 'doc', 'docx'];
                if (!in_array($file_ext, $allowed_extensions)) {
                    throw new Exception("Invalid file type for slides. Allowed: PDF, ZIP, DOC, DOCX.");
                }

                if ($file_size > 5 * 1024 * 1024) { // 5MB limit
                    throw new Exception("Slide file size exceeds 5MB limit.");
                }

                // Verify Mime Type
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime_type = finfo_file($finfo, $file_tmp);
                finfo_close($finfo);

                $allowed_mimes = [
                    'application/pdf',
                    'application/zip',
                    'application/x-zip-compressed',
                    'application/msword',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
                ];
                if (!in_array($mime_type, $allowed_mimes)) {
                    throw new Exception("File contents verification failed.");
                }

                // Generate randomized filename
                $random_name = bin2hex(random_bytes(16)) . '.' . $file_ext;
                $upload_dir = __DIR__ . '/../../uploads/documents/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                if (move_uploaded_file($file_tmp, $upload_dir . $random_name)) {
                    $relative_path = '../uploads/documents/' . $random_name;
                    
                    // Insert into media
                    $stmt = $pdo->prepare("INSERT INTO media (uploader_id, owner_type, file_name, file_path, file_type, mime_type, file_size, title, status) VALUES (?, 'course_material', ?, ?, 'document', ?, ?, ?, 'approved')");
                    $stmt->execute([$user_id, $file_name, $relative_path, $mime_type, $file_size, $title]);
                    $slides_file_id = $pdo->lastInsertId();
                } else {
                    throw new Exception("Failed to write slide file to disk.");
                }
            }

            // Insert lecture
            $stmt = $pdo->prepare("INSERT INTO lectures (course_id, title, topic, lecture_date, video_url, slides_file_id) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$course_id, $title, $topic, $lecture_date, $video_url, $slides_file_id]);
            $new_lecture_id = $pdo->lastInsertId();

            // Link slides_file related_id to the new lecture
            if ($slides_file_id) {
                $upd_media = $pdo->prepare("UPDATE media SET related_id = ? WHERE id = ?");
                $upd_media->execute([$new_lecture_id, $slides_file_id]);
            }

            // Log activity
            $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'INSERT', 'lectures', ?, ?)");
            $desc = "Faculty posted lecture: $title";
            $log_stmt->execute([$user_id, $new_lecture_id, $desc]);

            $pdo->commit();
            $success_msg = "Lecture posted successfully.";

        } catch (Exception $e) {
            $pdo->rollBack();
            $error_msg = $e->getMessage();
        }
    }

    // Action: EDIT UPDATE LECTURE
    elseif ($action === 'edit_update') {
        $lecture_id = (int)$_POST['lecture_id'];
        $course_id = (int)$_POST['course_id'];
        $title = trim($_POST['title'] ?? '');
        $topic = trim($_POST['topic'] ?? '');
        $lecture_date = $_POST['lecture_date'] ?? '';
        $video_url = trim($_POST['video_url'] ?? '');
        $slides_file = $_FILES['slides_file'] ?? null;

        try {
            $pdo->beginTransaction();

            // Verify lecture and new course belong to this faculty
            $lec_chk = $pdo->prepare("
                SELECT l.id, l.slides_file_id FROM lectures l 
                JOIN courses c ON l.course_id = c.id 
                WHERE l.id = ? AND c.faculty_id = ? 
                LIMIT 1
            ");
            $lec_chk->execute([$lecture_id, $faculty_id]);
            $orig_lecture = $lec_chk->fetch();

            if (!$orig_lecture) {
                throw new Exception("Unauthorized attempt. Lecture not found.");
            }

            $course_chk = $pdo->prepare("SELECT id FROM courses WHERE id = ? AND faculty_id = ? LIMIT 1");
            $course_chk->execute([$course_id, $faculty_id]);
            if (!$course_chk->fetchColumn()) {
                throw new Exception("Unauthorized course selection.");
            }

            $slides_file_id = $orig_lecture['slides_file_id'];

            // Handle new slide upload if provided
            if ($slides_file && $slides_file['error'] === UPLOAD_ERR_OK) {
                $file_tmp = $slides_file['tmp_name'];
                $file_name = basename($slides_file['name']);
                $file_size = $slides_file['size'];
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

                $allowed_extensions = ['pdf', 'zip', 'doc', 'docx'];
                if (!in_array($file_ext, $allowed_extensions)) {
                    throw new Exception("Invalid file extension. PDF, ZIP, DOC, DOCX only.");
                }

                if ($file_size > 5 * 1024 * 1024) {
                    throw new Exception("Slides file size exceeds 5MB.");
                }

                // Verify Mime Type
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime_type = finfo_file($finfo, $file_tmp);
                finfo_close($finfo);

                $allowed_mimes = [
                    'application/pdf',
                    'application/zip',
                    'application/x-zip-compressed',
                    'application/msword',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
                ];
                if (!in_array($mime_type, $allowed_mimes)) {
                    throw new Exception("Security verification failed for file type.");
                }

                $random_name = bin2hex(random_bytes(16)) . '.' . $file_ext;
                $upload_dir = __DIR__ . '/../../uploads/documents/';

                if (move_uploaded_file($file_tmp, $upload_dir . $random_name)) {
                    $relative_path = '../uploads/documents/' . $random_name;
                    
                    // Insert into media
                    $stmt = $pdo->prepare("INSERT INTO media (uploader_id, owner_type, related_id, file_name, file_path, file_type, mime_type, file_size, title, status) VALUES (?, 'course_material', ?, ?, ?, 'document', ?, ?, ?, 'approved')");
                    $stmt->execute([$user_id, $lecture_id, $file_name, $relative_path, $mime_type, $file_size, $title]);
                    $slides_file_id = $pdo->lastInsertId();
                    
                    // Optionally delete old slide file from disk/media
                    if ($orig_lecture['slides_file_id']) {
                        $old_media_stmt = $pdo->prepare("SELECT file_path FROM media WHERE id = ?");
                        $old_media_stmt->execute([$orig_lecture['slides_file_id']]);
                        $old_path = $old_media_stmt->fetchColumn();
                        if ($old_path) {
                            $old_full = __DIR__ . '/../../' . str_replace('../', '', $old_path);
                            if (file_exists($old_full)) unlink($old_full);
                        }
                        $pdo->prepare("DELETE FROM media WHERE id = ?")->execute([$orig_lecture['slides_file_id']]);
                    }
                }
            }

            // Update Lecture
            $stmt = $pdo->prepare("UPDATE lectures SET course_id = ?, title = ?, topic = ?, lecture_date = ?, video_url = ?, slides_file_id = ? WHERE id = ?");
            $stmt->execute([$course_id, $title, $topic, $lecture_date, $video_url, $slides_file_id, $lecture_id]);

            // Log activity
            $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'UPDATE', 'lectures', ?, ?)");
            $desc = "Faculty updated lecture: $title";
            $log_stmt->execute([$user_id, $lecture_id, $desc]);

            $pdo->commit();
            $success_msg = "Lecture updated successfully.";
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error_msg = $e->getMessage();
        }
    }

    // Action: DELETE LECTURE
    elseif ($action === 'delete') {
        $lecture_id = (int)$_POST['delete_id'];

        try {
            $pdo->beginTransaction();

            // Verify ownership
            $stmt = $pdo->prepare("
                SELECT l.id, l.slides_file_id, l.title FROM lectures l 
                JOIN courses c ON l.course_id = c.id 
                WHERE l.id = ? AND c.faculty_id = ? 
                LIMIT 1
            ");
            $stmt->execute([$lecture_id, $faculty_id]);
            $lec = $stmt->fetch();

            if (!$lec) {
                throw new Exception("Unauthorized delete attempt or lecture not found.");
            }

            // Delete associated slide file if it exists
            if ($lec['slides_file_id']) {
                $media_stmt = $pdo->prepare("SELECT file_path FROM media WHERE id = ?");
                $media_stmt->execute([$lec['slides_file_id']]);
                $path = $media_stmt->fetchColumn();
                if ($path) {
                    $full_path = __DIR__ . '/../../' . str_replace('../', '', $path);
                    if (file_exists($full_path)) {
                        unlink($full_path);
                    }
                }
                $pdo->prepare("DELETE FROM media WHERE id = ?")->execute([$lec['slides_file_id']]);
            }

            // Delete lecture
            $pdo->prepare("DELETE FROM lectures WHERE id = ?")->execute([$lecture_id]);

            // Log activity
            $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'DELETE', 'lectures', ?, ?)");
            $desc = "Faculty deleted lecture: " . $lec['title'];
            $log_stmt->execute([$user_id, $lecture_id, $desc]);

            $pdo->commit();
            $success_msg = "Lecture deleted successfully.";

        } catch (Exception $e) {
            $pdo->rollBack();
            $error_msg = $e->getMessage();
        }
    }
}

// 2. Fetch courses list taught by this faculty member (for selectors)
$faculty_courses = [];
try {
    $stmt = $pdo->prepare("SELECT id, course_code, course_name FROM courses WHERE faculty_id = ? ORDER BY course_code ASC");
    $stmt->execute([$faculty_id]);
    $faculty_courses = $stmt->fetchAll();
} catch (PDOException $e) {
    // Isolated
}

// 3. Fetch lectures list for these courses
$lectures = [];
try {
    $stmt = $pdo->prepare("
        SELECT l.id, l.title, l.topic, l.lecture_date, l.course_id, c.course_code, m.file_path, m.file_name, l.video_url 
        FROM lectures l 
        JOIN courses c ON l.course_id = c.id 
        LEFT JOIN media m ON l.slides_file_id = m.id 
        WHERE c.faculty_id = ? 
        ORDER BY l.lecture_date DESC, l.id DESC
    ");
    $stmt->execute([$faculty_id]);
    $lectures = $stmt->fetchAll();
} catch (PDOException $e) {
    // Isolated
}

// Handle Edit Mode check
$edit_mode = false;
$edit_lecture = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    try {
        $stmt = $pdo->prepare("
            SELECT l.* FROM lectures l 
            JOIN courses c ON l.course_id = c.id 
            WHERE l.id = ? AND c.faculty_id = ? 
            LIMIT 1
        ");
        $stmt->execute([$edit_id, $faculty_id]);
        $edit_lecture = $stmt->fetch();
        if ($edit_lecture) {
            $edit_mode = true;
        }
    } catch (PDOException $e) {
        // Isolated
    }
}
?>

<div class="space-y-8">
    <div>
        <h1 class="text-3xl font-bold tracking-tight text-slate-900">Lectures Control</h1>
        <p class="text-sm text-slate-500 font-light mt-1">Configure and manage daily lecture timelines, video reference URLs, and slides uploads.</p>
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
        
        <!-- Left: Lectures List (2/3 width) -->
        <div class="lg:col-span-2 bg-white border border-slate-200 rounded-2xl p-6 shadow-sm flex flex-col">
            <h3 class="text-sm font-bold text-slate-800 mb-4 border-b border-slate-100 pb-2">Lecture Schedule</h3>
            <div class="overflow-x-auto flex-grow">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs font-light">
                    <thead class="bg-slate-50 text-slate-500 font-semibold uppercase tracking-wider">
                        <tr>
                            <th class="px-6 py-3.5">Date</th>
                            <th class="px-6 py-3.5">Course</th>
                            <th class="px-6 py-3.5">Lecture Title / Topic</th>
                            <th class="px-6 py-3.5 text-center">Reference File</th>
                            <th class="px-6 py-3.5 text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-600 bg-white">
                        <?php if (empty($lectures)): ?>
                            <tr>
                                <td colspan="5" class="px-6 py-4 text-center text-slate-400">No lectures posted. Register a schedule timeline on the right.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($lectures as $lec): ?>
                                <tr>
                                    <td class="px-6 py-4 font-mono text-slate-500 whitespace-nowrap"><?php echo date('M d, Y', strtotime($lec['lecture_date'])); ?></td>
                                    <td class="px-6 py-4 font-semibold text-slate-900"><?php echo htmlspecialchars($lec['course_code']); ?></td>
                                    <td class="px-6 py-4">
                                        <div class="flex flex-col">
                                            <span class="font-semibold text-slate-800"><?php echo htmlspecialchars($lec['title']); ?></span>
                                            <span class="text-[10px] text-slate-400 font-light mt-0.5"><?php echo htmlspecialchars($lec['topic'] ?? 'No topic'); ?></span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <?php if (!empty($lec['file_path'])): ?>
                                            <a href="<?php echo htmlspecialchars($lec['file_path']); ?>" class="text-primary hover:underline font-semibold" download>
                                                <i class="bi bi-file-earmark-arrow-down mr-1"></i>Download Slides
                                            </a>
                                        <?php else: ?>
                                            <span class="text-slate-400 italic">None</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <div class="flex gap-2 justify-center">
                                            <a href="lectures.php?edit=<?php echo $lec['id']; ?>" class="px-2 py-1 rounded-lg text-[10px] font-semibold text-white bg-primary hover:bg-primaryHover transition-all shadow-sm">
                                                Edit
                                            </a>
                                            <form action="lectures.php" method="POST" onsubmit="return confirm('Delete this lecture entry permanently?');" class="inline">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="delete_id" value="<?php echo $lec['id']; ?>">
                                                <button type="submit" class="px-2 py-1 rounded-lg text-[10px] font-bold text-rose-600 bg-rose-50 border border-rose-100 hover:bg-rose-100 transition-all">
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

        <!-- Right: Form panel (1/3 width) -->
        <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm h-fit">
            <?php if ($edit_mode): ?>
                <h3 class="text-sm font-bold text-slate-800 mb-4 border-b border-slate-100 pb-2">Edit Lecture Entry</h3>
                <form action="lectures.php" method="POST" enctype="multipart/form-data" class="space-y-4">
                    <input type="hidden" name="action" value="edit_update">
                    <input type="hidden" name="lecture_id" value="<?php echo $edit_lecture['id']; ?>">

                    <div class="space-y-1">
                        <label for="course_id" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Select Course</label>
                        <select name="course_id" id="course_id" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" required>
                            <?php foreach ($faculty_courses as $fc): ?>
                                <option value="<?php echo $fc['id']; ?>" <?php echo $fc['id'] == $edit_lecture['course_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($fc['course_code']) . ' - ' . htmlspecialchars($fc['course_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label for="title" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Lecture Title</label>
                        <input type="text" name="title" id="title" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" value="<?php echo htmlspecialchars($edit_lecture['title']); ?>" required>
                    </div>

                    <div class="space-y-1">
                        <label for="topic" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Topic</label>
                        <input type="text" name="topic" id="topic" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" value="<?php echo htmlspecialchars($edit_lecture['topic'] ?? ''); ?>">
                    </div>

                    <div class="space-y-1">
                        <label for="lecture_date" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Date</label>
                        <input type="date" name="lecture_date" id="lecture_date" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" value="<?php echo $edit_lecture['lecture_date']; ?>" required>
                    </div>

                    <div class="space-y-1">
                        <label for="video_url" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Video URL Reference</label>
                        <input type="url" name="video_url" id="video_url" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" value="<?php echo htmlspecialchars($edit_lecture['video_url'] ?? ''); ?>">
                    </div>

                    <div class="space-y-1">
                        <label for="slides_file" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Upload New Slides (PDF/ZIP/DOC/DOCX)</label>
                        <input type="file" name="slides_file" id="slides_file" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" accept=".pdf,.zip,.doc,.docx">
                    </div>

                    <div class="pt-2 flex gap-2">
                        <button type="submit" class="flex-grow py-2.5 rounded-xl text-xs font-semibold text-white bg-primary hover:bg-primaryHover transition-all shadow-sm">Save Changes</button>
                        <a href="lectures.php" class="px-4 py-2.5 rounded-xl text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 transition-all text-center">Cancel</a>
                    </div>
                </form>
            <?php else: ?>
                <h3 class="text-sm font-bold text-slate-800 mb-4 border-b border-slate-100 pb-2">Add New Lecture Entry</h3>
                <form action="lectures.php" method="POST" enctype="multipart/form-data" class="space-y-4">
                    <input type="hidden" name="action" value="add">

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
                        <label for="title" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Lecture Title</label>
                        <input type="text" name="title" id="title" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" placeholder="e.g. Introduction to Joins" required>
                    </div>

                    <div class="space-y-1">
                        <label for="topic" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Topic</label>
                        <input type="text" name="topic" id="topic" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" placeholder="e.g. Left/Right/Inner Joins">
                    </div>

                    <div class="space-y-1">
                        <label for="lecture_date" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Date</label>
                        <input type="date" name="lecture_date" id="lecture_date" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>

                    <div class="space-y-1">
                        <label for="video_url" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Video URL Reference (Optional)</label>
                        <input type="url" name="video_url" id="video_url" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" placeholder="https://example.com/video">
                    </div>

                    <div class="space-y-1">
                        <label for="slides_file" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Upload Slides (PDF/ZIP/DOC/DOCX)</label>
                        <input type="file" name="slides_file" id="slides_file" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" accept=".pdf,.zip,.doc,.docx">
                    </div>

                    <button type="submit" class="w-full py-2.5 rounded-xl text-xs font-semibold text-white bg-primary hover:bg-primaryHover transition-all shadow-sm">
                        Post Lecture entry
                    </button>
                </form>
            <?php endif; ?>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../../includes/dashboard-footer.php'; ?>
