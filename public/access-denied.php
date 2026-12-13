<?php
/**
 * 403 Forbidden - Access Denied Page
 */
require_once __DIR__ . '/../includes/auth.php';

$user_role = $_SESSION['role'] ?? '';
$dashboard_link = '../public/index.php'; // Default fallback

if ($user_role === 'admin') {
    $dashboard_link = '../dashboard/admin/dashboard.php';
} elseif ($user_role === 'faculty') {
    $dashboard_link = '../dashboard/faculty/dashboard.php';
} elseif ($user_role === 'student') {
    $dashboard_link = '../dashboard/student/dashboard.php';
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Access Denied | Computer Engineering Department</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#4F46E5',
                        primaryHover: '#4338CA',
                        danger: '#EF4444'
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <!-- Google Fonts: Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="h-full flex flex-col justify-center items-center px-4 sm:px-6 lg:px-8">
    
    <div class="max-w-md w-full bg-white border border-slate-200 p-8 sm:p-10 rounded-2xl shadow-sm text-center space-y-6">
        <!-- Shield Warning Icon -->
        <div class="w-16 h-16 rounded-2xl bg-rose-50 text-danger flex items-center justify-center text-3xl mx-auto shadow-sm shadow-rose-100">
            <i class="bi bi-shield-lock-fill"></i>
        </div>

        <!-- Text copy -->
        <div class="space-y-2">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">403 - Access Denied</h1>
            <p class="text-sm text-slate-500 font-light leading-relaxed">
                You do not have administrative authorization to view this section of the portal directory.
            </p>
        </div>

        <!-- Actions -->
        <div class="pt-4 border-t border-slate-100 flex flex-col sm:flex-row gap-4">
            <a href="<?php echo htmlspecialchars($dashboard_link); ?>" class="flex-grow text-center py-2.5 px-4 rounded-xl text-sm font-medium text-white bg-primary hover:bg-primaryHover transition-all shadow-sm">
                Go to Portal
            </a>
            <a href="../public/index.php" class="flex-grow text-center py-2.5 px-4 rounded-xl text-sm font-medium text-slate-700 bg-slate-100 hover:bg-slate-200 transition-all">
                Main Website
            </a>
        </div>
    </div>

</body>
</html>
