<?php
$pageTitle = "Student Dashboard";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';

// Restrict to student role
requireRole('student');

$userId = $_SESSION['user_id'];

try {
    // Get student details
    $stmtStudent = $pdo->prepare("SELECT * FROM students WHERE user_id = ?");
    $stmtStudent->execute([$userId]);
    $student = $stmtStudent->fetch();
    
    if (!$student) {
        throw new Exception("Profile not found.");
    }
    
    $studentId = $student['id'];
    
    // Check profile completion (resume check)
    $hasResume = !empty($student['resume_path']);
    $profileComplete = $hasResume && !empty($student['phone']) && !empty($student['graduation_year']);
    
    // Fetch count stats
    // Total Applied
    $stmtApplied = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE student_id = ?");
    $stmtApplied->execute([$studentId]);
    $totalApplied = $stmtApplied->fetchColumn();
    
    // Shortlisted
    $stmtShortlist = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE student_id = ? AND status = 'shortlisted'");
    $stmtShortlist->execute([$studentId]);
    $totalShortlist = $stmtShortlist->fetchColumn();

    // Scheduled Interviews
    $stmtInterviews = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE student_id = ? AND status = 'scheduled'");
    $stmtInterviews->execute([$studentId]);
    $totalInterviews = $stmtInterviews->fetchColumn();
    
    // Offers (selected)
    $stmtOffers = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE student_id = ? AND status = 'selected'");
    $stmtOffers->execute([$studentId]);
    $totalOffers = $stmtOffers->fetchColumn();

    // Fetch Application list
    $stmtList = $pdo->prepare("
        SELECT a.*, j.title as job_title, j.type as job_type, c.company_name, c.logo_path
        FROM applications a
        JOIN jobs j ON a.job_id = j.id
        JOIN companies c ON j.company_id = c.id
        WHERE a.student_id = ?
        ORDER BY a.applied_at DESC
    ");
    $stmtList->execute([$studentId]);
    $applications = $stmtList->fetchAll();

    // Fetch recent notifications
    $stmtNotifications = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 3");
    $stmtNotifications->execute([$userId]);
    $notificationsList = $stmtNotifications->fetchAll();
    
} catch (Exception $e) {
    die("Error loading dashboard data: " . $e->getMessage());
}
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <!-- Profile Completion Alert -->
    <?php if (!$profileComplete): ?>
        <div class="mb-8 p-5 bg-amber-50 border border-amber-200 rounded-3xl flex flex-col sm:flex-row justify-between items-start sm:items-center space-y-4 sm:space-y-0">
            <div class="flex items-start space-x-3">
                <div class="p-2.5 bg-amber-100 text-amber-800 rounded-xl mt-0.5">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
                <div>
                    <h3 class="font-bold text-amber-900 text-sm">Complete Your Placement Profile</h3>
                    <p class="text-xs text-amber-700 mt-0.5 font-light">To apply for active job listings, you must upload your resume and complete your education details.</p>
                </div>
            </div>
            <a href="/student/profile.php" class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold rounded-xl shadow-sm transition-colors">
                Update Profile
            </a>
        </div>
    <?php endif; ?>

    <!-- Welcome Block -->
    <div class="mb-8 flex flex-col md:flex-row justify-between items-start md:items-center space-y-4 md:space-y-0 bg-white p-6 rounded-3xl shadow-sm border border-slate-200/50">
        <div>
            <h1 class="text-2xl font-bold font-outfit text-slate-900">Welcome back, <?php echo sanitize($student['first_name']); ?>!</h1>
            <p class="text-sm text-slate-500 font-light mt-0.5">Track your college placements, job application statuses, and interview schedules.</p>
        </div>
        <a href="/student/search.php" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl shadow-md hover:shadow-indigo-500/20 transition-all flex items-center space-x-2">
            <i class="fa-solid fa-briefcase"></i>
            <span>Search & Apply Jobs</span>
        </a>
    </div>

    <!-- Placement Counters Grid -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <!-- Metric Card -->
        <div class="bg-white p-5 rounded-3xl shadow-sm border border-slate-200/50 flex items-center space-x-4 hover-scale">
            <div class="p-3 bg-indigo-50 text-indigo-600 rounded-2xl text-xl"><i class="fa-solid fa-paper-plane"></i></div>
            <div>
                <span class="text-2xl font-bold font-outfit text-slate-800"><?php echo $totalApplied; ?></span>
                <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Jobs Applied</p>
            </div>
        </div>
        <!-- Metric Card -->
        <div class="bg-white p-5 rounded-3xl shadow-sm border border-slate-200/50 flex items-center space-x-4 hover-scale">
            <div class="p-3 bg-emerald-50 text-emerald-600 rounded-2xl text-xl"><i class="fa-solid fa-circle-check"></i></div>
            <div>
                <span class="text-2xl font-bold font-outfit text-slate-800"><?php echo $totalShortlist; ?></span>
                <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Shortlisted</p>
            </div>
        </div>
        <!-- Metric Card -->
        <div class="bg-white p-5 rounded-3xl shadow-sm border border-slate-200/50 flex items-center space-x-4 hover-scale">
            <div class="p-3 bg-amber-50 text-amber-600 rounded-2xl text-xl"><i class="fa-solid fa-calendar-check"></i></div>
            <div>
                <span class="text-2xl font-bold font-outfit text-slate-800"><?php echo $totalInterviews; ?></span>
                <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Interviews</p>
            </div>
        </div>
        <!-- Metric Card -->
        <div class="bg-white p-5 rounded-3xl shadow-sm border border-slate-200/50 flex items-center space-x-4 hover-scale">
            <div class="p-3 bg-purple-50 text-purple-600 rounded-2xl text-xl"><i class="fa-solid fa-trophy"></i></div>
            <div>
                <span class="text-2xl font-bold font-outfit text-slate-800"><?php echo $totalOffers; ?></span>
                <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Offers Received</p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <!-- Applications History List (Left) -->
        <div class="lg:col-span-8 bg-white rounded-3xl shadow-sm border border-slate-200/50 p-6 flex flex-col justify-between">
            <div>
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-lg font-bold font-outfit text-slate-900">Application History</h2>
                    <span class="text-xs font-semibold text-slate-400"><?php echo count($applications); ?> Applications</span>
                </div>
                
                <?php if (count($applications) > 0): ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm border-collapse">
                            <thead>
                                <tr class="text-slate-400 text-xs font-bold uppercase border-b border-slate-100 pb-3">
                                    <th class="py-3 font-semibold">Job Details</th>
                                    <th class="py-3 font-semibold">Applied On</th>
                                    <th class="py-3 font-semibold">Status</th>
                                    <th class="py-3 font-semibold text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <?php foreach ($applications as $app): ?>
                                    <tr class="hover:bg-slate-50/50 transition-colors">
                                        <td class="py-4">
                                            <span class="font-bold text-slate-800 block text-sm"><?php echo sanitize($app['job_title']); ?></span>
                                            <span class="text-xs text-slate-400 font-medium"><?php echo sanitize($app['company_name']); ?> &bull; <?php echo sanitize($app['job_type']); ?></span>
                                        </td>
                                        <td class="py-4 text-xs text-slate-500 font-medium">
                                            <?php echo date('M d, Y', strtotime($app['applied_at'])); ?>
                                        </td>
                                        <td class="py-4">
                                            <span class="badge-pill badge-<?php echo sanitize($app['status']); ?>">
                                                <?php echo ucfirst(sanitize($app['status'])); ?>
                                            </span>
                                        </td>
                                        <td class="py-4 text-right">
                                            <a href="/<?php echo sanitize($app['resume_path']); ?>" target="_blank" class="text-indigo-600 hover:text-indigo-700 text-xs font-bold inline-flex items-center space-x-1">
                                                <i class="fa-solid fa-file-pdf"></i>
                                                <span>View Resume</span>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-16 border border-dashed border-slate-200 rounded-2xl bg-slate-50/40">
                        <div class="w-14 h-14 bg-slate-100 text-slate-400 rounded-full flex items-center justify-center text-xl mx-auto mb-3">
                            <i class="fa-solid fa-folder-open"></i>
                        </div>
                        <h4 class="font-bold text-slate-700 text-sm">No Applications Submitted</h4>
                        <p class="text-xs text-slate-400 mt-1 font-light">Find suitable jobs in the search tab and start applying.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right Side panels -->
        <div class="lg:col-span-4 space-y-6">
            <!-- Profile Summary Card -->
            <div class="bg-white rounded-3xl shadow-sm border border-slate-200/50 p-6">
                <div class="flex items-center space-x-4 mb-6">
                    <div class="w-12 h-12 bg-gradient-premium rounded-2xl flex items-center justify-center text-white font-extrabold text-lg">
                        <?php echo strtoupper(substr($student['first_name'], 0, 1) . substr($student['last_name'], 0, 1)); ?>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-800 text-sm"><?php echo sanitize($student['first_name'] . ' ' . $student['last_name']); ?></h3>
                        <p class="text-xs text-slate-400 font-medium">Graduation Year: <?php echo sanitize($student['graduation_year'] ?? 'Not set'); ?></p>
                    </div>
                </div>
                
                <div class="space-y-3.5 text-xs text-slate-600">
                    <div class="flex justify-between items-center pb-2 border-b border-slate-100">
                        <span class="text-slate-400 font-medium">Email</span>
                        <span class="font-bold text-slate-800"><?php echo sanitize($_SESSION['email']); ?></span>
                    </div>
                    <div class="flex justify-between items-center pb-2 border-b border-slate-100">
                        <span class="text-slate-400 font-medium">Phone</span>
                        <span class="font-bold text-slate-800"><?php echo sanitize($student['phone'] ?? 'Not set'); ?></span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-slate-400 font-medium">Resume File</span>
                        <?php if ($hasResume): ?>
                            <a href="/<?php echo sanitize($student['resume_path']); ?>" target="_blank" class="font-bold text-indigo-600 hover:text-indigo-700 flex items-center space-x-1">
                                <i class="fa-solid fa-file-pdf text-rose-500"></i>
                                <span class="underline">View PDF</span>
                            </a>
                        <?php else: ?>
                            <span class="text-rose-500 font-bold"><i class="fa-solid fa-xmark mr-0.5"></i> Missing</span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <a href="/student/profile.php" class="w-full mt-6 block text-center py-2.5 bg-slate-50 border border-slate-200 hover:bg-slate-100 text-slate-700 text-xs font-bold rounded-xl transition-all">
                    Edit Profile Details
                </a>
            </div>

            <!-- Recent Notifications Quick panel -->
            <div class="bg-white rounded-3xl shadow-sm border border-slate-200/50 p-6">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-sm font-bold font-outfit text-slate-900">Notifications</h2>
                    <a href="/student/notifications.php" class="text-xs font-semibold text-indigo-600 hover:underline">See All</a>
                </div>
                
                <div class="space-y-3">
                    <?php if (count($notificationsList) > 0): ?>
                        <?php foreach ($notificationsList as $notif): ?>
                            <div class="p-3 bg-slate-50 border border-slate-100 rounded-2xl <?php echo $notif['is_read'] == 0 ? 'bg-indigo-50/40 border-indigo-100/50' : ''; ?>">
                                <p class="text-xs text-slate-600 leading-normal font-light"><?php echo sanitize($notif['message']); ?></p>
                                <span class="text-[9px] text-slate-400 block mt-1 font-medium"><?php echo date('M d, g:i a', strtotime($notif['created_at'])); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-6 text-xs text-slate-400 font-light">
                            No notifications received yet.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
