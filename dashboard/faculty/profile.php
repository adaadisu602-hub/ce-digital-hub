<?php
/**
 * Faculty Personal Profile Page
 */
$page_title = "My Profile";
require_once __DIR__ . '/../../includes/dashboard-header.php';

// Fetch Faculty ID
$faculty_info = null;
try {
    $stmt = $pdo->prepare("
        SELECT f.*, u.name, u.email, u.profile_photo 
        FROM faculty f 
        JOIN users u ON f.user_id = u.id 
        WHERE u.id = ? 
        LIMIT 1
    ");
    $stmt->execute([$user_id]);
    $faculty_info = $stmt->fetch();
} catch (PDOException $e) {
    // Isolated
}

if (!$faculty_info) {
    echo "<div class='text-red-500 text-sm p-6'>Failed to load profile details.</div>";
    require_once __DIR__ . '/../../includes/dashboard-footer.php';
    exit;
}

$success_msg = "";
$error_msg = "";

$action = $_GET['action'] ?? 'view'; // view or edit

// Process profile updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'edit') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $specialization = trim($_POST['specialization'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $file = $_FILES['avatar'] ?? null;

    if (empty($name)) {
        $error_msg = "Display Name cannot be empty.";
    } else {
        try {
            $pdo->beginTransaction();

            $avatar_path = $faculty_info['profile_photo'];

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
                    if (strpos($faculty_info['profile_photo'], '../uploads/') === 0) {
                        $old_full = __DIR__ . '/../../' . str_replace('../', '', $faculty_info['profile_photo']);
                        if (file_exists($old_full)) {
                            unlink($old_full);
                        }
                    }
                } else {
                    throw new Exception("Failed to save profile photo file.");
                }
            }

            // Update Users table
            $upd_user = $pdo->prepare("UPDATE users SET name = ?, profile_photo = ? WHERE id = ?");
            $upd_user->execute([$name, $avatar_path, $user_id]);

            // Update Faculty table
            $upd_fac = $pdo->prepare("UPDATE faculty SET phone = ?, specialization = ?, bio = ? WHERE user_id = ?");
            $upd_fac->execute([$phone, $specialization, $bio, $user_id]);

            // Update Session Name/Photo immediately so topbar updates
            $_SESSION['name'] = $name;

            // Log activity
            $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'UPDATE', 'users', ?, 'Faculty updated profile credentials')");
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

<div class="space-y-8 max-w-4xl">
    <div>
        <h1 class="text-3xl font-bold tracking-tight text-slate-900">Faculty Profile</h1>
        <p class="text-sm text-slate-500 font-light mt-1">Manage your public directory details, upload photo avatars, and edit biography credentials.</p>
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
        <div class="bg-white border border-slate-200 rounded-2xl p-8 shadow-sm flex flex-col md:flex-row gap-8">
            <!-- Profile avatar column -->
            <div class="flex flex-col items-center text-center space-y-4 md:border-r md:border-slate-100 md:pr-8 shrink-0">
                <img src="<?php echo htmlspecialchars($faculty_info['profile_photo']); ?>" alt="Faculty Photo" class="w-36 h-36 rounded-2xl object-cover border-4 border-slate-100 shadow-md bg-slate-50">
                <div>
                    <h3 class="font-bold text-slate-800 text-lg"><?php echo htmlspecialchars($faculty_info['name']); ?></h3>
                    <span class="px-2 py-0.5 rounded bg-emerald-50 text-[10px] text-emerald-700 border border-emerald-100 font-bold uppercase tracking-wider mt-1.5 inline-block">
                        <?php echo htmlspecialchars($faculty_info['designation']); ?>
                    </span>
                </div>
            </div>

            <!-- Profile Details column -->
            <div class="flex-grow space-y-6">
                <div class="flex justify-between items-center border-b border-slate-100 pb-3">
                    <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Directory Details</h4>
                    <a href="profile.php?action=edit" class="px-3.5 py-1.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-[10px] font-semibold flex items-center gap-1.5 transition-all">
                        <i class="bi bi-pencil-square"></i>Edit Info
                    </a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-xs leading-relaxed">
                    <div class="space-y-1">
                        <span class="text-slate-400 block font-light">Email Address</span>
                        <strong class="text-slate-800 font-semibold"><?php echo htmlspecialchars($faculty_info['email']); ?></strong>
                    </div>

                    <div class="space-y-1">
                        <span class="text-slate-400 block font-light">Phone Number</span>
                        <strong class="text-slate-800 font-semibold"><?php echo htmlspecialchars($faculty_info['phone'] ?: 'Not Configured'); ?></strong>
                    </div>

                    <div class="space-y-1">
                        <span class="text-slate-400 block font-light">Department</span>
                        <strong class="text-slate-800 font-semibold"><?php echo htmlspecialchars($faculty_info['department'] ?: 'Computer Engineering'); ?></strong>
                    </div>

                    <div class="space-y-1 sm:col-span-2">
                        <span class="text-slate-400 block font-light">Specialization Area</span>
                        <strong class="text-slate-800 font-semibold"><?php echo htmlspecialchars($faculty_info['specialization'] ?: 'Not Specified'); ?></strong>
                    </div>

                    <div class="space-y-1 sm:col-span-2">
                        <span class="text-slate-400 block font-light">Biography Message</span>
                        <p class="text-slate-600 font-light whitespace-pre-line bg-slate-50 p-4 rounded-xl border border-slate-100"><?php echo htmlspecialchars($faculty_info['bio'] ?: 'No biography written.'); ?></p>
                    </div>
                </div>
            </div>
        </div>

    <!-- EDIT PROFILE TAB -->
    <?php elseif ($action === 'edit'): ?>
        <div class="bg-white border border-slate-200 rounded-2xl p-8 shadow-sm">
            <h3 class="text-sm font-bold text-slate-800 mb-6 border-b border-slate-100 pb-2">Edit Account credentials</h3>
            
            <form action="profile.php?action=edit" method="POST" enctype="multipart/form-data" class="space-y-6">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div class="space-y-1">
                        <label for="name" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Display Name</label>
                        <input type="text" name="name" id="name" class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-xs bg-slate-50" value="<?php echo htmlspecialchars($faculty_info['name']); ?>" required>
                    </div>

                    <div class="space-y-1">
                        <label for="phone" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Phone Number</label>
                        <input type="text" name="phone" id="phone" class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-xs bg-slate-50" value="<?php echo htmlspecialchars($faculty_info['phone']); ?>">
                    </div>

                    <div class="sm:col-span-2 space-y-1">
                        <label for="specialization" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Specialization Area</label>
                        <input type="text" name="specialization" id="specialization" class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-xs bg-slate-50" value="<?php echo htmlspecialchars($faculty_info['specialization']); ?>">
                    </div>

                    <div class="sm:col-span-2 space-y-1">
                        <label for="bio" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Biography Outline</label>
                        <textarea name="bio" id="bio" rows="5" class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-xs bg-slate-50"><?php echo htmlspecialchars($faculty_info['bio']); ?></textarea>
                    </div>

                    <div class="sm:col-span-2 space-y-1">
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
