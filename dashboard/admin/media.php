<?php
/**
 * Admin Central Media Library
 */
$page_title = "Media Library";
require_once __DIR__ . '/../../includes/dashboard-header.php';

// Verify Admin privileges
require_login(['admin']);

$success_msg = "";
$error_msg = "";

// 1. Process Actions (Approve, Reject, Edit, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Action: APPROVE / REJECT STATUS
    if ($action === 'status_update') {
        $media_id = (int)$_POST['media_id'];
        $status = $_POST['status'] === 'approved' ? 'approved' : 'rejected';

        try {
            $stmt = $pdo->prepare("UPDATE media SET status = ? WHERE id = ?");
            $stmt->execute([$status, $media_id]);

            // Log activity
            $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'UPDATE', 'media', ?, ?)");
            $desc = "Admin set media ID $media_id status to $status";
            $log_stmt->execute([$user_id, $media_id, $desc]);

            $success_msg = "Media status updated to $status.";
        } catch (PDOException $e) {
            $error_msg = "Failed to update media status.";
        }
    }

    // Action: EDIT METADATA
    elseif ($action === 'edit_update') {
        $media_id = (int)$_POST['media_id'];
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $tags = trim($_POST['tags'] ?? '');

        try {
            $stmt = $pdo->prepare("UPDATE media SET title = ?, description = ?, tags = ? WHERE id = ?");
            $stmt->execute([$title, $description, $tags, $media_id]);

            $success_msg = "Media metadata updated successfully.";
        } catch (PDOException $e) {
            $error_msg = "Failed to update media metadata.";
        }
    }

    // Action: DELETE (removes from database AND unlinks file from disk!)
    elseif ($action === 'delete') {
        $delete_id = (int)$_POST['delete_id'];

        try {
            $pdo->beginTransaction();

            // Fetch file path details
            $stmt = $pdo->prepare("SELECT file_path, file_name FROM media WHERE id = ? LIMIT 1");
            $stmt->execute([$delete_id]);
            $media = $stmt->fetch();

            if ($media) {
                // Secure path traversal prevention — resolve real path inside uploads only
                $uploads_base = realpath(__DIR__ . '/../../uploads');
                $raw_path     = str_replace(['../', '..\\'], '', $media['file_path']);
                $full_path    = realpath(__DIR__ . '/../../' . ltrim($raw_path, '/'));

                if ($full_path && $uploads_base && strpos($full_path, $uploads_base) === 0) {
                    @unlink($full_path);
                }

                // Delete DB record
                $del = $pdo->prepare("DELETE FROM media WHERE id = ?");
                $del->execute([$delete_id]);

                // Log activity
                $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'DELETE', 'media', ?, ?)");
                $desc = "Admin deleted media file: " . $media['file_name'];
                $log_stmt->execute([$user_id, $delete_id, $desc]);

                $pdo->commit();
                $success_msg = "Media deleted successfully from database and server disk.";
            } else {
                throw new Exception("Media record not found.");
            }

        } catch (Exception $e) {
            $pdo->rollBack();
            $error_msg = $e->getMessage();
        }
    }
}

// 2. Fetch storage usage per user allocation
$storage_allocations = [];
try {
    $stmt = $pdo->query("
        SELECT u.name, u.role, SUM(m.file_size) as total_bytes, COUNT(m.id) as file_count 
        FROM media m 
        JOIN users u ON m.uploader_id = u.id 
        GROUP BY m.uploader_id 
        ORDER BY total_bytes DESC
    ");
    $storage_allocations = $stmt->fetchAll();
} catch (PDOException $e) {
    // Isolated
}

// 3. Fetch all media items
$media_items = [];
try {
    $stmt = $pdo->query("
        SELECT m.*, u.name as uploader_name 
        FROM media m 
        LEFT JOIN users u ON m.uploader_id = u.id 
        ORDER BY m.id DESC
    ");
    $media_items = $stmt->fetchAll();
} catch (PDOException $e) {
    // Isolated
}

// Handle GET Edit check
$edit_mode = false;
$edit_media = null;
if (isset($_GET['edit_id'])) {
    $edit_id = (int)$_GET['edit_id'];
    try {
        $stmt = $pdo->prepare("SELECT * FROM media WHERE id = ? LIMIT 1");
        $stmt->execute([$edit_id]);
        $edit_media = $stmt->fetch();
        if ($edit_media) {
            $edit_mode = true;
        }
    } catch (PDOException $e) {
        // Isolated
    }
}
?>

<div class="space-y-8">
    <div>
        <h1 class="text-3xl font-bold tracking-tight text-slate-900">Media Library</h1>
        <p class="text-sm text-slate-500 font-light mt-1">Review system upload allocations, audit metadata, approve files, and delete rejected storage records.</p>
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

    <!-- User Storage Allocation Grid list -->
    <div class="bg-white border border-slate-200 p-6 rounded-2xl shadow-sm">
        <h3 class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-4 border-b border-slate-100 pb-2">User Storage Allocation</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-6">
            <?php foreach ($storage_allocations as $alloc): ?>
                <?php $mb = round($alloc['total_bytes'] / (1024 * 1024), 2); ?>
                <div class="bg-slate-50 border border-slate-100 p-4 rounded-xl text-xs flex flex-col justify-between shadow-sm">
                    <div>
                        <span class="font-semibold text-slate-800 block leading-snug"><?php echo htmlspecialchars($alloc['name']); ?></span>
                        <span class="text-[9px] uppercase font-bold text-slate-400 block mt-0.5"><?php echo htmlspecialchars($alloc['role']); ?></span>
                    </div>
                    <div class="mt-4 flex items-center justify-between text-slate-500 font-light">
                        <span><?php echo $alloc['file_count']; ?> Files</span>
                        <strong class="text-slate-800 font-bold"><?php echo $mb; ?> MB</strong>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if (empty($storage_allocations)): ?>
                <p class="text-xs text-slate-400 italic">No user storage allocations tracked yet.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Main columns -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Left: Media Library Table (2/3 width) -->
        <div class="lg:col-span-2 bg-white border border-slate-200 rounded-2xl p-6 shadow-sm flex flex-col">
            <h3 class="text-sm font-bold text-slate-800 mb-4 border-b border-slate-100 pb-2">All Uploaded Files</h3>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs font-light">
                    <thead class="bg-slate-50 text-slate-500 font-semibold uppercase tracking-wider">
                        <tr>
                            <th class="px-6 py-3.5">File Preview</th>
                            <th class="px-6 py-3.5">Details</th>
                            <th class="px-6 py-3.5">Uploader</th>
                            <th class="px-6 py-3.5 text-center">Status</th>
                            <th class="px-6 py-3.5 text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-600 bg-white">
                        <?php if (empty($media_items)): ?>
                            <tr>
                                <td colspan="5" class="px-6 py-4 text-center text-slate-400">No media items uploaded.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($media_items as $item): ?>
                                <?php 
                                    $size_mb = round($item['file_size'] / (1024 * 1024), 2); 
                                    
                                    $status_badge = 'bg-slate-100 text-slate-600 border-slate-200';
                                    if ($item['status'] === 'approved') {
                                        $status_badge = 'bg-emerald-50 text-emerald-700 border-emerald-100';
                                    } elseif ($item['status'] === 'rejected') {
                                        $status_badge = 'bg-rose-50 text-rose-700 border-rose-100';
                                    }
                                ?>
                                <tr>
                                    <!-- File Preview click triggers lightbox -->
                                    <td class="px-6 py-4">
                                        <div class="w-16 h-12 bg-slate-900 rounded-lg overflow-hidden relative cursor-pointer group" onclick="openLightbox('<?php echo htmlspecialchars($item['file_path']); ?>', '<?php echo $item['file_type']; ?>')">
                                            <?php if ($item['file_type'] === 'image'): ?>
                                                <img src="<?php echo htmlspecialchars($item['file_path']); ?>" alt="Mini preview" class="w-full h-full object-cover">
                                            <?php elseif ($item['file_type'] === 'video'): ?>
                                                <div class="w-full h-full flex items-center justify-center text-white"><i class="bi bi-play-fill"></i></div>
                                            <?php else: ?>
                                                <div class="w-full h-full flex items-center justify-center text-slate-400"><i class="bi bi-file-earmark-text"></i></div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    
                                    <td class="px-6 py-4">
                                        <div class="flex flex-col">
                                            <span class="font-semibold text-slate-900 leading-snug"><?php echo htmlspecialchars($item['title'] ?: $item['file_name']); ?></span>
                                            <span class="text-[10px] text-slate-400 font-light mt-0.5"><?php echo $size_mb; ?> MB | <?php echo htmlspecialchars($item['file_type']); ?></span>
                                        </div>
                                    </td>
                                    
                                    <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($item['uploader_name'] ?? 'System'); ?></td>
                                    
                                    <!-- Status Toggle -->
                                    <td class="px-6 py-4 text-center">
                                        <form action="media.php" method="POST" class="inline" onsubmit="return confirm('Toggle approval status for this file?');">
                                            <input type="hidden" name="action" value="status_update">
                                            <input type="hidden" name="media_id" value="<?php echo $item['id']; ?>">
                                            <input type="hidden" name="status" value="<?php echo $item['status'] === 'approved' ? 'rejected' : 'approved'; ?>">
                                            <button type="submit" class="px-2.5 py-0.5 border rounded-full text-[9px] font-bold uppercase tracking-wide <?php echo $status_badge; ?>">
                                                <?php echo htmlspecialchars($item['status']); ?>
                                            </button>
                                        </form>
                                    </td>
                                    
                                    <!-- Actions -->
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <div class="flex gap-2 justify-center">
                                            <a href="media.php?edit_id=<?php echo $item['id']; ?>" class="px-2.5 py-1.5 rounded-lg text-[10px] font-semibold text-white bg-primary hover:bg-primaryHover transition-all shadow-sm">
                                                Edit
                                            </a>
                                            
                                            <form action="media.php" method="POST" onsubmit="return confirm('Delete this media permanently from database and server disk?');" class="inline">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="delete_id" value="<?php echo $item['id']; ?>">
                                                <button type="submit" class="px-2.5 py-1.5 rounded-lg text-[10px] font-bold text-rose-600 bg-rose-50 border border-rose-100 hover:bg-rose-100 transition-all">
                                                    Delete
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Right: Edit Metadata Panel (1/3 width) -->
        <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm h-fit">
            <?php if ($edit_mode): ?>
                <h3 class="text-sm font-bold text-slate-800 mb-4 border-b border-slate-100 pb-2">Edit File Metadata</h3>
                <form action="media.php" method="POST" class="space-y-4">
                    <input type="hidden" name="action" value="edit_update">
                    <input type="hidden" name="media_id" value="<?php echo $edit_media['id']; ?>">

                    <div class="space-y-1">
                        <label for="title" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">File Title</label>
                        <input type="text" name="title" id="title" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" value="<?php echo htmlspecialchars($edit_media['title'] ?? ''); ?>" required>
                    </div>

                    <div class="space-y-1">
                        <label for="description" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Description</label>
                        <textarea name="description" id="description" rows="3" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50"><?php echo htmlspecialchars($edit_media['description'] ?? ''); ?></textarea>
                    </div>

                    <div class="space-y-1">
                        <label for="tags" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Tags (comma separated)</label>
                        <input type="text" name="tags" id="tags" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-slate-50" value="<?php echo htmlspecialchars($edit_media['tags'] ?? ''); ?>" placeholder="e.g. hackathon, banner">
                    </div>

                    <div class="pt-2 flex gap-2">
                        <button type="submit" class="flex-grow py-2.5 rounded-xl text-xs font-semibold text-white bg-primary hover:bg-primaryHover transition-all shadow-sm">Save Metadata</button>
                        <a href="media.php" class="px-4 py-2.5 rounded-xl text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 transition-all text-center">Cancel</a>
                    </div>
                </form>
            <?php else: ?>
                <div class="text-center p-6 text-slate-400 text-xs italic">
                    Select a media item from the list to update its metadata. Click on a file thumbnail to preview.
                </div>
            <?php endif; ?>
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
        // Clear previous content safely (no innerHTML with user data)
        content.innerHTML = '';

        // Validate src is a relative path or trusted URL (no JS injection)
        const safeSrc = src.replace(/[<>"']/g, '');

        if (type === 'image') {
            const img = document.createElement('img');
            img.src = safeSrc;
            img.className = 'max-w-full max-h-[80vh] rounded-xl shadow-2xl object-contain';
            img.alt = 'Media preview';
            content.appendChild(img);
        } else if (type === 'video') {
            const vid = document.createElement('video');
            vid.src = safeSrc;
            vid.controls = true;
            vid.autoplay = true;
            vid.className = 'max-w-full max-h-[80vh] rounded-xl shadow-2xl';
            content.appendChild(vid);
        } else {
            const wrap = document.createElement('div');
            wrap.className = 'bg-white p-10 rounded-2xl text-center space-y-4 max-w-sm';
            wrap.innerHTML = `
                <i class="bi bi-file-earmark-pdf-fill text-5xl text-rose-500"></i>
                <h4 class="text-sm font-bold text-slate-800">Document Preview</h4>
                <p class="text-xs text-slate-500 font-light">Download available for document files.</p>`;
            const a = document.createElement('a');
            a.href = safeSrc;
            a.download = '';
            a.className = 'inline-block w-full py-2 bg-primary hover:bg-primaryHover text-white text-xs font-semibold rounded-xl';
            a.textContent = 'Download File';
            wrap.appendChild(a);
            content.appendChild(wrap);
        }
        modal.classList.remove('hidden');
    }

    function closeLightbox() {
        document.getElementById('lightbox-modal').classList.add('hidden');
        document.getElementById('lightbox-content').innerHTML = '';
    }
</script>
