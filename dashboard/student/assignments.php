<?php
/**
 * Student Assignments Submission Page
 */
$page_title = "My Assignments";
require_once __DIR__ . '/../../includes/dashboard-header.php';

// Fetch student_id
$student_id = 0;
try {
    $stmt = $pdo->prepare("SELECT id FROM students WHERE user_id = ? LIMIT 1");
    $stmt->execute([$user_id]);
    $student_row = $stmt->fetch();
    $student_id = $student_row['id'] ?? 0;
} catch (PDOException $e) {
    $student_id = 0;
}

if ($student_id <= 0) {
    echo "<div class='text-red-500 text-sm'>Failed to fetch student details.</div>";
    require_once __DIR__ . '/../../includes/dashboard-footer.php';
    exit;
}

$success_msg = "";
$error_msg = "";

// Handle file upload submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assignment_id'])) {
    $assignment_id = (int)$_POST['assignment_id'];
    $file = $_FILES['submission_file'] ?? null;

    if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
        $error_msg = "Please choose a valid file to upload.";
    } else {
        try {
            $pdo->beginTransaction();

            $file_tmp = $file['tmp_name'];
            $orig_name = basename($file['name']);
            $file_size = $file['size'];
            
            // 1. File Upload Whitelist & Size Validation
            $allowed_extensions = ['pdf', 'zip', 'doc', 'docx'];
            $file_ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));

            if (!in_array($file_ext, $allowed_extensions)) {
                throw new Exception("Invalid file type. Only PDF, ZIP, DOC, and DOCX files are allowed.");
            }

            if ($file_size > 5 * 1024 * 1024) { // 5MB limit
                throw new Exception("File size exceeds 5MB limit.");
            }

            // Verify MIME Type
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
                throw new Exception("Security check failed. The uploaded file contents do not match allowed formats.");
            }

            // 2. Generate randomized file name
            $random_name = bin2hex(random_bytes(16)) . '.' . $file_ext;
            
            // Target folder: uploads/documents/
            $upload_dir = __DIR__ . '/../../uploads/documents/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }

            $dest_path = $upload_dir . $random_name;

            if (move_uploaded_file($file_tmp, $dest_path)) {
                $relative_path = '../uploads/documents/' . $random_name;

                // 3. Insert record into Media
                $media_stmt = $pdo->prepare("
                    INSERT INTO media (uploader_id, owner_type, related_id, file_name, file_path, file_type, mime_type, file_size, status) 
                    VALUES (?, 'assignment', ?, ?, ?, 'document', ?, ?, 'approved')
                ");
                $media_stmt->execute([$user_id, $assignment_id, $orig_name, $relative_path, $mime_type, $file_size]);
                $media_id = $pdo->lastInsertId();

                // 4. Register or Update Assignment Submission
                // Check if a submission already exists (overwrite)
                $chk_stmt = $pdo->prepare("SELECT id FROM assignment_submissions WHERE assignment_id = ? AND student_id = ? LIMIT 1");
                $chk_stmt->execute([$assignment_id, $student_id]);
                $existing = $chk_stmt->fetch();

                if ($existing) {
                    $update_stmt = $pdo->prepare("UPDATE assignment_submissions SET file_id = ?, submitted_at = NOW(), grade = NULL, feedback = NULL WHERE id = ?");
                    $update_stmt->execute([$media_id, $existing['id']]);
                } else {
                    $insert_stmt = $pdo->prepare("INSERT INTO assignment_submissions (assignment_id, student_id, file_id, submitted_at) VALUES (?, ?, ?, NOW())");
                    $insert_stmt->execute([$assignment_id, $student_id, $media_id]);
                }

                // 5. Activity log
                $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'INSERT', 'assignment_submissions', ?, 'Student submitted coursework file.')");
                $log_stmt->execute([$user_id, $assignment_id]);

                $pdo->commit();
                $success_msg = "Assignment submitted successfully.";
            } else {
                throw new Exception("Failed to write document file on server storage.");
            }

        } catch (Exception $e) {
            $pdo->rollBack();
            $error_msg = $e->getMessage();
        }
    }
}

// Fetch all assignments and submission details for enrolled courses
$assignments = [];
try {
    $stmt = $pdo->prepare("
        SELECT a.id as assignment_id, c.course_code, a.title, a.description, a.due_date, 
               s.id as submission_id, s.submitted_at, s.grade, s.feedback, m.file_name, m.file_path
        FROM assignments a
        JOIN enrollments e ON a.course_id = e.course_id
        LEFT JOIN assignment_submissions s ON a.id = s.assignment_id AND s.student_id = e.student_id
        LEFT JOIN media m ON s.file_id = m.id
        WHERE e.student_id = ?
        ORDER BY a.due_date ASC
    ");
    $stmt->execute([$student_id]);
    $assignments = $stmt->fetchAll();
} catch (PDOException $e) {
    // Isolated
}
?>

<div class="space-y-8">
    <div>
        <h1 class="text-3xl font-bold tracking-tight text-slate-900">Assignments</h1>
        <p class="text-sm text-slate-500 font-light mt-1">Review assignments for your courses, check submission status, and upload coursework.</p>
    </div>

    <!-- Alert messages -->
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

    <!-- Assignments list cards -->
    <div class="space-y-6 max-w-5xl">
        <?php if (empty($assignments)): ?>
            <div class="bg-white border border-slate-200 rounded-2xl p-8 text-center text-slate-400">No assignments posted for your courses.</div>
        <?php else: ?>
            <?php foreach ($assignments as $task): ?>
                <?php 
                    $is_submitted = !empty($task['submission_id']);
                    $is_past_due = (strtotime($task['due_date']) < time());
                    
                    $status_badge = 'bg-slate-100 text-slate-600 border-slate-200';
                    $status_label = 'Not Submitted';
                    
                    if ($is_submitted) {
                        $status_badge = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                        $status_label = 'Submitted';
                    } elseif ($is_past_due) {
                        $status_badge = 'bg-rose-50 text-rose-700 border-rose-200';
                        $status_label = 'Overdue';
                    }
                ?>
                <div class="bg-white border border-slate-200 rounded-2xl p-6 sm:p-8 shadow-sm flex flex-col md:flex-row md:items-start md:justify-between gap-6">
                    <!-- Text Details -->
                    <div class="space-y-3 flex-grow md:max-w-2xl">
                        <div class="flex gap-2.5 items-center">
                            <span class="px-2.5 py-0.5 rounded-lg text-[10px] font-bold uppercase tracking-wider bg-slate-100 text-slate-600 border border-slate-200">
                                <?php echo htmlspecialchars($task['course_code']); ?>
                            </span>
                            <span class="px-2.5 py-0.5 rounded-lg text-[10px] font-bold uppercase tracking-wide border <?php echo $status_badge; ?>">
                                <?php echo $status_label; ?>
                            </span>
                        </div>
                        
                        <h3 class="text-base font-bold text-slate-900 leading-snug"><?php echo htmlspecialchars($task['title']); ?></h3>
                        <p class="text-xs text-slate-500 font-light leading-relaxed"><?php echo htmlspecialchars($task['description']); ?></p>
                        
                        <!-- Timeline info -->
                        <div class="text-[11px] text-slate-400 font-light pt-2 flex flex-wrap gap-x-6 gap-y-1">
                            <span><i class="bi bi-clock mr-1.5 text-primary"></i>Due: <strong><?php echo date('M d, Y - h:i A', strtotime($task['due_date'])); ?></strong></span>
                            <?php if ($is_submitted): ?>
                                <span><i class="bi bi-check-all mr-1.5 text-emerald-500"></i>Submitted: <strong><?php echo date('M d, Y - h:i A', strtotime($task['submitted_at'])); ?></strong></span>
                            <?php endif; ?>
                        </div>

                        <!-- Grades & Feedback -->
                        <?php if ($is_submitted && (!empty($task['grade']) || !empty($task['feedback']))): ?>
                            <div class="bg-indigo-50/50 border border-indigo-100 p-4 rounded-xl text-xs space-y-2 mt-4 max-w-xl">
                                <?php if (!empty($task['grade'])): ?>
                                    <div><strong>Grade Awarded:</strong> <span class="font-bold text-primary"><?php echo htmlspecialchars($task['grade']); ?></span></div>
                                <?php endif; ?>
                                <?php if (!empty($task['feedback'])): ?>
                                    <div><strong>Instructor Feedback:</strong> <span class="font-light text-slate-600"><?php echo htmlspecialchars($task['feedback']); ?></span></div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Action Side panel -->
                    <div class="w-full md:w-64 border-t md:border-t-0 md:border-l border-slate-100 pt-6 md:pt-0 md:pl-6 flex flex-col justify-center">
                        <?php if ($is_submitted): ?>
                            <div class="text-center space-y-2">
                                <i class="bi bi-file-earmark-check-fill text-3xl text-emerald-500"></i>
                                <div class="text-xs font-semibold text-slate-700">Coursework Uploaded</div>
                                <a href="<?php echo htmlspecialchars($task['file_path']); ?>" class="inline-block text-[11px] text-primary hover:underline" download>
                                    <i class="bi bi-download mr-1"></i><?php echo htmlspecialchars(substr($task['file_name'], 0, 20)) . (strlen($task['file_name']) > 20 ? '...' : ''); ?>
                                </a>
                            </div>
                            
                            <!-- Option to resubmit (if not graded) -->
                            <?php if (empty($task['grade'])): ?>
                                <button type="button" 
                                        onclick="document.getElementById('upload-box-<?php echo $task['assignment_id']; ?>').classList.toggle('hidden');" 
                                        class="mt-4 py-2 border border-slate-200 rounded-xl text-[11px] font-semibold text-slate-600 hover:bg-slate-50 transition-all">
                                    Resubmit Work
                                </button>
                            <?php endif; ?>
                        <?php endif; ?>

                        <!-- Submission file box -->
                        <div id="upload-box-<?php echo $task['assignment_id']; ?>" class="<?php echo $is_submitted ? 'hidden' : ''; ?> mt-2 space-y-3">
                            <?php if ($is_past_due && !$is_submitted): ?>
                                <div class="text-center text-xs text-rose-500 font-light italic">Overdue. Submission closed.</div>
                            <?php else: ?>
                                <form action="assignments.php" method="POST" enctype="multipart/form-data" class="space-y-3">
                                    <input type="hidden" name="assignment_id" value="<?php echo $task['assignment_id']; ?>">
                                    <div class="space-y-1">
                                        <label class="block text-[9px] font-bold text-slate-400 uppercase tracking-wider">Select Submission File</label>
                                        <input type="file" name="submission_file" class="w-full text-xs border border-slate-200 rounded-xl p-2 bg-slate-50" accept=".pdf,.zip,.doc,.docx" required>
                                    </div>
                                    <button type="submit" class="w-full py-2.5 rounded-xl text-xs font-medium text-white bg-primary hover:bg-primaryHover transition-all shadow-sm">
                                        Upload & Submit
                                    </button>
                                </form>
                                <div class="text-[9px] text-slate-400 text-center leading-normal">PDF, ZIP, DOC, DOCX up to 5MB are accepted.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/dashboard-footer.php'; ?>
