<?php
/**
 * Admin Grades Override Panel
 */
$page_title = "Grades Override";
require_once __DIR__ . '/../../includes/dashboard-header.php';

// Verify Admin privileges
require_login(['admin']);

$success_msg = "";
$error_msg = "";

// Helper: Auto Grade Letter calculation
function calculate_grade_letter($marks) {
    $m = (float)$marks;
    if ($m >= 90) return 'A';
    if ($m >= 80) return 'B';
    if ($m >= 70) return 'C';
    if ($m >= 60) return 'D';
    return 'F';
}

// 1. Process Override POST action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'override') {
    $grade_id = (int)$_POST['grade_id'];
    $marks = (float)$_POST['marks'];
    $reason = trim($_POST['reason'] ?? '');
    $grade = calculate_grade_letter($marks);

    if (empty($reason)) {
        $error_msg = "An explanation reason is required to override academic grades.";
    } else {
        try {
            $pdo->beginTransaction();

            // Fetch original details for audit logs
            $stmt = $pdo->prepare("
                SELECT g.student_id, g.marks as old_marks, g.grade as old_grade, c.course_code, u.name as student_name 
                FROM grades g 
                JOIN courses c ON g.course_id = c.id 
                JOIN students s ON g.student_id = s.id
                JOIN users u ON s.user_id = u.id
                WHERE g.id = ? 
                LIMIT 1
            ");
            $stmt->execute([$grade_id]);
            $orig = $stmt->fetch();

            if ($orig) {
                // Perform Override Update
                $upd = $pdo->prepare("UPDATE grades SET marks = ?, grade = ?, updated_by = ? WHERE id = ?");
                $upd->execute([$marks, $grade, $user_id, $grade_id]);

                // Insert into Activity Log with Reason
                $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'UPDATE', 'grades', ?, ?)");
                $desc = "Admin overrode grade for student " . $orig['student_name'] . " in course " . $orig['course_code'] . 
                        " (Old marks: " . $orig['old_marks'] . ", New marks: " . $marks . "). Reason: " . $reason;
                $log_stmt->execute([$user_id, $grade_id, $desc]);

                $pdo->commit();
                $success_msg = "Grade override registered and logged successfully.";
            } else {
                throw new Exception("Grade record not found.");
            }

        } catch (Exception $e) {
            $pdo->rollBack();
            $error_msg = $e->getMessage();
        }
    }
}

// 2. Fetch list of all courses (for filter)
$courses_list = [];
try {
    $stmt = $pdo->query("SELECT id, course_code, course_name FROM courses ORDER BY course_code ASC");
    $courses_list = $stmt->fetchAll();
} catch (PDOException $e) {
    // Isolated
}

$selected_course_id = (int)($_GET['course_id'] ?? ($courses_list[0]['id'] ?? 0));
$grades_list = [];

if ($selected_course_id > 0) {
    try {
        $stmt = $pdo->prepare("
            SELECT g.id as grade_id, s.roll_no, u.name as student_name, g.marks, g.grade, c.course_code 
            FROM grades g
            JOIN students s ON g.student_id = s.id
            JOIN users u ON s.user_id = u.id
            JOIN courses c ON g.course_id = c.id
            WHERE g.course_id = ?
            ORDER BY s.roll_no ASC
        ");
        $stmt->execute([$selected_course_id]);
        $grades_list = $stmt->fetchAll();
    } catch (PDOException $e) {
        // Isolated
    }
}

// Handle GET Edit override record
$override_mode = false;
$override_item = null;
if (isset($_GET['override_id'])) {
    $override_id = (int)$_GET['override_id'];
    try {
        $stmt = $pdo->prepare("
            SELECT g.id as grade_id, s.roll_no, u.name as student_name, g.marks, g.grade, c.course_code, c.course_name
            FROM grades g
            JOIN students s ON g.student_id = s.id
            JOIN users u ON s.user_id = u.id
            JOIN courses c ON g.course_id = c.id
            WHERE g.id = ? 
            LIMIT 1
        ");
        $stmt->execute([$override_id]);
        $override_item = $stmt->fetch();
        if ($override_item) {
            $override_mode = true;
        }
    } catch (PDOException $e) {
        // Isolated
    }
}
?>

<div class="space-y-8">
    <div>
        <h1 class="text-3xl font-bold tracking-tight text-slate-900">Grades Override</h1>
        <p class="text-sm text-slate-500 font-light mt-1">Review student marks and override records. Any changes require a clear audit reason logged permanently.</p>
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

    <!-- Selector Bar -->
    <div class="bg-white border border-slate-200 p-4 rounded-2xl shadow-sm">
        <form action="grades.php" method="GET" class="flex gap-3 items-center">
            <label for="course_id" class="text-xs font-bold text-slate-500 uppercase tracking-wider">Select Course</label>
            <select name="course_id" id="course_id" onchange="this.form.submit()" class="px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50 focus:outline-none focus:border-primary">
                <?php foreach ($courses_list as $fc): ?>
                    <option value="<?php echo $fc['id']; ?>" <?php echo $fc['id'] == $selected_course_id ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($fc['course_code']) . ' - ' . htmlspecialchars($fc['course_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <?php if ($selected_course_id > 0): ?>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <!-- Table list of student grades (2/3 width) -->
            <div class="lg:col-span-2 bg-white border border-slate-200 rounded-2xl p-6 shadow-sm flex flex-col">
                <h3 class="text-sm font-bold text-slate-800 mb-4 border-b border-slate-100 pb-2">Student Ledger</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-xs font-light">
                        <thead class="bg-slate-50 text-slate-500 font-semibold uppercase tracking-wider">
                            <tr>
                                <th class="px-6 py-3.5">Roll No</th>
                                <th class="px-6 py-3.5">Student Name</th>
                                <th class="px-6 py-3.5 text-center">Marks</th>
                                <th class="px-6 py-3.5 text-center">Grade</th>
                                <th class="px-6 py-3.5 text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-600 bg-white">
                            <?php if (empty($grades_list)): ?>
                                <tr>
                                    <td colspan="5" class="px-6 py-4 text-center text-slate-400">No grades registered for this course yet.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($grades_list as $row): ?>
                                    <tr>
                                        <td class="px-6 py-4 font-semibold text-slate-900 font-mono"><?php echo htmlspecialchars($row['roll_no']); ?></td>
                                        <td class="px-6 py-4"><?php echo htmlspecialchars($row['student_name']); ?></td>
                                        <td class="px-6 py-4 text-center font-mono"><?php echo number_format($row['marks'], 2); ?></td>
                                        <td class="px-6 py-4 text-center font-bold text-primary"><?php echo htmlspecialchars($row['grade']); ?></td>
                                        <td class="px-6 py-4 text-center">
                                            <a href="grades.php?override_id=<?php echo $row['grade_id']; ?>&course_id=<?php echo $selected_course_id; ?>" class="px-3 py-1.5 rounded-lg text-[10px] font-semibold text-rose-600 bg-rose-50 hover:bg-rose-100 border border-rose-100 transition-all shadow-sm">
                                                Override Grade
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Right Override Form Panel (1/3 width) -->
            <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm h-fit">
                <?php if ($override_mode): ?>
                    <h3 class="text-sm font-bold text-slate-800 mb-4 border-b border-slate-100 pb-2">Override Score</h3>
                    
                    <form action="grades.php?course_id=<?php echo $selected_course_id; ?>" method="POST" class="space-y-4">
                        <input type="hidden" name="action" value="override">
                        <input type="hidden" name="grade_id" value="<?php echo $override_item['grade_id']; ?>">

                        <div class="space-y-1">
                            <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Student Name</span>
                            <span class="text-sm text-slate-800 font-semibold"><?php echo htmlspecialchars($override_item['student_name']); ?> (<?php echo htmlspecialchars($override_item['roll_no']); ?>)</span>
                        </div>

                        <div class="space-y-1">
                            <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Course Code</span>
                            <span class="text-xs text-slate-600"><?php echo htmlspecialchars($override_item['course_code']) . ' - ' . htmlspecialchars($override_item['course_name']); ?></span>
                        </div>

                        <div class="space-y-1">
                            <label for="marks" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Override Marks</label>
                            <input type="number" name="marks" id="marks" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" value="<?php echo number_format($override_item['marks'], 2); ?>" min="0" max="100" step="0.01" required>
                        </div>

                        <div class="space-y-1">
                            <label for="reason" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Justification Reason (Required)</label>
                            <textarea name="reason" id="reason" rows="4" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" placeholder="Explain why this grade is being overridden..." required></textarea>
                        </div>

                        <div class="pt-2 flex gap-2">
                            <button type="submit" class="flex-grow py-2 rounded-xl text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 transition-all shadow-sm">Confirm Override</button>
                            <a href="grades.php?course_id=<?php echo $selected_course_id; ?>" class="px-3 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 text-center transition-all">Cancel</a>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="text-center p-6 text-slate-400 text-xs italic">
                        Select a student from the ledger list to begin overriding their grades.
                    </div>
                <?php endif; ?>
            </div>

        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/dashboard-footer.php'; ?>
