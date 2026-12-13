<?php
/**
 * Student Notices and Announcements Board
 */
$page_title = "Notices Board";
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

$announcements = [];

if ($student_id > 0) {
    try {
        $stmt = $pdo->prepare("
            SELECT DISTINCT a.title, a.content, a.created_at, u.name as posted_by, c.course_code 
            FROM announcements a
            LEFT JOIN users u ON a.posted_by = u.id
            LEFT JOIN courses c ON a.course_id = c.id
            LEFT JOIN enrollments e ON a.course_id = e.course_id AND e.student_id = ?
            WHERE (a.target_role = 'student' OR a.target_role = 'all')
              AND (a.course_id IS NULL OR e.id IS NOT NULL)
            ORDER BY a.created_at DESC
        ");
        $stmt->execute([$student_id]);
        $announcements = $stmt->fetchAll();
    } catch (PDOException $e) {
        // Isolated
    }
}
?>

<div class="space-y-8">
    <div>
        <h1 class="text-3xl font-bold tracking-tight text-slate-900">Notices Board</h1>
        <p class="text-sm text-slate-500 font-light mt-1">Stay updated with general and course-specific announcements from department faculty.</p>
    </div>

    <!-- Notices list -->
    <div class="space-y-6 max-w-4xl">
        <?php if (empty($announcements)): ?>
            <div class="bg-white border border-slate-200 rounded-2xl p-8 text-center text-slate-400">No active notices match your enrolled curriculum.</div>
        <?php else: ?>
            <?php foreach ($announcements as $ann): ?>
                <div class="bg-white border border-slate-200 rounded-2xl p-6 sm:p-8 shadow-sm space-y-4">
                    <div class="flex justify-between items-center text-xs">
                        <div class="flex gap-2 items-center">
                            <span class="px-2 py-0.5 rounded bg-indigo-50 text-[10px] text-primary border border-indigo-100 font-bold uppercase tracking-wider">
                                <?php echo !empty($ann['course_code']) ? htmlspecialchars($ann['course_code']) : 'General Alert'; ?>
                            </span>
                            <span class="text-slate-400">Posted by: <strong class="text-slate-600 font-semibold"><?php echo htmlspecialchars($ann['posted_by']); ?></strong></span>
                        </div>
                        <span class="text-slate-400 font-light"><?php echo date('F d, Y - h:i A', strtotime($ann['created_at'])); ?></span>
                    </div>

                    <h3 class="text-base font-bold text-slate-900 leading-snug"><?php echo htmlspecialchars($ann['title']); ?></h3>
                    <p class="text-xs text-slate-600 font-light leading-relaxed whitespace-pre-line"><?php echo htmlspecialchars($ann['content']); ?></p>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/dashboard-footer.php'; ?>
