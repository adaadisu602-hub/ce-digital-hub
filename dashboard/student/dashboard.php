<?php
/**
 * Student Dashboard Homepage — Luxury Redesign
 */
$page_title = "Student Dashboard";
require_once __DIR__ . '/../../includes/dashboard-header.php';

$student_id = 0;
try {
    $stmt = $pdo->prepare("SELECT id FROM students WHERE user_id = ? LIMIT 1");
    $stmt->execute([$user_id]);
    $student_row = $stmt->fetch();
    $student_id = $student_row['id'] ?? 0;
} catch (PDOException $e) { $student_id = 0; }

$attendance_rate = 0.0;
$gpa = 0.0;
$pending_assignments = 0;
$upcoming_deadlines = 0;
$attendance_counts = ['present' => 0, 'absent' => 0, 'late' => 0];
$trend_course_codes = [];
$trend_course_marks = [];
$recent_announcements = [];

if ($student_id > 0) {
    try {
        $stmt = $pdo->prepare("SELECT status, COUNT(*) as cnt FROM attendance WHERE student_id = ? GROUP BY status");
        $stmt->execute([$student_id]);
        $att_rows = $stmt->fetchAll();
        $total_days = 0; $attended_days = 0;
        foreach ($att_rows as $row) {
            $status = $row['status']; $cnt = (int)$row['cnt'];
            $attendance_counts[$status] = $cnt;
            $total_days += $cnt;
            if ($status === 'present' || $status === 'late') $attended_days += $cnt;
        }
        if ($total_days > 0) $attendance_rate = round(($attended_days / $total_days) * 100, 1);

        $stmt = $pdo->prepare("SELECT g.marks, c.credits FROM grades g JOIN courses c ON g.course_id = c.id WHERE g.student_id = ?");
        $stmt->execute([$student_id]);
        $grades = $stmt->fetchAll();
        $total_credits = 0; $weighted_points = 0.0;
        foreach ($grades as $g) {
            $marks = (float)$g['marks']; $credits = (int)$g['credits'];
            $gp = 0.0;
            if ($marks >= 90) $gp = 4.0;
            elseif ($marks >= 80) $gp = 3.0;
            elseif ($marks >= 70) $gp = 2.0;
            elseif ($marks >= 60) $gp = 1.0;
            $weighted_points += ($gp * $credits);
            $total_credits += $credits;
        }
        if ($total_credits > 0) $gpa = round($weighted_points / $total_credits, 2);

        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM assignments a
            JOIN enrollments e ON a.course_id = e.course_id
            LEFT JOIN assignment_submissions s ON a.id = s.assignment_id AND s.student_id = e.student_id
            WHERE e.student_id = ? AND s.id IS NULL AND a.due_date > NOW()
        ");
        $stmt->execute([$student_id]);
        $pending_assignments = $stmt->fetchColumn();

        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM assignments a
            JOIN enrollments e ON a.course_id = e.course_id
            LEFT JOIN assignment_submissions s ON a.id = s.assignment_id AND s.student_id = e.student_id
            WHERE e.student_id = ? AND s.id IS NULL AND a.due_date BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 7 DAY)
        ");
        $stmt->execute([$student_id]);
        $upcoming_deadlines = $stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT c.course_code, g.marks FROM grades g JOIN courses c ON g.course_id = c.id WHERE g.student_id = ? ORDER BY c.semester ASC, c.course_code ASC");
        $stmt->execute([$student_id]);
        foreach ($stmt->fetchAll() as $row) {
            $trend_course_codes[] = $row['course_code'];
            $trend_course_marks[] = (float)$row['marks'];
        }

        $stmt = $pdo->prepare("
            SELECT DISTINCT a.title, a.content, a.created_at, u.name as posted_by
            FROM announcements a
            LEFT JOIN users u ON a.posted_by = u.id
            LEFT JOIN enrollments e ON a.course_id = e.course_id AND e.student_id = ?
            WHERE (a.target_role = 'student' OR a.target_role = 'all')
              AND (a.course_id IS NULL OR e.id IS NOT NULL)
            ORDER BY a.created_at DESC LIMIT 4
        ");
        $stmt->execute([$student_id]);
        $recent_announcements = $stmt->fetchAll();
    } catch (PDOException $e) {}
}

// Stat card config
$stats = [
    [
        'label'   => 'Attendance Rate',
        'value'   => $attendance_rate,
        'suffix'  => '%',
        'icon'    => 'bi-calendar2-check-fill',
        'accent'  => 'indigo',
        'from'    => 'from-indigo-500',
        'to'      => 'to-violet-600',
        'glow'    => 'stat-card-indigo',
        'float'   => '1',
    ],
    [
        'label'   => 'Cumulative GPA',
        'value'   => $gpa,
        'suffix'  => '',
        'icon'    => 'bi-mortarboard-fill',
        'accent'  => 'sky',
        'from'    => 'from-sky-500',
        'to'      => 'to-cyan-600',
        'glow'    => 'stat-card-sky',
        'float'   => '2',
    ],
    [
        'label'   => 'Pending Tasks',
        'value'   => $pending_assignments,
        'suffix'  => '',
        'icon'    => 'bi-file-earmark-code-fill',
        'accent'  => 'emerald',
        'from'    => 'from-emerald-500',
        'to'      => 'to-teal-600',
        'glow'    => 'stat-card-emerald',
        'float'   => '0',
    ],
    [
        'label'   => '7-Day Deadlines',
        'value'   => $upcoming_deadlines,
        'suffix'  => '',
        'icon'    => 'bi-alarm-fill',
        'accent'  => 'amber',
        'from'    => 'from-amber-500',
        'to'      => 'to-orange-600',
        'glow'    => 'stat-card-amber',
        'float'   => '0',
    ],
];
?>

<div class="space-y-8">

    <!-- ── Page Title ── -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white flex items-center gap-2">
                Welcome back, <?php echo htmlspecialchars(explode(' ', $user_name)[0]); ?> 
                <span class="animate-bounce inline-block">👋</span>
            </h1>
            <p class="text-sm text-slate-500 dark:text-gray-400 font-light mt-0.5">
                <?php echo date('l, F j, Y'); ?> &mdash; Here's your academic overview.
            </p>
        </div>
        <div class="flex gap-2 flex-wrap">
            <span class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold
                         bg-indigo-600 text-white shadow-md shadow-indigo-500/30">
                <i class="bi bi-mortarboard-fill"></i> GPA: <?php echo number_format($gpa, 2); ?>
            </span>
            <span class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold
                         bg-emerald-600 text-white shadow-md shadow-emerald-500/30">
                <i class="bi bi-activity"></i> Attendance: <?php echo $attendance_rate; ?>%
            </span>
        </div>
    </div>

    <!-- ── Stat Cards ── -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <?php
        $cards = [
            [
                'label' => 'Attendance Rate',
                'value' => $attendance_rate . '%',
                'sub'   => $attendance_counts['present'] . ' present · ' . $attendance_counts['absent'] . ' absent',
                'icon'  => 'bi-calendar2-check-fill',
                'bg'    => 'linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%)',
                'glow'  => 'rgba(79,70,229,0.35)',
            ],
            [
                'label' => 'Cumulative GPA',
                'value' => number_format($gpa, 2),
                'sub'   => 'Scale 0 – 4.0',
                'icon'  => 'bi-mortarboard-fill',
                'bg'    => 'linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%)',
                'glow'  => 'rgba(14,165,233,0.35)',
            ],
            [
                'label' => 'Pending Tasks',
                'value' => $pending_assignments,
                'sub'   => 'Unsubmitted assignments',
                'icon'  => 'bi-file-earmark-code-fill',
                'bg'    => 'linear-gradient(135deg, #10b981 0%, #059669 100%)',
                'glow'  => 'rgba(16,185,129,0.35)',
            ],
            [
                'label' => '7-Day Deadlines',
                'value' => $upcoming_deadlines,
                'sub'   => 'Due within one week',
                'icon'  => 'bi-alarm-fill',
                'bg'    => 'linear-gradient(135deg, #f59e0b 0%, #d97706 100%)',
                'glow'  => 'rgba(245,158,11,0.35)',
            ],
        ];
        foreach ($cards as $card): ?>
        <div class="relative overflow-hidden rounded-2xl p-6 text-white group hover:-translate-y-1 transition-all duration-300"
             style="background: <?php echo $card['bg']; ?>; box-shadow: 0 8px 24px <?php echo $card['glow']; ?>;">
            <!-- Dot pattern overlay -->
            <div class="absolute inset-0 opacity-[0.07]"
                 style="background-image: radial-gradient(circle, white 1.5px, transparent 1.5px); background-size: 18px 18px;"></div>
            <!-- Glow circle -->
            <div class="absolute -bottom-6 -right-6 w-28 h-28 rounded-full opacity-20"
                 style="background: rgba(255,255,255,0.5); filter: blur(20px);"></div>
            <div class="relative z-10 flex items-start justify-between">
                <div class="w-12 h-12 rounded-2xl flex items-center justify-center shadow-lg"
                     style="background: rgba(255,255,255,0.2); backdrop-filter: blur(8px);">
                    <i class="bi <?php echo $card['icon']; ?> text-xl text-white"></i>
                </div>
                <span class="text-[10px] font-bold uppercase tracking-widest text-white/70 text-right leading-tight max-w-[80px]">
                    <?php echo $card['label']; ?>
                </span>
            </div>
            <div class="relative z-10 mt-4">
                <div class="text-4xl font-extrabold tracking-tight leading-none text-white">
                    <?php echo $card['value']; ?>
                </div>
                <div class="text-white/60 text-[10px] font-medium mt-1.5"><?php echo $card['sub']; ?></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- ── Grade Trend Chart ── -->
    <div class="bg-white dark:bg-darkCard border border-slate-200 dark:border-darkBorder rounded-2xl p-6 shadow-sm" style="min-height: 360px;">
        <div class="flex items-center justify-between mb-5 pb-4 border-b border-slate-100 dark:border-gray-700">
            <div>
                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-200">Academic Grade Performance Trend</h3>
                <p class="text-xs text-slate-400 dark:text-gray-500 font-light mt-0.5">Marks across enrolled courses</p>
            </div>
            <div class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-900/30 flex items-center justify-center">
                <i class="bi bi-graph-up text-indigo-500 dark:text-indigo-400 text-sm"></i>
            </div>
        </div>
        <div class="relative" style="height: 260px;">
            <?php if (empty($trend_course_codes)): ?>
                <div class="absolute inset-0 flex flex-col justify-center items-center gap-3 text-slate-300 dark:text-gray-600">
                    <i class="bi bi-bar-chart-steps text-4xl"></i>
                    <span class="text-xs font-light text-slate-400">No course grades recorded yet.</span>
                </div>
            <?php else: ?>
                <canvas id="gradeTrendLineChart"></canvas>
            <?php endif; ?>
        </div>
    </div>

    <!-- ── Announcements ── -->
    <div class="bg-white dark:bg-darkCard border border-slate-200 dark:border-darkBorder rounded-2xl p-6 shadow-sm">
        <div class="flex items-center justify-between mb-5 pb-4 border-b border-slate-100 dark:border-gray-700">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-xl bg-amber-50 dark:bg-amber-900/20 flex items-center justify-center">
                    <i class="bi bi-megaphone-fill text-amber-500 text-sm"></i>
                </div>
                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-200">Latest Announcements</h3>
            </div>
            <a href="notices.php" class="text-xs text-indigo-500 dark:text-indigo-400 font-semibold hover:underline">View all →</a>
        </div>
        <div class="space-y-1">
            <?php if (empty($recent_announcements)): ?>
                <div class="py-8 text-center">
                    <i class="bi bi-megaphone text-2xl text-slate-300 dark:text-gray-600 block mb-2"></i>
                    <p class="text-xs text-slate-400 dark:text-gray-500 font-light">No active announcements for your batch.</p>
                </div>
            <?php else: ?>
                <?php foreach ($recent_announcements as $ann): ?>
                <div class="py-4 px-3 -mx-1 hover:bg-slate-50 dark:hover:bg-gray-700/30 rounded-xl transition-colors border-b border-slate-50 dark:border-gray-700/40 last:border-0">
                    <div class="flex justify-between items-center text-[10px] text-slate-400 dark:text-gray-500 mb-1.5">
                        <span class="flex items-center gap-1">
                            <i class="bi bi-person-fill text-indigo-400"></i>
                            <strong class="text-slate-600 dark:text-slate-300"><?php echo htmlspecialchars($ann['posted_by']); ?></strong>
                        </span>
                        <span class="bg-slate-100 dark:bg-gray-700 px-2 py-0.5 rounded-full"><?php echo date('M d, Y', strtotime($ann['created_at'])); ?></span>
                    </div>
                    <h4 class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                        <?php echo htmlspecialchars($ann['title']); ?>
                    </h4>
                    <p class="text-xs text-slate-500 dark:text-gray-400 mt-1 leading-relaxed font-light line-clamp-2">
                        <?php echo htmlspecialchars($ann['content']); ?>
                    </p>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

</div>

<?php if (!empty($trend_course_codes)): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const isDark = () => document.documentElement.classList.contains('dark');
    const gc = () => ({
        grid: isDark() ? '#374151' : '#F1F5F9',
        tick: isDark() ? '#9CA3AF' : '#94A3B8',
    });

    const lineCtx = document.getElementById('gradeTrendLineChart').getContext('2d');
    const chart = new Chart(lineCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($trend_course_codes); ?>,
            datasets: [{
                label: 'Course Marks',
                data: <?php echo json_encode($trend_course_marks); ?>,
                borderColor: '#4F46E5',
                backgroundColor: 'rgba(79, 70, 229, 0.08)',
                borderWidth: 2.5,
                fill: true,
                tension: 0.35,
                pointBackgroundColor: '#4F46E5',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 5,
                pointHoverRadius: 7,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: isDark() ? '#1F2937' : '#fff',
                    titleColor: isDark() ? '#F9FAFB' : '#1E293B',
                    bodyColor: isDark() ? '#D1D5DB' : '#475569',
                    borderColor: isDark() ? '#374151' : '#E2E8F0',
                    borderWidth: 1,
                    padding: 10,
                    cornerRadius: 10,
                }
            },
            scales: {
                y: {
                    beginAtZero: false,
                    min: 0,
                    max: 100,
                    grid: { color: gc().grid },
                    ticks: { font: { size: 10 }, color: gc().tick }
                },
                x: {
                    grid: { display: false },
                    ticks: { font: { size: 10 }, color: gc().tick }
                }
            }
        }
    });

    window.addEventListener('theme-changed', () => {
        const c = gc();
        chart.options.scales.y.grid.color = c.grid;
        chart.options.scales.y.ticks.color = c.tick;
        chart.options.scales.x.ticks.color = c.tick;
        chart.options.plugins.tooltip.backgroundColor = isDark() ? '#1F2937' : '#fff';
        chart.options.plugins.tooltip.titleColor = isDark() ? '#F9FAFB' : '#1E293B';
        chart.options.plugins.tooltip.bodyColor = isDark() ? '#D1D5DB' : '#475569';
        chart.options.plugins.tooltip.borderColor = isDark() ? '#374151' : '#E2E8F0';
        chart.update('none');
    });
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/dashboard-footer.php'; ?>
