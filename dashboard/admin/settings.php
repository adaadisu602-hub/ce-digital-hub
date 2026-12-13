<?php
/**
 * Admin System Settings Configurator
 */
$page_title = "Global Settings";
require_once __DIR__ . '/../../includes/dashboard-header.php';

// Verify Admin privileges
require_login(['admin']);

$success_msg = "";
$error_msg = "";

// 1. Dynamic Settings DB Self-Installation
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
        setting_key VARCHAR(100) PRIMARY KEY,
        setting_value TEXT NOT NULL
    ) ENGINE=InnoDB;");

    // Seed defaults
    $defaults = [
        'banner_text' => 'Welcome to the Computer Engineering Department portal',
        'theme_accent_color' => '#4F46E5',
        'facebook_url' => 'https://facebook.com',
        'twitter_url' => 'https://twitter.com',
        'linkedin_url' => 'https://linkedin.com'
    ];
    foreach ($defaults as $k => $v) {
        $stmt = $pdo->prepare("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES (?, ?)");
        $stmt->execute([$k, $v]);
    }
} catch (PDOException $e) {
    $error_msg = "Database settings table initialization failed.";
}

// 2. Process Configuration changes
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $banner_text = trim($_POST['banner_text'] ?? '');
    $theme_color = trim($_POST['theme_accent_color'] ?? '#4F46E5');
    $fb = trim($_POST['facebook_url'] ?? '');
    $tw = trim($_POST['twitter_url'] ?? '');
    $li = trim($_POST['linkedin_url'] ?? '');

    try {
        $pdo->beginTransaction();

        $upd = $pdo->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?");
        
        $upd->execute([$banner_text, 'banner_text']);
        $upd->execute([$theme_color, 'theme_accent_color']);
        $upd->execute([$fb, 'facebook_url']);
        $upd->execute([$tw, 'twitter_url']);
        $upd->execute([$li, 'linkedin_url']);

        // Log activity
        $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'UPDATE', 'settings', 0, 'Admin updated global department portal settings')");
        $log_stmt->execute([$user_id]);

        $pdo->commit();
        $success_msg = "Global settings saved successfully.";

    } catch (PDOException $e) {
        $pdo->rollBack();
        $error_msg = "Failed to write portal configurations to database.";
    }
}

// 3. Fetch Settings
$settings = [];
try {
    $rows = $pdo->query("SELECT * FROM settings")->fetchAll();
    foreach ($rows as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
} catch (PDOException $e) {
    // Isolated
}
?>

<div class="space-y-8 max-w-2xl">
    <div>
        <h1 class="text-3xl font-bold tracking-tight text-slate-900">Portal Settings</h1>
        <p class="text-sm text-slate-500 font-light mt-1">Configure global announcement banner alerts, branding accents, and official social media hyperlinks.</p>
    </div>

    <!-- Alerts -->
    <?php if (!empty($success_msg)): ?>
        <div class="p-4 rounded-xl text-xs bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-start gap-2.5">
            <i class="bi bi-check-circle-fill text-sm"></i>
            <span class="font-light leading-relaxed"><?php echo htmlspecialchars($success_msg); ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($error_msg)): ?>
        <div class="p-4 rounded-xl text-xs bg-red-50 text-red-700 border border-red-200 flex items-start gap-2.5">
            <i class="bi bi-exclamation-octagon-fill text-sm"></i>
            <span class="font-light leading-relaxed"><?php echo htmlspecialchars($error_msg); ?></span>
        </div>
    <?php endif; ?>

    <!-- Config Form Panel -->
    <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
        <form action="settings.php" method="POST" class="space-y-6">
            
            <!-- Banner announcement -->
            <div class="space-y-1.5">
                <label for="banner_text" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Global Header Banner Text</label>
                <input type="text" name="banner_text" id="banner_text" class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-xs bg-slate-50 focus:outline-none" value="<?php echo htmlspecialchars($settings['banner_text'] ?? ''); ?>" placeholder="System alert banner message text">
                <span class="text-[10px] text-slate-400 font-light">Shown at the top header area of public department pages.</span>
            </div>

            <!-- Accent color -->
            <div class="space-y-1.5">
                <label for="theme_accent_color" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Theme Branding Accent Color</label>
                <div class="flex gap-4 items-center">
                    <input type="color" name="theme_accent_color" id="theme_accent_color" class="w-12 h-10 border border-slate-200 rounded-xl cursor-pointer p-0.5 bg-slate-50" value="<?php echo htmlspecialchars($settings['theme_accent_color'] ?? '#4F46E5'); ?>">
                    <span class="text-xs font-mono text-slate-600"><?php echo htmlspecialchars($settings['theme_accent_color'] ?? '#4F46E5'); ?></span>
                </div>
                <span class="text-[10px] text-slate-400 font-light">Customizes focus outlines, badges, and button primary branding.</span>
            </div>

            <!-- Social URLs -->
            <div class="space-y-4 pt-4 border-t border-slate-100">
                <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider mb-2">Social Network Hyperlinks</h3>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1">
                        <label for="facebook_url" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Facebook URL</label>
                        <input type="url" name="facebook_url" id="facebook_url" class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-xs bg-slate-50 focus:outline-none" value="<?php echo htmlspecialchars($settings['facebook_url'] ?? ''); ?>">
                    </div>

                    <div class="space-y-1">
                        <label for="twitter_url" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Twitter URL</label>
                        <input type="url" name="twitter_url" id="twitter_url" class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-xs bg-slate-50 focus:outline-none" value="<?php echo htmlspecialchars($settings['twitter_url'] ?? ''); ?>">
                    </div>

                    <div class="space-y-1 sm:col-span-2">
                        <label for="linkedin_url" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">LinkedIn URL</label>
                        <input type="url" name="linkedin_url" id="linkedin_url" class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-xs bg-slate-50 focus:outline-none" value="<?php echo htmlspecialchars($settings['linkedin_url'] ?? ''); ?>">
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex justify-end">
                <button type="submit" class="px-6 py-2.5 rounded-xl text-xs font-semibold text-white bg-primary hover:bg-primaryHover transition-all shadow-sm">
                    Save Configurations
                </button>
            </div>

        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/dashboard-footer.php'; ?>
