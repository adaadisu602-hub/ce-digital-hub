<?php
/**
 * Administrator Profile Page
 */
$page_title = "Admin Profile";
require_once __DIR__ . '/../../includes/dashboard-header.php';

// Verify Admin privileges
require_login(['admin']);

$admin_info = null;
try {
    $stmt = $pdo->prepare("
        SELECT id, name, email, role, status, profile_photo, created_at 
        FROM users 
        WHERE id = ? 
        LIMIT 1
    ");
    $stmt->execute([$user_id]);
    $admin_info = $stmt->fetch();
} catch (PDOException $e) {
    // Isolated
}

if (!$admin_info) {
    echo "<div class='text-red-500 text-sm p-6'>Failed to load administrator credentials.</div>";
    require_once __DIR__ . '/../../includes/dashboard-footer.php';
    exit;
}

$success_msg = "";
$error_msg = "";

$action = $_GET['action'] ?? 'view'; // view or edit

// Process profile updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'edit') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $file = $_FILES['avatar'] ?? null;

    if (empty($name) || empty($email)) {
        $error_msg = "Name and Email are required fields.";
    } else {
        try {
            $pdo->beginTransaction();

            $avatar_path = $admin_info['profile_photo'];

            // Handle Profile Image Upload
            if ($file && $file['error'] === UPLOAD_ERR_OK) {
                $file_tmp = $file['tmp_name'];
                $file_name = basename($file['name']);
                $file_size = $file['size'];
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

                $allowed = ['jpg', 'jpeg', 'png', 'gif'];
                if (!in_array($file_ext, $allowed)) {
                    throw new Exception("Only image files (JPG, JPEG, PNG, GIF) are allowed for profile photos.");
                }

                if ($file_size > 2 * 1024 * 1024) {
                    throw new Exception("Profile photo size exceeds maximum limit of 2MB.");
                }

                // Verify Mime Type
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime_type = finfo_file($finfo, $file_tmp);
                finfo_close($finfo);

                if (strpos($mime_type, 'image/') !== 0) {
                    throw new Exception("Invalid image content type.");
                }

                $random_name = bin2hex(random_bytes(16)) . '.' . $file_ext;
                $upload_dir = __DIR__ . '/../../uploads/photos/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                if (move_uploaded_file($file_tmp, $upload_dir . $random_name)) {
                    $avatar_path = '../uploads/photos/' . $random_name;

                    // Optionally delete old photo if not external Unsplash URL
                    if (strpos($admin_info['profile_photo'], '../uploads/') === 0) {
                        $old_full = __DIR__ . '/../../' . str_replace('../', '', $admin_info['profile_photo']);
                        if (file_exists($old_full)) {
                            unlink($old_full);
                        }
                    }
                } else {
                    throw new Exception("Failed to save profile photo file.");
                }
            }

            // Update Users table
            $upd_user = $pdo->prepare("UPDATE users SET name = ?, email = ?, profile_photo = ? WHERE id = ?");
            $upd_user->execute([$name, $email, $avatar_path, $user_id]);

            // Update Session Name/Photo immediately so topbar updates
            $_SESSION['name'] = $name;

            // Log activity
            $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'UPDATE', 'users', ?, 'Administrator updated profile details')");
            $log_stmt->execute([$user_id, $user_id]);

            $pdo->commit();
            $success_msg = "Profile updated successfully.";

            // Reload page to fetch updated details
            header("Location: profile.php?success=1");
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            $error_msg = $e->getMessage();
        }
    }
}

if (isset($_GET['success']) && $_GET['success'] == 1) {
    $success_msg = "Profile updated successfully.";
}
?>

<div class="space-y-8 max-w-2xl">
    <div>
        <h1 class="text-3xl font-bold tracking-tight text-slate-900">Administrator Profile</h1>
        <p class="text-sm text-slate-500 font-light mt-1">Manage system admin details and upload profile photos.</p>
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

    <!-- VIEW PROFILE TAB -->
    <?php if ($action === 'view'): ?>
        <div class="bg-white border border-slate-200 rounded-2xl p-8 shadow-sm flex flex-col sm:flex-row gap-8">
            <!-- Profile avatar column -->
            <div class="flex flex-col items-center text-center space-y-4 sm:border-r sm:border-slate-100 sm:pr-8 shrink-0">
                <img src="<?php echo htmlspecialchars($admin_info['profile_photo']); ?>" alt="Admin Photo" class="w-32 h-32 rounded-2xl object-cover border-4 border-slate-100 shadow-md bg-slate-50">
                <div>
                    <h3 class="font-bold text-slate-800 text-lg"><?php echo htmlspecialchars($admin_info['name']); ?></h3>
                    <span class="px-2 py-0.5 rounded bg-rose-50 text-[10px] text-rose-700 border border-rose-100 font-bold uppercase tracking-wider mt-1.5 inline-block">
                        <?php echo htmlspecialchars($admin_info['role']); ?>
                    </span>
                </div>
            </div>

            <!-- Profile Details column -->
            <div class="flex-grow space-y-6">
                <div class="flex justify-between items-center border-b border-slate-100 pb-3">
                    <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Account details</h4>
                    <a href="profile.php?action=edit" class="px-3.5 py-1.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-[10px] font-semibold flex items-center gap-1.5 transition-all">
                        <i class="bi bi-pencil-square"></i>Edit Info
                    </a>
                </div>

                <div class="grid grid-cols-1 gap-4 text-xs leading-relaxed">
                    <div class="space-y-1">
                        <span class="text-slate-400 block font-light">Email Address</span>
                        <strong class="text-slate-800 font-semibold"><?php echo htmlspecialchars($admin_info['email']); ?></strong>
                    </div>

                    <div class="space-y-1">
                        <span class="text-slate-400 block font-light">System Status</span>
                        <strong class="text-emerald-600 font-bold uppercase"><?php echo htmlspecialchars($admin_info['status']); ?></strong>
                    </div>

                    <div class="space-y-1">
                        <span class="text-slate-400 block font-light">Account Created At</span>
                        <strong class="text-slate-650 font-semibold font-mono"><?php echo date('Y-m-d H:i:s', strtotime($admin_info['created_at'])); ?></strong>
                    </div>
                </div>
            </div>
        </div>

    <!-- EDIT PROFILE TAB -->
    <?php elseif ($action === 'edit'): ?>
        <div class="bg-white border border-slate-200 rounded-2xl p-8 shadow-sm">
            <h3 class="text-sm font-bold text-slate-800 mb-6 border-b border-slate-100 pb-2">Edit Account credentials</h3>

            <form action="profile.php?action=edit" method="POST" enctype="multipart/form-data" class="space-y-6">
                <div class="space-y-4">
                    <div class="space-y-1">
                        <label for="name" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Full Name</label>
                        <input type="text" name="name" id="name" class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-xs bg-slate-50" value="<?php echo htmlspecialchars($admin_info['name']); ?>" required>
                    </div>

                    <div class="space-y-1">
                        <label for="email" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Email Address</label>
                        <input type="email" name="email" id="email" class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-xs bg-slate-50" value="<?php echo htmlspecialchars($admin_info['email']); ?>" required>
                    </div>

                    <div class="space-y-1">
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Profile Photo Avatar (JPG / PNG max 2MB)</label>
                        <input type="file" name="avatar" class="w-full text-xs border border-slate-200 rounded-xl p-2 bg-slate-50" accept="image/*">
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex gap-2 justify-end">
                    <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-semibold text-white bg-primary hover:bg-primaryHover transition-all shadow-sm">
                        Save Profiles
                    </button>
                    <a href="profile.php" class="px-4 py-2.5 rounded-xl text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 transition-all text-center">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/dashboard-footer.php'; ?>
