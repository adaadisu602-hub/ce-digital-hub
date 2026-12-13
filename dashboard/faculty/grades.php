<?php
/**
 * Faculty Student Grades Entry Page
 */
$page_title = "Grades Management";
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

// Helper: Auto Grade Letter calculation
function calculate_grade_letter($marks) {
    $m = (float)$marks;
    if ($m >= 90) return 'A';
    if ($m >= 80) return 'B';
    if ($m >= 70) return 'C';
    if ($m >= 60) return 'D';
    return 'F';
}

// 1. Process Grade Updates (Manual Entry or CSV Upload)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $course_id = (int)($_POST['course_id'] ?? 0);

    // Verify course belongs to this faculty
    $course_chk = $pdo->prepare("SELECT course_code FROM courses WHERE id = ? AND faculty_id = ? LIMIT 1");
    $course_chk->execute([$course_id, $faculty_id]);
    $course_code = $course_chk->fetchColumn();

    if (!$course_code) {
        $error_msg = "Invalid course selection or unauthorized access.";
    } else {
        // MANUAL GRADE UPDATE
        if ($action === 'manual_update') {
            $student_id = (int)$_POST['student_id'];
            $marks = (float)$_POST['marks'];
            $grade = calculate_grade_letter($marks);

            try {
                $pdo->beginTransaction();

                // Double check student enrollment in this course
                $en_chk = $pdo->prepare("SELECT id FROM enrollments WHERE student_id = ? AND course_id = ? LIMIT 1");
                $en_chk->execute([$student_id, $course_id]);
                if (!$en_chk->fetch()) {
                    throw new Exception("Student is not enrolled in this course.");
                }

                // Check if grade already exists
                $g_stmt = $pdo->prepare("SELECT id FROM grades WHERE student_id = ? AND course_id = ? LIMIT 1");
                $g_stmt->execute([$student_id, $course_id]);
                $grade_id = $g_stmt->fetchColumn();

                if ($grade_id) {
                    $upd = $pdo->prepare("UPDATE grades SET marks = ?, grade = ?, updated_by = ? WHERE id = ?");
                    $upd->execute([$marks, $grade, $user_id, $grade_id]);
                } else {
                    $ins = $pdo->prepare("INSERT INTO grades (student_id, course_id, marks, grade, updated_by) VALUES (?, ?, ?, ?, ?)");
                    $ins->execute([$student_id, $course_id, $marks, $grade, $user_id]);
                }

                // Log Activity
                $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'UPDATE', 'grades', ?, ?)");
                $desc = "Faculty updated grade for student ID $student_id in $course_code: Marks: $marks, Grade: $grade";
                $log_stmt->execute([$user_id, $student_id, $desc]);

                $pdo->commit();
                $success_msg = "Grade updated successfully.";

            } catch (Exception $e) {
                $pdo->rollBack();
                $error_msg = $e->getMessage();
            }
        }

        // CSV BULK UPLOAD
        elseif ($action === 'csv_upload') {
            $file = $_FILES['csv_file'] ?? null;
            if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
                $error_msg = "Please upload a valid CSV file.";
            } else {
                $file_tmp = $file['tmp_name'];
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

                if ($ext !== 'csv') {
                    $error_msg = "Only CSV files are supported.";
                } else {
                    try {
                        $pdo->beginTransaction();
                        $handle = fopen($file_tmp, 'r');
                        
                        // Read Header row
                        $headers = fgetcsv($handle);
                        // Expected: roll_no, marks
                        
                        $row_count = 0;
                        $error_lines = [];
                        
                        while (($data = fgetcsv($handle)) !== false) {
                            $row_count++;
                            if (count($data) < 2) continue;
                            
                            $roll_no = trim($data[0]);
                            $marks = (float)trim($data[1]);
                            $grade = calculate_grade_letter($marks);

                            // Find student ID by roll_no
                            $s_stmt = $pdo->prepare("SELECT id FROM students WHERE roll_no = ? LIMIT 1");
                            $s_stmt->execute([$roll_no]);
                            $student_id = $s_stmt->fetchColumn();

                            if (!$student_id) {
                                $error_lines[] = "Row $row_count: Student with Roll No '$roll_no' not found.";
                                continue;
                            }

                            // Check enrollment
                            $en_stmt = $pdo->prepare("SELECT id FROM enrollments WHERE student_id = ? AND course_id = ? LIMIT 1");
                            $en_stmt->execute([$student_id, $course_id]);
                            if (!$en_stmt->fetch()) {
                                $error_lines[] = "Row $row_count: Student '$roll_no' is not enrolled in this course.";
                                continue;
                            }

                            // Insert or update grade
                            $g_stmt = $pdo->prepare("SELECT id FROM grades WHERE student_id = ? AND course_id = ? LIMIT 1");
                            $g_stmt->execute([$student_id, $course_id]);
                            $grade_id = $g_stmt->fetchColumn();

                            if ($grade_id) {
                                $upd = $pdo->prepare("UPDATE grades SET marks = ?, grade = ?, updated_by = ? WHERE id = ?");
                                $upd->execute([$marks, $grade, $user_id, $grade_id]);
                            } else {
                                $ins = $pdo->prepare("INSERT INTO grades (student_id, course_id, marks, grade, updated_by) VALUES (?, ?, ?, ?, ?)");
                                $ins->execute([$student_id, $course_id, $marks, $grade, $user_id]);
                            }
                        }
                        fclose($handle);

                        if (!empty($error_lines)) {
                            // If some rows failed, show warnings but commit others
                            $error_msg = "Completed with issues: " . implode(" | ", $error_lines);
                        }
                        
                        // Log Activity
                        $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'INSERT', 'grades', ?, ?)");
                        $desc = "Faculty bulk uploaded grades via CSV for course $course_code";
                        $log_stmt->execute([$user_id, $course_id, $desc]);

                        $pdo->commit();
                        if (empty($error_msg)) {
                            $success_msg = "Bulk grades uploaded successfully.";
                        }

                    } catch (Exception $e) {
                        $pdo->rollBack();
                        $error_msg = "CSV parsing failed: " . $e->getMessage();
                    }
                }
            }
        }
    }
}

// 2. Fetch courses list taught by this faculty member
$faculty_courses = [];
try {
    $stmt = $pdo->prepare("SELECT id, course_code, course_name FROM courses WHERE faculty_id = ? ORDER BY course_code ASC");
    $stmt->execute([$faculty_id]);
    $faculty_courses = $stmt->fetchAll();
} catch (PDOException $e) {
    // Isolated
}

// 3. Handle Selected Course view for grades list
$selected_course_id = (int)($_GET['course_id'] ?? ($faculty_courses[0]['id'] ?? 0));
$student_grades = [];
$grade_counts = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'F' => 0];

if ($selected_course_id > 0) {
    try {
        // Verify ownership
        $course_chk = $pdo->prepare("SELECT id FROM courses WHERE id = ? AND faculty_id = ? LIMIT 1");
        $course_chk->execute([$selected_course_id, $faculty_id]);
        if ($course_chk->fetchColumn()) {
            // Fetch students and grade details
            $stmt = $pdo->prepare("
                SELECT s.id as student_id, s.roll_no, u.name, g.marks, g.grade 
                FROM enrollments e 
                JOIN students s ON e.student_id = s.id 
                JOIN users u ON s.user_id = u.id 
                LEFT JOIN grades g ON e.student_id = g.student_id AND e.course_id = g.course_id 
                WHERE e.course_id = ? 
                ORDER BY s.roll_no ASC
            ");
            $stmt->execute([$selected_course_id]);
            $student_grades = $stmt->fetchAll();

            // Populate grade counts for selected course
            foreach ($student_grades as $sg) {
                $g_let = strtoupper(trim($sg['grade'] ?? ''));
                if (isset($grade_counts[$g_let])) {
                    $grade_counts[$g_let]++;
                }
            }
        } else {
            $error_msg = "Unauthorized access attempt for course grades.";
            $selected_course_id = 0;
        }
    } catch (PDOException $e) {
        // Isolated
    }
}
?>

<div class="space-y-8">
    <div>
        <h1 class="text-3xl font-bold tracking-tight text-slate-900">Grades Ledger</h1>
        <p class="text-sm text-slate-500 font-light mt-1">Record coursework results manually, upload bulk marks CSV spreadsheets, and track scores distributions.</p>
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

    <!-- Selector Bar -->
    <div class="bg-white border border-slate-200 p-4 rounded-2xl shadow-sm flex flex-wrap gap-4 items-center justify-between">
        <form action="grades.php" method="GET" class="flex gap-3 items-center">
            <label for="course_id" class="text-xs font-bold text-slate-500 uppercase tracking-wider">Select Course</label>
            <select name="course_id" id="course_id" onchange="this.form.submit()" class="px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50 focus:outline-none focus:border-primary">
                <?php foreach ($faculty_courses as $fc): ?>
                    <option value="<?php echo $fc['id']; ?>" <?php echo $fc['id'] == $selected_course_id ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($fc['course_code']) . ' - ' . htmlspecialchars($fc['course_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>

        <!-- CSV Bulk Upload option -->
        <?php if ($selected_course_id > 0): ?>
            <button type="button" 
                    onclick="document.getElementById('csv-panel').classList.toggle('hidden')" 
                    class="px-4 py-2 border border-slate-200 hover:bg-slate-50 rounded-xl text-xs font-semibold text-slate-600 flex items-center gap-1.5 transition-all">
                <i class="bi bi-filetype-csv text-sm"></i>Bulk CSV Upload
            </button>
        <?php endif; ?>
    </div>

    <!-- Hidden Bulk CSV upload form panel -->
    <?php if ($selected_course_id > 0): ?>
        <div id="csv-panel" class="hidden bg-slate-50 border border-slate-200 p-6 rounded-2xl max-w-2xl space-y-4">
            <h3 class="text-xs font-bold text-slate-700 uppercase tracking-wider"><i class="bi bi-filetype-csv mr-1.5"></i>CSV Grades Bulk Uploader</h3>
            <p class="text-[11px] text-slate-500 font-light leading-relaxed">
                Upload a CSV spreadsheet matching headers: <strong class="font-mono text-[10px]">roll_no, marks</strong>.<br>
                For example:<br>
                <code class="block bg-white p-2 border border-slate-100 rounded text-[10px] mt-1.5 font-mono">
                    roll_no,marks<br>
                    STUD-101,88.50<br>
                    STUD-102,94.00
                </code>
            </p>
            <form action="grades.php?course_id=<?php echo $selected_course_id; ?>" method="POST" enctype="multipart/form-data" class="flex flex-col sm:flex-row gap-4 items-end">
                <input type="hidden" name="action" value="csv_upload">
                <input type="hidden" name="course_id" value="<?php echo $selected_course_id; ?>">
                
                <div class="flex-grow space-y-1">
                    <label class="block text-[9px] font-bold text-slate-400 uppercase tracking-wider">Select Spreadsheet File</label>
                    <input type="file" name="csv_file" class="w-full text-xs border border-slate-200 rounded-xl p-2 bg-white" accept=".csv" required>
                </div>
                
                <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-semibold text-white bg-primary hover:bg-primaryHover transition-all shadow-sm">
                    Upload & Process
                </button>
            </form>
        </div>
    <?php endif; ?>

    <!-- main columns -->
    <?php if ($selected_course_id > 0): ?>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <!-- Student Grades table list (2/3 width) -->
            <div class="lg:col-span-2 bg-white border border-slate-200 rounded-2xl p-6 shadow-sm flex flex-col">
                <h3 class="text-sm font-bold text-slate-800 mb-4 border-b border-slate-100 pb-2">Student Enrollee List</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-xs font-light">
                        <thead class="bg-slate-50 text-slate-500 font-semibold uppercase tracking-wider">
                            <tr>
                                <th class="px-6 py-3.5">Roll No</th>
                                <th class="px-6 py-3.5">Student Name</th>
                                <th class="px-6 py-3.5 text-center">Marks Score</th>
                                <th class="px-6 py-3.5 text-center">Grade Letter</th>
                                <th class="px-6 py-3.5 text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-600 bg-white">
                            <?php if (empty($student_grades)): ?>
                                <tr>
                                    <td colspan="5" class="px-6 py-4 text-center text-slate-400">No students enrolled in this course yet.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($student_grades as $row): ?>
                                    <tr>
                                        <td class="px-6 py-4 font-semibold text-slate-900 font-mono"><?php echo htmlspecialchars($row['roll_no']); ?></td>
                                        <td class="px-6 py-4"><?php echo htmlspecialchars($row['name']); ?></td>
                                        
                                        <!-- Form to save/update grade inline -->
                                        <form action="grades.php?course_id=<?php echo $selected_course_id; ?>" method="POST" class="inline">
                                            <input type="hidden" name="action" value="manual_update">
                                            <input type="hidden" name="course_id" value="<?php echo $selected_course_id; ?>">
                                            <input type="hidden" name="student_id" value="<?php echo $row['student_id']; ?>">
                                            
                                            <td class="px-6 py-2 text-center">
                                                <input type="number" name="marks" class="w-20 px-2 py-1 border border-slate-200 rounded-lg text-xs bg-slate-50 text-center focus:outline-none focus:border-primary" value="<?php echo $row['marks'] !== null ? number_format($row['marks'], 2) : ''; ?>" min="0" max="100" step="0.01" required>
                                            </td>
                                            <td class="px-6 py-4 text-center font-bold text-primary">
                                                <?php echo htmlspecialchars($row['grade'] ?? 'TBD'); ?>
                                            </td>
                                            <td class="px-6 py-2 text-center">
                                                <button type="submit" class="px-3 py-1 bg-indigo-50 hover:bg-indigo-100 border border-indigo-100 text-primary rounded-lg text-[10px] font-bold transition-all">
                                                    Update Score
                                                </button>
                                            </td>
                                        </form>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Grade Doughnut distribution (1/3 width) -->
            <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm flex flex-col h-[380px]">
                <h3 class="text-sm font-bold text-slate-800 mb-6 border-b border-slate-100 pb-2">Selected Course Distribution</h3>
                <div class="flex-grow relative flex justify-center items-center">
                    <?php if (array_sum($grade_counts) === 0): ?>
                        <div class="text-slate-400 text-xs italic">No grades calculated yet.</div>
                    <?php else: ?>
                        <canvas id="selectedGradeChart" style="max-height: 220px; max-width: 220px;"></canvas>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    <?php endif; ?>
</div>

<!-- ChartJS setup -->
<?php if (array_sum($grade_counts) > 0): ?>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const gradeCtx = document.getElementById('selectedGradeChart').getContext('2d');
        const dataCounts = <?php echo json_encode(array_values($grade_counts)); ?>;
        const labels = <?php echo json_encode(array_keys($grade_counts)); ?>;

        new Chart(gradeCtx, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    data: dataCounts,
                    backgroundColor: ['#10B981', '#3B82F6', '#F59E0B', '#A78BFA', '#EF4444'],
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
                            font: { size: 11 }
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
