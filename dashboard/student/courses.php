<?php
/**
 * Student Courses Registration Page
 */
$page_title = "My Courses";
require_once __DIR__ . '/../../includes/dashboard-header.php';

// Fetch student details
$student_id = 0;
$student_semester = 1;
try {
    $stmt = $pdo->prepare("SELECT id, semester FROM students WHERE user_id = ? LIMIT 1");
    $stmt->execute([$user_id]);
    $student_row = $stmt->fetch();
    $student_id = $student_row['id'] ?? 0;
    $student_semester = $student_row['semester'] ?? 1;
} catch (PDOException $e) {
    $student_id = 0;
}

if ($student_id <= 0) {
    echo "<div class='text-red-500 text-sm'>Failed to load student identity.</div>";
    require_once __DIR__ . '/../../includes/dashboard-footer.php';
    exit;
}

$success_msg = "";
$error_msg = "";

// Handle Course Registration Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register_course_id'])) {
    $course_id = (int)$_POST['register_course_id'];
    
    try {
        $pdo->beginTransaction();

        // 1. Check if already enrolled
        $chk_stmt = $pdo->prepare("SELECT id FROM enrollments WHERE student_id = ? AND course_id = ? LIMIT 1");
        $chk_stmt->execute([$student_id, $course_id]);
        if ($chk_stmt->fetch()) {
            throw new Exception("You are already registered for this course.");
        }

        // 2. Fetch course semester details
        $course_stmt = $pdo->prepare("SELECT course_code, semester FROM courses WHERE id = ? LIMIT 1");
        $course_stmt->execute([$course_id]);
        $course_data = $course_stmt->fetch();
        if (!$course_data) {
            throw new Exception("Selected course does not exist.");
        }

        // 3. Check capacity constraint (limit 40)
        $cap_stmt = $pdo->prepare("SELECT COUNT(*) FROM enrollments WHERE course_id = ?");
        $cap_stmt->execute([$course_id]);
        $current_enrollments = (int)$cap_stmt->fetchColumn();

        if ($current_enrollments >= 40) {
            throw new Exception("Registration failed. This course has reached its maximum capacity of 40 students.");
        }

        // 4. Enroll student
        $current_year = (int)date('Y');
        $enroll_stmt = $pdo->prepare("INSERT INTO enrollments (student_id, course_id, semester, year) VALUES (?, ?, ?, ?)");
        $enroll_stmt->execute([$student_id, $course_id, $course_data['semester'], $current_year]);

        // 5. Add to activity log
        $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'INSERT', 'enrollments', ?, ?)");
        $desc = "Student registered for course code " . $course_data['course_code'];
        $log_stmt->execute([$user_id, $pdo->lastInsertId(), $desc]);

        $pdo->commit();
        $success_msg = "Successfully registered for course " . $course_data['course_code'] . ".";

    } catch (Exception $e) {
        $pdo->rollBack();
        $error_msg = $e->getMessage();
    }
}

// Fetch current enrollments
$enrolled_courses = [];
try {
    $stmt = $pdo->prepare("
        SELECT c.id, c.course_code, c.course_name, c.credits, c.semester, u.name as instructor 
        FROM enrollments e 
        JOIN courses c ON e.course_id = c.id 
        LEFT JOIN faculty f ON c.faculty_id = f.id 
        LEFT JOIN users u ON f.user_id = u.id 
        WHERE e.student_id = ?
        ORDER BY c.semester ASC, c.course_code ASC
    ");
    $stmt->execute([$student_id]);
    $enrolled_courses = $stmt->fetchAll();
} catch (PDOException $e) {
    // Isolated
}

// Fetch open courses for registration
// Open courses: not enrolled in yet, matching student's general stream/capacity
$open_courses = [];
try {
    $stmt = $pdo->prepare("
        SELECT c.id, c.course_code, c.course_name, c.credits, c.semester, u.name as instructor,
               (SELECT COUNT(*) FROM enrollments WHERE course_id = c.id) as current_enrolled
        FROM courses c
        LEFT JOIN faculty f ON c.faculty_id = f.id
        LEFT JOIN users u ON f.user_id = u.id
        WHERE c.id NOT IN (SELECT course_id FROM enrollments WHERE student_id = ?)
        ORDER BY c.semester ASC, c.course_code ASC
    ");
    $stmt->execute([$student_id]);
    $open_courses = $stmt->fetchAll();
} catch (PDOException $e) {
    // Isolated
}
?>

<div class="space-y-8">
    <div>
        <h1 class="text-3xl font-bold tracking-tight text-slate-900">Academic Courses</h1>
        <p class="text-sm text-slate-500 font-light mt-1">Manage your course registration and review current enrollment schedules.</p>
    </div>

    <!-- Alert messages -->
    <?php if (!empty($success_msg)): ?>
        <div class="p-4 rounded-xl text-xs bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-start gap-2.5 max-w-4xl">
            <i class="bi bi-check-circle-fill text-sm"></i>
            <span class="font-light leading-relaxed"><?php echo htmlspecialchars($success_msg); ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($error_msg)): ?>
        <div class="p-4 rounded-xl text-xs bg-red-50 text-red-700 border border-red-200 flex items-start gap-2.5 max-w-4xl">
            <i class="bi bi-exclamation-octagon-fill text-sm"></i>
            <span class="font-light leading-relaxed"><?php echo htmlspecialchars($error_msg); ?></span>
        </div>
    <?php endif; ?>

    <!-- Enrolled Courses -->
    <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
        <h3 class="text-sm font-bold text-slate-800 mb-4 border-b border-slate-100 pb-2">My Current Registered Courses</h3>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs font-light">
                <thead class="bg-slate-50 text-slate-500 font-semibold uppercase tracking-wider">
                    <tr>
                        <th class="px-6 py-3.5">Course Code</th>
                        <th class="px-6 py-3.5">Course Name</th>
                        <th class="px-6 py-3.5 text-center">Semester</th>
                        <th class="px-6 py-3.5 text-center">Credits</th>
                        <th class="px-6 py-3.5">Instructor</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-600 bg-white">
                    <?php if (empty($enrolled_courses)): ?>
                        <tr>
                            <td colspan="5" class="px-6 py-4 text-center text-slate-400">You are not currently registered for any courses. Use the list below to sign up.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($enrolled_courses as $course): ?>
                            <tr>
                                <td class="px-6 py-4 font-semibold text-slate-900"><?php echo htmlspecialchars($course['course_code']); ?></td>
                                <td class="px-6 py-4"><?php echo htmlspecialchars($course['course_name']); ?></td>
                                <td class="px-6 py-4 text-center">Semester <?php echo htmlspecialchars($course['semester']); ?></td>
                                <td class="px-6 py-4 text-center"><?php echo htmlspecialchars($course['credits']); ?></td>
                                <td class="px-6 py-4"><?php echo htmlspecialchars($course['instructor'] ?? 'TBD'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Available Open Courses -->
    <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
        <h3 class="text-sm font-bold text-slate-800 mb-4 border-b border-slate-100 pb-2">Available Open Courses</h3>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs font-light">
                <thead class="bg-slate-50 text-slate-500 font-semibold uppercase tracking-wider">
                    <tr>
                        <th class="px-6 py-3.5">Course Code</th>
                        <th class="px-6 py-3.5">Course Name</th>
                        <th class="px-6 py-3.5 text-center">Semester</th>
                        <th class="px-6 py-3.5 text-center">Credits</th>
                        <th class="px-6 py-3.5">Instructor</th>
                        <th class="px-6 py-3.5 text-center">Capacity Status</th>
                        <th class="px-6 py-3.5 text-center">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-600 bg-white">
                    <?php if (empty($open_courses)): ?>
                        <tr>
                            <td colspan="7" class="px-6 py-4 text-center text-slate-400">No open courses available at this time.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($open_courses as $course): ?>
                            <?php 
                                $capacity_full = ($course['current_enrolled'] >= 40);
                                $capacity_class = $capacity_full ? 'text-red-500 font-bold' : 'text-emerald-500';
                            ?>
                            <tr>
                                <td class="px-6 py-4 font-semibold text-slate-900"><?php echo htmlspecialchars($course['course_code']); ?></td>
                                <td class="px-6 py-4"><?php echo htmlspecialchars($course['course_name']); ?></td>
                                <td class="px-6 py-4 text-center">Semester <?php echo htmlspecialchars($course['semester']); ?></td>
                                <td class="px-6 py-4 text-center"><?php echo htmlspecialchars($course['credits']); ?></td>
                                <td class="px-6 py-4"><?php echo htmlspecialchars($course['instructor'] ?? 'TBD'); ?></td>
                                <td class="px-6 py-4 text-center <?php echo $capacity_class; ?>">
                                    <?php echo $course['current_enrolled']; ?> / 40
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <form action="courses.php" method="POST" onsubmit="return confirm('Register for course <?php echo htmlspecialchars($course['course_code']); ?>?');">
                                        <input type="hidden" name="register_course_id" value="<?php echo $course['id']; ?>">
                                        <button type="submit" 
                                                class="px-4 py-2 rounded-xl text-[11px] font-semibold text-white bg-primary hover:bg-primaryHover transition-all shadow-sm"
                                                <?php echo $capacity_full ? 'disabled style="opacity: 0.5; cursor: not-allowed;"' : ''; ?>>
                                            Register Course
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
</div>

<?php require_once __DIR__ . '/../../includes/dashboard-footer.php'; ?>
