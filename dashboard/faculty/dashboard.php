<?php
/**
 * Faculty Dashboard Homepage — Luxury Redesign
 */
$page_title = "Faculty Dashboard";
require_once __DIR__ . '/../../includes/dashboard-header.php';

$faculty_id = 0;
try {
    $stmt = $pdo->prepare("SELECT id FROM faculty WHERE user_id = ? LIMIT 1");
    $stmt->execute([$user_id]);
    $fac_row = $stmt->fetch();
    $faculty_id = $fac_row['id'] ?? 0;
} catch (PDOException $e) { $faculty_id = 0; }

if ($faculty_id <= 0) {
    echo "<div class='p-6 text-red-500 text-sm'>Failed to load faculty profile. Contact administrator.</div>";
    require_once __DIR__ . '/../../includes/dashboard-footer.php';
    exit;
}

$courses_count = 0;
$total_students = 0;
$avg_attendance = 0.0;
$pending_grades = 0;
$attendance_course_codes = [];
$attendance_rates = [];
$grade_labels = ['A', 'B', 'C', 'D', 'F'];
$grade_counts = [0, 0, 0, 0, 0];

try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM courses WHERE faculty_id = ?");
    $stmt->execute([$faculty_id]);
    $courses_count = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT student_id) FROM enrollments e JOIN courses c ON e.course_id = c.id WHERE c.faculty_id = ?");
    $stmt->execute([$faculty_id]);
    $total_students = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT status, COUNT(*) as cnt FROM attendance a JOIN courses c ON a.course_id = c.id WHERE c.faculty_id = ? GROUP BY a.status");
    $stmt->execute([$faculty_id]);
    $att_rows = $stmt->fetchAll();
    $total_days = 0; $attended_days = 0;
    foreach ($att_rows as $row) {
        $cnt = (int)$row['cnt'];
        $total_days += $cnt;
        if ($row['status'] === 'present' || $row['status'] === 'late') $attended_days += $cnt;
    }
    if ($total_days > 0) $avg_attendance = round(($attended_days / $total_days) * 100, 1);

    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM enrollments e
        JOIN courses c ON e.course_id = c.id
        LEFT JOIN grades g ON e.student_id = g.student_id AND e.course_id = g.course_id
        WHERE c.faculty_id = ? AND g.id IS NULL
    ");
    $stmt->execute([$faculty_id]);
    $pending_grades = $stmt->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT c.course_code,
               SUM(CASE WHEN a.status IN ('present','late') THEN 1 ELSE 0 END) as attended,
               COUNT(a.id) as total
        FROM courses c LEFT JOIN attendance a ON c.id = a.course_id
        WHERE c.faculty_id = ? GROUP BY c.id ORDER BY c.course_code
    ");
    $stmt->execute([$faculty_id]);
    foreach ($stmt->fetchAll() as $row) {
        $attendance_course_codes[] = $row['course_code'];
        $t = (int)$row['total'];
        $attendance_rates[] = $t > 0 ? round(((int)$row['attended'] / $t) * 100, 1) : 0;
    }

    $stmt = $pdo->prepare("SELECT g.grade, COUNT(*) as cnt FROM grades g JOIN courses c ON g.course_id = c.id WHERE c.faculty_id = ? GROUP BY g.grade");
    $stmt->execute([$faculty_id]);
    $grade_map = ['A' => 0, 'B' => 1, 'C' => 2, 'D' => 3, 'F' => 4];
    foreach ($stmt->fetchAll() as $row) {
        $gl = strtoupper(trim($row['grade'] ?? ''));
        if (isset($grade_map[$gl])) $grade_counts[$grade_map[$gl]] = (int)$row['cnt'];
    }
} catch (PDOException $e) {}

$stats = [
    ['label' => 'My Courses',      'value' => $courses_count,   'icon' => 'bi-book-fill',            'from' => 'from-indigo-500', 'to' => 'to-violet-600', 'glow' => 'stat-card-indigo'],
    ['label' => 'Enrolled Students','value' => $total_students,  'icon' => 'bi-people-fill',          'from' => 'from-sky-500',    'to' => 'to-cyan-600',   'glow' => 'stat-card-sky'],
    ['label' => 'Avg Attendance',   'value' => $avg_attendance,  'icon' => 'bi-calendar2-check-fill', 'from' => 'from-emerald-500','to' => 'to-teal-600',   'glow' => 'stat-card-emerald', 'suffix' => '%', 'float' => '1'],
    ['label' => 'Pending Grades',   'value' => $pending_grades,  'icon' => 'bi-file-earmark-diff-fill','from' => 'from-amber-500', 'to' => 'to-orange-600', 'glow' => 'stat-card-amber'],
];
?>

<div class="space-y-8">

    <!-- Page Title -->
    <div class="page-title">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
            Faculty Control Panel
        </h1>
        <p class="text-sm text-slate-500 dark:text-gray-400 font-light mt-0.5">
            Academic overview and course controls for Prof. <?php echo htmlspecialchars($user_name); ?>.
        </p>
    </div>

    <!-- Stat Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <?php foreach ($stats as $stat): ?>
        <div class="stat-card <?php echo $stat['glow']; ?> relative overflow-hidden
                    rounded-2xl p-5 text-white group cursor-default
                    bg-gradient-to-br <?php echo $stat['from']; ?> <?php echo $stat['to']; ?>
                    hover:-translate-y-1 hover:shadow-xl transition-all duration-300">
            <div class="absolute inset-0 opacity-10"
                 style="background-image: radial-gradient(circle at 70% 30%, white 1px, transparent 1px); background-size: 20px 20px;"></div>
            <div class="relative z-10 flex justify-between items-start mb-4">
                <div class="w-10 h-10 rounded-xl bg-white/20 flex items-center justify-center
                            group-hover:scale-110 transition-transform duration-300">
                    <i class="bi <?php echo $stat['icon']; ?> text-lg text-white"></i>
                </div>
                <span class="text-xs font-semibold text-white/70 uppercase tracking-wider text-right leading-tight max-w-[6rem]">
                    <?php echo $stat['label']; ?>
                </span>
            </div>
            <div class="relative z-10">
                <div class="text-3xl font-extrabold tracking-tight stat-number leading-none"
                     data-count="<?php echo $stat['value']; ?>"
                     data-suffix="<?php echo $stat['suffix'] ?? ''; ?>"
                     data-float="<?php echo $stat['float'] ?? '0'; ?>">
                    <?php echo isset($stat['suffix']) ? $stat['value'] . $stat['suffix'] : $stat['value']; ?>
                </div>
                <div class="text-white/60 text-[10px] font-medium mt-1">Academic metric</div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Charts Row -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Attendance per Course -->
        <div class="chart-card bg-white dark:bg-darkCard border border-slate-200 dark:border-darkBorder
                    rounded-2xl p-6 shadow-sm flex flex-col" style="min-height: 340px;">
            <div class="flex items-center justify-between mb-5 pb-4 border-b border-slate-100 dark:border-gray-700">
                <div>
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-200">Attendance Rate Per Course</h3>
                    <p class="text-xs text-slate-400 dark:text-gray-500 font-light mt-0.5">Average % per course</p>
                </div>
                <div class="w-8 h-8 rounded-xl bg-indigo-50 dark:bg-indigo-900/30 flex items-center justify-center">
                    <i class="bi bi-bar-chart-fill text-indigo-500 dark:text-indigo-400 text-sm"></i>
                </div>
            </div>
            <div class="flex-grow relative">
                <?php if (empty($attendance_course_codes)): ?>
                    <div class="absolute inset-0 flex flex-col justify-center items-center gap-2 text-slate-400 dark:text-gray-500">
                        <i class="bi bi-calendar-x text-3xl"></i>
                        <span class="text-xs font-light">No attendance data yet.</span>
                    </div>
                <?php else: ?>
                    <canvas id="courseAttendanceChart"></canvas>
                <?php endif; ?>
            </div>
        </div>

        <!-- Grade Distribution -->
        <div class="chart-card bg-white dark:bg-darkCard border border-slate-200 dark:border-darkBorder
                    rounded-2xl p-6 shadow-sm flex flex-col" style="min-height: 340px;">
            <div class="flex items-center justify-between mb-5 pb-4 border-b border-slate-100 dark:border-gray-700">
                <div>
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-200">Cumulative Grade Distribution</h3>
                    <p class="text-xs text-slate-400 dark:text-gray-500 font-light mt-0.5">Student grade breakdown</p>
                </div>
                <div class="w-8 h-8 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 flex items-center justify-center">
                    <i class="bi bi-pie-chart-fill text-emerald-500 dark:text-emerald-400 text-sm"></i>
                </div>
            </div>
            <div class="flex-grow relative flex justify-center items-center">
                <?php if (array_sum($grade_counts) === 0): ?>
                    <div class="flex flex-col justify-center items-center gap-2 text-slate-400 dark:text-gray-500">
                        <i class="bi bi-award text-3xl"></i>
                        <span class="text-xs font-light">No grades submitted yet.</span>
                    </div>
                <?php else: ?>
                    <canvas id="gradeDistributionChart" style="max-height: 220px; max-width: 220px;"></canvas>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const isDark = () => document.documentElement.classList.contains('dark');
    const gc = () => ({
        grid: isDark() ? '#374151' : '#F1F5F9',
        tick: isDark() ? '#9CA3AF' : '#94A3B8',
        border: isDark() ? '#1F2937' : '#FFFFFF',
    });

    <?php if (!empty($attendance_course_codes)): ?>
    const attCtx = document.getElementById('courseAttendanceChart').getContext('2d');
    const attChart = new Chart(attCtx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($attendance_course_codes); ?>,
            datasets: [{
                data: <?php echo json_encode($attendance_rates); ?>,
                backgroundColor: 'rgba(79,70,229,0.80)',
                hoverBackgroundColor: '#4F46E5',
                borderRadius: 8,
                barThickness: 32,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, max: 100, grid: { color: gc().grid }, ticks: { font: { size: 10 }, color: gc().tick } },
                x: { grid: { display: false }, ticks: { font: { size: 10 }, color: gc().tick } }
            }
        }
    });
    window.addEventListener('theme-changed', () => {
        const c = gc();
        attChart.options.scales.y.grid.color = c.grid;
        attChart.options.scales.y.ticks.color = c.tick;
        attChart.options.scales.x.ticks.color = c.tick;
        attChart.update('none');
    });
    <?php endif; ?>

    <?php if (array_sum($grade_counts) > 0): ?>
    const gradeCtx = document.getElementById('gradeDistributionChart').getContext('2d');
    const gradeChart = new Chart(gradeCtx, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode($grade_labels); ?>,
            datasets: [{
                data: <?php echo json_encode($grade_counts); ?>,
                backgroundColor: ['#10B981','#3B82F6','#F59E0B','#A78BFA','#EF4444'],
                borderWidth: 3,
                borderColor: gc().border,
                hoverOffset: 6,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { boxWidth: 10, font: { size: 10 }, color: gc().tick, padding: 12 }
                }
            },
            cutout: '68%'
        }
    });
    window.addEventListener('theme-changed', () => {
        const c = gc();
        gradeChart.data.datasets[0].borderColor = c.border;
        gradeChart.options.plugins.legend.labels.color = c.tick;
        gradeChart.update('none');
    });
    <?php endif; ?>
});
</script>

<?php require_once __DIR__ . '/../../includes/dashboard-footer.php'; ?>
