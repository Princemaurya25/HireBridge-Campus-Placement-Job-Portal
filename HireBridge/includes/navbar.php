<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/../config/db.php';

$current_page = basename($_SERVER['PHP_SELF']);
$userName = '';
$unreadCount = 0;

if (isLoggedIn()) {
    $userId = $_SESSION['user_id'];
    $role = $_SESSION['role'];
    
    try {
        if ($role === 'student') {
            $stmt = $pdo->prepare("SELECT first_name, last_name FROM students WHERE user_id = ?");
            $stmt->execute([$userId]);
            $student = $stmt->fetch();
            $userName = $student ? $student['first_name'] . ' ' . $student['last_name'] : 'Student';
            
            // Get unread notification count
            $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
            $stmtCount->execute([$userId]);
            $unreadCount = $stmtCount->fetchColumn();
            
        } elseif ($role === 'company') {
            $stmt = $pdo->prepare("SELECT company_name FROM companies WHERE user_id = ?");
            $stmt->execute([$userId]);
            $company = $stmt->fetch();
            $userName = $company ? $company['company_name'] : 'Company';
        } else {
            $userName = 'System Admin';
        }
    } catch (PDOException $e) {
        $userName = 'User';
    }
}
?>

<nav class="glass-navbar sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex items-center space-x-8">
                <!-- Logo -->
                <a href="/index.php" class="flex items-center space-x-2 flex-shrink-0">
                    <div class="w-9 h-9 rounded-lg bg-gradient-premium flex items-center justify-center text-white font-black text-xl font-outfit shadow-sm">H</div>
                    <span class="text-xl font-extrabold font-outfit text-indigo-700 tracking-tight">HireBridge</span>
                </a>
                
                <!-- Desktop Nav Links -->
                <div class="hidden md:flex space-x-1 items-center">
                    <?php if (!isLoggedIn()): ?>
                        <a href="/index.php" class="px-3 py-2 rounded-md text-sm font-medium <?php echo $current_page === 'index.php' ? 'text-indigo-600 bg-indigo-50/50' : 'text-slate-600 hover:text-indigo-600 hover:bg-slate-50'; ?> transition-colors">Home</a>
                    <?php elseif ($role === 'student'): ?>
                        <a href="/student/dashboard.php" class="px-3 py-2 rounded-md text-sm font-medium <?php echo $current_page === 'dashboard.php' ? 'text-brand-600 bg-brand-50/50 font-semibold' : 'text-slate-600 hover:text-brand-600 hover:bg-slate-50'; ?> transition-colors">Dashboard</a>
                        <a href="/student/search.php" class="px-3 py-2 rounded-md text-sm font-medium <?php echo $current_page === 'search.php' ? 'text-brand-600 bg-brand-50/50 font-semibold' : 'text-slate-600 hover:text-brand-600 hover:bg-slate-50'; ?> transition-colors">Search Jobs</a>
                        <a href="/student/profile.php" class="px-3 py-2 rounded-md text-sm font-medium <?php echo $current_page === 'profile.php' ? 'text-brand-600 bg-brand-50/50 font-semibold' : 'text-slate-600 hover:text-brand-600 hover:bg-slate-50'; ?> transition-colors">My Profile</a>
                        <a href="/student/notifications.php" class="px-3 py-2 rounded-md text-sm font-medium relative <?php echo $current_page === 'notifications.php' ? 'text-brand-600 bg-brand-50/50 font-semibold' : 'text-slate-600 hover:text-brand-600 hover:bg-slate-50'; ?> transition-colors">
                            Notifications
                            <?php if ($unreadCount > 0): ?>
                                <span class="absolute top-0 right-0 -mt-1 -mr-2 bg-rose-500 text-white text-[10px] w-4 h-4 rounded-full flex items-center justify-center font-bold animate-pulse"><?php echo $unreadCount; ?></span>
                            <?php endif; ?>
                        </a>
                    <?php elseif ($role === 'company'): ?>
                        <a href="/company/dashboard.php" class="px-3 py-2 rounded-md text-sm font-medium <?php echo $current_page === 'dashboard.php' ? 'text-brand-600 bg-brand-50/50 font-semibold' : 'text-slate-600 hover:text-brand-600 hover:bg-slate-50'; ?> transition-colors">Dashboard</a>
                        <a href="/company/post-job.php" class="px-3 py-2 rounded-md text-sm font-medium <?php echo $current_page === 'post-job.php' ? 'text-brand-600 bg-brand-50/50 font-semibold' : 'text-slate-600 hover:text-brand-600 hover:bg-slate-50'; ?> transition-colors">Post a Job</a>
                        <a href="/company/manage-jobs.php" class="px-3 py-2 rounded-md text-sm font-medium <?php echo $current_page === 'manage-jobs.php' ? 'text-brand-600 bg-brand-50/50 font-semibold' : 'text-slate-600 hover:text-brand-600 hover:bg-slate-50'; ?> transition-colors">Manage Jobs</a>
                        <a href="/company/applicants.php" class="px-3 py-2 rounded-md text-sm font-medium <?php echo $current_page === 'applicants.php' ? 'text-brand-600 bg-brand-50/50 font-semibold' : 'text-slate-600 hover:text-brand-600 hover:bg-slate-50'; ?> transition-colors">Applicants</a>
                    <?php elseif ($role === 'admin'): ?>
                        <a href="/admin/dashboard.php" class="px-3 py-2 rounded-md text-sm font-medium <?php echo $current_page === 'dashboard.php' ? 'text-indigo-600 bg-indigo-50/50 font-semibold' : 'text-slate-600 hover:text-indigo-600 hover:bg-slate-50'; ?> transition-colors">Admin Panel</a>
                        <a href="/admin/users.php" class="px-3 py-2 rounded-md text-sm font-medium <?php echo $current_page === 'users.php' ? 'text-indigo-600 bg-indigo-50/50 font-semibold' : 'text-slate-600 hover:text-indigo-600 hover:bg-slate-50'; ?> transition-colors">Manage Users</a>
                        <a href="/admin/jobs.php" class="px-3 py-2 rounded-md text-sm font-medium <?php echo $current_page === 'jobs.php' ? 'text-indigo-600 bg-indigo-50/50 font-semibold' : 'text-slate-600 hover:text-indigo-600 hover:bg-slate-50'; ?> transition-colors">Manage Jobs</a>
                        <a href="/admin/reports.php" class="px-3 py-2 rounded-md text-sm font-medium <?php echo $current_page === 'reports.php' ? 'text-indigo-600 bg-indigo-50/50 font-semibold' : 'text-slate-600 hover:text-indigo-600 hover:bg-slate-50'; ?> transition-colors">Reports</a>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Auth Buttons -->
            <div class="flex items-center space-x-4">
                <?php if (isLoggedIn()): ?>
                    <div class="flex items-center space-x-3">
                        <div class="hidden sm:flex flex-col text-right">
                            <span class="text-sm font-semibold text-slate-800"><?php echo sanitize($userName); ?></span>
                            <span class="text-[10px] uppercase font-bold tracking-wider text-indigo-500"><?php echo sanitize($role); ?></span>
                        </div>
                        <div class="h-9 w-9 rounded-full bg-indigo-100 flex items-center justify-center text-indigo-600 font-bold border border-indigo-200">
                            <i class="fa-solid <?php echo $role === 'student' ? 'fa-user-graduate' : ($role === 'company' ? 'fa-building' : 'fa-user-shield'); ?>"></i>
                        </div>
                        <a href="/logout.php" class="text-sm font-medium text-slate-500 hover:text-rose-600 px-3 py-2 rounded-md hover:bg-rose-50 transition-colors flex items-center space-x-1">
                            <i class="fa-solid fa-right-from-bracket"></i>
                            <span class="hidden md:inline">Logout</span>
                        </a>
                    </div>
                <?php else: ?>
                    <a href="/login.php" class="text-sm font-semibold text-indigo-600 hover:text-indigo-700 px-4 py-2 rounded-lg hover:bg-indigo-50 transition-colors">Log In</a>
                    <a href="/register.php" class="text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 px-4 py-2 rounded-lg shadow-sm hover:shadow transition-all">Sign Up</a>
                <?php endif; ?>
                
                <!-- Mobile menu toggle -->
                <button type="button" class="md:hidden p-2 rounded-md text-slate-500 hover:text-indigo-600 hover:bg-slate-100 focus:outline-none" id="mobile-menu-button">
                    <i class="fa-solid fa-bars text-xl" id="mobile-menu-icon"></i>
                </button>
            </div>
        </div>
    </div>
    
    <!-- Mobile Menu -->
    <div class="hidden md:hidden border-t border-slate-100 bg-white shadow-lg" id="mobile-menu">
        <div class="px-2 pt-2 pb-3 space-y-1">
            <?php if (!isLoggedIn()): ?>
                <a href="/index.php" class="block px-3 py-2 rounded-md text-base font-medium <?php echo $current_page === 'index.php' ? 'text-indigo-600 bg-indigo-50' : 'text-slate-600 hover:text-indigo-600 hover:bg-slate-50'; ?>">Home</a>
                <a href="/login.php" class="block px-3 py-2 rounded-md text-base font-medium text-indigo-600 hover:bg-slate-50">Log In</a>
                <a href="/register.php" class="block px-3 py-2 rounded-md text-base font-medium text-indigo-600 hover:bg-slate-50">Sign Up</a>
            <?php elseif ($role === 'student'): ?>
                <a href="/student/dashboard.php" class="block px-3 py-2 rounded-md text-base font-medium <?php echo $current_page === 'dashboard.php' ? 'text-brand-600 bg-brand-50' : 'text-slate-600 hover:text-brand-600 hover:bg-slate-50'; ?>">Dashboard</a>
                <a href="/student/search.php" class="block px-3 py-2 rounded-md text-base font-medium <?php echo $current_page === 'search.php' ? 'text-brand-600 bg-brand-50' : 'text-slate-600 hover:text-brand-600 hover:bg-slate-50'; ?>">Search Jobs</a>
                <a href="/student/profile.php" class="block px-3 py-2 rounded-md text-base font-medium <?php echo $current_page === 'profile.php' ? 'text-brand-600 bg-brand-50' : 'text-slate-600 hover:text-brand-600 hover:bg-slate-50'; ?>">My Profile</a>
                <a href="/student/notifications.php" class="block px-3 py-2 rounded-md text-base font-medium <?php echo $current_page === 'notifications.php' ? 'text-brand-600 bg-brand-50' : 'text-slate-600 hover:text-brand-600 hover:bg-slate-50'; ?>">
                    Notifications (<?php echo $unreadCount; ?>)
                </a>
            <?php elseif ($role === 'company'): ?>
                <a href="/company/dashboard.php" class="block px-3 py-2 rounded-md text-base font-medium <?php echo $current_page === 'dashboard.php' ? 'text-brand-600 bg-brand-50' : 'text-slate-600 hover:text-brand-600 hover:bg-slate-50'; ?>">Dashboard</a>
                <a href="/company/post-job.php" class="block px-3 py-2 rounded-md text-base font-medium <?php echo $current_page === 'post-job.php' ? 'text-brand-600 bg-brand-50' : 'text-slate-600 hover:text-brand-600 hover:bg-slate-50'; ?>">Post a Job</a>
                <a href="/company/manage-jobs.php" class="block px-3 py-2 rounded-md text-base font-medium <?php echo $current_page === 'manage-jobs.php' ? 'text-brand-600 bg-brand-50' : 'text-slate-600 hover:text-brand-600 hover:bg-slate-50'; ?>">Manage Jobs</a>
                <a href="/company/applicants.php" class="block px-3 py-2 rounded-md text-base font-medium <?php echo $current_page === 'applicants.php' ? 'text-brand-600 bg-brand-50' : 'text-slate-600 hover:text-brand-600 hover:bg-slate-50'; ?>">Applicants</a>
            <?php elseif ($role === 'admin'): ?>
                <a href="/admin/dashboard.php" class="block px-3 py-2 rounded-md text-base font-medium <?php echo $current_page === 'dashboard.php' ? 'text-indigo-600 bg-indigo-50' : 'text-slate-600 hover:text-indigo-600 hover:bg-slate-50'; ?>">Admin Panel</a>
                <a href="/admin/users.php" class="block px-3 py-2 rounded-md text-base font-medium <?php echo $current_page === 'users.php' ? 'text-indigo-600 bg-indigo-50' : 'text-slate-600 hover:text-indigo-600 hover:bg-slate-50'; ?>">Manage Users</a>
                <a href="/admin/jobs.php" class="block px-3 py-2 rounded-md text-base font-medium <?php echo $current_page === 'jobs.php' ? 'text-indigo-600 bg-indigo-50' : 'text-slate-600 hover:text-indigo-600 hover:bg-slate-50'; ?>">Manage Jobs</a>
                <a href="/admin/reports.php" class="block px-3 py-2 rounded-md text-base font-medium <?php echo $current_page === 'reports.php' ? 'text-indigo-600 bg-indigo-50' : 'text-slate-600 hover:text-indigo-600 hover:bg-slate-50'; ?>">Reports</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<script>
    // Mobile menu toggle logic
    document.getElementById('mobile-menu-button').addEventListener('click', function() {
        const menu = document.getElementById('mobile-menu');
        const icon = document.getElementById('mobile-menu-icon');
        menu.classList.toggle('hidden');
        if(menu.classList.contains('hidden')) {
            icon.className = 'fa-solid fa-bars text-xl';
        } else {
            icon.className = 'fa-solid fa-xmark text-xl';
        }
    });
</script>
