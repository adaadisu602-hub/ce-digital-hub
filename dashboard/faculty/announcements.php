<?php
/**
 * Faculty Announcements Control Page
 */
$page_title = "Announcements Control";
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

// 2. Process Post Announcements
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $target_course_id = $_POST['course_id'] ?? ''; // Can be 'all' or specific course ID

    if (empty($title) || empty($content)) {
        $error_msg = "Title and Content are required fields.";
    } else {
        try {
            $pdo->beginTransaction();

            if ($target_course_id === 'all') {
                if (empty($faculty_courses)) {
                    throw new Exception("You are not instructing any courses to target announcements.");
                }
                
                // Post announcement for each course instructed
                $stmt = $pdo->prepare("INSERT INTO announcements (title, content, posted_by, target_role, course_id) VALUES (?, ?, ?, 'student', ?)");
                foreach ($faculty_courses as $fc) {
                    $stmt->execute([$title, $content, $user_id, $fc['id']]);
                }
                $success_msg = "Announcement posted across all your courses.";
            } else {
                $course_id = (int)$target_course_id;
                
                // Verify course belongs to this faculty
                $course_chk = $pdo->prepare("SELECT course_code FROM courses WHERE id = ? AND faculty_id = ? LIMIT 1");
                $course_chk->execute([$course_id, $faculty_id]);
                $course_code = $course_chk->fetchColumn();

                if (!$course_code) {
                    throw new Exception("Unauthorized attempt. You do not instruct this course.");
                }

                $stmt = $pdo->prepare("INSERT INTO announcements (title, content, posted_by, target_role, course_id) VALUES (?, ?, ?, 'student', ?)");
                $stmt->execute([$title, $content, $user_id, $course_id]);
                $success_msg = "Announcement posted successfully for course $course_code.";
            }

            // Log activity
            $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'INSERT', 'announcements', ?, ?)");
            $desc = "Faculty posted student notice: $title";
            $log_stmt->execute([$user_id, $pdo->lastInsertId() ?: 0, $desc]);

            $pdo->commit();

        } catch (Exception $e) {
            $pdo->rollBack();
            $error_msg = $e->getMessage();
        }
    }
}

// 3. Fetch announcements posted by this faculty
$announcements = [];
try {
    $stmt = $pdo->prepare("
        SELECT a.id, a.title, a.content, a.created_at, c.course_code 
        FROM announcements a 
        LEFT JOIN courses c ON a.course_id = c.id 
        WHERE a.posted_by = ? 
        ORDER BY a.id DESC
    ");
    $stmt->execute([$user_id]);
    $announcements = $stmt->fetchAll();
} catch (PDOException $e) {
    // Isolated
}
?>

<div class="space-y-8">
    <div>
        <h1 class="text-3xl font-bold tracking-tight text-slate-900">Announcements</h1>
        <p class="text-sm text-slate-500 font-light mt-1">Post class updates, homework alerts, or general notices to students in your courses.</p>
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
        
        <!-- Left: Announcements List (2/3 width) -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
                <h3 class="text-sm font-bold text-slate-800 mb-6 border-b border-slate-100 pb-2">Notice Board History</h3>
                
                <?php if (empty($announcements)): ?>
                    <p class="text-xs text-slate-400 text-center py-8">No notices posted. Write one on the right to alert your classes.</p>
                <?php else: ?>
                    <div class="space-y-6">
                        <?php foreach ($announcements as $ann): ?>
                            <div class="border border-slate-150 p-6 rounded-2xl bg-slate-50/50 space-y-3 shadow-sm">
                                <div class="flex justify-between items-center text-xs">
                                    <span class="px-2 py-0.5 rounded bg-indigo-50 text-[10px] text-primary border border-indigo-100 font-bold uppercase tracking-wider">
                                        <?php echo !empty($ann['course_code']) ? htmlspecialchars($ann['course_code']) : 'All My Courses'; ?>
                                    </span>
                                    <span class="text-slate-400 font-light"><?php echo date('M d, Y - h:i A', strtotime($ann['created_at'])); ?></span>
                                </div>
                                
                                <h4 class="text-sm font-bold text-slate-900 leading-snug"><?php echo htmlspecialchars($ann['title']); ?></h4>
                                <p class="text-xs text-slate-600 font-light leading-relaxed whitespace-pre-line"><?php echo htmlspecialchars($ann['content']); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right: Post Form (1/3 width) -->
        <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm h-fit">
            <h3 class="text-sm font-bold text-slate-800 mb-4 border-b border-slate-100 pb-2">Post New Announcement</h3>
            
            <form action="announcements.php" method="POST" class="space-y-4">
                <div class="space-y-1">
                    <label for="course_id" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Target Course Scope</label>
                    <select name="course_id" id="course_id" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" required>
                        <option value="all">All My Courses</option>
                        <?php foreach ($faculty_courses as $fc): ?>
                            <option value="<?php echo $fc['id']; ?>"><?php echo htmlspecialchars($fc['course_code']) . ' - ' . htmlspecialchars($fc['course_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="space-y-1">
                    <label for="title" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Notice Title</label>
                    <input type="text" name="title" id="title" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" placeholder="Notice Heading" required>
                </div>

                <div class="space-y-1">
                    <label for="content" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Notice Content</label>
                    <textarea name="content" id="content" rows="6" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" placeholder="Type notice description here..." required></textarea>
                </div>

                <button type="submit" class="w-full py-2.5 rounded-xl text-xs font-semibold text-white bg-primary hover:bg-primaryHover transition-all shadow-sm">
                    Post Announcement
                </button>
            </form>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../../includes/dashboard-footer.php'; ?>
