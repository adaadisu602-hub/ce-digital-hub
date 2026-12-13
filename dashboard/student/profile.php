<?php
/**
 * Student Profile Page
 */
$page_title = "My Profile";
require_once __DIR__ . '/../../includes/dashboard-header.php';

$success_msg = "";
$error_msg = "";

// Fetch the student's personal info
try {
    $stmt = $pdo->prepare("SELECT u.name, u.email, u.profile_photo, s.roll_no, s.batch, s.semester, s.program, s.phone FROM users u JOIN students s ON u.id = s.user_id WHERE u.id = ? LIMIT 1");
    $stmt->execute([$user_id]);
    $student = $stmt->fetch();
} catch (PDOException $e) {
    $student = null;
}

if (!$student) {
    echo "<div class='text-red-500 text-sm'>Failed to fetch profile details.</div>";
    require_once __DIR__ . '/../../includes/dashboard-footer.php';
    exit;
}

// Handle Form POST updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_name = trim($_POST['name'] ?? '');
    $new_phone = trim($_POST['phone'] ?? '');
    $photo_file = $_FILES['profile_photo'] ?? null;

    if (empty($new_name)) {
        $error_msg = "Display Name cannot be empty.";
    } else {
        try {
            $pdo->beginTransaction();

            $photo_updated = false;
            $photo_path = $student['profile_photo'];

            // 1. Process profile photo upload
            if ($photo_file && $photo_file['error'] === UPLOAD_ERR_OK) {
                $file_tmp = $photo_file['tmp_name'];
                $file_name = basename($photo_file['name']);
                $file_size = $photo_file['size'];
                
                // Whitelist validation
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

                if (!in_array($file_ext, $allowed_extensions)) {
                    throw new Exception("Invalid file extension. Only JPG, JPEG, PNG, and GIF files are allowed.");
                }

                if ($file_size > 5 * 1024 * 1024) { // 5MB limit
                    throw new Exception("File size exceeds 5MB limit.");
                }

                // Verify mime type
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime_type = finfo_file($finfo, $file_tmp);
                finfo_close($finfo);
                
                $allowed_mimes = ['image/jpeg', 'image/png', 'image/gif'];
                if (!in_array($mime_type, $allowed_mimes)) {
                    throw new Exception("File type verification failed. Upload must be a valid image.");
                }

                // Generate randomized filename
                $random_name = bin2hex(random_bytes(16)) . '.' . $file_ext;
                
                // Target folder: Cwd is c:\xampp\htdocs\computerengineer\ce-department-website\dashboard\student\
                // Upload path is ../../uploads/photos/
                $upload_dir = __DIR__ . '/../../uploads/photos/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                $dest_path = $upload_dir . $random_name;
                
                if (move_uploaded_file($file_tmp, $dest_path)) {
                    // Stored path relative to project root
                    $photo_path = '../uploads/photos/' . $random_name;
                    $photo_updated = true;
                    
                    // Insert media upload log
                    $media_stmt = $pdo->prepare("INSERT INTO media (uploader_id, owner_type, file_name, file_path, file_type, mime_type, file_size, status) VALUES (?, 'gallery', ?, ?, 'image', ?, ?, 'approved')");
                    $media_stmt->execute([$user_id, $file_name, $photo_path, $mime_type, $file_size]);
                } else {
                    throw new Exception("Failed to save uploaded image.");
                }
            }

            // 2. Update Database values
            $update_user_stmt = $pdo->prepare("UPDATE users SET name = ?, profile_photo = ? WHERE id = ?");
            $update_user_stmt->execute([$new_name, $photo_path, $user_id]);

            $update_stud_stmt = $pdo->prepare("UPDATE students SET phone = ? WHERE user_id = ?");
            $update_stud_stmt->execute([$new_phone, $user_id]);

            // Create activity audit log
            $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'UPDATE', 'users', ?, 'User updated profile details.')");
            $log_stmt->execute([$user_id, $user_id]);

            $pdo->commit();

            // Reload variables
            $_SESSION['name'] = $new_name;
            $user_name = $new_name;
            $profile_photo = $photo_path;
            
            // Re-fetch student row
            $stmt = $pdo->prepare("SELECT u.name, u.email, u.profile_photo, s.roll_no, s.batch, s.semester, s.program, s.phone FROM users u JOIN students s ON u.id = s.user_id WHERE u.id = ? LIMIT 1");
            $stmt->execute([$user_id]);
            $student = $stmt->fetch();

            $success_msg = "Profile updated successfully.";

        } catch (Exception $e) {
            $pdo->rollBack();
            $error_msg = $e->getMessage();
        }
    }
}
?>

<div class="space-y-8">
    <div>
        <h1 class="text-3xl font-bold tracking-tight text-slate-900">My Profile</h1>
        <p class="text-sm text-slate-500 font-light mt-1">Manage your student details and portal display configurations.</p>
    </div>

    <!-- Alert messages -->
    <?php if (!empty($success_msg)): ?>
        <div class="p-4 rounded-xl text-xs bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-start gap-2.5 max-w-2xl">
            <i class="bi bi-check-circle-fill text-sm"></i>
            <span class="font-light leading-relaxed"><?php echo htmlspecialchars($success_msg); ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($error_msg)): ?>
        <div class="p-4 rounded-xl text-xs bg-red-50 text-red-700 border border-red-200 flex items-start gap-2.5 max-w-2xl">
            <i class="bi bi-exclamation-octagon-fill text-sm"></i>
            <span class="font-light leading-relaxed"><?php echo htmlspecialchars($error_msg); ?></span>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Left details panel (2/3 width) -->
        <div class="lg:col-span-2 bg-white border border-slate-200 rounded-2xl p-8 shadow-sm">
            <h3 class="text-sm font-bold text-slate-800 mb-6 border-b border-slate-100 pb-2">Profile Details</h3>
            
            <form action="profile.php" method="POST" enctype="multipart/form-data" class="space-y-6">
                <!-- Academic details (readonly) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 bg-slate-50 border border-slate-100 p-6 rounded-2xl">
                    <div>
                        <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Roll Number</span>
                        <span class="text-sm font-medium text-slate-800"><?php echo htmlspecialchars($student['roll_no']); ?></span>
                    </div>
                    <div>
                        <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Academic Program</span>
                        <span class="text-sm font-medium text-slate-800"><?php echo htmlspecialchars($student['program']); ?></span>
                    </div>
                    <div class="mt-4 sm:mt-0">
                        <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Semester</span>
                        <span class="text-sm font-medium text-slate-800">Semester <?php echo htmlspecialchars($student['semester']); ?></span>
                    </div>
                    <div class="mt-4 sm:mt-0">
                        <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Batch Period</span>
                        <span class="text-sm font-medium text-slate-800"><?php echo htmlspecialchars($student['batch']); ?></span>
                    </div>
                </div>

                <!-- Editable Fields -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div class="space-y-1">
                        <label for="name" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Display Name</label>
                        <input type="text" name="name" id="name" class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm font-light focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/10 transition-all bg-slate-50" value="<?php echo htmlspecialchars($student['name']); ?>" required>
                    </div>

                    <div class="space-y-1">
                        <label for="email" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Email (Readonly)</label>
                        <input type="email" id="email" class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm font-light text-slate-400 bg-slate-100 cursor-not-allowed focus:outline-none" value="<?php echo htmlspecialchars($student['email']); ?>" readonly>
                    </div>

                    <div class="space-y-1">
                        <label for="phone" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Phone Number</label>
                        <input type="text" name="phone" id="phone" class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm font-light focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/10 transition-all bg-slate-50" value="<?php echo htmlspecialchars($student['phone']); ?>" placeholder="e.g. +1 (555) 123-4567">
                    </div>

                    <div class="space-y-1">
                        <label for="profile_photo" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Change Profile Photo</label>
                        <input type="file" name="profile_photo" id="profile_photo" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-light focus:outline-none focus:border-primary transition-all bg-slate-50" accept="image/*">
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex justify-end">
                    <button type="submit" class="px-6 py-3 rounded-xl text-sm font-medium text-white bg-primary hover:bg-primaryHover transition-all shadow-md shadow-primary/20">
                        Save Profile Updates
                    </button>
                </div>
            </form>
        </div>

        <!-- Right Avatar display (1/3 width) -->
        <div class="bg-white border border-slate-200 rounded-2xl p-8 shadow-sm flex flex-col items-center text-center space-y-6">
            <img src="<?php echo htmlspecialchars($student['profile_photo'] ?? 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=150&q=80'); ?>" alt="Student Avatar" class="w-40 h-40 rounded-2xl object-cover border border-slate-200 shadow-md">
            
            <div class="space-y-1">
                <h4 class="text-base font-bold text-slate-900 leading-snug"><?php echo htmlspecialchars($student['name']); ?></h4>
                <p class="text-xs text-slate-500 font-light"><?php echo htmlspecialchars($student['email']); ?></p>
            </div>
            
            <div class="pt-4 border-t border-slate-100 w-full text-left space-y-2 text-xs text-slate-500 font-light">
                <span class="block">Joined: <strong class="text-slate-700"><?php echo date('M d, Y', strtotime($student['created_at'] ?? 'now')); ?></strong></span>
                <span class="block">Role: <strong class="text-slate-700">Student</strong></span>
            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../../includes/dashboard-footer.php'; ?>
