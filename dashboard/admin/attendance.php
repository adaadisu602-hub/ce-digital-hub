<?php
/**
 * Admin Attendance Override and Department Report Page
 */
$page_title = "Attendance Override";
require_once __DIR__ . '/../../includes/dashboard-header.php';

// Verify Admin privileges
require_login(['admin']);

$success_msg = "";
$error_msg = "";

// 1. Process Override Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'override') {
    $student_id = (int)$_POST['student_id'];
    $course_id = (int)$_POST['course_id'];
    $date = $_POST['date'] ?? '';
    $status = $_POST['status'] ?? 'present';
    $reason = trim($_POST['reason'] ?? '');

    if (empty($reason)) {
        $error_msg = "An override justification reason is required.";
    } elseif (empty($date)) {
        $error_msg = "A valid attendance date is required.";
    } else {
        try {
            $pdo->beginTransaction();

            // Fetch details for logging
            $stmt = $pdo->prepare("
                SELECT u.name as student_name, c.course_code 
                FROM students s 
                JOIN users u ON s.user_id = u.id 
                JOIN courses c ON c.id = ? 
                WHERE s.id = ? 
                LIMIT 1
            ");
            $stmt->execute([$course_id, $student_id]);
            $details = $stmt->fetch();

            if ($details) {
                // Check if attendance already exists
                $chk = $pdo->prepare("SELECT id, status FROM attendance WHERE student_id = ? AND course_id = ? AND date = ? LIMIT 1");
                $chk->execute([$student_id, $course_id, $date]);
                $row = $chk->fetch();

                if ($row) {
                    $old_status = $row['status'];
                    $upd = $pdo->prepare("UPDATE attendance SET status = ? WHERE id = ?");
                    $upd->execute([$status, $row['id']]);
                } else {
                    $old_status = "None";
                    $ins = $pdo->prepare("INSERT INTO attendance (student_id, course_id, date, status) VALUES (?, ?, ?, ?)");
                    $ins->execute([$student_id, $course_id, $date, $status]);
                }

                // Log to activity log
                $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'UPDATE', 'attendance', ?, ?)");
                $desc = "Admin overrode attendance for student " . $details['student_name'] . " in course " . $details['course_code'] . 
                        " on date $date (Old status: $old_status, New status: $status). Reason: $reason";
                $log_stmt->execute([$user_id, $student_id, $desc]);

                $pdo->commit();
                $success_msg = "Attendance overrode and logged successfully.";
            } else {
                throw new Exception("Student or Course not found.");
            }

        } catch (Exception $e) {
            $pdo->rollBack();
            $error_msg = $e->getMessage();
        }
    }
}

// 2. Fetch list of all courses
$courses_list = [];
try {
    $stmt = $pdo->query("SELECT id, course_code, course_name FROM courses ORDER BY course_code ASC");
    $courses_list = $stmt->fetchAll();
} catch (PDOException $e) {
    // Isolated
}

$selected_course_id = (int)($_GET['course_id'] ?? ($courses_list[0]['id'] ?? 0));
$attendance_date = $_GET['date'] ?? date('Y-m-d');
$attendance_list = [];

if ($selected_course_id > 0) {
    try {
        $stmt = $pdo->prepare("
            SELECT s.id as student_id, s.roll_no, u.name as student_name, att.id as attendance_id, att.status, c.course_code
            FROM enrollments e
            JOIN students s ON e.student_id = s.id
            JOIN users u ON s.user_id = u.id
            JOIN courses c ON e.course_id = c.id
            LEFT JOIN attendance att ON s.id = att.student_id AND att.course_id = e.course_id AND att.date = ?
            WHERE e.course_id = ?
            ORDER BY s.roll_no ASC
        ");
        $stmt->execute([$attendance_date, $selected_course_id]);
        $attendance_list = $stmt->fetchAll();
    } catch (PDOException $e) {
        // Isolated
    }
}

// Handle GET edit override trigger
$override_mode = false;
$override_item = null;
if (isset($_GET['override_student_id'])) {
    $override_student_id = (int)$_GET['override_student_id'];
    try {
        $stmt = $pdo->prepare("
            SELECT s.id as student_id, s.roll_no, u.name as student_name, c.id as course_id, c.course_code, c.course_name, att.status
            FROM students s
            JOIN users u ON s.user_id = u.id
            JOIN courses c ON c.id = ?
            LEFT JOIN attendance att ON s.id = att.student_id AND att.course_id = c.id AND att.date = ?
            WHERE s.id = ? 
            LIMIT 1
        ");
        $stmt->execute([$selected_course_id, $attendance_date, $override_student_id]);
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
        <h1 class="text-3xl font-bold tracking-tight text-slate-900">Attendance Center</h1>
        <p class="text-sm text-slate-500 font-light mt-1">Review department-wide attendance logs and perform overrides with required audit trails.</p>
    </div>

    <!-- Admin Tabs -->
    <div class="flex gap-1 p-1 bg-slate-100 rounded-2xl w-fit">
        <button onclick="adminSwitchTab('students')" id="admin-tab-btn-students"
                class="admin-tab-btn px-5 py-2 rounded-xl text-xs font-semibold transition-all bg-white text-slate-800 shadow-sm">
            <i class="bi bi-people-fill mr-1.5"></i>Student Attendance
        </button>
        <button onclick="adminSwitchTab('faculty')" id="admin-tab-btn-faculty"
                class="admin-tab-btn px-5 py-2 rounded-xl text-xs font-semibold transition-all text-slate-500 hover:text-slate-800">
            <i class="bi bi-person-badge-fill mr-1.5"></i>Faculty Attendance
        </button>
    </div>

    <!-- ═══ FACULTY ATTENDANCE REPORT TAB ═══ -->
    <div id="admin-tab-faculty" class="hidden space-y-6">
        <?php
        // Fetch all faculty attendance records
        $fa_all = [];
        $fa_faculties = [];
        $fa_courses_list = [];
        try {
            $fa_all = $pdo->query("
                SELECT fa.id, fa.session_date, fa.status, fa.notes, fa.marked_at,
                       u.name AS faculty_name, f.designation,
                       c.course_code, c.course_name
                FROM faculty_attendance fa
                JOIN faculty f ON fa.faculty_id = f.id
                JOIN users u ON f.user_id = u.id
                JOIN courses c ON fa.course_id = c.id
                ORDER BY fa.session_date DESC, u.name ASC
            ")->fetchAll();

            $fa_faculties = $pdo->query("
                SELECT DISTINCT u.name FROM faculty f JOIN users u ON f.user_id = u.id ORDER BY u.name ASC
            ")->fetchAll(PDO::FETCH_COLUMN);

            $fa_courses_list = $pdo->query("
                SELECT DISTINCT c.course_code, c.course_name FROM faculty_attendance fa JOIN courses c ON fa.course_id = c.id ORDER BY c.course_code ASC
            ")->fetchAll();
        } catch (PDOException $e) {}

        $fa_total   = count($fa_all);
        $fa_present = count(array_filter($fa_all, fn($r) => $r['status'] === 'present'));
        $fa_absent  = count(array_filter($fa_all, fn($r) => $r['status'] === 'absent'));
        $fa_sub     = count(array_filter($fa_all, fn($r) => $r['status'] === 'substitute'));
        $fa_rate    = $fa_total > 0 ? round(($fa_present / $fa_total) * 100) : 0;
        ?>

        <!-- Summary stats -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div class="bg-white border border-slate-200 rounded-2xl p-5 text-center shadow-sm">
                <div class="text-2xl font-extrabold text-slate-800"><?php echo $fa_total; ?></div>
                <div class="text-[10px] text-slate-400 uppercase tracking-widest mt-1">Total Sessions</div>
            </div>
            <div class="bg-white border border-emerald-200 rounded-2xl p-5 text-center shadow-sm">
                <div class="text-2xl font-extrabold text-emerald-600"><?php echo $fa_present; ?></div>
                <div class="text-[10px] text-emerald-500 uppercase tracking-widest mt-1">Present</div>
            </div>
            <div class="bg-white border border-red-200 rounded-2xl p-5 text-center shadow-sm">
                <div class="text-2xl font-extrabold text-red-600"><?php echo $fa_absent; ?></div>
                <div class="text-[10px] text-red-500 uppercase tracking-widest mt-1">Absent</div>
            </div>
            <div class="bg-white border border-indigo-200 rounded-2xl p-5 text-center shadow-sm">
                <div class="text-2xl font-extrabold text-indigo-600"><?php echo $fa_rate; ?>%</div>
                <div class="text-[10px] text-indigo-500 uppercase tracking-widest mt-1">Attendance Rate</div>
            </div>
        </div>

        <!-- Filter bar -->
        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm flex flex-wrap gap-3 items-end">
            <div class="space-y-1 flex-1 min-w-[150px]">
                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Faculty</label>
                <select id="fa-filter-faculty" onchange="filterFacultyTable()" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50 focus:outline-none">
                    <option value="">All Faculty</option>
                    <?php foreach ($fa_faculties as $fn): ?>
                    <option value="<?php echo htmlspecialchars($fn); ?>"><?php echo htmlspecialchars($fn); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="space-y-1 flex-1 min-w-[150px]">
                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Course</label>
                <select id="fa-filter-course" onchange="filterFacultyTable()" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50 focus:outline-none">
                    <option value="">All Courses</option>
                    <?php foreach ($fa_courses_list as $fc): ?>
                    <option value="<?php echo htmlspecialchars($fc['course_code']); ?>"><?php echo htmlspecialchars($fc['course_code']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="space-y-1">
                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Status</label>
                <select id="fa-filter-status" onchange="filterFacultyTable()" class="px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50 focus:outline-none">
                    <option value="">All</option>
                    <option value="present">Present</option>
                    <option value="absent">Absent</option>
                    <option value="substitute">Substitute</option>
                </select>
            </div>
            <button onclick="document.getElementById('fa-filter-faculty').value=''; document.getElementById('fa-filter-course').value=''; document.getElementById('fa-filter-status').value=''; filterFacultyTable();"
                    class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-500 bg-slate-100 hover:bg-slate-200 transition-all">
                Clear
            </button>
        </div>

        <!-- Table -->
        <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-sm">
            <?php if (empty($fa_all)): ?>
            <div class="p-10 text-center">
                <i class="bi bi-person-badge text-3xl text-slate-300 block mb-2"></i>
                <p class="text-xs text-slate-400 font-light">No faculty attendance records yet.</p>
                <p class="text-[10px] text-slate-300 mt-1">Faculty can record their session attendance from their dashboard.</p>
            </div>
            <?php else: ?>
            <table class="w-full text-xs" id="faculty-attendance-table">
                <thead class="bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="text-left px-5 py-3 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Date</th>
                        <th class="text-left px-5 py-3 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Faculty</th>
                        <th class="text-left px-5 py-3 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Course</th>
                        <th class="text-left px-5 py-3 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Status</th>
                        <th class="text-left px-5 py-3 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Notes</th>
                        <th class="text-left px-5 py-3 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Recorded</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50" id="fa-tbody">
                    <?php foreach ($fa_all as $row):
                        $badge = match($row['status']) {
                            'present'    => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            'absent'     => 'bg-red-50 text-red-700 border-red-200',
                            'substitute' => 'bg-amber-50 text-amber-700 border-amber-200',
                            default      => 'bg-slate-100 text-slate-500 border-slate-200'
                        };
                    ?>
                    <tr class="hover:bg-slate-50 transition-colors fa-row"
                        data-faculty="<?php echo htmlspecialchars($row['faculty_name']); ?>"
                        data-course="<?php echo htmlspecialchars($row['course_code']); ?>"
                        data-status="<?php echo $row['status']; ?>">
                        <td class="px-5 py-3 font-mono text-slate-600"><?php echo date('M d, Y', strtotime($row['session_date'])); ?></td>
                        <td class="px-5 py-3">
                            <div class="font-semibold text-slate-800"><?php echo htmlspecialchars($row['faculty_name']); ?></div>
                            <div class="text-slate-400 text-[10px]"><?php echo htmlspecialchars($row['designation']); ?></div>
                        </td>
                        <td class="px-5 py-3">
                            <span class="font-semibold text-slate-700"><?php echo htmlspecialchars($row['course_code']); ?></span>
                            <span class="text-slate-400 ml-1"><?php echo htmlspecialchars($row['course_name']); ?></span>
                        </td>
                        <td class="px-5 py-3">
                            <span class="px-2.5 py-0.5 rounded-full text-[9px] font-bold border <?php echo $badge; ?>">
                                <?php echo ucfirst($row['status']); ?>
                            </span>
                        </td>
                        <td class="px-5 py-3 text-slate-400 italic max-w-[180px] truncate"><?php echo htmlspecialchars($row['notes'] ?: '—'); ?></td>
                        <td class="px-5 py-3 text-slate-400 text-[10px]"><?php echo date('M d, H:i', strtotime($row['marked_at'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>

    <!-- ═══ STUDENT ATTENDANCE TAB (existing content wrapped) ═══ -->
    <div id="admin-tab-students">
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
    <div class="bg-white border border-slate-200 p-4 rounded-2xl shadow-sm flex flex-wrap gap-4 items-center">
        <form action="attendance.php" method="GET" class="flex flex-wrap gap-6 items-end">
            <div class="space-y-1">
                <label for="course_id" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Select Course</label>
                <select name="course_id" id="course_id" onchange="this.form.submit()" class="px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50 focus:outline-none focus:border-primary">
                    <?php foreach ($courses_list as $fc): ?>
                        <option value="<?php echo $fc['id']; ?>" <?php echo $fc['id'] == $selected_course_id ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($fc['course_code']) . ' - ' . htmlspecialchars($fc['course_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="space-y-1">
                <label for="date" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Select Date</label>
                <input type="date" name="date" id="date" onchange="this.form.submit()" class="px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50 focus:outline-none focus:border-primary" value="<?php echo htmlspecialchars($attendance_date); ?>">
            </div>
        </form>
    </div>

    <?php if ($selected_course_id > 0): ?>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <!-- Table list of student attendance (2/3 width) -->
            <div class="lg:col-span-2 bg-white border border-slate-200 rounded-2xl p-6 shadow-sm flex flex-col">
                <h3 class="text-sm font-bold text-slate-800 mb-4 border-b border-slate-100 pb-2">Class Attendance Sheet</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-xs font-light">
                        <thead class="bg-slate-50 text-slate-500 font-semibold uppercase tracking-wider">
                            <tr>
                                <th class="px-6 py-3.5">Roll No</th>
                                <th class="px-6 py-3.5">Student Name</th>
                                <th class="px-6 py-3.5 text-center">Status</th>
                                <th class="px-6 py-3.5 text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-600 bg-white">
                            <?php if (empty($attendance_list)): ?>
                                <tr>
                                    <td colspan="4" class="px-6 py-4 text-center text-slate-400">No students enrolled in this course.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($attendance_list as $row): ?>
                                    <?php 
                                        $badge_class = 'bg-slate-50 text-slate-400 border-slate-200';
                                        $label = $row['status'] !== null ? ucfirst($row['status']) : 'Not Marked';
                                        
                                        if ($row['status'] === 'present') {
                                            $badge_class = 'bg-emerald-50 text-emerald-700 border-emerald-100';
                                        } elseif ($row['status'] === 'absent') {
                                            $badge_class = 'bg-rose-50 text-rose-700 border-rose-100';
                                        } elseif ($row['status'] === 'late') {
                                            $badge_class = 'bg-amber-50 text-amber-700 border-amber-100';
                                        }
                                    ?>
                                    <tr>
                                        <td class="px-6 py-4 font-semibold text-slate-900 font-mono"><?php echo htmlspecialchars($row['roll_no']); ?></td>
                                        <td class="px-6 py-4"><?php echo htmlspecialchars($row['student_name']); ?></td>
                                        <td class="px-6 py-4 text-center">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border <?php echo $badge_class; ?>">
                                                <?php echo $label; ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <a href="attendance.php?override_student_id=<?php echo $row['student_id']; ?>&course_id=<?php echo $selected_course_id; ?>&date=<?php echo urlencode($attendance_date); ?>" class="px-3 py-1.5 rounded-lg text-[10px] font-semibold text-rose-600 bg-rose-50 hover:bg-rose-100 border border-rose-100 transition-all shadow-sm">
                                                Override Log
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
                    <h3 class="text-sm font-bold text-slate-800 mb-4 border-b border-slate-100 pb-2">Override Status</h3>
                    
                    <form action="attendance.php?course_id=<?php echo $selected_course_id; ?>&date=<?php echo urlencode($attendance_date); ?>" method="POST" class="space-y-4">
                        <input type="hidden" name="action" value="override">
                        <input type="hidden" name="student_id" value="<?php echo $override_item['student_id']; ?>">
                        <input type="hidden" name="course_id" value="<?php echo $override_item['course_id']; ?>">
                        <input type="hidden" name="date" value="<?php echo htmlspecialchars($attendance_date); ?>">

                        <div class="space-y-1">
                            <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Student Details</span>
                            <span class="text-sm text-slate-800 font-semibold"><?php echo htmlspecialchars($override_item['student_name']); ?> (<?php echo htmlspecialchars($override_item['roll_no']); ?>)</span>
                        </div>

                        <div class="space-y-1">
                            <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Target Course & Date</span>
                            <span class="text-xs text-slate-600 font-light"><?php echo htmlspecialchars($override_item['course_code']); ?> | Date: <?php echo date('M d, Y', strtotime($attendance_date)); ?></span>
                        </div>

                        <div class="space-y-1.5">
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Select Status Override</label>
                            <div class="flex gap-4">
                                <label class="flex items-center gap-1.5 cursor-pointer">
                                    <input type="radio" name="status" value="present" <?php echo $override_item['status'] === 'present' || empty($override_item['status']) ? 'checked' : ''; ?> class="text-primary focus:ring-primary" required>
                                    <span class="text-xs text-slate-600 font-medium">Present</span>
                                </label>
                                <label class="flex items-center gap-1.5 cursor-pointer">
                                    <input type="radio" name="status" value="absent" <?php echo $override_item['status'] === 'absent' ? 'checked' : ''; ?> class="text-rose-500 focus:ring-rose-500">
                                    <span class="text-xs text-slate-600 font-medium">Absent</span>
                                </label>
                                <label class="flex items-center gap-1.5 cursor-pointer">
                                    <input type="radio" name="status" value="late" <?php echo $override_item['status'] === 'late' ? 'checked' : ''; ?> class="text-amber-500 focus:ring-amber-500">
                                    <span class="text-xs text-slate-600 font-medium">Late</span>
                                </label>
                            </div>
                        </div>

                        <div class="space-y-1">
                            <label for="reason" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Justification Reason (Required)</label>
                            <textarea name="reason" id="reason" rows="4" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" placeholder="Explain why this attendance log is being overridden..." required></textarea>
                        </div>

                        <div class="pt-2 flex gap-2">
                            <button type="submit" class="flex-grow py-2 rounded-xl text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 transition-all shadow-sm">Confirm Override</button>
                            <a href="attendance.php?course_id=<?php echo $selected_course_id; ?>&date=<?php echo urlencode($attendance_date); ?>" class="px-3 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 text-center transition-all">Cancel</a>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="text-center p-6 text-slate-400 text-xs italic">
                        Select a student from the roll sheet list to perform attendance overrides.
                    </div>
                <?php endif; ?>
            </div>

        </div>
    <?php endif; ?>
    </div><!-- end admin-tab-students -->

</div>

<script>
function adminSwitchTab(tab) {
    ['students','faculty'].forEach(t => {
        document.getElementById('admin-tab-' + t).classList.add('hidden');
        const btn = document.getElementById('admin-tab-btn-' + t);
        btn.classList.remove('bg-white','text-slate-800','shadow-sm');
        btn.classList.add('text-slate-500');
    });
    document.getElementById('admin-tab-' + tab).classList.remove('hidden');
    const activeBtn = document.getElementById('admin-tab-btn-' + tab);
    activeBtn.classList.add('bg-white','text-slate-800','shadow-sm');
    activeBtn.classList.remove('text-slate-500');
}

function filterFacultyTable() {
    const faculty = document.getElementById('fa-filter-faculty').value.toLowerCase();
    const course  = document.getElementById('fa-filter-course').value.toLowerCase();
    const status  = document.getElementById('fa-filter-status').value.toLowerCase();

    document.querySelectorAll('.fa-row').forEach(row => {
        const rFaculty = row.dataset.faculty.toLowerCase();
        const rCourse  = row.dataset.course.toLowerCase();
        const rStatus  = row.dataset.status.toLowerCase();

        const match = (!faculty || rFaculty.includes(faculty))
                   && (!course  || rCourse.includes(course))
                   && (!status  || rStatus === status);
        row.style.display = match ? '' : 'none';
    });
}

// Auto-switch to faculty tab if ?tab=faculty
if (new URLSearchParams(window.location.search).get('tab') === 'faculty') {
    document.addEventListener('DOMContentLoaded', () => adminSwitchTab('faculty'));
}
</script>

<?php require_once __DIR__ . '/../../includes/dashboard-footer.php'; ?>
