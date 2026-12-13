<?php
/**
 * Faculty Courses Management Page
 */
$page_title = "My Courses";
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

// 1. Process CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Action: CREATE/ADD COURSE
    if ($action === 'add') {
        $course_code = strtoupper(trim($_POST['course_code'] ?? ''));
        $course_name = trim($_POST['course_name'] ?? '');
        $semester = (int)($_POST['semester'] ?? 1);
        $credits = (int)($_POST['credits'] ?? 3);
        $description = trim($_POST['description'] ?? '');

        if (empty($course_code) || empty($course_name)) {
            $error_msg = "Course Code and Course Name are required fields.";
        } else {
            try {
                $pdo->beginTransaction();

                // Check for unique course code globally
                $chk = $pdo->prepare("SELECT id FROM courses WHERE course_code = ? LIMIT 1");
                $chk->execute([$course_code]);
                if ($chk->fetch()) {
                    throw new Exception("A course with code $course_code already exists.");
                }

                $ins = $pdo->prepare("INSERT INTO courses (course_code, course_name, semester, credits, faculty_id, description) VALUES (?, ?, ?, ?, ?, ?)");
                $ins->execute([$course_code, $course_name, $semester, $credits, $faculty_id, $description]);
                $new_course_id = $pdo->lastInsertId();

                // Log Activity
                $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'INSERT', 'courses', ?, ?)");
                $desc = "Faculty created course $course_code";
                $log_stmt->execute([$user_id, $new_course_id, $desc]);

                $pdo->commit();
                $success_msg = "Course $course_code added successfully.";

            } catch (Exception $e) {
                $pdo->rollBack();
                $error_msg = $e->getMessage();
            }
        }
    }

    // Action: EDIT UPDATE COURSE
    elseif ($action === 'edit_update') {
        $course_id = (int)$_POST['course_id'];
        $course_code = strtoupper(trim($_POST['course_code'] ?? ''));
        $course_name = trim($_POST['course_name'] ?? '');
        $semester = (int)($_POST['semester'] ?? 1);
        $credits = (int)($_POST['credits'] ?? 3);
        $description = trim($_POST['description'] ?? '');

        if (empty($course_code) || empty($course_name)) {
            $error_msg = "Course Code and Course Name are required.";
        } else {
            try {
                $pdo->beginTransaction();

                // Verify course belongs to this faculty
                $chk_fac = $pdo->prepare("SELECT id FROM courses WHERE id = ? AND faculty_id = ? LIMIT 1");
                $chk_fac->execute([$course_id, $faculty_id]);
                if (!$chk_fac->fetch()) {
                    throw new Exception("Unauthorized edit attempt. You do not instruct this course.");
                }

                // Check for unique course code elsewhere
                $chk_uniq = $pdo->prepare("SELECT id FROM courses WHERE course_code = ? AND id != ? LIMIT 1");
                $chk_uniq->execute([$course_code, $course_id]);
                if ($chk_uniq->fetch()) {
                    throw new Exception("A course with code $course_code already exists.");
                }

                $upd = $pdo->prepare("UPDATE courses SET course_code = ?, course_name = ?, semester = ?, credits = ?, description = ? WHERE id = ? AND faculty_id = ?");
                $upd->execute([$course_code, $course_name, $semester, $credits, $description, $course_id, $faculty_id]);

                // Log Activity
                $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'UPDATE', 'courses', ?, ?)");
                $desc = "Faculty updated course $course_code";
                $log_stmt->execute([$user_id, $course_id, $desc]);

                $pdo->commit();
                $success_msg = "Course $course_code updated successfully.";

            } catch (Exception $e) {
                $pdo->rollBack();
                $error_msg = $e->getMessage();
            }
        }
    }

    // Action: DELETE COURSE
    elseif ($action === 'delete') {
        $course_id = (int)$_POST['delete_id'];

        try {
            $pdo->beginTransaction();

            // Verify ownership
            $chk_fac = $pdo->prepare("SELECT course_code FROM courses WHERE id = ? AND faculty_id = ? LIMIT 1");
            $chk_fac->execute([$course_id, $faculty_id]);
            $course_code = $chk_fac->fetchColumn();

            if (!$course_code) {
                throw new Exception("Unauthorized delete attempt. You do not instruct this course.");
            }

            // Execute delete
            $del = $pdo->prepare("DELETE FROM courses WHERE id = ? AND faculty_id = ?");
            $del->execute([$course_id, $faculty_id]);

            // Log Activity
            $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'DELETE', 'courses', ?, ?)");
            $desc = "Faculty deleted course $course_code";
            $log_stmt->execute([$user_id, $course_id, $desc]);

            $pdo->commit();
            $success_msg = "Course $course_code deleted successfully.";

        } catch (Exception $e) {
            $pdo->rollBack();
            $error_msg = $e->getMessage();
        }
    }
}

// 2. Fetch list of faculty's courses
$courses = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM courses WHERE faculty_id = ? ORDER BY course_code ASC");
    $stmt->execute([$faculty_id]);
    $courses = $stmt->fetchAll();
} catch (PDOException $e) {
    // Isolated
}

// Handle GET Edit check
$edit_mode = false;
$edit_course = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    try {
        $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ? AND faculty_id = ? LIMIT 1");
        $stmt->execute([$edit_id, $faculty_id]);
        $edit_course = $stmt->fetch();
        if ($edit_course) {
            $edit_mode = true;
        }
    } catch (PDOException $e) {
        // Isolated
    }
}
?>

<div class="space-y-8">
    <div>
        <h1 class="text-3xl font-bold tracking-tight text-slate-900">Course Management</h1>
        <p class="text-sm text-slate-500 font-light mt-1">Add, edit, or delete dynamic courses instructed under your faculty account.</p>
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
        
        <!-- Left: Course List (2/3 width) -->
        <div class="lg:col-span-2 bg-white border border-slate-200 rounded-2xl p-6 shadow-sm flex flex-col">
            <h3 class="text-sm font-bold text-slate-800 mb-4 border-b border-slate-100 pb-2">My Instructed Courses</h3>
            <div class="overflow-x-auto flex-grow">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs font-light">
                    <thead class="bg-slate-50 text-slate-500 font-semibold uppercase tracking-wider">
                        <tr>
                            <th class="px-6 py-3.5">Course Code</th>
                            <th class="px-6 py-3.5">Course Name</th>
                            <th class="px-6 py-3.5 text-center">Semester</th>
                            <th class="px-6 py-3.5 text-center">Credits</th>
                            <th class="px-6 py-3.5 text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-600 bg-white">
                        <?php if (empty($courses)): ?>
                            <tr>
                                <td colspan="5" class="px-6 py-4 text-center text-slate-400">You are not instructing any courses. Register one on the right.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($courses as $c): ?>
                                <tr>
                                    <td class="px-6 py-4 font-semibold text-slate-900 font-mono"><?php echo htmlspecialchars($c['course_code']); ?></td>
                                    <td class="px-6 py-4"><?php echo htmlspecialchars($c['course_name']); ?></td>
                                    <td class="px-6 py-4 text-center">Semester <?php echo htmlspecialchars($c['semester']); ?></td>
                                    <td class="px-6 py-4 text-center"><?php echo htmlspecialchars($c['credits']); ?></td>
                                    <td class="px-6 py-4 text-center">
                                        <div class="flex gap-2 justify-center">
                                            <a href="courses.php?edit=<?php echo $c['id']; ?>" class="px-2.5 py-1.5 rounded-lg text-[10px] font-semibold text-white bg-primary hover:bg-primaryHover transition-all shadow-sm">
                                                Edit
                                            </a>
                                            <form action="courses.php" method="POST" onsubmit="return confirm('Are you sure you want to delete course <?php echo htmlspecialchars($c['course_code']); ?>? This deletes all enrollments, attendance, and grades for this course.');" class="inline">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="delete_id" value="<?php echo $c['id']; ?>">
                                                <button type="submit" class="px-2.5 py-1.5 rounded-lg text-[10px] font-bold text-rose-600 bg-rose-50 border border-rose-100 hover:bg-rose-100 transition-all">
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

        <!-- Right: Add / Edit Course form (1/3 width) -->
        <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm h-fit">
            <?php if ($edit_mode): ?>
                <h3 class="text-sm font-bold text-slate-800 mb-4 border-b border-slate-100 pb-2">Edit Course Details</h3>
                <form action="courses.php" method="POST" class="space-y-4">
                    <input type="hidden" name="action" value="edit_update">
                    <input type="hidden" name="course_id" value="<?php echo $edit_course['id']; ?>">

                    <div class="space-y-1">
                        <label for="course_code" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Course Code</label>
                        <input type="text" name="course_code" id="course_code" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" value="<?php echo htmlspecialchars($edit_course['course_code']); ?>" required>
                    </div>

                    <div class="space-y-1">
                        <label for="course_name" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Course Name</label>
                        <input type="text" name="course_name" id="course_name" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" value="<?php echo htmlspecialchars($edit_course['course_name']); ?>" required>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-1">
                            <label for="semester" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Semester</label>
                            <input type="number" name="semester" id="semester" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" value="<?php echo htmlspecialchars($edit_course['semester']); ?>" min="1" max="8" required>
                        </div>
                        <div class="space-y-1">
                            <label for="credits" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Credits</label>
                            <input type="number" name="credits" id="credits" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" value="<?php echo htmlspecialchars($edit_course['credits']); ?>" min="1" max="6" required>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label for="description" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Description</label>
                        <textarea name="description" id="description" rows="3" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50"><?php echo htmlspecialchars($edit_course['description']); ?></textarea>
                    </div>

                    <div class="pt-2 flex gap-2">
                        <button type="submit" class="flex-grow py-2.5 rounded-xl text-xs font-semibold text-white bg-primary hover:bg-primaryHover transition-all shadow-sm">Save Changes</button>
                        <a href="courses.php" class="px-4 py-2.5 rounded-xl text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 transition-all text-center">Cancel</a>
                    </div>
                </form>
            <?php else: ?>
                <h3 class="text-sm font-bold text-slate-800 mb-4 border-b border-slate-100 pb-2">Add New Course</h3>
                <form action="courses.php" method="POST" class="space-y-4">
                    <input type="hidden" name="action" value="add">

                    <div class="space-y-1">
                        <label for="course_code" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Course Code</label>
                        <input type="text" name="course_code" id="course_code" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" placeholder="e.g. CSE-302" required>
                    </div>

                    <div class="space-y-1">
                        <label for="course_name" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Course Name</label>
                        <input type="text" name="course_name" id="course_name" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" placeholder="e.g. Database Systems" required>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-1">
                            <label for="semester" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Semester</label>
                            <input type="number" name="semester" id="semester" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" value="1" min="1" max="8" required>
                        </div>
                        <div class="space-y-1">
                            <label for="credits" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Credits</label>
                            <input type="number" name="credits" id="credits" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" value="3" min="1" max="6" required>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label for="description" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Description</label>
                        <textarea name="description" id="description" rows="3" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" placeholder="Course outline details..."></textarea>
                    </div>

                    <button type="submit" class="w-full py-2.5 rounded-xl text-xs font-semibold text-white bg-primary hover:bg-primaryHover transition-all shadow-sm">
                        Register Course
                    </button>
                </form>
            <?php endif; ?>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../../includes/dashboard-footer.php'; ?>
