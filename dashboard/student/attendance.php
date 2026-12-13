<?php
/**
 * Student Attendance Page
 */
$page_title = "My Attendance";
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

$attendance_logs = [];
$attendance_counts = ['present' => 0, 'absent' => 0, 'late' => 0];
$attendance_rate = 100.0;

if ($student_id > 0) {
    try {
        // Query daily attendance logs
        $stmt = $pdo->prepare("
            SELECT a.date, c.course_code, c.course_name, a.status 
            FROM attendance a 
            JOIN courses c ON a.course_id = c.id 
            WHERE a.student_id = ? 
            ORDER BY a.date DESC
        ");
        $stmt->execute([$student_id]);
        $attendance_logs = $stmt->fetchAll();

        // Calculate rate and counts
        $total = 0;
        $attended = 0;
        foreach ($attendance_logs as $log) {
            $status = $log['status'];
            $attendance_counts[$status] = ($attendance_counts[$status] ?? 0) + 1;
            $total++;
            if ($status === 'present' || $status === 'late') {
                $attended++;
            }
        }
        if ($total > 0) {
            $attendance_rate = round(($attended / $total) * 100, 1);
        }
    } catch (PDOException $e) {
        // Isolated
    }
}
?>

<div class="space-y-8">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-slate-900">Attendance Log</h1>
            <p class="text-sm text-slate-500 font-light mt-1">Review your class attendance rate, status distributions, and logs.</p>
        </div>
        <div>
            <span class="inline-flex items-center px-4 py-2 rounded-xl text-sm font-bold bg-emerald-50 text-emerald-700 border border-emerald-100 shadow-sm">
                Overall Rate: <?php echo $attendance_rate; ?>%
            </span>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Attendance logs table (2/3 width) -->
        <div class="lg:col-span-2 bg-white border border-slate-200 rounded-2xl p-6 shadow-sm flex flex-col">
            <h3 class="text-sm font-bold text-slate-800 mb-4 border-b border-slate-100 pb-2">Daily Class Attendance Records</h3>
            <div class="overflow-x-auto flex-grow">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs font-light">
                    <thead class="bg-slate-50 text-slate-500 font-semibold uppercase tracking-wider">
                        <tr>
                            <th class="px-6 py-3.5">Date</th>
                            <th class="px-6 py-3.5">Course Code</th>
                            <th class="px-6 py-3.5">Course Name</th>
                            <th class="px-6 py-3.5 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-600 bg-white">
                        <?php if (empty($attendance_logs)): ?>
                            <tr>
                                <td colspan="4" class="px-6 py-4 text-center text-slate-400">No attendance logs found in database.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($attendance_logs as $log): ?>
                                <?php 
                                    $badge_class = 'bg-slate-100 text-slate-700';
                                    if ($log['status'] === 'present') {
                                        $badge_class = 'bg-emerald-50 text-emerald-700 border-emerald-100';
                                    } elseif ($log['status'] === 'absent') {
                                        $badge_class = 'bg-rose-50 text-rose-700 border-rose-100';
                                    } elseif ($log['status'] === 'late') {
                                        $badge_class = 'bg-amber-50 text-amber-700 border-amber-100';
                                    }
                                ?>
                                <tr>
                                    <td class="px-6 py-4 text-slate-500 font-mono"><?php echo date('M d, Y', strtotime($log['date'])); ?></td>
                                    <td class="px-6 py-4 font-semibold text-slate-900"><?php echo htmlspecialchars($log['course_code']); ?></td>
                                    <td class="px-6 py-4"><?php echo htmlspecialchars($log['course_name']); ?></td>
                                    <td class="px-6 py-4 text-center">
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wide border <?php echo $badge_class; ?>">
                                            <?php echo htmlspecialchars($log['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Doughnut status counts (1/3 width) -->
        <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm flex flex-col h-[400px]">
            <h3 class="text-sm font-bold text-slate-800 mb-6 border-b border-slate-100 pb-2">Status Analysis</h3>
            <div class="flex-grow relative flex justify-center items-center">
                <?php if (empty($attendance_logs)): ?>
                    <div class="text-slate-400 text-xs">No records available.</div>
                <?php else: ?>
                    <canvas id="attendanceDoughnutChart" style="max-height: 220px; max-width: 220px;"></canvas>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

<!-- ChartJS setup -->
<?php if (!empty($attendance_logs)): ?>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const doughnutCtx = document.getElementById('attendanceDoughnutChart').getContext('2d');
        const data = <?php echo json_encode($attendance_counts); ?>;

        new Chart(doughnutCtx, {
            type: 'doughnut',
            data: {
                labels: ['Present', 'Absent', 'Late'],
                datasets: [{
                    data: [data.present, data.absent, data.late],
                    backgroundColor: ['#10B981', '#EF4444', '#F59E0B'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            boxWidth: 12,
                            font: { size: 11, weight: 'normal' }
                        }
                    }
                },
                cutout: '65%'
            }
        });
    });
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/dashboard-footer.php'; ?>
