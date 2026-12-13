<?php
$page_title = "Program Details";
$active_page = "programs";
require_once __DIR__ . '/../includes/header.php';

$slug = $_GET['slug'] ?? '';
$program = null;

if (!empty($slug)) {
    try {
        $stmt = $pdo->prepare("SELECT p.name, p.degree_level, p.duration, p.eligibility, p.curriculum_overview, m.file_path, m.file_name FROM programs p LEFT JOIN media m ON p.brochure_file_id = m.id WHERE p.slug = ? LIMIT 1");
        $stmt->execute([$slug]);
        $program = $stmt->fetch();
    } catch (PDOException $e) {
        $program = null;
    }
}

if (!$program) {
    // Redirection or Error message if program is not found
    echo "<div class='max-w-xl mx-auto text-center py-20 px-4'><h2 class='text-2xl font-bold text-red-500 mb-2'>Program Not Found</h2><p class='text-slate-500 mb-6'>We could not find the academic program you requested.</p><a href='programs.php' class='px-6 py-2.5 bg-primary text-white rounded-lg'>Back to Programs</a></div>";
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}
?>

<!-- Page Header Banner -->
<section class="bg-gradient-to-br from-slate-100 to-slate-200 border-b border-slate-200 py-16 px-4">
    <div class="max-w-4xl mx-auto text-center space-y-3">
        <!-- Breadcrumbs -->
        <div class="text-xs font-semibold text-slate-400 uppercase tracking-widest mb-1">
            <a href="programs.php" class="hover:text-primary transition-colors">Programs</a> &middot; <?php echo htmlspecialchars($program['degree_level']); ?>
        </div>
        <h1 class="text-3xl sm:text-4xl font-bold tracking-tight text-slate-900 font-sans">
            <?php echo htmlspecialchars($program['name']); ?>
        </h1>
        <p class="text-slate-500 font-light text-base">Syllabus structure and entry details for candidates.</p>
    </div>
</section>

<!-- Content Block -->
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-20">
    <div class="bg-white rounded-2xl border border-slate-100 p-8 sm:p-12 shadow-sm grid grid-cols-1 md:grid-cols-3 gap-12">
        
        <!-- Left Side: Curriculum & Overview (2/3 width) -->
        <div class="md:col-span-2 space-y-8">
            <div>
                <h3 class="text-lg font-bold text-slate-900 mb-4 border-b border-slate-100 pb-2">Program Overview & Curriculum</h3>
                <p class="text-slate-600 font-light leading-relaxed whitespace-pre-line">
                    <?php echo htmlspecialchars($program['curriculum_overview']); ?>
                </p>
            </div>
        </div>

        <!-- Right Side: Details panel (1/3 width) -->
        <div class="space-y-6 md:border-l md:border-slate-100 md:pl-10">
            <div>
                <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Duration</h4>
                <p class="text-sm font-semibold text-slate-900"><?php echo htmlspecialchars($program['duration']); ?></p>
            </div>

            <div>
                <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Degree level</h4>
                <p class="text-sm font-semibold text-slate-900"><?php echo htmlspecialchars($program['degree_level']); ?></p>
            </div>

            <div>
                <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Eligibility Criteria</h4>
                <p class="text-xs text-slate-500 font-light leading-relaxed"><?php echo htmlspecialchars($program['eligibility']); ?></p>
            </div>

            <div class="pt-6 border-t border-slate-100">
                <?php if (!empty($program['file_path'])): ?>
                    <a href="<?php echo htmlspecialchars($program['file_path']); ?>" class="flex items-center justify-center gap-2 w-full py-3.5 rounded-xl font-medium text-sm text-white bg-primary hover:bg-primaryHover transition-all shadow-md shadow-primary/10" download>
                        <i class="bi bi-file-earmark-pdf"></i> Download Syllabus PDF
                    </a>
                <?php else: ?>
                    <span class="text-xs text-slate-400 font-light italic">Official brochure PDF upload pending.</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
