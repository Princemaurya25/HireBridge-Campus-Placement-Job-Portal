<?php
$pageTitle = "My Notifications";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';

requireRole('student');

$userId = $_SESSION['user_id'];

// Handle Mark all as Read
if (isset($_POST['action']) && $_POST['action'] === 'read_all') {
    $token = $_POST['csrf_token'] ?? '';
    if (validateCsrfToken($token)) {
        try {
            $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
            $stmt->execute([$userId]);
            flash('notif_msg', 'All notifications marked as read.', 'bg-emerald-50 text-emerald-800 border-emerald-100');
            redirect('/student/notifications.php');
        } catch (PDOException $e) {
            // Silently continue
        }
    }
}

// Auto mark as read on visit
try {
    $stmtAuto = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmtAuto->execute([$userId]);
} catch (PDOException $e) {
    // Silently continue
}

// Fetch all notifications
try {
    $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$userId]);
    $notifications = $stmt->fetchAll();
} catch (PDOException $e) {
    $notifications = [];
}
?>

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-8 gap-4">
        <div>
            <h1 class="text-2xl font-bold font-outfit text-slate-900">Notifications Feed</h1>
            <p class="text-sm text-slate-500 font-light mt-0.5">Stay updated with shortlist announcements, interview schedules, and placement coordinator updates.</p>
        </div>
        
        <?php if (count($notifications) > 0): ?>
            <form action="/student/notifications.php" method="POST">
                <?php csrfInput(); ?>
                <input type="hidden" name="action" value="read_all">
                <button type="submit" class="px-4 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-semibold rounded-xl shadow-sm transition-all flex items-center space-x-1">
                    <i class="fa-solid fa-circle-check text-emerald-500"></i>
                    <span>Mark All as Read</span>
                </button>
            </form>
        <?php endif; ?>
    </div>

    <!-- Flash message -->
    <?php flash('notif_msg'); ?>

    <div class="bg-white rounded-3xl shadow-sm border border-slate-200/50 p-6 space-y-4">
        <?php if (count($notifications) > 0): ?>
            <div class="divide-y divide-slate-100">
                <?php foreach ($notifications as $notif): ?>
                    <div class="py-4 flex items-start space-x-4 <?php echo $notif['is_read'] == 0 ? 'bg-indigo-50/20 px-3 -mx-3 rounded-2xl border border-indigo-50/50' : ''; ?>">
                        <div class="p-2.5 rounded-xl text-sm <?php echo $notif['is_read'] == 0 ? 'bg-indigo-100 text-indigo-700 font-semibold' : 'bg-slate-100 text-slate-500'; ?>">
                            <i class="fa-solid fa-bell"></i>
                        </div>
                        <div class="flex-grow">
                            <p class="text-sm text-slate-700 leading-normal font-light"><?php echo sanitize($notif['message']); ?></p>
                            <span class="text-[10px] text-slate-400 block mt-1 font-semibold">
                                <i class="fa-regular fa-clock mr-1"></i><?php echo date('M d, Y &bull; g:i a', strtotime($notif['created_at'])); ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-16">
                <div class="w-16 h-16 bg-slate-100 text-slate-400 rounded-full flex items-center justify-center text-2xl mx-auto mb-4">
                    <i class="fa-solid fa-bell-slash"></i>
                </div>
                <h3 class="text-lg font-bold font-outfit text-slate-800">Your Inbox is Empty</h3>
                <p class="text-sm text-slate-500 mt-1 font-light">We will notify you here when companies update your job application statuses.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
