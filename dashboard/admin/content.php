<?php
/**
 * Admin CMS — Full Landing Page Content Manager
 * Tabs: Hero | About | Events | Announcements | Gallery | Contact
 */
$page_title = "Content Manager";
require_once __DIR__ . '/../../includes/dashboard-header.php';
require_login(['admin']);

$success_msg = "";
$error_msg   = "";
$tab = $_GET['tab'] ?? 'hero';

// ── Helper: upsert a site_content row ────────────────────────────────────
function upsertContent(PDO $pdo, string $page, string $section, string $value, int $uid): void {
    $pdo->prepare("
        INSERT INTO site_content (page_key, section_key, content_type, content_value, updated_by)
        VALUES (?, ?, 'text', ?, ?)
        ON DUPLICATE KEY UPDATE content_value = VALUES(content_value), updated_by = VALUES(updated_by)
    ")->execute([$page, $section, $value, $uid]);
}

// ── Gallery upload helper ─────────────────────────────────────────────────
function uploadGalleryFile(array $file): array {
    $allowed_img  = ['jpg','jpeg','png','webp','gif'];
    $allowed_vid  = ['mp4','webm','mov','avi'];
    $allowed_mime = [
        'image/jpeg','image/png','image/webp','image/gif',
        'video/mp4','video/webm','video/quicktime','video/x-msvideo'
    ];
    $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $mime = mime_content_type($file['tmp_name']);
    $is_image = in_array($ext, $allowed_img);
    $is_video = in_array($ext, $allowed_vid);

    if ((!$is_image && !$is_video) || !in_array($mime, $allowed_mime)) {
        throw new Exception("Only images (JPG/PNG/WEBP) or videos (MP4/WEBM) allowed.");
    }
    if ($file['size'] > 50 * 1024 * 1024) throw new Exception("File must be under 50MB.");
    $dir = __DIR__ . '/../../uploads/gallery/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . $name)) throw new Exception("Upload failed.");
    return [
        'path' => 'uploads/gallery/' . $name,
        'type' => $is_image ? 'image' : 'video',
        'mime' => $mime,
        'size' => $file['size'],
        'name' => basename($file['name']),
    ];
}

// ═══════════════════════════════════════════════════════════════════════════
// POST HANDLERS
// ═══════════════════════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ── HERO content ─────────────────────────────────────────────────────
    if ($action === 'save_hero') {
        try {
            upsertContent($pdo, 'home', 'hero_title',    trim($_POST['hero_title']    ?? ''), $user_id);
            upsertContent($pdo, 'home', 'hero_subtitle', trim($_POST['hero_subtitle'] ?? ''), $user_id);
            $success_msg = "Hero content saved.";
        } catch (PDOException $e) { $error_msg = "Save failed: " . $e->getMessage(); }
    }

    // ── ABOUT content ────────────────────────────────────────────────────
    elseif ($action === 'save_about') {
        try {
            upsertContent($pdo, 'about', 'history',     trim($_POST['history']     ?? ''), $user_id);
            upsertContent($pdo, 'about', 'vision',      trim($_POST['vision']      ?? ''), $user_id);
            upsertContent($pdo, 'about', 'mission',     trim($_POST['mission']     ?? ''), $user_id);
            upsertContent($pdo, 'about', 'hod_message', trim($_POST['hod_message'] ?? ''), $user_id);
            upsertContent($pdo, 'about', 'hod_name',    trim($_POST['hod_name']    ?? ''), $user_id);
            $success_msg = "About section saved.";
        } catch (PDOException $e) { $error_msg = "Save failed: " . $e->getMessage(); }
    }

    // ── CONTACT info ─────────────────────────────────────────────────────
    elseif ($action === 'save_contact') {
        try {
            upsertContent($pdo, 'contact', 'address', trim($_POST['address'] ?? ''), $user_id);
            upsertContent($pdo, 'contact', 'phone',   trim($_POST['phone']   ?? ''), $user_id);
            upsertContent($pdo, 'contact', 'email',   trim($_POST['email']   ?? ''), $user_id);
            upsertContent($pdo, 'contact', 'map_url', trim($_POST['map_url'] ?? ''), $user_id);
            $success_msg = "Contact info saved.";
        } catch (PDOException $e) { $error_msg = "Save failed: " . $e->getMessage(); }
    }

    // ── ADD EVENT ────────────────────────────────────────────────────────
    elseif ($action === 'add_event') {
        $title = trim($_POST['ev_title'] ?? '');
        $desc  = trim($_POST['ev_desc']  ?? '');
        $date  = $_POST['ev_date'] ?? '';
        if (empty($title) || empty($date)) { $error_msg = "Title and date are required."; }
        else {
            try {
                $pdo->prepare("INSERT INTO events (title, description, event_date) VALUES (?,?,?)")->execute([$title,$desc,$date]);
                $success_msg = "Event added.";
            } catch (PDOException $e) { $error_msg = "Add failed: " . $e->getMessage(); }
        }
    }

    // ── EDIT EVENT ───────────────────────────────────────────────────────
    elseif ($action === 'edit_event') {
        $id    = (int)$_POST['ev_id'];
        $title = trim($_POST['ev_title'] ?? '');
        $desc  = trim($_POST['ev_desc']  ?? '');
        $date  = $_POST['ev_date'] ?? '';
        if ($id && $title && $date) {
            try {
                $pdo->prepare("UPDATE events SET title=?, description=?, event_date=? WHERE id=?")->execute([$title,$desc,$date,$id]);
                $success_msg = "Event updated.";
            } catch (PDOException $e) { $error_msg = "Update failed."; }
        }
    }

    // ── DELETE EVENT ─────────────────────────────────────────────────────
    elseif ($action === 'delete_event') {
        $id = (int)$_POST['del_id'];
        if ($id) { $pdo->prepare("DELETE FROM events WHERE id=?")->execute([$id]); $success_msg = "Event deleted."; }
    }

    // ── ADD ANNOUNCEMENT ─────────────────────────────────────────────────
    elseif ($action === 'add_announcement') {
        $title     = trim($_POST['ann_title']   ?? '');
        $content   = trim($_POST['ann_content'] ?? '');
        $target    = $_POST['ann_target'] ?? 'all';
        $is_public = isset($_POST['ann_public']) ? 1 : 0;
        if (empty($title) || empty($content)) { $error_msg = "Title and content required."; }
        else {
            try {
                $pdo->prepare("INSERT INTO announcements (title,content,posted_by,target_role,is_public) VALUES (?,?,?,?,?)")
                    ->execute([$title,$content,$user_id,$target,$is_public]);
                $success_msg = "Announcement posted.";
            } catch (PDOException $e) { $error_msg = "Post failed."; }
        }
    }

    // ── EDIT ANNOUNCEMENT ────────────────────────────────────────────────
    elseif ($action === 'edit_announcement') {
        $id        = (int)$_POST['ann_id'];
        $title     = trim($_POST['ann_title']   ?? '');
        $content   = trim($_POST['ann_content'] ?? '');
        $target    = $_POST['ann_target'] ?? 'all';
        $is_public = isset($_POST['ann_public']) ? 1 : 0;
        if ($id && $title && $content) {
            try {
                $pdo->prepare("UPDATE announcements SET title=?,content=?,target_role=?,is_public=? WHERE id=?")
                    ->execute([$title,$content,$target,$is_public,$id]);
                $success_msg = "Announcement updated.";
            } catch (PDOException $e) { $error_msg = "Update failed."; }
        }
    }

    // ── DELETE ANNOUNCEMENT ──────────────────────────────────────────────
    elseif ($action === 'delete_announcement') {
        $id = (int)$_POST['del_id'];
        if ($id) { $pdo->prepare("DELETE FROM announcements WHERE id=?")->execute([$id]); $success_msg = "Announcement deleted."; }
    }

    // ── UPLOAD GALLERY MEDIA ─────────────────────────────────────────────
    elseif ($action === 'upload_gallery') {
        if (empty($_FILES['gal_file']['name'])) { $error_msg = "Please select a file to upload."; }
        else {
            try {
                $info  = uploadGalleryFile($_FILES['gal_file']);
                $title = trim($_POST['gal_title'] ?? '');
                $desc  = trim($_POST['gal_desc']  ?? '');
                $pdo->prepare("
                    INSERT INTO media (uploader_id, owner_type, file_name, file_path, file_type, mime_type, file_size, title, description, status)
                    VALUES (?, 'gallery', ?, ?, ?, ?, ?, ?, ?, 'approved')
                ")->execute([$user_id, $info['name'], $info['path'], $info['type'], $info['mime'], $info['size'], $title, $desc]);
                $success_msg = "Gallery item uploaded and published.";
            } catch (Exception $e) { $error_msg = $e->getMessage(); }
        }
    }

    // ── DELETE GALLERY ITEM ──────────────────────────────────────────────
    elseif ($action === 'delete_gallery') {
        $id = (int)$_POST['del_id'];
        if ($id) {
            try {
                $row = $pdo->prepare("SELECT file_path FROM media WHERE id=? LIMIT 1");
                $row->execute([$id]); $r = $row->fetch();
                if ($r) {
                    $abs = __DIR__ . '/../../' . ltrim($r['file_path'], './');
                    if (file_exists($abs)) @unlink($abs);
                    $pdo->prepare("DELETE FROM media WHERE id=?")->execute([$id]);
                }
                $success_msg = "Gallery item deleted.";
            } catch (PDOException $e) { $error_msg = "Delete failed."; }
        }
    }

    // ── TOGGLE GALLERY APPROVAL ──────────────────────────────────────────
    elseif ($action === 'toggle_gallery') {
        $id     = (int)$_POST['gal_id'];
        $status = $_POST['new_status'] === 'approved' ? 'approved' : 'rejected';
        if ($id) {
            $pdo->prepare("UPDATE media SET status=? WHERE id=?")->execute([$status,$id]);
            $success_msg = "Visibility updated.";
        }
    }
}

// ═══════════════════════════════════════════════════════════════════════════
// DATA FETCHING
// ═══════════════════════════════════════════════════════════════════════════

// Site content map
$cms = [];
try {
    foreach ($pdo->query("SELECT page_key, section_key, content_value FROM site_content")->fetchAll() as $row) {
        $cms[$row['page_key']][$row['section_key']] = $row['content_value'];
    }
} catch (PDOException $e) {}

// Events
$events = [];
try { $events = $pdo->query("SELECT * FROM events ORDER BY event_date DESC")->fetchAll(); } catch (PDOException $e) {}

// Announcements
$announcements = [];
try { $announcements = $pdo->query("SELECT a.*, u.name as poster FROM announcements a LEFT JOIN users u ON a.posted_by=u.id ORDER BY a.id DESC")->fetchAll(); } catch (PDOException $e) {}

// Gallery media (all images/videos)
$gallery_items = [];
try { $gallery_items = $pdo->query("SELECT m.*, u.name as uploader_name FROM media m LEFT JOIN users u ON m.uploader_id=u.id WHERE m.file_type IN ('image','video') ORDER BY m.id DESC")->fetchAll(); } catch (PDOException $e) {}

// Edit prefill
$edit_event = null;
$edit_ann   = null;
if (isset($_GET['edit_event'])) {
    $eid = (int)$_GET['edit_event'];
    foreach ($events as $ev) { if ($ev['id'] == $eid) { $edit_event = $ev; break; } }
}
if (isset($_GET['edit_ann'])) {
    $aid = (int)$_GET['edit_ann'];
    foreach ($announcements as $an) { if ($an['id'] == $aid) { $edit_ann = $an; break; } }
}

// Shorthand helper
function c(array $cms, string $page, string $key, string $default = ''): string {
    return htmlspecialchars($cms[$page][$key] ?? $default);
}
?>

<!-- ═══════════════════════════════════════════════════════════════════════
     PAGE WRAPPER
════════════════════════════════════════════════════════════════════════ -->
<div class="space-y-6">

    <!-- Page Header -->
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Landing Page Manager</h1>
        <p class="text-sm text-slate-500 dark:text-gray-400 font-light mt-0.5">Manage every section of the public landing page — text, events, announcements, gallery, and contact info.</p>
    </div>

    <!-- Tab Navigation -->
    <div class="flex flex-wrap gap-2 border-b border-slate-200 dark:border-gray-700 pb-3">
        <?php
        $tabs = [
            'hero'          => ['Hero Banner',    'bi-house-fill'],
            'about'         => ['About / HOD',    'bi-info-circle-fill'],
            'events'        => ['Events',         'bi-calendar-event-fill'],
            'announcements' => ['Announcements',  'bi-megaphone-fill'],
            'gallery'       => ['Gallery',        'bi-images'],
            'contact'       => ['Contact Info',   'bi-geo-alt-fill'],
        ];
        foreach ($tabs as $key => [$label, $icon]): ?>
        <a href="content.php?tab=<?php echo $key; ?>"
           class="flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold transition-all
                  <?php echo $tab === $key
                      ? 'bg-indigo-600 text-white shadow-sm shadow-indigo-500/30'
                      : 'text-slate-500 dark:text-slate-400 bg-white dark:bg-gray-800 border border-slate-200 dark:border-gray-700 hover:bg-slate-50 dark:hover:bg-gray-700'; ?>">
            <i class="bi <?php echo $icon; ?>"></i> <?php echo $label; ?>
        </a>
        <?php endforeach; ?>
    </div>

    <!-- Alerts -->
    <?php if (!empty($success_msg)): ?>
    <div class="p-4 rounded-xl text-xs bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-700/40 flex items-center gap-2">
        <i class="bi bi-check-circle-fill"></i> <?php echo htmlspecialchars($success_msg); ?>
    </div>
    <?php endif; ?>
    <?php if (!empty($error_msg)): ?>
    <div class="p-4 rounded-xl text-xs bg-red-50 dark:bg-red-900/20 text-red-700 dark:text-red-300 border border-red-200 dark:border-red-700/40 flex items-center gap-2">
        <i class="bi bi-exclamation-octagon-fill"></i> <?php echo htmlspecialchars($error_msg); ?>
    </div>
    <?php endif; ?>

    <!-- ══════════════════════════════════════════════════════════════════
         TAB: HERO BANNER
    ═══════════════════════════════════════════════════════════════════ -->
    <?php if ($tab === 'hero'): ?>
    <div class="bg-white dark:bg-gray-800 border border-slate-200 dark:border-gray-700 rounded-2xl p-6 shadow-sm max-w-2xl">
        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-200 mb-5 pb-3 border-b border-slate-100 dark:border-gray-700 flex items-center gap-2">
            <i class="bi bi-house-fill text-indigo-500"></i> Hero Banner Text
        </h3>
        <form method="POST" class="space-y-4">
            <input type="hidden" name="action" value="save_hero">
            <div class="space-y-1">
                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Main Title <span class="font-light normal-case">(shown below the animated typing text)</span></label>
                <input type="text" name="hero_title" required
                       value="<?php echo c($cms,'home','hero_title','Department of Computer Engineering'); ?>"
                       class="w-full px-3 py-2.5 border border-slate-200 dark:border-gray-600 rounded-xl text-xs bg-slate-50 dark:bg-gray-700 text-slate-800 dark:text-slate-200 focus:outline-none focus:border-indigo-400">
            </div>
            <div class="space-y-1">
                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Subtitle / Tagline</label>
                <textarea name="hero_subtitle" rows="3" required
                          class="w-full px-3 py-2.5 border border-slate-200 dark:border-gray-600 rounded-xl text-xs bg-slate-50 dark:bg-gray-700 text-slate-800 dark:text-slate-200 focus:outline-none focus:border-indigo-400 resize-none"><?php echo c($cms,'home','hero_subtitle','Pioneering computational innovations and structural academic excellence.'); ?></textarea>
            </div>
            <div class="p-3 rounded-xl bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-700/40 text-[10px] text-amber-700 dark:text-amber-300">
                <i class="bi bi-info-circle mr-1"></i> The animated typing words (Software Engineering, AI, etc.) are decorative and managed in code. The title and tagline above are stored in the database.
            </div>
            <button type="submit" class="px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 transition-all shadow-sm">
                <i class="bi bi-save2-fill mr-1.5"></i> Save Hero Content
            </button>
        </form>
    </div>
    <?php endif; ?>

    <!-- ══════════════════════════════════════════════════════════════════
         TAB: ABOUT / HOD
    ═══════════════════════════════════════════════════════════════════ -->
    <?php if ($tab === 'about'): ?>
    <div class="bg-white dark:bg-gray-800 border border-slate-200 dark:border-gray-700 rounded-2xl p-6 shadow-sm max-w-3xl">
        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-200 mb-5 pb-3 border-b border-slate-100 dark:border-gray-700 flex items-center gap-2">
            <i class="bi bi-info-circle-fill text-indigo-500"></i> About Section & HOD Message
        </h3>
        <form method="POST" class="space-y-5">
            <input type="hidden" name="action" value="save_about">
            <div class="space-y-1">
                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Department History <span class="font-light normal-case">(HTML allowed)</span></label>
                <textarea name="history" rows="5"
                          class="w-full px-3 py-2.5 border border-slate-200 dark:border-gray-600 rounded-xl text-xs bg-slate-50 dark:bg-gray-700 text-slate-800 dark:text-slate-200 focus:outline-none focus:border-indigo-400 resize-none font-mono"><?php echo c($cms,'about','history','<p>Established in 1995, our department has been at the forefront of engineering education.</p>'); ?></textarea>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Vision <span class="font-light normal-case">(HTML allowed)</span></label>
                    <textarea name="vision" rows="4"
                              class="w-full px-3 py-2.5 border border-slate-200 dark:border-gray-600 rounded-xl text-xs bg-slate-50 dark:bg-gray-700 text-slate-800 dark:text-slate-200 focus:outline-none focus:border-indigo-400 resize-none font-mono"><?php echo c($cms,'about','vision','<p>To be a global center of excellence in computer systems research and learning.</p>'); ?></textarea>
                </div>
                <div class="space-y-1">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Mission <span class="font-light normal-case">(HTML allowed)</span></label>
                    <textarea name="mission" rows="4"
                              class="w-full px-3 py-2.5 border border-slate-200 dark:border-gray-600 rounded-xl text-xs bg-slate-50 dark:bg-gray-700 text-slate-800 dark:text-slate-200 focus:outline-none focus:border-indigo-400 resize-none font-mono"><?php echo c($cms,'about','mission','<p>To empower graduates with computing proficiency and ethical values.</p>'); ?></textarea>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2 border-t border-slate-100 dark:border-gray-700">
                <div class="space-y-1">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">HOD Name</label>
                    <input type="text" name="hod_name"
                           value="<?php echo c($cms,'about','hod_name','Prof. Charles Babbage'); ?>"
                           class="w-full px-3 py-2.5 border border-slate-200 dark:border-gray-600 rounded-xl text-xs bg-slate-50 dark:bg-gray-700 text-slate-800 dark:text-slate-200 focus:outline-none focus:border-indigo-400">
                </div>
                <div class="space-y-1 sm:col-span-2">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">HOD Message / Quote <span class="font-light normal-case">(HTML allowed)</span></label>
                    <textarea name="hod_message" rows="3"
                              class="w-full px-3 py-2.5 border border-slate-200 dark:border-gray-600 rounded-xl text-xs bg-slate-50 dark:bg-gray-700 text-slate-800 dark:text-slate-200 focus:outline-none focus:border-indigo-400 resize-none font-mono"><?php echo c($cms,'about','hod_message','<p>Welcome. We invite you to join our journey of digital innovation and research.</p>'); ?></textarea>
                </div>
            </div>
            <button type="submit" class="px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 transition-all shadow-sm">
                <i class="bi bi-save2-fill mr-1.5"></i> Save About Content
            </button>
        </form>
    </div>
    <?php endif; ?>

    <!-- ══════════════════════════════════════════════════════════════════
         TAB: EVENTS
    ═══════════════════════════════════════════════════════════════════ -->
    <?php if ($tab === 'events'): ?>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Events Table -->
        <div class="lg:col-span-2 bg-white dark:bg-gray-800 border border-slate-200 dark:border-gray-700 rounded-2xl shadow-sm overflow-hidden">
            <div class="p-4 border-b border-slate-100 dark:border-gray-700 flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-200 flex items-center gap-2">
                    <i class="bi bi-calendar-event-fill text-indigo-500"></i> Events (shown in timeline)
                </h3>
                <span class="text-[10px] text-slate-400"><?php echo count($events); ?> events</span>
            </div>
            <?php if (empty($events)): ?>
            <div class="p-8 text-center text-sm text-slate-400 font-light">No events yet. Add one →</div>
            <?php else: ?>
            <div class="divide-y divide-slate-100 dark:divide-gray-700">
                <?php foreach ($events as $ev): ?>
                <div class="flex items-start gap-4 p-4 hover:bg-slate-50 dark:hover:bg-gray-750 transition-all group">
                    <div class="shrink-0 w-12 text-center">
                        <div class="text-xs font-bold text-indigo-500"><?php echo date('M', strtotime($ev['event_date'])); ?></div>
                        <div class="text-lg font-extrabold text-slate-800 dark:text-slate-200 leading-none"><?php echo date('d', strtotime($ev['event_date'])); ?></div>
                        <div class="text-[9px] text-slate-400"><?php echo date('Y', strtotime($ev['event_date'])); ?></div>
                    </div>
                    <div class="flex-1 min-w-0">
                        <h4 class="text-xs font-bold text-slate-800 dark:text-slate-200"><?php echo htmlspecialchars($ev['title']); ?></h4>
                        <p class="text-[10px] text-slate-400 font-light mt-0.5 line-clamp-2"><?php echo htmlspecialchars($ev['description']); ?></p>
                    </div>
                    <div class="flex gap-1.5 shrink-0">
                        <a href="?tab=events&edit_event=<?php echo $ev['id']; ?>"
                           class="p-1.5 rounded-lg text-indigo-500 hover:bg-indigo-50 dark:hover:bg-indigo-900/20 transition-all">
                            <i class="bi bi-pencil-fill text-xs"></i>
                        </a>
                        <form method="POST" onsubmit="return confirm('Delete this event?');" class="inline">
                            <input type="hidden" name="action" value="delete_event">
                            <input type="hidden" name="del_id" value="<?php echo $ev['id']; ?>">
                            <button type="submit" class="p-1.5 rounded-lg text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 transition-all">
                                <i class="bi bi-trash-fill text-xs"></i>
                            </button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Add / Edit Event Form -->
        <div class="bg-white dark:bg-gray-800 border border-slate-200 dark:border-gray-700 rounded-2xl p-5 shadow-sm h-fit">
            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-200 mb-4 flex items-center gap-2">
                <i class="bi bi-<?php echo $edit_event ? 'pencil-square' : 'plus-circle-fill'; ?> text-indigo-500"></i>
                <?php echo $edit_event ? 'Edit Event' : 'Add Event'; ?>
            </h3>
            <form method="POST" class="space-y-3">
                <input type="hidden" name="action" value="<?php echo $edit_event ? 'edit_event' : 'add_event'; ?>">
                <?php if ($edit_event): ?>
                <input type="hidden" name="ev_id" value="<?php echo $edit_event['id']; ?>">
                <?php endif; ?>
                <div class="space-y-1">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Title *</label>
                    <input type="text" name="ev_title" required
                           value="<?php echo htmlspecialchars($edit_event['title'] ?? ''); ?>"
                           placeholder="e.g. Annual Hackathon 2026"
                           class="w-full px-3 py-2.5 border border-slate-200 dark:border-gray-600 rounded-xl text-xs bg-slate-50 dark:bg-gray-700 text-slate-800 dark:text-slate-200 focus:outline-none focus:border-indigo-400">
                </div>
                <div class="space-y-1">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Date *</label>
                    <input type="date" name="ev_date" required
                           value="<?php echo htmlspecialchars($edit_event ? date('Y-m-d', strtotime($edit_event['event_date'])) : ''); ?>"
                           class="w-full px-3 py-2.5 border border-slate-200 dark:border-gray-600 rounded-xl text-xs bg-slate-50 dark:bg-gray-700 text-slate-800 dark:text-slate-200 focus:outline-none focus:border-indigo-400">
                </div>
                <div class="space-y-1">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Description</label>
                    <textarea name="ev_desc" rows="4" placeholder="Event details..."
                              class="w-full px-3 py-2.5 border border-slate-200 dark:border-gray-600 rounded-xl text-xs bg-slate-50 dark:bg-gray-700 text-slate-800 dark:text-slate-200 focus:outline-none focus:border-indigo-400 resize-none"><?php echo htmlspecialchars($edit_event['description'] ?? ''); ?></textarea>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 py-2.5 rounded-xl text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 transition-all">
                        <i class="bi bi-<?php echo $edit_event ? 'save2-fill' : 'plus-lg'; ?> mr-1"></i>
                        <?php echo $edit_event ? 'Save Changes' : 'Add Event'; ?>
                    </button>
                    <?php if ($edit_event): ?>
                    <a href="?tab=events" class="px-4 py-2.5 rounded-xl text-xs font-semibold text-slate-500 bg-slate-100 dark:bg-gray-700 hover:bg-slate-200 transition-all text-center">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- ══════════════════════════════════════════════════════════════════
         TAB: ANNOUNCEMENTS
    ═══════════════════════════════════════════════════════════════════ -->
    <?php if ($tab === 'announcements'): ?>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Announcements Table -->
        <div class="lg:col-span-2 bg-white dark:bg-gray-800 border border-slate-200 dark:border-gray-700 rounded-2xl shadow-sm overflow-hidden">
            <div class="p-4 border-b border-slate-100 dark:border-gray-700 flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-200 flex items-center gap-2">
                    <i class="bi bi-megaphone-fill text-amber-500"></i> Announcements
                </h3>
                <span class="text-[10px] text-slate-400"><?php echo count($announcements); ?> notices</span>
            </div>
            <?php if (empty($announcements)): ?>
            <div class="p-8 text-center text-sm text-slate-400 font-light">No announcements yet.</div>
            <?php else: ?>
            <div class="divide-y divide-slate-100 dark:divide-gray-700">
                <?php foreach ($announcements as $ann): ?>
                <div class="flex items-start gap-3 p-4 hover:bg-slate-50 dark:hover:bg-gray-750 transition-all">
                    <div class="shrink-0 mt-0.5">
                        <?php if ($ann['is_public']): ?>
                        <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-700/40">Public</span>
                        <?php else: ?>
                        <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-slate-100 dark:bg-gray-700 text-slate-500 border border-slate-200 dark:border-gray-600">Private</span>
                        <?php endif; ?>
                    </div>
                    <div class="flex-1 min-w-0">
                        <h4 class="text-xs font-bold text-slate-800 dark:text-slate-200"><?php echo htmlspecialchars($ann['title']); ?></h4>
                        <p class="text-[10px] text-slate-400 font-light mt-0.5 line-clamp-2"><?php echo htmlspecialchars($ann['content']); ?></p>
                        <div class="flex gap-3 mt-1 text-[9px] text-slate-400">
                            <span>Target: <strong><?php echo htmlspecialchars($ann['target_role']); ?></strong></span>
                            <span><?php echo date('M d, Y', strtotime($ann['created_at'])); ?></span>
                        </div>
                    </div>
                    <div class="flex gap-1.5 shrink-0">
                        <a href="?tab=announcements&edit_ann=<?php echo $ann['id']; ?>"
                           class="p-1.5 rounded-lg text-indigo-500 hover:bg-indigo-50 dark:hover:bg-indigo-900/20 transition-all">
                            <i class="bi bi-pencil-fill text-xs"></i>
                        </a>
                        <form method="POST" onsubmit="return confirm('Delete this announcement?');" class="inline">
                            <input type="hidden" name="action" value="delete_announcement">
                            <input type="hidden" name="del_id" value="<?php echo $ann['id']; ?>">
                            <button type="submit" class="p-1.5 rounded-lg text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 transition-all">
                                <i class="bi bi-trash-fill text-xs"></i>
                            </button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Add / Edit Announcement Form -->
        <div class="bg-white dark:bg-gray-800 border border-slate-200 dark:border-gray-700 rounded-2xl p-5 shadow-sm h-fit">
            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-200 mb-4 flex items-center gap-2">
                <i class="bi bi-<?php echo $edit_ann ? 'pencil-square' : 'plus-circle-fill'; ?> text-amber-500"></i>
                <?php echo $edit_ann ? 'Edit Announcement' : 'Add Announcement'; ?>
            </h3>
            <form method="POST" class="space-y-3">
                <input type="hidden" name="action" value="<?php echo $edit_ann ? 'edit_announcement' : 'add_announcement'; ?>">
                <?php if ($edit_ann): ?>
                <input type="hidden" name="ann_id" value="<?php echo $edit_ann['id']; ?>">
                <?php endif; ?>
                <div class="space-y-1">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Title *</label>
                    <input type="text" name="ann_title" required
                           value="<?php echo htmlspecialchars($edit_ann['title'] ?? ''); ?>"
                           placeholder="e.g. Exam Schedule Released"
                           class="w-full px-3 py-2.5 border border-slate-200 dark:border-gray-600 rounded-xl text-xs bg-slate-50 dark:bg-gray-700 text-slate-800 dark:text-slate-200 focus:outline-none focus:border-indigo-400">
                </div>
                <div class="space-y-1">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Content *</label>
                    <textarea name="ann_content" rows="5" required
                              placeholder="Announcement body..."
                              class="w-full px-3 py-2.5 border border-slate-200 dark:border-gray-600 rounded-xl text-xs bg-slate-50 dark:bg-gray-700 text-slate-800 dark:text-slate-200 focus:outline-none focus:border-indigo-400 resize-none"><?php echo htmlspecialchars($edit_ann['content'] ?? ''); ?></textarea>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1">
                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Target Role</label>
                        <select name="ann_target"
                                class="w-full px-3 py-2.5 border border-slate-200 dark:border-gray-600 rounded-xl text-xs bg-slate-50 dark:bg-gray-700 text-slate-800 dark:text-slate-200 focus:outline-none focus:border-indigo-400">
                            <?php foreach (['all'=>'Everyone','student'=>'Students','faculty'=>'Faculty'] as $v=>$l): ?>
                            <option value="<?php echo $v; ?>" <?php echo ($edit_ann['target_role'] ?? 'all') === $v ? 'selected' : ''; ?>><?php echo $l; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="flex items-end pb-1">
                        <label class="flex items-center gap-2 text-xs text-slate-600 dark:text-slate-300 cursor-pointer">
                            <input type="checkbox" name="ann_public" class="rounded h-3.5 w-3.5"
                                   <?php echo (!isset($edit_ann) || $edit_ann['is_public']) ? 'checked' : ''; ?>>
                            Show on landing page
                        </label>
                    </div>
                </div>
                <div class="flex gap-2 pt-1">
                    <button type="submit" class="flex-1 py-2.5 rounded-xl text-xs font-bold text-white bg-amber-500 hover:bg-amber-600 transition-all">
                        <i class="bi bi-<?php echo $edit_ann ? 'save2-fill' : 'megaphone-fill'; ?> mr-1"></i>
                        <?php echo $edit_ann ? 'Save Changes' : 'Post Announcement'; ?>
                    </button>
                    <?php if ($edit_ann): ?>
                    <a href="?tab=announcements" class="px-4 py-2.5 rounded-xl text-xs font-semibold text-slate-500 bg-slate-100 dark:bg-gray-700 hover:bg-slate-200 transition-all text-center">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- ══════════════════════════════════════════════════════════════════
         TAB: GALLERY
    ═══════════════════════════════════════════════════════════════════ -->
    <?php if ($tab === 'gallery'): ?>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Upload Form -->
        <div class="bg-white dark:bg-gray-800 border border-slate-200 dark:border-gray-700 rounded-2xl p-5 shadow-sm h-fit">
            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-200 mb-4 flex items-center gap-2">
                <i class="bi bi-cloud-upload-fill text-indigo-500"></i> Upload to Gallery
            </h3>
            <form method="POST" enctype="multipart/form-data" class="space-y-3">
                <input type="hidden" name="action" value="upload_gallery">

                <!-- Drag-drop zone -->
                <div class="border-2 border-dashed border-slate-300 dark:border-gray-600 rounded-xl p-6 text-center cursor-pointer hover:border-indigo-400 transition-all" onclick="document.getElementById('gal_file_input').click()">
                    <i class="bi bi-image text-3xl text-slate-300 dark:text-gray-600 block mb-2"></i>
                    <p class="text-[10px] text-slate-400">Click to browse or drag & drop</p>
                    <p class="text-[9px] text-slate-400 mt-1">JPG, PNG, WEBP, GIF, MP4, WEBM — max 50MB</p>
                    <p class="text-[10px] font-semibold text-indigo-500 mt-2" id="gal_file_name">No file selected</p>
                </div>
                <input type="file" name="gal_file" id="gal_file_input" accept="image/*,video/mp4,video/webm,video/quicktime" class="hidden"
                       onchange="document.getElementById('gal_file_name').textContent = this.files[0]?.name || 'No file selected'">

                <div class="space-y-1">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Title</label>
                    <input type="text" name="gal_title" placeholder="e.g. Robotics Expo 2026"
                           class="w-full px-3 py-2.5 border border-slate-200 dark:border-gray-600 rounded-xl text-xs bg-slate-50 dark:bg-gray-700 text-slate-800 dark:text-slate-200 focus:outline-none focus:border-indigo-400">
                </div>
                <div class="space-y-1">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Description</label>
                    <textarea name="gal_desc" rows="2" placeholder="Short caption..."
                              class="w-full px-3 py-2.5 border border-slate-200 dark:border-gray-600 rounded-xl text-xs bg-slate-50 dark:bg-gray-700 text-slate-800 dark:text-slate-200 focus:outline-none focus:border-indigo-400 resize-none"></textarea>
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 transition-all shadow-sm">
                    <i class="bi bi-upload mr-1.5"></i> Upload & Publish
                </button>
            </form>
        </div>

        <!-- Gallery Grid -->
        <div class="lg:col-span-2">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-200 flex items-center gap-2">
                    <i class="bi bi-images text-indigo-500"></i> All Gallery Items
                </h3>
                <span class="text-[10px] text-slate-400"><?php echo count($gallery_items); ?> items</span>
            </div>
            <?php if (empty($gallery_items)): ?>
            <div class="bg-white dark:bg-gray-800 border border-slate-200 dark:border-gray-700 rounded-2xl p-10 text-center shadow-sm">
                <i class="bi bi-images text-3xl text-slate-300 dark:text-gray-600 block mb-2"></i>
                <p class="text-sm text-slate-400 font-light">No gallery items yet. Upload one ←</p>
            </div>
            <?php else: ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
                <?php foreach ($gallery_items as $item):
                    $src = getBaseUrlPath() . '/' . ltrim($item['file_path'], './');
                    $is_gallery = $item['owner_type'] === 'gallery';
                    $is_approved = $item['status'] === 'approved';
                ?>
                <div class="bg-white dark:bg-gray-800 border border-slate-200 dark:border-gray-700 rounded-2xl overflow-hidden shadow-sm group">
                    <!-- Thumbnail -->
                    <div class="relative aspect-video bg-slate-100 dark:bg-gray-700 overflow-hidden">
                        <?php if ($item['file_type'] === 'image'): ?>
                        <img src="<?php echo htmlspecialchars($src); ?>" alt="gallery"
                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                             onerror="this.parentNode.innerHTML='<div class=\'w-full h-full flex items-center justify-center text-slate-400\' ><i class=\'bi bi-image text-3xl\'></i></div>'">
                        <?php else: ?>
                        <div class="w-full h-full flex items-center justify-center bg-slate-900">
                            <i class="bi bi-play-circle-fill text-4xl text-white opacity-60"></i>
                        </div>
                        <?php endif; ?>
                        <!-- Badges -->
                        <div class="absolute top-2 left-2 flex gap-1">
                            <span class="px-1.5 py-0.5 rounded text-[8px] font-bold text-white <?php echo $is_gallery ? 'bg-indigo-600' : 'bg-slate-500'; ?>">
                                <?php echo $is_gallery ? 'Gallery' : 'Memory'; ?>
                            </span>
                            <span class="px-1.5 py-0.5 rounded text-[8px] font-bold <?php echo $is_approved ? 'bg-emerald-600 text-white' : 'bg-red-600 text-white'; ?>">
                                <?php echo $is_approved ? '✓ Shown' : '✕ Hidden'; ?>
                            </span>
                        </div>
                    </div>
                    <!-- Info & Actions -->
                    <div class="p-3 space-y-2">
                        <p class="text-[10px] font-bold text-slate-800 dark:text-slate-200 truncate"><?php echo htmlspecialchars($item['title'] ?: $item['file_name']); ?></p>
                        <p class="text-[9px] text-slate-400 truncate"><?php echo htmlspecialchars($item['uploader_name'] ?? 'Admin'); ?></p>
                        <div class="flex gap-1.5 pt-1">
                            <!-- Toggle shown/hidden -->
                            <form method="POST" class="flex-1">
                                <input type="hidden" name="action" value="toggle_gallery">
                                <input type="hidden" name="gal_id" value="<?php echo $item['id']; ?>">
                                <input type="hidden" name="new_status" value="<?php echo $is_approved ? 'rejected' : 'approved'; ?>">
                                <button type="submit"
                                        class="w-full py-1.5 rounded-lg text-[9px] font-bold transition-all border
                                               <?php echo $is_approved
                                                   ? 'text-red-600 bg-red-50 border-red-200 hover:bg-red-100 dark:bg-red-900/20 dark:border-red-700/40 dark:text-red-400'
                                                   : 'text-emerald-600 bg-emerald-50 border-emerald-200 hover:bg-emerald-100 dark:bg-emerald-900/20 dark:border-emerald-700/40 dark:text-emerald-400'; ?>">
                                    <?php echo $is_approved ? 'Hide' : 'Show'; ?>
                                </button>
                            </form>
                            <!-- Delete -->
                            <?php if ($is_gallery): // only delete admin-uploaded gallery items ?>
                            <form method="POST" onsubmit="return confirm('Delete this gallery item permanently?');">
                                <input type="hidden" name="action" value="delete_gallery">
                                <input type="hidden" name="del_id" value="<?php echo $item['id']; ?>">
                                <button type="submit" class="px-3 py-1.5 rounded-lg text-[9px] font-bold text-red-600 bg-red-50 border border-red-200 hover:bg-red-100 transition-all dark:bg-red-900/20 dark:border-red-700/40 dark:text-red-400">
                                    <i class="bi bi-trash-fill"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ══════════════════════════════════════════════════════════════════
         TAB: CONTACT INFO
    ═══════════════════════════════════════════════════════════════════ -->
    <?php if ($tab === 'contact'): ?>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        <!-- Edit Form -->
        <div class="bg-white dark:bg-gray-800 border border-slate-200 dark:border-gray-700 rounded-2xl p-6 shadow-sm">
            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-200 mb-5 pb-3 border-b border-slate-100 dark:border-gray-700 flex items-center gap-2">
                <i class="bi bi-geo-alt-fill text-red-500"></i> Contact Details
            </h3>
            <form method="POST" class="space-y-4">
                <input type="hidden" name="action" value="save_contact">
                <div class="space-y-1">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                        <i class="bi bi-geo-alt mr-1 text-red-400"></i> Office Address
                    </label>
                    <input type="text" name="address"
                           value="<?php echo c($cms,'contact','address','Bahirdar, Ethiopia, Poly (BIT) Campus'); ?>"
                           placeholder="Building / Campus address"
                           class="w-full px-3 py-2.5 border border-slate-200 dark:border-gray-600 rounded-xl text-xs bg-slate-50 dark:bg-gray-700 text-slate-800 dark:text-slate-200 focus:outline-none focus:border-indigo-400">
                </div>
                <div class="space-y-1">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                        <i class="bi bi-telephone mr-1 text-green-400"></i> Phone Number
                    </label>
                    <input type="text" name="phone"
                           value="<?php echo c($cms,'contact','phone','+251906321377'); ?>"
                           placeholder="+251..."
                           class="w-full px-3 py-2.5 border border-slate-200 dark:border-gray-600 rounded-xl text-xs bg-slate-50 dark:bg-gray-700 text-slate-800 dark:text-slate-200 focus:outline-none focus:border-indigo-400">
                </div>
                <div class="space-y-1">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                        <i class="bi bi-envelope mr-1 text-sky-400"></i> Admin Email
                    </label>
                    <input type="email" name="email"
                           value="<?php echo c($cms,'contact','email','admin@ce.edu'); ?>"
                           placeholder="contact@ce.edu"
                           class="w-full px-3 py-2.5 border border-slate-200 dark:border-gray-600 rounded-xl text-xs bg-slate-50 dark:bg-gray-700 text-slate-800 dark:text-slate-200 focus:outline-none focus:border-indigo-400">
                </div>
                <div class="space-y-1">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                        <i class="bi bi-map mr-1 text-indigo-400"></i> Google Maps Embed URL
                    </label>
                    <textarea name="map_url" rows="3"
                              placeholder="Paste the src URL from Google Maps &gt; Share &gt; Embed a map"
                              class="w-full px-3 py-2.5 border border-slate-200 dark:border-gray-600 rounded-xl text-xs bg-slate-50 dark:bg-gray-700 text-slate-800 dark:text-slate-200 focus:outline-none focus:border-indigo-400 resize-none font-mono"><?php echo c($cms,'contact','map_url','https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d31601.82!2d39.6823!3d11.3167!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x163e53c0c58e9b4d%3A0x1ab79b68c07d3b5b!2sHaik%2C%20Ethiopia!5e1!3m2!1sen!2set!4v1700000000000!5m2!1sen!2set'); ?></textarea>
                    <p class="text-[9px] text-slate-400">Go to Google Maps → Share → Embed a map → copy only the <code>src="..."</code> value.</p>
                </div>
                <button type="submit" class="px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 transition-all shadow-sm">
                    <i class="bi bi-save2-fill mr-1.5"></i> Save Contact Info
                </button>
            </form>
        </div>

        <!-- Live Preview -->
        <div class="bg-white dark:bg-gray-800 border border-slate-200 dark:border-gray-700 rounded-2xl p-6 shadow-sm">
            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-200 mb-4 flex items-center gap-2">
                <i class="bi bi-eye-fill text-slate-400"></i> Current Values on Landing Page
            </h3>
            <div class="space-y-4">
                <?php foreach ([
                    ['bi-geo-alt-fill text-red-500','Office Location',    c($cms,'contact','address','Bahirdar, Ethiopia, Poly (BIT) Campus')],
                    ['bi-telephone-fill text-green-500','Phone',          c($cms,'contact','phone','+251906321377')],
                    ['bi-envelope-fill text-sky-500','Email',             c($cms,'contact','email','admin@ce.edu')],
                ] as [$ic,$lbl,$val]): ?>
                <div class="flex items-start gap-3">
                    <div class="w-8 h-8 rounded-lg bg-slate-50 dark:bg-gray-700 flex items-center justify-center shrink-0">
                        <i class="bi <?php echo $ic; ?> text-sm"></i>
                    </div>
                    <div>
                        <span class="block text-[9px] font-bold text-slate-400 uppercase tracking-wider"><?php echo $lbl; ?></span>
                        <span class="text-xs text-slate-700 dark:text-slate-300"><?php echo $val; ?></span>
                    </div>
                </div>
                <?php endforeach; ?>

                <!-- Map preview -->
                <?php $map_url = ($cms['contact']['map_url'] ?? ''); if ($map_url): ?>
                <div class="rounded-xl overflow-hidden border border-slate-200 dark:border-gray-700 aspect-video mt-2">
                    <iframe src="<?php echo htmlspecialchars($map_url); ?>" class="w-full h-full border-0" loading="lazy" allowfullscreen referrerpolicy="no-referrer-when-downgrade"></iframe>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

</div><!-- end .space-y-6 -->

<?php require_once __DIR__ . '/../../includes/dashboard-footer.php'; ?>
