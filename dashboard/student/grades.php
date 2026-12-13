<?php
/**
 * Student Grades Page
 */
$page_title = "My Grades";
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

$grades = [];
$course_codes = [];
$course_marks = [];

if ($student_id > 0) {
    try {
        $stmt = $pdo->prepare("
            SELECT c.course_code, c.course_name, c.credits, g.marks, g.grade 
            FROM grades g 
            JOIN courses c ON g.course_id = c.id 
            WHERE g.student_id = ?
            ORDER BY c.semester ASC, c.course_code ASC
        ");
        $stmt->execute([$student_id]);
        $grades = $stmt->fetchAll();

        foreach ($grades as $row) {
            $course_codes[] = $row['course_code'];
            $course_marks[] = (float)$row['marks'];
        }
    } catch (PDOException $e) {
        // Isolated
    }
}
?>

<div class="space-y-8">
    <div>
        <h1 class="text-3xl font-bold tracking-tight text-slate-900">Grades & Performance</h1>
        <p class="text-sm text-slate-500 font-light mt-1">Review your completed courses, credits earned, marks, and grade averages.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Table List (2/3 width) -->
        <div class="lg:col-span-2 bg-white border border-slate-200 rounded-2xl p-6 shadow-sm flex flex-col">
            <h3 class="text-sm font-bold text-slate-800 mb-4 border-b border-slate-100 pb-2">Academic Transcript Overview</h3>
            <div class="overflow-x-auto flex-grow">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs font-light">
                    <thead class="bg-slate-50 text-slate-500 font-semibold uppercase tracking-wider">
                        <tr>
                            <th class="px-6 py-3.5">Course Code</th>
                            <th class="px-6 py-3.5">Course Name</th>
                            <th class="px-6 py-3.5 text-center">Credits</th>
                            <th class="px-6 py-3.5 text-center">Marks</th>
                            <th class="px-6 py-3.5 text-center">Grade Letter</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-600 bg-white">
                        <?php if (empty($grades)): ?>
                            <tr>
                                <td colspan="5" class="px-6 py-4 text-center text-slate-400">No grades registered yet for your enrolled courses.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($grades as $row): ?>
                                <tr>
                                    <td class="px-6 py-4 font-semibold text-slate-900"><?php echo htmlspecialchars($row['course_code']); ?></td>
                                    <td class="px-6 py-4"><?php echo htmlspecialchars($row['course_name']); ?></td>
                                    <td class="px-6 py-4 text-center"><?php echo htmlspecialchars($row['credits']); ?></td>
                                    <td class="px-6 py-4 text-center"><?php echo number_format($row['marks'], 2); ?></td>
                                    <td class="px-6 py-4 text-center font-bold text-primary"><?php echo htmlspecialchars($row['grade'] ?? 'TBD'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Grade Distribution Chart (1/3 width) -->
        <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm flex flex-col h-[400px]">
            <h3 class="text-sm font-bold text-slate-800 mb-6 border-b border-slate-100 pb-2">Score Analysis</h3>
            <div class="flex-grow relative">
                <?php if (empty($course_codes)): ?>
                    <div class="absolute inset-0 flex justify-center items-center text-slate-400 text-xs">No marks data found.</div>
                <?php else: ?>
                    <canvas id="gradesBarChart"></canvas>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

<!-- ChartJS setup -->
<?php if (!empty($course_codes)): ?>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const barCtx = document.getElementById('gradesBarChart').getContext('2d');
        const labels = <?php echo json_encode($course_codes); ?>;
        const marks = <?php echo json_encode($course_marks); ?>;

        new Chart(barCtx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    data: marks,
                    backgroundColor: 'rgba(79, 70, 229, 0.85)',
                    hoverBackgroundColor: '#4F46E5',
                    borderRadius: 8,
                    barThickness: 28
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        grid: { color: '#f1f5f9' },
                        ticks: { font: { size: 10 } }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 10 } }
                    }
                }
            }
        });
    });
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/dashboard-footer.php'; ?>
