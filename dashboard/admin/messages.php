<?php
/**
 * Admin Contact Messages Panel
 */
$page_title = "Contact Messages";
require_once __DIR__ . '/../../includes/dashboard-header.php';

// Verify Admin privileges
require_login(['admin']);

$success_msg = "";
$error_msg = "";

// 1. Process Actions (Archive, Delete, Reply Mock)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $msg_id = (int)$_POST['msg_id'];

    // ARCHIVE MESSAGE
    if ($action === 'archive') {
        try {
            $stmt = $pdo->prepare("UPDATE contact_messages SET status = 'read' WHERE id = ?");
            $stmt->execute([$msg_id]);
            
            // Log activity
            $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'UPDATE', 'contact_messages', ?, 'Admin archived contact message')");
            $log_stmt->execute([$user_id, $msg_id]);

            $success_msg = "Message marked as read/archived.";
        } catch (PDOException $e) {
            $error_msg = "Failed to archive message.";
        }
    }

    // DELETE MESSAGE
    elseif ($action === 'delete') {
        try {
            $pdo->prepare("DELETE FROM contact_messages WHERE id = ?")->execute([$msg_id]);
            
            // Log activity
            $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'DELETE', 'contact_messages', ?, 'Admin deleted contact message')");
            $log_stmt->execute([$user_id, $msg_id]);

            $success_msg = "Message deleted successfully.";
        } catch (PDOException $e) {
            $error_msg = "Failed to delete message.";
        }
    }

    // REPLY MOCK
    elseif ($action === 'reply_mock') {
        $reply_body = trim($_POST['reply_body'] ?? '');
        if (empty($reply_body)) {
            $error_msg = "Reply body cannot be empty.";
        } else {
            try {
                // Mock reply simulation: mark as read/replied
                $stmt = $pdo->prepare("UPDATE contact_messages SET status = 'read' WHERE id = ?");
                $stmt->execute([$msg_id]);

                // Log activity
                $log_stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, target_table, target_id, description) VALUES (?, 'UPDATE', 'contact_messages', ?, ?)");
                $desc = "Admin sent mock reply email to contact query ID $msg_id";
                $log_stmt->execute([$user_id, $msg_id, $desc]);

                $success_msg = "Mock reply sent and query marked as completed.";
            } catch (PDOException $e) {
                $error_msg = "Failed to complete reply action.";
            }
        }
    }
}

// 2. Fetch list of messages
$messages = [];
try {
    $messages = $pdo->query("SELECT * FROM contact_messages ORDER BY id DESC")->fetchAll();
} catch (PDOException $e) {
    // Isolated
}

// Select active message details
$active_msg = null;
$selected_id = (int)($_GET['id'] ?? ($messages[0]['id'] ?? 0));
if ($selected_id > 0) {
    foreach ($messages as $m) {
        if ((int)$m['id'] === $selected_id) {
            $active_msg = $m;
            break;
        }
    }
}
?>

<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Inbound Messages</h1>
        <p class="text-sm text-slate-500 dark:text-gray-400 font-light mt-0.5">Review contact form submissions from the public portal, log replies, or archive inquiries.</p>
    </div>

    <!-- Alerts -->
    <?php if (!empty($success_msg)): ?>
        <div class="p-4 rounded-xl text-xs bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-700/40 flex items-start gap-2.5">
            <i class="bi bi-check-circle-fill text-sm shrink-0"></i>
            <span class="font-light leading-relaxed"><?php echo htmlspecialchars($success_msg); ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($error_msg)): ?>
        <div class="p-4 rounded-xl text-xs bg-red-50 dark:bg-red-900/20 text-red-700 dark:text-red-300 border border-red-200 dark:border-red-700/40 flex items-start gap-2.5">
            <i class="bi bi-exclamation-octagon-fill text-sm shrink-0"></i>
            <span class="font-light leading-relaxed"><?php echo htmlspecialchars($error_msg); ?></span>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- Left: Messages List -->
        <div class="bg-white dark:bg-gray-800 border border-slate-200 dark:border-gray-700 rounded-2xl shadow-sm flex flex-col" style="min-height: 300px; max-height: 80vh;">
            <h3 class="text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider p-4 border-b border-slate-100 dark:border-gray-700 flex items-center gap-2">
                <i class="bi bi-inbox-fill text-indigo-500"></i> Inbox
                <span class="ml-auto text-[9px] font-light text-slate-400"><?php echo count($messages); ?> messages</span>
            </h3>
            
            <div class="overflow-y-auto flex-grow divide-y divide-slate-100 dark:divide-gray-700">
                <?php if (empty($messages)): ?>
                    <p class="text-xs text-slate-400 italic text-center py-10">No messages in inbox.</p>
                <?php else: ?>
                    <?php foreach ($messages as $m):
                        $is_new = ($m['status'] === 'new');
                    ?>
                        <a href="messages.php?id=<?php echo $m['id']; ?>"
                           class="block p-4 hover:bg-slate-50 dark:hover:bg-gray-750 transition-all
                                  <?php echo $selected_id == $m['id'] ? 'bg-indigo-50 dark:bg-indigo-900/20 border-l-4 border-indigo-500' : ''; ?>">
                            <div class="flex justify-between items-center text-[10px] gap-2">
                                <span class="font-bold text-slate-700 dark:text-slate-300 truncate flex items-center gap-1">
                                    <?php if ($is_new): ?>
                                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-500 shrink-0"></span>
                                    <?php endif; ?>
                                    <?php echo htmlspecialchars($m['name']); ?>
                                </span>
                                <span class="text-slate-400 font-light shrink-0"><?php echo date('M d', strtotime($m['submitted_at'] ?? 'now')); ?></span>
                            </div>
                            <span class="font-semibold text-xs text-slate-800 dark:text-slate-200 block mt-1 truncate"><?php echo htmlspecialchars($m['subject'] ?? 'Inquiry'); ?></span>
                            <span class="text-[10px] text-slate-400 dark:text-gray-500 font-light block mt-0.5 truncate"><?php echo htmlspecialchars($m['message']); ?></span>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right: Message Detail -->
        <div class="lg:col-span-2 bg-white dark:bg-gray-800 border border-slate-200 dark:border-gray-700 rounded-2xl p-5 sm:p-6 shadow-sm flex flex-col" style="min-height: 300px; max-height: 80vh;">
            <?php if ($active_msg): ?>
                <div class="space-y-5 overflow-y-auto flex-grow pr-1">
                    <!-- Header -->
                    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-start gap-2 border-b border-slate-100 dark:border-gray-700 pb-4">
                        <div class="flex-1 min-w-0">
                            <h3 class="text-base font-bold text-slate-900 dark:text-white leading-snug"><?php echo htmlspecialchars($active_msg['subject'] ?? 'Department Inquiry'); ?></h3>
                            <div class="text-xs text-slate-500 dark:text-gray-400 font-light mt-1 flex flex-wrap gap-1 items-center">
                                <span>From:</span>
                                <strong class="text-slate-700 dark:text-slate-300 font-semibold"><?php echo htmlspecialchars($active_msg['name']); ?></strong>
                                <a href="mailto:<?php echo htmlspecialchars($active_msg['email']); ?>"
                                   class="text-indigo-500 hover:underline font-medium truncate max-w-[200px]"><?php echo htmlspecialchars($active_msg['email']); ?></a>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span class="px-2 py-0.5 rounded-full text-[9px] font-bold uppercase
                                <?php echo $active_msg['status'] === 'new'
                                    ? 'bg-indigo-100 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400'
                                    : 'bg-slate-100 dark:bg-gray-700 text-slate-500 dark:text-gray-400'; ?>">
                                <?php echo htmlspecialchars($active_msg['status']); ?>
                            </span>
                            <span class="text-[10px] text-slate-400 dark:text-gray-500 font-light whitespace-nowrap"><?php echo date('M d, Y · h:i A', strtotime($active_msg['submitted_at'] ?? 'now')); ?></span>
                        </div>
                    </div>

                    <!-- Message body -->
                    <div class="space-y-2">
                        <span class="block text-[10px] font-bold text-slate-400 dark:text-gray-500 uppercase tracking-wider">Message</span>
                        <div class="p-4 rounded-2xl bg-slate-50 dark:bg-gray-700/50 border border-slate-200 dark:border-gray-700 text-xs text-slate-700 dark:text-slate-300 font-light leading-relaxed whitespace-pre-line">
                            <?php echo htmlspecialchars($active_msg['message']); ?>
                        </div>
                    </div>

                    <!-- Reply form -->
                    <div class="pt-3 border-t border-slate-100 dark:border-gray-700 space-y-3">
                        <h4 class="text-xs font-bold text-slate-800 dark:text-slate-200 uppercase tracking-wider">Send Reply Email</h4>
                        <form action="messages.php?id=<?php echo $selected_id; ?>" method="POST" class="space-y-3">
                            <input type="hidden" name="action" value="reply_mock">
                            <input type="hidden" name="msg_id" value="<?php echo $active_msg['id']; ?>">
                            <textarea name="reply_body" rows="4"
                                      class="w-full px-3 py-2.5 border border-slate-200 dark:border-gray-600 rounded-xl text-xs bg-slate-50 dark:bg-gray-700 text-slate-700 dark:text-slate-300 focus:outline-none focus:border-indigo-400 resize-none"
                                      placeholder="Type reply message here..."></textarea>
                            <button type="submit"
                                    class="px-5 py-2 rounded-xl text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 transition-all shadow-sm">
                                <i class="bi bi-reply-fill mr-1.5"></i>Send Reply
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Footer actions -->
                <div class="pt-4 border-t border-slate-100 dark:border-gray-700 flex flex-wrap justify-end gap-2 mt-4">
                    <form action="messages.php" method="POST" class="inline">
                        <input type="hidden" name="action" value="archive">
                        <input type="hidden" name="msg_id" value="<?php echo $active_msg['id']; ?>">
                        <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-gray-700 hover:bg-slate-200 dark:hover:bg-gray-600 transition-all">
                            <i class="bi bi-check2 mr-1"></i>Mark as Read
                        </button>
                    </form>
                    <form action="messages.php" method="POST" onsubmit="return confirm('Delete this message permanently?');" class="inline">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="msg_id" value="<?php echo $active_msg['id']; ?>">
                        <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-700/40 hover:bg-red-100 transition-all">
                            <i class="bi bi-trash-fill mr-1"></i>Delete
                        </button>
                    </form>
                </div>
            <?php else: ?>
                <div class="h-full flex flex-col items-center justify-center text-slate-400 dark:text-gray-500 text-xs text-center gap-3 py-12">
                    <i class="bi bi-envelope-open text-4xl text-slate-300 dark:text-gray-600"></i>
                    <p class="font-light">Select a message from the inbox to read it.</p>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../../includes/dashboard-footer.php'; ?>
