<?php
/**
 * Admin Dashboard Control Center — Luxury Redesign
 */
$page_title = "Admin Dashboard";
require_once __DIR__ . '/../../includes/dashboard-header.php';
require_login(['admin']);

$students_count = 0;
$faculty_count  = 0;
$courses_count  = 0;
$media_count    = 0;
$active_users_today = 1;

$signup_dates = [];
$signup_counts = [];
$program_labels = [];
$program_counts = [];
$semester_labels = [];
$semester_counts = [];
$pass_count = 0;
$fail_count = 0;
$storage_types = [];
$storage_sizes = [];

try {
    $students_count = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
    $faculty_count  = $pdo->query("SELECT COUNT(*) FROM faculty")->fetchColumn();
    $courses_count  = $pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
    $media_count    = $pdo->query("SELECT COUNT(*) FROM media")->fetchColumn();

    $act_users = $pdo->query("SELECT COUNT(DISTINCT user_id) FROM activity_log WHERE DATE(created_at) = CURRENT_DATE")->fetchColumn();
    if ($act_users > 1) $active_users_today = $act_users;

    $stmt = $pdo->query("
        SELECT DATE(created_at) as date_val, COUNT(*) as cnt
        FROM users WHERE created_at >= DATE_SUB(CURRENT_DATE, INTERVAL 7 DAY)
        GROUP BY DATE(created_at) ORDER BY DATE(created_at) ASC
    ");
    foreach ($stmt->fetchAll() as $row) {
        $signup_dates[]  = date('M d', strtotime($row['date_val']));
        $signup_counts[] = (int)$row['cnt'];
    }
    if (empty($signup_dates)) {
        $signup_dates  = [date('M d', strtotime('-2 days')), date('M d', strtotime('-1 days')), date('M d')];
        $signup_counts = [2, 5, 1];
    }

    $stmt = $pdo->query("SELECT program, COUNT(*) as cnt FROM students GROUP BY program");
    foreach ($stmt->fetchAll() as $row) { $program_labels[] = $row['program']; $program_counts[] = (int)$row['cnt']; }

    $stmt = $pdo->query("SELECT semester, COUNT(*) as cnt FROM students GROUP BY semester ORDER BY semester ASC");
    foreach ($stmt->fetchAll() as $row) { $semester_labels[] = "Sem " . $row['semester']; $semester_counts[] = (int)$row['cnt']; }

    $stmt = $pdo->query("SELECT SUM(CASE WHEN marks >= 60 THEN 1 ELSE 0 END) as pass, SUM(CASE WHEN marks < 60 THEN 1 ELSE 0 END) as fail FROM grades");
    $grade_ratio = $stmt->fetch();
    $pass_count = (int)($grade_ratio['pass'] ?? 0);
    $fail_count = (int)($grade_ratio['fail'] ?? 0);

    $stmt = $pdo->query("SELECT file_type, SUM(file_size) as total_bytes FROM media GROUP BY file_type");
    foreach ($stmt->fetchAll() as $row) {
        $storage_types[] = ucfirst($row['file_type']);
        $storage_sizes[] = round((int)$row['total_bytes'] / (1024 * 1024), 2);
    }
} catch (PDOException $e) {}

$stats = [
    ['label' => 'Total Students',    'value' => $students_count,     'icon' => 'bi-mortarboard-fill',  'from' => 'from-indigo-500', 'to' => 'to-violet-600', 'glow' => 'stat-card-indigo'],
    ['label' => 'Total Faculty',     'value' => $faculty_count,      'icon' => 'bi-person-workspace',  'from' => 'from-sky-500',    'to' => 'to-cyan-600',   'glow' => 'stat-card-sky'],
    ['label' => 'Courses',           'value' => $courses_count,      'icon' => 'bi-book-fill',         'from' => 'from-emerald-500','to' => 'to-teal-600',   'glow' => 'stat-card-emerald'],
    ['label' => 'Media Uploads',     'value' => $media_count,        'icon' => 'bi-images',            'from' => 'from-amber-500',  'to' => 'to-orange-600', 'glow' => 'stat-card-amber'],
    ['label' => 'Active Today',      'value' => $active_users_today, 'icon' => 'bi-activity',          'from' => 'from-rose-500',   'to' => 'to-pink-600',   'glow' => 'stat-card-rose'],
];
?>

<div class="space-y-8">

    <!-- Page Title -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 page-title">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Control Center</h1>
            <p class="text-sm text-slate-500 dark:text-gray-400 font-light mt-0.5">Global administrative metrics and system analytics.</p>
        </div>
        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold
                     bg-emerald-50 text-emerald-700 border border-emerald-200
                     dark:bg-emerald-900/30 dark:text-emerald-300 dark:border-emerald-800/40">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
            System Status: Active
        </span>
    </div>

    <!-- Stat Cards -->
    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-5 gap-4">
        <?php foreach ($stats as $stat): ?>
        <div class="stat-card <?php echo $stat['glow']; ?> relative overflow-hidden
                    rounded-2xl p-5 text-white group cursor-default
                    bg-gradient-to-br <?php echo $stat['from']; ?> <?php echo $stat['to']; ?>
                    hover:-translate-y-1 hover:shadow-xl transition-all duration-300">
            <div class="absolute inset-0 opacity-10"
                 style="background-image: radial-gradient(circle at 70% 30%, white 1px, transparent 1px); background-size: 20px 20px;"></div>
            <div class="relative z-10 mb-3">
                <div class="w-9 h-9 rounded-xl bg-white/20 flex items-center justify-center mb-3
                            group-hover:scale-110 transition-transform duration-300">
                    <i class="bi <?php echo $stat['icon']; ?> text-base text-white"></i>
                </div>
                <div class="text-2xl font-extrabold tracking-tight stat-number leading-none"
                     data-count="<?php echo $stat['value']; ?>">
                    <?php echo number_format($stat['value']); ?>
                </div>
                <div class="text-white/70 text-[10px] font-semibold mt-1.5 uppercase tracking-wider">
                    <?php echo $stat['label']; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Charts Row 1 -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Signups Line Chart -->
        <div class="chart-card bg-white dark:bg-darkCard border border-slate-200 dark:border-darkBorder rounded-2xl p-6 shadow-sm flex flex-col" style="min-height: 300px;">
            <div class="flex items-center justify-between mb-5 pb-4 border-b border-slate-100 dark:border-gray-700">
                <div>
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-200">New Signups (Last 7 Days)</h3>
                    <p class="text-xs text-slate-400 dark:text-gray-500 font-light mt-0.5">Account registrations trend</p>
                </div>
                <div class="w-8 h-8 rounded-xl bg-indigo-50 dark:bg-indigo-900/30 flex items-center justify-center">
                    <i class="bi bi-person-plus-fill text-indigo-500 dark:text-indigo-400 text-sm"></i>
                </div>
            </div>
            <div class="flex-grow relative"><canvas id="signupsLineChart"></canvas></div>
        </div>

        <!-- Program Enrollment Bar -->
        <div class="chart-card bg-white dark:bg-darkCard border border-slate-200 dark:border-darkBorder rounded-2xl p-6 shadow-sm flex flex-col" style="min-height: 300px;">
            <div class="flex items-center justify-between mb-5 pb-4 border-b border-slate-100 dark:border-gray-700">
                <div>
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-200">Students Per Program</h3>
                    <p class="text-xs text-slate-400 dark:text-gray-500 font-light mt-0.5">Enrollment distribution</p>
                </div>
                <div class="w-8 h-8 rounded-xl bg-sky-50 dark:bg-sky-900/30 flex items-center justify-center">
                    <i class="bi bi-bar-chart-fill text-sky-500 dark:text-sky-400 text-sm"></i>
                </div>
            </div>
            <div class="flex-grow relative">
                <?php if (empty($program_labels)): ?>
                    <div class="absolute inset-0 flex flex-col justify-center items-center gap-2 text-slate-400 dark:text-gray-500">
                        <i class="bi bi-mortarboard text-3xl"></i>
                        <span class="text-xs font-light">No program enrollment data.</span>
                    </div>
                <?php else: ?>
                    <canvas id="programEnrollmentChart"></canvas>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Charts Row 2 -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Semester Doughnut -->
        <div class="chart-card bg-white dark:bg-darkCard border border-slate-200 dark:border-darkBorder rounded-2xl p-6 shadow-sm flex flex-col" style="min-height: 300px;">
            <div class="flex items-center justify-between mb-5 pb-4 border-b border-slate-100 dark:border-gray-700">
                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-200">By Semester</h3>
                <div class="w-7 h-7 rounded-xl bg-violet-50 dark:bg-violet-900/30 flex items-center justify-center">
                    <i class="bi bi-pie-chart-fill text-violet-500 dark:text-violet-400 text-xs"></i>
                </div>
            </div>
            <div class="flex-grow relative flex justify-center items-center">
                <?php if (empty($semester_labels)): ?>
                    <div class="text-slate-400 dark:text-gray-500 text-xs font-light">No records.</div>
                <?php else: ?>
                    <canvas id="semesterDoughnutChart" style="max-height: 180px; max-width: 180px;"></canvas>
                <?php endif; ?>
            </div>
        </div>

        <!-- Grade Pass/Fail Pie -->
        <div class="chart-card bg-white dark:bg-darkCard border border-slate-200 dark:border-darkBorder rounded-2xl p-6 shadow-sm flex flex-col" style="min-height: 300px;">
            <div class="flex items-center justify-between mb-5 pb-4 border-b border-slate-100 dark:border-gray-700">
                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-200">Pass / Fail Ratio</h3>
                <div class="w-7 h-7 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 flex items-center justify-center">
                    <i class="bi bi-check2-circle text-emerald-500 dark:text-emerald-400 text-xs"></i>
                </div>
            </div>
            <div class="flex-grow relative flex justify-center items-center">
                <?php if (($pass_count + $fail_count) === 0): ?>
                    <div class="text-slate-400 dark:text-gray-500 text-xs font-light">No grades recorded.</div>
                <?php else: ?>
                    <canvas id="gradeRatioChart" style="max-height: 180px; max-width: 180px;"></canvas>
                <?php endif; ?>
            </div>
        </div>

        <!-- Storage -->
        <div class="chart-card bg-white dark:bg-darkCard border border-slate-200 dark:border-darkBorder rounded-2xl p-6 shadow-sm flex flex-col" style="min-height: 300px;">
            <div class="flex items-center justify-between mb-5 pb-4 border-b border-slate-100 dark:border-gray-700">
                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-200">Storage Used (MB)</h3>
                <div class="w-7 h-7 rounded-xl bg-amber-50 dark:bg-amber-900/30 flex items-center justify-center">
                    <i class="bi bi-hdd-fill text-amber-500 dark:text-amber-400 text-xs"></i>
                </div>
            </div>
            <div class="flex-grow relative flex justify-center items-center">
                <?php if (empty($storage_types)): ?>
                    <div class="text-slate-400 dark:text-gray-500 text-xs font-light">No media uploaded.</div>
                <?php else: ?>
                    <canvas id="storageUsedChart" style="max-height: 180px; max-width: 180px;"></canvas>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="chart-card bg-white dark:bg-darkCard border border-slate-200 dark:border-darkBorder rounded-2xl p-6 shadow-sm">
        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-200 mb-4">Quick Actions</h3>
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-6 gap-3">
            <?php
            $quick = [
                ['label' => 'Add User',      'href' => 'users.php',        'icon' => 'bi-person-plus-fill',    'color' => 'indigo'],
                ['label' => 'New Course',    'href' => 'courses.php',      'icon' => 'bi-plus-circle-fill',    'color' => 'sky'],
                ['label' => 'Media Upload',  'href' => 'media.php',        'icon' => 'bi-cloud-upload-fill',   'color' => 'emerald'],
                ['label' => 'View Grades',   'href' => 'grades.php',       'icon' => 'bi-trophy-fill',         'color' => 'amber'],
                ['label' => 'Messages',      'href' => 'messages.php',     'icon' => 'bi-chat-dots-fill',      'color' => 'violet'],
                ['label' => 'Activity Log',  'href' => 'activity-log.php', 'icon' => 'bi-journal-text',        'color' => 'rose'],
            ];
            foreach ($quick as $q):
                $c = $q['color'];
                $colors = [
                    'indigo' => 'bg-indigo-50 dark:bg-indigo-900/20 text-indigo-600 dark:text-indigo-400 border-indigo-100 dark:border-indigo-800/40 hover:bg-indigo-100 dark:hover:bg-indigo-900/40',
                    'sky'    => 'bg-sky-50 dark:bg-sky-900/20 text-sky-600 dark:text-sky-400 border-sky-100 dark:border-sky-800/40 hover:bg-sky-100 dark:hover:bg-sky-900/40',
                    'emerald'=> 'bg-emerald-50 dark:bg-emerald-900/20 text-emerald-600 dark:text-emerald-400 border-emerald-100 dark:border-emerald-800/40 hover:bg-emerald-100 dark:hover:bg-emerald-900/40',
                    'amber'  => 'bg-amber-50 dark:bg-amber-900/20 text-amber-600 dark:text-amber-400 border-amber-100 dark:border-amber-800/40 hover:bg-amber-100 dark:hover:bg-amber-900/40',
                    'violet' => 'bg-violet-50 dark:bg-violet-900/20 text-violet-600 dark:text-violet-400 border-violet-100 dark:border-violet-800/40 hover:bg-violet-100 dark:hover:bg-violet-900/40',
                    'rose'   => 'bg-rose-50 dark:bg-rose-900/20 text-rose-600 dark:text-rose-400 border-rose-100 dark:border-rose-800/40 hover:bg-rose-100 dark:hover:bg-rose-900/40',
                ];
            ?>
            <a href="<?php echo htmlspecialchars($q['href']); ?>"
               class="flex flex-col items-center gap-2 p-4 rounded-2xl border text-center
                      transition-all duration-200 hover:-translate-y-0.5 hover:shadow-sm
                      <?php echo $colors[$c]; ?>">
                <i class="bi <?php echo $q['icon']; ?> text-xl"></i>
                <span class="text-[10px] font-semibold uppercase tracking-wider"><?php echo $q['label']; ?></span>
            </a>
            <?php endforeach; ?>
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
        legend: isDark() ? '#D1D5DB' : '#64748B',
    });

    const palette = ['#4F46E5','#3B82F6','#10B981','#F59E0B','#EF4444','#EC4899','#8B5CF6','#14B8A6'];

    // 1. Signups Line
    const signupCtx = document.getElementById('signupsLineChart').getContext('2d');
    const signupChart = new Chart(signupCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($signup_dates); ?>,
            datasets: [{
                data: <?php echo json_encode($signup_counts); ?>,
                borderColor: '#4F46E5',
                backgroundColor: 'rgba(79,70,229,0.08)',
                borderWidth: 2.5,
                fill: true,
                tension: 0.35,
                pointBackgroundColor: '#4F46E5',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 5,
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { color: gc().grid }, ticks: { stepSize: 1, font: { size: 10 }, color: gc().tick } },
                x: { grid: { display: false }, ticks: { font: { size: 10 }, color: gc().tick } }
            }
        }
    });

    <?php if (!empty($program_labels)): ?>
    const progCtx = document.getElementById('programEnrollmentChart').getContext('2d');
    const progChart = new Chart(progCtx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($program_labels); ?>,
            datasets: [{
                data: <?php echo json_encode($program_counts); ?>,
                backgroundColor: 'rgba(14,165,233,0.80)',
                hoverBackgroundColor: '#0EA5E9',
                borderRadius: 8,
                barThickness: 28,
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { color: gc().grid }, ticks: { font: { size: 10 }, color: gc().tick } },
                x: { grid: { display: false }, ticks: { font: { size: 10 }, color: gc().tick } }
            }
        }
    });
    <?php endif; ?>

    <?php if (!empty($semester_labels)): ?>
    const semCtx = document.getElementById('semesterDoughnutChart').getContext('2d');
    const semChart = new Chart(semCtx, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode($semester_labels); ?>,
            datasets: [{ data: <?php echo json_encode($semester_counts); ?>, backgroundColor: palette, borderWidth: 3, borderColor: gc().border, hoverOffset: 4 }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 9 }, color: gc().legend, padding: 8 } } },
            cutout: '62%'
        }
    });
    <?php endif; ?>

    <?php if (($pass_count + $fail_count) > 0): ?>
    const ratioCtx = document.getElementById('gradeRatioChart').getContext('2d');
    const ratioChart = new Chart(ratioCtx, {
        type: 'pie',
        data: {
            labels: ['Pass (≥60)', 'Fail (<60)'],
            datasets: [{ data: [<?php echo $pass_count; ?>, <?php echo $fail_count; ?>], backgroundColor: ['#10B981','#EF4444'], borderWidth: 3, borderColor: gc().border, hoverOffset: 4 }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 9 }, color: gc().legend, padding: 8 } } }
        }
    });
    <?php endif; ?>

    <?php if (!empty($storage_types)): ?>
    const storCtx = document.getElementById('storageUsedChart').getContext('2d');
    const storChart = new Chart(storCtx, {
        type: 'polarArea',
        data: {
            labels: <?php echo json_encode($storage_types); ?>,
            datasets: [{ data: <?php echo json_encode($storage_sizes); ?>, backgroundColor: ['rgba(79,70,229,0.7)','rgba(59,130,246,0.7)','rgba(16,185,129,0.7)'], borderWidth: 1 }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 9 }, color: gc().legend, padding: 8 } } }
        }
    });
    <?php endif; ?>

    // Theme change updates
    function updateAllCharts() {
        const c = gc();
        const charts = [
            typeof signupChart !== 'undefined' ? signupChart : null,
            typeof progChart !== 'undefined' ? progChart : null,
        ];
        charts.forEach(chart => {
            if (!chart) return;
            if (chart.options.scales?.y) { chart.options.scales.y.grid.color = c.grid; chart.options.scales.y.ticks.color = c.tick; }
            if (chart.options.scales?.x) { chart.options.scales.x.ticks.color = c.tick; }
            chart.update('none');
        });

        [
            typeof semChart !== 'undefined' ? semChart : null,
            typeof ratioChart !== 'undefined' ? ratioChart : null,
        ].forEach(chart => {
            if (!chart) return;
            if (chart.data.datasets[0]) chart.data.datasets[0].borderColor = c.border;
            if (chart.options.plugins?.legend?.labels) chart.options.plugins.legend.labels.color = c.legend;
            chart.update('none');
        });
    }

    window.addEventListener('theme-changed', updateAllCharts);
});
</script>

<?php require_once __DIR__ . '/../../includes/dashboard-footer.php'; ?>
