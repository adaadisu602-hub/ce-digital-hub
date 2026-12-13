<?php
/**
 * Student Personal Memories Library
 */
$page_title = "My Memories";
require_once __DIR__ . '/../../includes/dashboard-header.php';

$success_msg = "";
$error_msg = "";

// 1. Handle Edit form values fetch
$edit_mode = false;
$edit_item = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    try {
        $stmt = $pdo->prepare("SELECT * FROM media WHERE id = ? AND uploader_id = ? AND owner_type = 'student_memory' LIMIT 1");
        $stmt->execute([$edit_id, $user_id]);
        $edit_item = $stmt->fetch();
        if ($edit_item) {
            $edit_mode = true;
        }
    } catch (PDOException $e) {
        // Isolated
    }
}

// 2. Handle POST Updates (Create, Edit, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Action: DELETE
    if (isset($_POST['action']) && $_POST['action'] === 'delete') {
        $delete_id = (int)$_POST['delete_id'];
        try {
            $pdo->beginTransaction();
            // Fetch file details first to remove from disk
            $stmt = $pdo->prepare("SELECT file_path FROM media WHERE id = ? AND uploader_id = ? AND owner_type = 'student_memory' LIMIT 1");
            $stmt->execute([$delete_id, $user_id]);
            $media = $stmt->fetch();

            if ($media) {
                // Delete file from disk
                // file_path is stored as e.g. ../uploads/photos/filename.ext
                // We resolve this from active folder location
                $full_path = __DIR__ . '/../../' . str_replace('../', '', $media['file_path']);
                if (file_exists($full_path)) {
                    unlink($full_path);
                }

                // Delete from DB
                $del_stmt = $pdo->prepare("DELETE FROM media WHERE id = ?");
                $del_stmt->execute([$delete_id]);

                // Log activity
                $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'DELETE', 'media', ?, 'Student deleted a memory file.')");
                $log_stmt->execute([$user_id, $delete_id]);

                $pdo->commit();
                $success_msg = "Memory deleted successfully.";
            } else {
                throw new Exception("Media item not found or unauthorized.");
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $error_msg = $e->getMessage();
        }
    }
    
    // Action: EDIT UPDATE
    elseif (isset($_POST['action']) && $_POST['action'] === 'edit_update') {
        $update_id = (int)$_POST['update_id'];
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $tags = trim($_POST['tags'] ?? '');

        try {
            $stmt = $pdo->prepare("UPDATE media SET title = ?, description = ?, tags = ? WHERE id = ? AND uploader_id = ? AND owner_type = 'student_memory'");
            $stmt->execute([$title, $description, $tags, $update_id, $user_id]);

            $success_msg = "Memory details updated successfully.";
            $edit_mode = false;
        } catch (PDOException $e) {
            $error_msg = "Failed to update memory details.";
        }
    }

    // Action: UPLOAD NEW MEMORY
    elseif (isset($_POST['action']) && $_POST['action'] === 'upload') {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $tags = trim($_POST['tags'] ?? '');
        $file = $_FILES['memory_file'] ?? null;

        if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
            $error_msg = "Please select a valid file to upload.";
        } elseif (empty($title)) {
            $error_msg = "Please enter a title for your memory.";
        } else {
            try {
                $pdo->beginTransaction();

                $file_tmp = $file['tmp_name'];
                $orig_name = basename($file['name']);
                $file_size = $file['size'];
                $file_ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));

                // Whitelists & size limits
                $allowed_photo = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'heic', 'heif', 'bmp', 'tiff', 'tif', 'svg'];
                $allowed_video = ['mp4', 'mov', 'avi', 'mkv', 'webm', 'flv', 'wmv', '3gp'];
                $allowed_doc = ['pdf', 'zip', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'rar', '7z'];

                $file_type = '';
                $max_size = 10 * 1024 * 1024; // Default 10MB

                if (in_array($file_ext, $allowed_photo)) {
                    $file_type = 'image';
                    $max_size = 10 * 1024 * 1024; // 10MB limit
                } elseif (in_array($file_ext, $allowed_video)) {
                    $file_type = 'video';
                    $max_size = 100 * 1024 * 1024; // 100MB limit
                } elseif (in_array($file_ext, $allowed_doc)) {
                    $file_type = 'document';
                    $max_size = 20 * 1024 * 1024; // 20MB limit
                } else {
                    throw new Exception("Unsupported file format. Allowed: JPG, PNG, GIF, WEBP, MP4, MOV, MKV, PDF, DOC, DOCX, XLSX, PPTX, ZIP and more.");
                }

                if ($file_size > $max_size) {
                    $size_label = $file_type === 'video' ? '100MB' : ($file_type === 'document' ? '20MB' : '10MB');
                    throw new Exception("File exceeds maximum allowed size limit of " . $size_label);
                }

                // Verify Mime Type
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime_type = finfo_file($finfo, $file_tmp);
                finfo_close($finfo);

                // Target folder
                $sub_folder = 'photos';
                if ($file_type === 'video') $sub_folder = 'videos';
                if ($file_type === 'document') $sub_folder = 'documents';

                $upload_dir = __DIR__ . '/../../uploads/' . $sub_folder . '/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                // Generate randomized filename
                $random_name = bin2hex(random_bytes(16)) . '.' . $file_ext;
                $dest_path = $upload_dir . $random_name;

                if (move_uploaded_file($file_tmp, $dest_path)) {
                    $relative_path = '../uploads/' . $sub_folder . '/' . $random_name;

                    // Insert into media
                    $stmt = $pdo->prepare("
                        INSERT INTO media (uploader_id, owner_type, file_name, file_path, file_type, mime_type, file_size, title, description, tags, status) 
                        VALUES (?, 'student_memory', ?, ?, ?, ?, ?, ?, ?, ?, 'approved')
                    ");
                    $stmt->execute([$user_id, $orig_name, $relative_path, $file_type, $mime_type, $file_size, $title, $description, $tags]);
                    
                    $media_id = $pdo->lastInsertId();

                    // Log activity
                    $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'INSERT', 'media', ?, 'Student uploaded a memory file.')");
                    $log_stmt->execute([$user_id, $media_id]);

                    $pdo->commit();
                    $success_msg = "New memory uploaded successfully.";
                } else {
                    throw new Exception("Failed to write memory file to storage.");
                }

            } catch (Exception $e) {
                $pdo->rollBack();
                $error_msg = $e->getMessage();
            }
        }
    }
}

// Fetch only this student's memories
$memories = [];
try {
    $stmt = $pdo->prepare("SELECT id, title, description, tags, file_path, file_type, file_name, created_at FROM media WHERE owner_type = 'student_memory' AND uploader_id = ? ORDER BY id DESC");
    $stmt->execute([$user_id]);
    $memories = $stmt->fetchAll();
} catch (PDOException $e) {
    // Isolated
}
?>

<div class="space-y-8">
    <div>
        <h1 class="text-3xl font-bold tracking-tight text-slate-900">My Memories</h1>
        <p class="text-sm text-slate-500 font-light mt-1">Capture, update, and manage your student highlights, photos, and project documents.</p>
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

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Left: Upload Form / Edit Form (1/3 width) -->
        <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm h-fit">
            <?php if ($edit_mode): ?>
                <h3 class="text-sm font-bold text-slate-800 mb-4 border-b border-slate-100 pb-2">Edit Memory Details</h3>
                <form action="memories.php" method="POST" class="space-y-4">
                    <input type="hidden" name="action" value="edit_update">
                    <input type="hidden" name="update_id" value="<?php echo $edit_item['id']; ?>">
                    
                    <div class="space-y-1">
                        <label for="title" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Title</label>
                        <input type="text" name="title" id="title" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" value="<?php echo htmlspecialchars($edit_item['title']); ?>" required>
                    </div>

                    <div class="space-y-1">
                        <label for="description" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Description</label>
                        <textarea name="description" id="description" rows="3" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50"><?php echo htmlspecialchars($edit_item['description']); ?></textarea>
                    </div>

                    <div class="space-y-1">
                        <label for="tags" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Tags (comma separated)</label>
                        <input type="text" name="tags" id="tags" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" value="<?php echo htmlspecialchars($edit_item['tags']); ?>" placeholder="e.g. project, lab, sports">
                    </div>

                    <div class="pt-2 flex gap-2">
                        <button type="submit" class="flex-grow py-2.5 rounded-xl text-xs font-semibold text-white bg-primary hover:bg-primaryHover transition-all shadow-sm">Save Changes</button>
                        <a href="memories.php" class="px-4 py-2.5 rounded-xl text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 transition-all text-center">Cancel</a>
                    </div>
                </form>
            <?php else: ?>
                <h3 class="text-sm font-bold text-slate-800 mb-4 border-b border-slate-100 pb-2">Add New Memory</h3>
                <form action="memories.php" method="POST" enctype="multipart/form-data" class="space-y-4">
                    <input type="hidden" name="action" value="upload">
                    
                    <div class="space-y-1">
                        <label for="title" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Title</label>
                        <input type="text" name="title" id="title" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" placeholder="Memory Title" required>
                    </div>

                    <div class="space-y-1">
                        <label for="description" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Description</label>
                        <textarea name="description" id="description" rows="3" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" placeholder="Optional details..."></textarea>
                    </div>

                    <div class="space-y-1">
                        <label for="tags" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Tags (comma separated)</label>
                        <input type="text" name="tags" id="tags" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" placeholder="e.g. hackathon, 2026, friends">
                    </div>

                    <div class="space-y-1">
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Choose File</label>
                        <input type="file" name="memory_file" class="w-full text-xs border border-slate-200 rounded-xl p-2 bg-slate-50" accept="image/*,video/*,.pdf,.zip,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.rar,.7z" required>
                    </div>

                    <button type="submit" class="w-full py-2.5 rounded-xl text-xs font-semibold text-white bg-primary hover:bg-primaryHover transition-all shadow-sm">
                        Upload to Gallery
                    </button>
                </form>
                <div class="text-[9px] text-slate-400 leading-normal mt-2">
                    Accepts: Images JPG/PNG/WEBP/GIF/HEIC (10MB), Videos MP4/MOV/MKV (100MB), Documents PDF/DOC/XLSX/PPT/ZIP (20MB).
                </div>
            <?php endif; ?>
        </div>

        <!-- Right: Grid Gallery (2/3 width) -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
                <h3 class="text-sm font-bold text-slate-800 mb-6 border-b border-slate-100 pb-2">My Uploaded Highlights</h3>
                
                <?php if (empty($memories)): ?>
                    <p class="text-xs text-slate-400 text-center py-8">Your gallery is empty. Upload your first memory on the left.</p>
                <?php else: ?>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <?php foreach ($memories as $item): ?>
                            <div class="bg-slate-50 border border-slate-200 rounded-2xl overflow-hidden flex flex-col justify-between shadow-sm hover:shadow-md transition-all">
                                
                                <!-- File Preview click opens lightbox -->
                                <div class="cursor-pointer relative aspect-video bg-slate-900 group" onclick="openLightbox('<?php echo htmlspecialchars($item['file_path']); ?>', '<?php echo $item['file_type']; ?>')">
                                    <?php if ($item['file_type'] === 'image'): ?>
                                        <img src="<?php echo htmlspecialchars($item['file_path']); ?>" alt="Preview" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                    <?php elseif ($item['file_type'] === 'video'): ?>
                                        <div class="w-full h-full flex items-center justify-center text-white">
                                            <i class="bi bi-play-circle text-4xl"></i>
                                            <span class="text-[10px] absolute bottom-2 left-2 bg-black/60 px-1.5 py-0.5 rounded font-mono">VIDEO</span>
                                        </div>
                                    <?php else: ?>
                                        <div class="w-full h-full flex flex-col items-center justify-center text-slate-400">
                                            <i class="bi bi-file-earmark-text text-4xl text-primary"></i>
                                            <span class="text-[9px] uppercase font-bold tracking-wider mt-1 text-slate-500">Document File</span>
                                        </div>
                                    <?php endif; ?>
                                    <div class="absolute inset-0 bg-black/30 opacity-0 group-hover:opacity-100 flex items-center justify-center text-white text-xs font-semibold transition-opacity">
                                        <i class="bi bi-zoom-in mr-1"></i>Preview
                                    </div>
                                </div>

                                <!-- Text content -->
                                <div class="p-4 flex-grow flex flex-col justify-between space-y-3 bg-white">
                                    <div class="space-y-1.5">
                                        <h4 class="text-xs font-bold text-slate-800 leading-snug"><?php echo htmlspecialchars($item['title']); ?></h4>
                                        <?php if (!empty($item['description'])): ?>
                                            <p class="text-[11px] text-slate-500 font-light leading-relaxed"><?php echo htmlspecialchars($item['description']); ?></p>
                                        <?php endif; ?>
                                        
                                        <!-- Tags -->
                                        <?php if (!empty($item['tags'])): ?>
                                            <div class="flex flex-wrap gap-1 pt-1">
                                                <?php foreach (explode(',', $item['tags']) as $tag): ?>
                                                    <span class="text-[9px] px-1.5 py-0.5 rounded bg-indigo-50 text-primary font-medium">#<?php echo htmlspecialchars(trim($tag)); ?></span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-[10px]">
                                        <span class="text-slate-400"><?php echo date('M d, Y', strtotime($item['created_at'])); ?></span>
                                        
                                        <!-- Actions -->
                                        <div class="flex gap-2.5">
                                            <a href="memories.php?edit=<?php echo $item['id']; ?>" class="text-primary hover:underline font-semibold"><i class="bi bi-pencil mr-1"></i>Edit</a>
                                            
                                            <form action="memories.php" method="POST" onsubmit="return confirm('Delete this memory permanently?');" class="inline">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="delete_id" value="<?php echo $item['id']; ?>">
                                                <button type="submit" class="text-rose-500 hover:underline font-semibold"><i class="bi bi-trash mr-1"></i>Delete</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

<!-- Dynamic Media Lightbox -->
<div id="lightbox-modal" class="fixed inset-0 bg-slate-950/90 z-50 hidden flex items-center justify-center p-4" onclick="closeLightbox()">
    <button onclick="closeLightbox()" class="absolute top-6 right-6 text-white hover:text-slate-300 text-3xl font-bold focus:outline-none">&times;</button>
    <div id="lightbox-content" class="max-w-4xl max-h-[85vh] flex justify-center items-center" onclick="event.stopPropagation()"></div>
</div>

<script>
    function openLightbox(src, type) {
        const modal = document.getElementById('lightbox-modal');
        const content = document.getElementById('lightbox-content');
        content.innerHTML = '';
        
        if (type === 'image') {
            content.innerHTML = `<img src="${src}" class="max-w-full max-h-[80vh] rounded-xl shadow-2xl object-contain">`;
        } else if (type === 'video') {
            content.innerHTML = `<video src="${src}" controls class="max-w-full max-h-[80vh] rounded-xl shadow-2xl" autoplay></video>`;
        } else {
            content.innerHTML = `
                <div class="bg-white p-10 rounded-2xl text-center space-y-4 max-w-sm">
                    <i class="bi bi-file-earmark-pdf-fill text-5xl text-rose-500"></i>
                    <h4 class="text-sm font-bold text-slate-800">Document Highlight</h4>
                    <p class="text-xs text-slate-500 font-light">Direct browser downloads are supported for this file.</p>
                    <a href="${src}" class="inline-block w-full py-2 bg-primary hover:bg-primaryHover text-white text-xs font-semibold rounded-xl" download>
                        Download File
                    </a>
                </div>
            `;
        }
        modal.classList.remove('hidden');
    }

    function closeLightbox() {
        document.getElementById('lightbox-modal').classList.add('hidden');
        // Stop playing video on close
        const content = document.getElementById('lightbox-content');
        content.innerHTML = '';
    }
</script>
