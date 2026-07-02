<?php
$pageTitle = "Company Dashboard";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';

// Restrict to company role
requireRole('company');

$userId = $_SESSION['user_id'];

try {
    // Get Company Profile info
    $stmtComp = $pdo->prepare("SELECT * FROM companies WHERE user_id = ?");
    $stmtComp->execute([$userId]);
    $company = $stmtComp->fetch();
    
    if (!$company) {
        throw new Exception("Company profile not found.");
    }
    
    $companyId = $company['id'];
    $isApproved = ($company['status'] === 'approved');

    // Stats
    // 1. Total Jobs Posted
    $stmtJobsCount = $pdo->prepare("SELECT COUNT(*) FROM jobs WHERE company_id = ?");
    $stmtJobsCount->execute([$companyId]);
    $totalJobs = $stmtJobsCount->fetchColumn();

    // 2. Active Jobs
    $stmtActiveJobsCount = $pdo->prepare("SELECT COUNT(*) FROM jobs WHERE company_id = ? AND status = 'active'");
    $stmtActiveJobsCount->execute([$companyId]);
    $activeJobs = $stmtActiveJobsCount->fetchColumn();

    // 3. Total Applicants
    $stmtAppsCount = $pdo->prepare("
        SELECT COUNT(*) 
        FROM applications a
        JOIN jobs j ON a.job_id = j.id
        WHERE j.company_id = ?
    ");
    $stmtAppsCount->execute([$companyId]);
    $totalApplicants = $stmtAppsCount->fetchColumn();

    // 4. Shortlisted / Scheduled Candidates
    $stmtShortCount = $pdo->prepare("
        SELECT COUNT(*) 
        FROM applications a
        JOIN jobs j ON a.job_id = j.id
        WHERE j.company_id = ? AND a.status IN ('shortlisted', 'scheduled')
    ");
    $stmtShortCount->execute([$companyId]);
    $totalShortlisted = $stmtShortCount->fetchColumn();

    // Fetch Recent Applicants (limit 5)
    $stmtRecentApps = $pdo->prepare("
        SELECT a.*, s.first_name, s.last_name, s.education, s.graduation_year, j.title as job_title
        FROM applications a
        JOIN jobs j ON a.job_id = j.id
        JOIN students s ON a.student_id = s.id
        WHERE j.company_id = ?
        ORDER BY a.applied_at DESC
        LIMIT 5
    ");
    $stmtRecentApps->execute([$companyId]);
    $recentApplicants = $stmtRecentApps->fetchAll();

    // Fetch Job Listings Summary
    $stmtJobsSummary = $pdo->prepare("
        SELECT j.*, COUNT(a.id) as app_count
        FROM jobs j
        LEFT JOIN applications a ON j.id = a.job_id
        WHERE j.company_id = ?
        GROUP BY j.id
        ORDER BY j.created_at DESC
        LIMIT 5
    ");
    $stmtJobsSummary->execute([$companyId]);
    $jobsSummary = $stmtJobsSummary->fetchAll();

} catch (Exception $e) {
    die("Error loading recruiter dashboard: " . $e->getMessage());
}
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <!-- Unapproved Recruiter Warning -->
    <?php if (!$isApproved): ?>
        <div class="mb-8 p-5 bg-amber-50 border border-amber-200 rounded-3xl flex items-start space-x-3 shadow-sm">
            <div class="p-2.5 bg-amber-100 text-amber-800 rounded-xl mt-0.5">
                <i class="fa-solid fa-clock-rotate-left"></i>
            </div>
            <div>
                <h3 class="font-bold text-amber-900 text-sm">Account Status: Pending Approval</h3>
                <p class="text-xs text-amber-700 mt-1 font-light leading-relaxed">
                    Your company account is currently pending administrator verification. You can prepare drafts, fill in your details, and preview the interface. Once approved, your jobs will automatically become active and searchable for university students.
                </p>
            </div>
        </div>
    <?php endif; ?>

    <!-- Welcome recruiter header -->
    <div class="mb-8 flex flex-col sm:flex-row justify-between items-start sm:items-center space-y-4 sm:space-y-0 bg-white p-6 rounded-3xl border border-slate-200/50 shadow-sm">
        <div>
            <h1 class="text-2xl font-bold font-outfit text-slate-900"><?php echo sanitize($company['company_name']); ?></h1>
            <p class="text-sm text-slate-500 font-light mt-0.5">Recruitment Hub. Monitor applications, schedule interviews, and source talent.</p>
        </div>
        <div class="flex space-x-2">
            <a href="/company/post-job.php" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl shadow-md hover:shadow-indigo-500/20 transition-all flex items-center space-x-2">
                <i class="fa-solid fa-plus"></i>
                <span>Post new Job</span>
            </a>
        </div>
    </div>

    <!-- Counters panel -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <div class="bg-white p-5 rounded-3xl shadow-sm border border-slate-200/50 flex items-center space-x-4 hover-scale">
            <div class="p-3 bg-indigo-50 text-indigo-600 rounded-2xl text-xl"><i class="fa-solid fa-briefcase"></i></div>
            <div>
                <span class="text-2xl font-bold font-outfit text-slate-800"><?php echo $totalJobs; ?></span>
                <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Jobs Posted</p>
            </div>
        </div>
        <div class="bg-white p-5 rounded-3xl shadow-sm border border-slate-200/50 flex items-center space-x-4 hover-scale">
            <div class="p-3 bg-emerald-50 text-emerald-600 rounded-2xl text-xl"><i class="fa-solid fa-signal"></i></div>
            <div>
                <span class="text-2xl font-bold font-outfit text-slate-800"><?php echo $activeJobs; ?></span>
                <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Active Openings</p>
            </div>
        </div>
        <div class="bg-white p-5 rounded-3xl shadow-sm border border-slate-200/50 flex items-center space-x-4 hover-scale">
            <div class="p-3 bg-sky-50 text-sky-600 rounded-2xl text-xl"><i class="fa-solid fa-user-group"></i></div>
            <div>
                <span class="text-2xl font-bold font-outfit text-slate-800"><?php echo $totalApplicants; ?></span>
                <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Total Applicants</p>
            </div>
        </div>
        <div class="bg-white p-5 rounded-3xl shadow-sm border border-slate-200/50 flex items-center space-x-4 hover-scale">
            <div class="p-3 bg-amber-50 text-amber-600 rounded-2xl text-xl"><i class="fa-solid fa-user-clock"></i></div>
            <div>
                <span class="text-2xl font-bold font-outfit text-slate-800"><?php echo $totalShortlisted; ?></span>
                <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Shortlisted/Interviews</p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        
        <!-- Job Postings Summary (Left) -->
        <div class="lg:col-span-7 bg-white rounded-3xl shadow-sm border border-slate-200/50 p-6 flex flex-col justify-between">
            <div>
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-base font-bold font-outfit text-slate-900">Active Job Listings</h2>
                    <a href="/company/manage-jobs.php" class="text-xs font-semibold text-indigo-600 hover:underline">Manage All</a>
                </div>
                
                <?php if (count($jobsSummary) > 0): ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm border-collapse">
                            <thead>
                                <tr class="text-slate-400 text-xs font-bold uppercase border-b border-slate-100 pb-3">
                                    <th class="py-3 font-semibold">Job Title</th>
                                    <th class="py-3 font-semibold">Type</th>
                                    <th class="py-3 font-semibold">Applications</th>
                                    <th class="py-3 font-semibold">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <?php foreach ($jobsSummary as $job): ?>
                                    <tr class="hover:bg-slate-50/50 transition-colors">
                                        <td class="py-4">
                                            <span class="font-bold text-slate-800 block text-sm"><?php echo sanitize($job['title']); ?></span>
                                            <span class="text-[10px] text-slate-400 font-semibold uppercase tracking-wider"><?php echo sanitize($job['location']); ?></span>
                                        </td>
                                        <td class="py-4 text-xs text-slate-600 font-medium">
                                            <?php echo sanitize($job['type']); ?>
                                        </td>
                                        <td class="py-4 font-bold text-slate-700 text-xs">
                                            <a href="/company/applicants.php?job_id=<?php echo $job['id']; ?>" class="text-indigo-600 hover:underline">
                                                <?php echo $job['app_count']; ?> applied
                                            </a>
                                        </td>
                                        <td class="py-4">
                                            <span class="badge-pill bg-<?php echo $job['status'] === 'active' ? 'emerald' : 'slate'; ?>-50 text-<?php echo $job['status'] === 'active' ? 'emerald' : 'slate'; ?>-700">
                                                <?php echo ucfirst(sanitize($job['status'])); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-16 border border-dashed border-slate-200 rounded-2xl bg-slate-50/40">
                        <div class="w-14 h-14 bg-slate-100 text-slate-400 rounded-full flex items-center justify-center text-xl mx-auto mb-3">
                            <i class="fa-solid fa-briefcase"></i>
                        </div>
                        <h4 class="font-bold text-slate-700 text-sm">No Jobs Posted</h4>
                        <p class="text-xs text-slate-400 mt-1 font-light">Create your first campus recruitment job post using the button above.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recent Applicants (Right) -->
        <div class="lg:col-span-5 bg-white rounded-3xl shadow-sm border border-slate-200/50 p-6">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-base font-bold font-outfit text-slate-900">Recent Candidates</h2>
                <a href="/company/applicants.php" class="text-xs font-semibold text-indigo-600 hover:underline">View All</a>
            </div>
            
            <div class="space-y-4">
                <?php if (count($recentApplicants) > 0): ?>
                    <?php foreach ($recentApplicants as $app): ?>
                        <div class="p-4 bg-slate-50 border border-slate-100 rounded-2xl flex justify-between items-start">
                            <div>
                                <span class="font-bold text-slate-800 block text-xs"><?php echo sanitize($app['first_name'] . ' ' . $app['last_name']); ?></span>
                                <span class="text-[10px] text-slate-400 font-medium block mt-0.5">Applied: <?php echo sanitize($app['job_title']); ?></span>
                                <span class="text-[10px] text-slate-500 block mt-1 font-light font-outfit italic truncate max-w-xs"><?php echo sanitize($app['education']); ?> (Grad: <?php echo $app['graduation_year']; ?>)</span>
                            </div>
                            <span class="badge-pill badge-<?php echo sanitize($app['status']); ?>">
                                <?php echo ucfirst(sanitize($app['status'])); ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center py-16 text-xs text-slate-400 font-light">
                        No applications received yet.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
