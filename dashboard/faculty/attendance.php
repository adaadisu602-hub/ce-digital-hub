<?php
/**
 * Faculty Class Attendance Registry Page
 */
$page_title = "Class Attendance";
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

// 1. Fetch courses list taught by this faculty member
$faculty_courses = [];
try {
    $stmt = $pdo->prepare("SELECT id, course_code, course_name FROM courses WHERE faculty_id = ? ORDER BY course_code ASC");
    $stmt->execute([$faculty_id]);
    $faculty_courses = $stmt->fetchAll();
} catch (PDOException $e) {
    // Isolated
}

$selected_course_id = (int)($_GET['course_id'] ?? ($faculty_courses[0]['id'] ?? 0));
$attendance_date = $_GET['date'] ?? date('Y-m-d');

// Verify course ownership
$course_code = '';
if ($selected_course_id > 0) {
    try {
        $course_chk = $pdo->prepare("SELECT course_code FROM courses WHERE id = ? AND faculty_id = ? LIMIT 1");
        $course_chk->execute([$selected_course_id, $faculty_id]);
        $course_code = $course_chk->fetchColumn();

        if (!$course_code) {
            $error_msg = "Invalid course selection or unauthorized access.";
            $selected_course_id = 0;
        }
    } catch (PDOException $e) {
        $selected_course_id = 0;
    }
}

// -----------------------------------------------------------------------
// Handler: Mark Faculty's Own Attendance (Tab 2)
// -----------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'mark_faculty_attendance') {
    $fa_course_id = (int)($_POST['course_id'] ?? 0);
    $fa_session_date = trim($_POST['session_date'] ?? '');
    $fa_status = $_POST['status'] ?? 'present';
    $fa_notes = trim($_POST['notes'] ?? '');

    // Validate status
    $valid_statuses = ['present', 'absent', 'substitute'];
    if (!in_array($fa_status, $valid_statuses)) {
        $fa_status = 'present';
    }

    if ($fa_course_id <= 0 || empty($fa_session_date)) {
        $error_msg = "Please select a course and a valid session date.";
    } else {
        // Verify faculty owns the course
        try {
            $chk = $pdo->prepare("SELECT id FROM courses WHERE id = ? AND faculty_id = ? LIMIT 1");
            $chk->execute([$fa_course_id, $faculty_id]);
            if (!$chk->fetch()) {
                $error_msg = "Unauthorized: You do not teach this course.";
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO faculty_attendance (faculty_id, course_id, session_date, status, notes)
                    VALUES (?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE status = VALUES(status), notes = VALUES(notes), marked_at = NOW()
                ");
                $stmt->execute([$faculty_id, $fa_course_id, $fa_session_date, $fa_status, $fa_notes]);
                $success_msg = "Your attendance has been recorded successfully.";
            }
        } catch (PDOException $e) {
            $error_msg = "Failed to record attendance: " . $e->getMessage();
        }
    }
}

// -----------------------------------------------------------------------
// Handler: Student Attendance (Tab 1) — existing logic
// -----------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $selected_course_id > 0 && !isset($_POST['action'])) {
    $statuses = $_POST['status'] ?? [];

    try {
        $pdo->beginTransaction();

        foreach ($statuses as $student_id => $status) {
            $student_id = (int)$student_id;

            // Double check enrollment
            $en_chk = $pdo->prepare("SELECT id FROM enrollments WHERE student_id = ? AND course_id = ? LIMIT 1");
            $en_chk->execute([$student_id, $selected_course_id]);
            if (!$en_chk->fetch()) {
                continue;
            }

            $stmt = $pdo->prepare("
                INSERT INTO attendance (student_id, course_id, date, status)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE status = ?
            ");
            $stmt->execute([$student_id, $selected_course_id, $attendance_date, $status, $status]);
        }

        // Log Activity
        $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'INSERT', 'attendance', ?, ?)");
        $desc = "Faculty marked attendance for course $course_code on date $attendance_date";
        $log_stmt->execute([$user_id, $selected_course_id, $desc]);

        $pdo->commit();
        $success_msg = "Attendance marked successfully.";

    } catch (Exception $e) {
        $pdo->rollBack();
        $error_msg = $e->getMessage();
    }
}

// 3. Fetch enrolled students and their attendance status for selected course & date
$enrolled_students = [];
if ($selected_course_id > 0) {
    try {
        $stmt = $pdo->prepare("
            SELECT s.id as student_id, s.roll_no, u.name, att.status
            FROM enrollments e
            JOIN students s ON e.student_id = s.id
            JOIN users u ON s.user_id = u.id
            LEFT JOIN attendance att ON s.id = att.student_id AND att.course_id = e.course_id AND att.date = ?
            WHERE e.course_id = ?
            ORDER BY s.roll_no ASC
        ");
        $stmt->execute([$attendance_date, $selected_course_id]);
        $enrolled_students = $stmt->fetchAll();
    } catch (PDOException $e) {
        // Isolated
    }
}

// 4. Fetch course attendance trends (rates over dates)
$trend_dates = [];
$trend_rates = [];
if ($selected_course_id > 0) {
    try {
        $stmt = $pdo->prepare("
            SELECT date,
                   SUM(CASE WHEN status = 'present' OR status = 'late' THEN 1 ELSE 0 END) as attended,
                   COUNT(*) as total
            FROM attendance
            WHERE course_id = ?
            GROUP BY date
            ORDER BY date ASC
            LIMIT 15
        ");
        $stmt->execute([$selected_course_id]);
        $trend_rows = $stmt->fetchAll();

        foreach ($trend_rows as $row) {
            $trend_dates[] = date('M d', strtotime($row['date']));
            $total = (int)$row['total'];
            $rate = $total > 0 ? round(((int)$row['attended'] / $total) * 100, 1) : 100.0;
            $trend_rates[] = $rate;
        }
    } catch (PDOException $e) {
        // Isolated
    }
}

// 5. Fetch faculty own attendance history (last 30 records)
$fa_history = [];
try {
    $stmt = $pdo->prepare("
        SELECT fa.session_date, fa.status, fa.notes, fa.marked_at,
               c.course_code, c.course_name
        FROM faculty_attendance fa
        JOIN courses c ON fa.course_id = c.id
        WHERE fa.faculty_id = ?
        ORDER BY fa.session_date DESC
        LIMIT 30
    ");
    $stmt->execute([$faculty_id]);
    $fa_history = $stmt->fetchAll();
} catch (PDOException $e) {
    // Isolated
}
?>

<div class="space-y-6">

    <!-- Page Header -->
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Class Attendance</h1>
        <p class="text-sm text-slate-500 dark:text-gray-400 font-light mt-0.5">Manage student attendance and track your own session records.</p>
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

    <!-- Tabs -->
    <div class="flex gap-1 p-1 bg-slate-100 dark:bg-gray-800 rounded-2xl w-fit">
        <button onclick="switchTab('students')" id="tab-btn-students"
                class="tab-btn px-5 py-2 rounded-xl text-xs font-semibold transition-all bg-white dark:bg-gray-700 text-slate-800 dark:text-white shadow-sm">
            <i class="bi bi-people-fill mr-1.5"></i>Student Attendance
        </button>
        <button onclick="switchTab('mine')" id="tab-btn-mine"
                class="tab-btn px-5 py-2 rounded-xl text-xs font-semibold transition-all text-slate-500 dark:text-gray-400 hover:text-slate-800 dark:hover:text-white">
            <i class="bi bi-person-check-fill mr-1.5"></i>My Attendance
        </button>
    </div>

    <!-- ═══ TAB 1: Student Attendance ═══ -->
    <div id="tab-students" class="space-y-6">

        <?php if (empty($faculty_courses)): ?>
        <div class="bg-white dark:bg-gray-800 border border-slate-200 dark:border-gray-700 rounded-2xl p-10 text-center">
            <i class="bi bi-journal-x text-3xl text-slate-300 dark:text-gray-600 block mb-2"></i>
            <p class="text-sm text-slate-400 dark:text-gray-500 font-light">No courses assigned to you yet.</p>
        </div>
        <?php else: ?>

        <!-- Course & Date Selectors -->
        <div class="bg-white dark:bg-gray-800 border border-slate-200 dark:border-gray-700 rounded-2xl p-5 flex flex-wrap gap-4 items-end">
            <form method="GET" class="flex flex-wrap gap-4 items-end w-full">
                <div class="space-y-1 flex-1 min-w-[180px]">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Course</label>
                    <select name="course_id" onchange="this.form.submit()"
                            class="w-full px-3 py-2.5 border border-slate-200 dark:border-gray-600 rounded-xl text-xs bg-slate-50 dark:bg-gray-700 text-slate-800 dark:text-slate-200 focus:outline-none">
                        <?php foreach ($faculty_courses as $c): ?>
                        <option value="<?php echo $c['id']; ?>" <?php echo $c['id'] == $selected_course_id ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['course_code'] . ' — ' . $c['course_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="space-y-1">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Date</label>
                    <input type="date" name="date" value="<?php echo htmlspecialchars($attendance_date); ?>" onchange="this.form.submit()"
                           class="px-3 py-2.5 border border-slate-200 dark:border-gray-600 rounded-xl text-xs bg-slate-50 dark:bg-gray-700 text-slate-800 dark:text-slate-200 focus:outline-none">
                </div>
                <input type="hidden" name="tab" value="students">
            </form>
        </div>

        <!-- Student Attendance Table -->
        <?php if ($selected_course_id > 0): ?>
        <div class="bg-white dark:bg-gray-800 border border-slate-200 dark:border-gray-700 rounded-2xl overflow-hidden shadow-sm">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-gray-700 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-200"><?php echo htmlspecialchars($course_code ?? ''); ?> — Attendance</h3>
                    <p class="text-[10px] text-slate-400 mt-0.5"><?php echo date('l, F j, Y', strtotime($attendance_date)); ?></p>
                </div>
                <span class="text-[10px] font-bold px-3 py-1 rounded-full bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-700/40">
                    <?php echo count($enrolled_students); ?> students
                </span>
            </div>

            <?php if (empty($enrolled_students)): ?>
            <div class="p-10 text-center text-xs text-slate-400 dark:text-gray-500 font-light">
                <i class="bi bi-person-x text-2xl block mb-2 text-slate-300 dark:text-gray-600"></i>
                No students enrolled in this course.
            </div>
            <?php else: ?>
            <form method="POST">
                <input type="hidden" name="course_id" value="<?php echo $selected_course_id; ?>">
                <input type="hidden" name="date" value="<?php echo htmlspecialchars($attendance_date); ?>">
                <table class="w-full text-xs">
                    <thead class="bg-slate-50 dark:bg-gray-750">
                        <tr class="border-b border-slate-100 dark:border-gray-700">
                            <th class="text-left px-6 py-3 text-[10px] font-bold text-slate-400 uppercase tracking-wider">#</th>
                            <th class="text-left px-6 py-3 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Student</th>
                            <th class="text-left px-6 py-3 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Roll No</th>
                            <th class="text-center px-4 py-3 text-[10px] font-bold text-emerald-500 uppercase tracking-wider">Present</th>
                            <th class="text-center px-4 py-3 text-[10px] font-bold text-red-500 uppercase tracking-wider">Absent</th>
                            <th class="text-center px-4 py-3 text-[10px] font-bold text-amber-500 uppercase tracking-wider">Late</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50 dark:divide-gray-700/60">
                        <?php foreach ($enrolled_students as $i => $s): ?>
                        <tr class="hover:bg-slate-50 dark:hover:bg-gray-700/30 transition-colors">
                            <td class="px-6 py-3 text-slate-400 dark:text-gray-500"><?php echo $i + 1; ?></td>
                            <td class="px-6 py-3">
                                <div class="flex items-center gap-2.5">
                                    <?php if (!empty($s['profile_photo'])): ?>
                                    <img src="<?php echo htmlspecialchars($s['profile_photo']); ?>" class="w-7 h-7 rounded-lg object-cover">
                                    <?php else: ?>
                                    <div class="w-7 h-7 rounded-lg bg-indigo-100 dark:bg-indigo-900/40 flex items-center justify-center text-indigo-500 text-[10px] font-bold">
                                        <?php echo strtoupper(substr($s['name'], 0, 1)); ?>
                                    </div>
                                    <?php endif; ?>
                                    <span class="font-medium text-slate-800 dark:text-slate-200"><?php echo htmlspecialchars($s['name']); ?></span>
                                </div>
                            </td>
                            <td class="px-6 py-3 text-slate-400 dark:text-gray-500 font-mono"><?php echo htmlspecialchars($s['roll_no']); ?></td>
                            <?php $cur = $s['current_status'] ?? 'present'; ?>
                            <td class="px-4 py-3 text-center">
                                <input type="radio" name="status[<?php echo $s['student_id']; ?>]" value="present" class="accent-emerald-500" <?php echo $cur === 'present' ? 'checked' : ''; ?>>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <input type="radio" name="status[<?php echo $s['student_id']; ?>]" value="absent" class="accent-red-500" <?php echo $cur === 'absent' ? 'checked' : ''; ?>>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <input type="radio" name="status[<?php echo $s['student_id']; ?>]" value="late" class="accent-amber-500" <?php echo $cur === 'late' ? 'checked' : ''; ?>>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="px-6 py-4 border-t border-slate-100 dark:border-gray-700 flex justify-end">
                    <button type="submit" class="px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 transition-all shadow-sm shadow-indigo-500/30">
                        <i class="bi bi-check2-all mr-1.5"></i>Save Attendance
                    </button>
                </div>
            </form>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- ═══ TAB 2: My Attendance ═══ -->
    <div id="tab-mine" class="space-y-6 hidden">

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            <!-- Mark Attendance Form -->
            <div class="bg-white dark:bg-gray-800 border border-slate-200 dark:border-gray-700 rounded-2xl p-6 shadow-sm h-fit">
                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-200 mb-5 pb-3 border-b border-slate-100 dark:border-gray-700">
                    <i class="bi bi-person-check-fill text-emerald-500 mr-1.5"></i>Mark My Session
                </h3>
                <form method="POST" class="space-y-4">
                    <input type="hidden" name="action" value="mark_faculty_attendance">
                    <input type="hidden" name="tab" value="mine">

                    <div class="space-y-1.5">
                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Course</label>
                        <select name="course_id" required
                                class="w-full px-3 py-2.5 border border-slate-200 dark:border-gray-600 rounded-xl text-xs bg-slate-50 dark:bg-gray-700 text-slate-800 dark:text-slate-200 focus:outline-none focus:border-indigo-400">
                            <option value="">Select course...</option>
                            <?php foreach ($faculty_courses as $c): ?>
                            <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['course_code'] . ' — ' . $c['course_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Session Date</label>
                        <input type="date" name="session_date" required value="<?php echo date('Y-m-d'); ?>"
                               class="w-full px-3 py-2.5 border border-slate-200 dark:border-gray-600 rounded-xl text-xs bg-slate-50 dark:bg-gray-700 text-slate-800 dark:text-slate-200 focus:outline-none focus:border-indigo-400">
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Status</label>
                        <div class="grid grid-cols-3 gap-2">
                            <label class="flex flex-col items-center gap-1.5 p-3 rounded-xl border border-slate-200 dark:border-gray-600 cursor-pointer hover:border-emerald-400 transition-all has-[:checked]:border-emerald-500 has-[:checked]:bg-emerald-50 dark:has-[:checked]:bg-emerald-900/20">
                                <input type="radio" name="status" value="present" checked class="hidden">
                                <i class="bi bi-check-circle-fill text-emerald-500 text-lg"></i>
                                <span class="text-[10px] font-bold text-slate-600 dark:text-slate-300">Present</span>
                            </label>
                            <label class="flex flex-col items-center gap-1.5 p-3 rounded-xl border border-slate-200 dark:border-gray-600 cursor-pointer hover:border-red-400 transition-all has-[:checked]:border-red-500 has-[:checked]:bg-red-50 dark:has-[:checked]:bg-red-900/20">
                                <input type="radio" name="status" value="absent" class="hidden">
                                <i class="bi bi-x-circle-fill text-red-500 text-lg"></i>
                                <span class="text-[10px] font-bold text-slate-600 dark:text-slate-300">Absent</span>
                            </label>
                            <label class="flex flex-col items-center gap-1.5 p-3 rounded-xl border border-slate-200 dark:border-gray-600 cursor-pointer hover:border-amber-400 transition-all has-[:checked]:border-amber-500 has-[:checked]:bg-amber-50 dark:has-[:checked]:bg-amber-900/20">
                                <input type="radio" name="status" value="substitute" class="hidden">
                                <i class="bi bi-person-fill-gear text-amber-500 text-lg"></i>
                                <span class="text-[10px] font-bold text-slate-600 dark:text-slate-300">Sub</span>
                            </label>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Notes <span class="normal-case font-light">(optional)</span></label>
                        <textarea name="notes" rows="2" placeholder="e.g. Topics covered, substitute name..."
                                  class="w-full px-3 py-2.5 border border-slate-200 dark:border-gray-600 rounded-xl text-xs bg-slate-50 dark:bg-gray-700 text-slate-800 dark:text-slate-200 focus:outline-none focus:border-indigo-400 resize-none"></textarea>
                    </div>

                    <button type="submit" class="w-full py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 transition-all shadow-sm shadow-emerald-500/30">
                        <i class="bi bi-save2-fill mr-1.5"></i>Record Attendance
                    </button>
                </form>
            </div>

            <!-- My Attendance History -->
            <div class="lg:col-span-2 bg-white dark:bg-gray-800 border border-slate-200 dark:border-gray-700 rounded-2xl overflow-hidden shadow-sm">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-gray-700 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-200">My Session History</h3>
                    <span class="text-[10px] text-slate-400 font-light">Last 30 records</span>
                </div>

                <?php if (empty($fa_history)): ?>
                <div class="p-10 text-center">
                    <i class="bi bi-calendar-x text-3xl text-slate-300 dark:text-gray-600 block mb-2"></i>
                    <p class="text-xs text-slate-400 dark:text-gray-500 font-light">No attendance records yet. Mark your first session.</p>
                </div>
                <?php else: ?>

                <?php
                    $present_count = count(array_filter($fa_history, fn($r) => $r['status'] === 'present'));
                    $absent_count  = count(array_filter($fa_history, fn($r) => $r['status'] === 'absent'));
                    $sub_count     = count(array_filter($fa_history, fn($r) => $r['status'] === 'substitute'));
                    $total_count   = count($fa_history);
                    $rate = $total_count > 0 ? round(($present_count / $total_count) * 100) : 0;
                ?>
                <!-- Summary bar -->
                <div class="px-6 py-3 bg-slate-50 dark:bg-gray-750 border-b border-slate-100 dark:border-gray-700 flex gap-4 flex-wrap">
                    <div class="flex items-center gap-1.5 text-[10px]">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 inline-block"></span>
                        <span class="text-slate-500 dark:text-gray-400">Present: <strong class="text-emerald-600 dark:text-emerald-400"><?php echo $present_count; ?></strong></span>
                    </div>
                    <div class="flex items-center gap-1.5 text-[10px]">
                        <span class="w-2 h-2 rounded-full bg-red-500 inline-block"></span>
                        <span class="text-slate-500 dark:text-gray-400">Absent: <strong class="text-red-600 dark:text-red-400"><?php echo $absent_count; ?></strong></span>
                    </div>
                    <div class="flex items-center gap-1.5 text-[10px]">
                        <span class="w-2 h-2 rounded-full bg-amber-500 inline-block"></span>
                        <span class="text-slate-500 dark:text-gray-400">Substitute: <strong class="text-amber-600 dark:text-amber-400"><?php echo $sub_count; ?></strong></span>
                    </div>
                    <div class="ml-auto text-[10px] font-bold text-indigo-600 dark:text-indigo-400">
                        Attendance Rate: <?php echo $rate; ?>%
                    </div>
                </div>

                <table class="w-full text-xs">
                    <thead class="bg-slate-50 dark:bg-gray-750">
                        <tr class="border-b border-slate-100 dark:border-gray-700">
                            <th class="text-left px-5 py-3 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Date</th>
                            <th class="text-left px-5 py-3 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Course</th>
                            <th class="text-left px-5 py-3 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Status</th>
                            <th class="text-left px-5 py-3 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Notes</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50 dark:divide-gray-700/50">
                        <?php foreach ($fa_history as $row):
                            $badge = match($row['status']) {
                                'present'    => 'bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400 border-emerald-200 dark:border-emerald-700/40',
                                'absent'     => 'bg-red-50 dark:bg-red-900/30 text-red-700 dark:text-red-400 border-red-200 dark:border-red-700/40',
                                'substitute' => 'bg-amber-50 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 border-amber-200 dark:border-amber-700/40',
                                default      => 'bg-slate-100 text-slate-500 border-slate-200'
                            };
                        ?>
                        <tr class="hover:bg-slate-50 dark:hover:bg-gray-700/30 transition-colors">
                            <td class="px-5 py-3 font-mono text-slate-600 dark:text-slate-300"><?php echo date('M d, Y', strtotime($row['session_date'])); ?></td>
                            <td class="px-5 py-3">
                                <span class="font-semibold text-slate-700 dark:text-slate-200"><?php echo htmlspecialchars($row['course_code']); ?></span>
                                <span class="text-slate-400 dark:text-gray-500 ml-1"><?php echo htmlspecialchars($row['course_name']); ?></span>
                            </td>
                            <td class="px-5 py-3">
                                <span class="px-2.5 py-0.5 rounded-full text-[9px] font-bold border <?php echo $badge; ?>">
                                    <?php echo ucfirst($row['status']); ?>
                                </span>
                            </td>
                            <td class="px-5 py-3 text-slate-400 dark:text-gray-500 italic truncate max-w-[160px]">
                                <?php echo htmlspecialchars($row['notes'] ?: '—'); ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>

<script>
function switchTab(tab) {
    ['students','mine'].forEach(t => {
        document.getElementById('tab-' + t).classList.add('hidden');
        document.getElementById('tab-btn-' + t).classList.remove('bg-white','dark:bg-gray-700','text-slate-800','dark:text-white','shadow-sm');
        document.getElementById('tab-btn-' + t).classList.add('text-slate-500','dark:text-gray-400');
    });
    document.getElementById('tab-' + tab).classList.remove('hidden');
    document.getElementById('tab-btn-' + tab).classList.add('bg-white','dark:bg-gray-700','text-slate-800','dark:text-white','shadow-sm');
    document.getElementById('tab-btn-' + tab).classList.remove('text-slate-500','dark:text-gray-400');
}
// Auto-switch to correct tab after form submit
<?php if (isset($_POST['action']) && $_POST['action'] === 'mark_faculty_attendance'): ?>
document.addEventListener('DOMContentLoaded', () => switchTab('mine'));
<?php elseif (isset($_GET['tab']) && $_GET['tab'] === 'mine'): ?>
document.addEventListener('DOMContentLoaded', () => switchTab('mine'));
<?php endif; ?>
</script>

<?php require_once __DIR__ . '/../../includes/dashboard-footer.php'; ?>
