<?php
/**
 * Faculty Students Management Page
 */
$page_title = "Students Management";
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

// 1. Process POST actions (Edit Student, Drop Enrollment)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Action: EDIT STUDENT INFO
    if (isset($_POST['action']) && $_POST['action'] === 'edit_student') {
        $student_id = (int)$_POST['student_id'];
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $batch = trim($_POST['batch'] ?? '');
        $semester = (int)($_POST['semester'] ?? 1);
        $program = trim($_POST['program'] ?? '');

        try {
            $pdo->beginTransaction();

            // Verify student is enrolled in at least one course taught by this faculty member
            $chk_stmt = $pdo->prepare("
                SELECT s.user_id FROM students s 
                JOIN enrollments e ON s.id = e.student_id 
                JOIN courses c ON e.course_id = c.id 
                WHERE s.id = ? AND c.faculty_id = ? LIMIT 1
            ");
            $chk_stmt->execute([$student_id, $faculty_id]);
            $user_row = $chk_stmt->fetch();

            if (!$user_row) {
                throw new Exception("Unauthorized edit attempt or student not found.");
            }

            // Update user table (name)
            $stmt = $pdo->prepare("UPDATE users SET name = ? WHERE id = ?");
            $stmt->execute([$name, $user_row['user_id']]);

            // Update student table
            $stmt = $pdo->prepare("UPDATE students SET phone = ?, batch = ?, semester = ?, program = ? WHERE id = ?");
            $stmt->execute([$phone, $batch, $semester, $program, $student_id]);

            // Activity Log
            $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'UPDATE', 'students', ?, ?)");
            $desc = "Faculty updated details for student ID: $student_id";
            $log_stmt->execute([$user_id, $student_id, $desc]);

            $pdo->commit();
            $success_msg = "Student details updated successfully.";

        } catch (Exception $e) {
            $pdo->rollBack();
            $error_msg = $e->getMessage();
        }
    }

    // Action: DROP COURSE ENROLLMENT
    elseif (isset($_POST['action']) && $_POST['action'] === 'drop_enrollment') {
        $student_id = (int)$_POST['student_id'];
        $course_id = (int)$_POST['course_id'];

        try {
            $pdo->beginTransaction();

            // Verify course ownership
            $course_chk = $pdo->prepare("SELECT course_code FROM courses WHERE id = ? AND faculty_id = ? LIMIT 1");
            $course_chk->execute([$course_id, $faculty_id]);
            $course_code = $course_chk->fetchColumn();

            if (!$course_code) {
                throw new Exception("Unauthorized drop attempt. You do not instruct this course.");
            }

            // Delete enrollment record
            $stmt = $pdo->prepare("DELETE FROM enrollments WHERE student_id = ? AND course_id = ?");
            $stmt->execute([$student_id, $course_id]);

            // Delete corresponding attendance & grades for that course (already cascade but safety first)
            $stmt = $pdo->prepare("DELETE FROM grades WHERE student_id = ? AND course_id = ?");
            $stmt->execute([$student_id, $course_id]);

            $stmt = $pdo->prepare("DELETE FROM attendance WHERE student_id = ? AND course_id = ?");
            $stmt->execute([$student_id, $course_id]);

            // Log activity
            $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'DELETE', 'enrollments', ?, ?)");
            $desc = "Faculty dropped student ID $student_id from course $course_code";
            $log_stmt->execute([$user_id, $student_id, $desc]);

            $pdo->commit();
            $success_msg = "Student successfully dropped from course $course_code.";

        } catch (Exception $e) {
            $pdo->rollBack();
            $error_msg = $e->getMessage();
        }
    }
}

// 2. Fetch list of enrolled students in courses taught by this faculty member
$students = [];
try {
    $stmt = $pdo->prepare("
        SELECT DISTINCT s.id as student_id, u.name, u.email, s.roll_no, s.batch, s.semester, s.program, s.phone 
        FROM students s 
        JOIN users u ON s.user_id = u.id 
        JOIN enrollments e ON s.id = e.student_id 
        JOIN courses c ON e.course_id = c.id 
        WHERE c.faculty_id = ? 
        ORDER BY s.roll_no ASC
    ");
    $stmt->execute([$faculty_id]);
    $students = $stmt->fetchAll();
} catch (PDOException $e) {
    // Isolated
}

// Handle dynamic edit query trigger
$edit_mode = false;
$edit_student = null;
$student_courses = [];
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    try {
        // Fetch details
        $stmt = $pdo->prepare("
            SELECT s.id as student_id, u.name, u.email, s.roll_no, s.batch, s.semester, s.program, s.phone 
            FROM students s 
            JOIN users u ON s.user_id = u.id 
            JOIN enrollments e ON s.id = e.student_id
            JOIN courses c ON e.course_id = c.id
            WHERE s.id = ? AND c.faculty_id = ? 
            LIMIT 1
        ");
        $stmt->execute([$edit_id, $faculty_id]);
        $edit_student = $stmt->fetch();

        if ($edit_student) {
            $edit_mode = true;
            // Fetch enrolled courses for this student that belong to this faculty
            $stmt = $pdo->prepare("
                SELECT c.id as course_id, c.course_code, c.course_name 
                FROM enrollments e
                JOIN courses c ON e.course_id = c.id
                WHERE e.student_id = ? AND c.faculty_id = ?
            ");
            $stmt->execute([$edit_id, $faculty_id]);
            $student_courses = $stmt->fetchAll();
        }
    } catch (PDOException $e) {
        // Isolated
    }
}
?>

<div class="space-y-8">
    <div>
        <h1 class="text-3xl font-bold tracking-tight text-slate-900">Enrolled Students</h1>
        <p class="text-sm text-slate-500 font-light mt-1">Review student profiles, edit details, or drop students from specific courses.</p>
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
        
        <!-- Left: Students List Table (2/3 width) -->
        <div class="lg:col-span-2 bg-white border border-slate-200 rounded-2xl p-6 shadow-sm flex flex-col">
            <h3 class="text-sm font-bold text-slate-800 mb-4 border-b border-slate-100 pb-2">Student Directory</h3>
            <div class="overflow-x-auto flex-grow">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs font-light">
                    <thead class="bg-slate-50 text-slate-500 font-semibold uppercase tracking-wider">
                        <tr>
                            <th class="px-6 py-3.5">Roll No</th>
                            <th class="px-6 py-3.5">Name</th>
                            <th class="px-6 py-3.5">Program</th>
                            <th class="px-6 py-3.5 text-center">Semester</th>
                            <th class="px-6 py-3.5 text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-600 bg-white">
                        <?php if (empty($students)): ?>
                            <tr>
                                <td colspan="5" class="px-6 py-4 text-center text-slate-400">No students currently enrolled in your courses.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($students as $stud): ?>
                                <tr>
                                    <td class="px-6 py-4 font-semibold text-slate-900 font-mono"><?php echo htmlspecialchars($stud['roll_no']); ?></td>
                                    <td class="px-6 py-4">
                                        <div class="flex flex-col">
                                            <span class="font-semibold text-slate-800"><?php echo htmlspecialchars($stud['name']); ?></span>
                                            <span class="text-[10px] text-slate-400 font-light mt-0.5"><?php echo htmlspecialchars($stud['email']); ?></span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4"><?php echo htmlspecialchars($stud['program']); ?></td>
                                    <td class="px-6 py-4 text-center">Semester <?php echo htmlspecialchars($stud['semester']); ?></td>
                                    <td class="px-6 py-4 text-center">
                                        <a href="students.php?edit=<?php echo $stud['student_id']; ?>" class="px-3 py-1.5 rounded-lg text-[10px] font-semibold text-white bg-primary hover:bg-primaryHover transition-all shadow-sm">
                                            Manage Student
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Right: Edit Form / Management Panel (1/3 width) -->
        <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm h-fit">
            <?php if ($edit_mode): ?>
                <h3 class="text-sm font-bold text-slate-800 mb-4 border-b border-slate-100 pb-2">Manage: <?php echo htmlspecialchars($edit_student['name']); ?></h3>
                
                <form action="students.php" method="POST" class="space-y-4">
                    <input type="hidden" name="action" value="edit_student">
                    <input type="hidden" name="student_id" value="<?php echo $edit_student['student_id']; ?>">

                    <div class="space-y-1">
                        <label for="name" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Display Name</label>
                        <input type="text" name="name" id="name" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" value="<?php echo htmlspecialchars($edit_student['name']); ?>" required>
                    </div>

                    <div class="space-y-1">
                        <label for="phone" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Phone</label>
                        <input type="text" name="phone" id="phone" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" value="<?php echo htmlspecialchars($edit_student['phone']); ?>">
                    </div>

                    <div class="space-y-1">
                        <label for="program" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Academic Program</label>
                        <input type="text" name="program" id="program" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" value="<?php echo htmlspecialchars($edit_student['program']); ?>" required>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-1">
                            <label for="batch" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Batch</label>
                            <input type="text" name="batch" id="batch" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" value="<?php echo htmlspecialchars($edit_student['batch']); ?>" required>
                        </div>
                        <div class="space-y-1">
                            <label for="semester" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Semester</label>
                            <input type="number" name="semester" id="semester" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" value="<?php echo htmlspecialchars($edit_student['semester']); ?>" min="1" max="8" required>
                        </div>
                    </div>

                    <div class="pt-2 flex gap-2">
                        <button type="submit" class="flex-grow py-2 rounded-xl text-xs font-semibold text-white bg-primary hover:bg-primaryHover transition-all shadow-sm">Save Details</button>
                        <a href="students.php" class="px-3 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 text-center transition-all">Cancel</a>
                    </div>
                </form>

                <!-- Course Drops Panel -->
                <div class="mt-6 border-t border-slate-100 pt-4 space-y-3">
                    <h4 class="text-xs font-bold text-slate-800">Assigned Classes (Instructed by You)</h4>
                    <?php if (empty($student_courses)): ?>
                        <p class="text-[10px] text-slate-400 italic">No courses shared with this student.</p>
                    <?php else: ?>
                        <div class="space-y-2">
                            <?php foreach ($student_courses as $scourse): ?>
                                <div class="flex items-center justify-between p-3 bg-slate-50 border border-slate-100 rounded-xl text-xs">
                                    <div class="flex flex-col">
                                        <span class="font-bold text-slate-800"><?php echo htmlspecialchars($scourse['course_code']); ?></span>
                                        <span class="text-[9px] text-slate-400 leading-relaxed"><?php echo htmlspecialchars(substr($scourse['course_name'], 0, 20)); ?>...</span>
                                    </div>
                                    
                                    <form action="students.php" method="POST" onsubmit="return confirm('Are you sure you want to drop this student from <?php echo htmlspecialchars($scourse['course_code']); ?>? This removes their grades and attendance logs for this class.');">
                                        <input type="hidden" name="action" value="drop_enrollment">
                                        <input type="hidden" name="student_id" value="<?php echo $edit_student['student_id']; ?>">
                                        <input type="hidden" name="course_id" value="<?php echo $scourse['course_id']; ?>">
                                        <button type="submit" class="px-2 py-1 rounded-lg text-[9px] font-bold text-rose-600 bg-rose-50 hover:bg-rose-100 border border-rose-100 transition-all">
                                            Drop Student
                                        </button>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

            <?php else: ?>
                <div class="text-center p-6 text-slate-400 text-xs italic">
                    Select a student from the directory list to edit details or drop them from course enrollments.
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../../includes/dashboard-footer.php'; ?>
