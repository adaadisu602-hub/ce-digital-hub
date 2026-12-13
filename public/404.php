<?php
/**
 * Friendly 404 - Page Not Found
 */
$page_title = "404 - Page Not Found";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="max-w-md mx-auto py-24 px-4 text-center space-y-6">
    <div class="relative inline-block">
        <span class="text-9xl font-extrabold text-indigo-50 leading-none">404</span>
        <div class="absolute inset-0 flex items-center justify-center">
            <i class="bi bi-exclamation-circle text-5xl text-primary animate-bounce"></i>
        </div>
    </div>

    <div class="space-y-2">
        <h2 class="text-2xl font-bold text-slate-800 font-sans">Page Not Found</h2>
        <p class="text-sm text-slate-500 font-light leading-relaxed max-w-sm mx-auto">
            The page you are looking for might have been removed, had its name changed, or is temporarily unavailable.
        </p>
    </div>

    <div class="pt-4">
        <a href="index.php" class="inline-block px-6 py-3 rounded-xl text-sm font-semibold text-white bg-primary hover:bg-primaryHover transition-all shadow-md shadow-primary/20">
            Back to Homepage
        </a>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
