<?php
$pageTitle = "Manage Jobs";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';

requireRole('company');

$userId = $_SESSION['user_id'];
$error = '';

try {
    // Get Company Profile info
    $stmtComp = $pdo->prepare("SELECT id FROM companies WHERE user_id = ?");
    $stmtComp->execute([$userId]);
    $companyId = $stmtComp->fetchColumn();
    
    if (!$companyId) {
        throw new Exception("Company profile not found.");
    }
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}

// Handle Status Toggle (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $jobId = filter_var($_POST['job_id'], FILTER_VALIDATE_INT);
    $action = $_POST['action'];
    $token = $_POST['csrf_token'] ?? '';
    
    if (!validateCsrfToken($token)) {
        $error = "CSRF security check failed.";
    } elseif ($jobId) {
        try {
            // Verify ownership
            $stmtVerify = $pdo->prepare("SELECT id FROM jobs WHERE id = ? AND company_id = ?");
            $stmtVerify->execute([$jobId, $companyId]);
            if ($stmtVerify->fetch()) {
                if ($action === 'delete') {
                    $stmtDel = $pdo->prepare("DELETE FROM jobs WHERE id = ?");
                    $stmtDel->execute([$jobId]);
                    flash('job_manage', 'Job posting deleted successfully.', 'bg-emerald-50 text-emerald-800 border-emerald-100');
                } elseif ($action === 'status') {
                    $newStatus = $_POST['status'] ?? 'active';
                    if (in_array($newStatus, ['active', 'filled', 'expired'])) {
                        $stmtStatus = $pdo->prepare("UPDATE jobs SET status = ? WHERE id = ?");
                        $stmtStatus->execute([$newStatus, $jobId]);
                        flash('job_manage', "Job status updated to '$newStatus'.", 'bg-emerald-50 text-emerald-800 border-emerald-100');
                    }
                }
                redirect('/company/manage-jobs.php');
            } else {
                $error = "Access denied: You do not own this job listing.";
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// Fetch all jobs for company
try {
    $stmtJobs = $pdo->prepare("
        SELECT j.*, 
               COUNT(a.id) as total_apps,
               SUM(CASE WHEN a.status = 'shortlisted' THEN 1 ELSE 0 END) as total_shortlisted,
               SUM(CASE WHEN a.status = 'scheduled' THEN 1 ELSE 0 END) as total_scheduled,
               SUM(CASE WHEN a.status = 'selected' THEN 1 ELSE 0 END) as total_selected
        FROM jobs j
        LEFT JOIN applications a ON j.id = a.job_id
        WHERE j.company_id = ?
        GROUP BY j.id
        ORDER BY j.created_at DESC
    ");
    $stmtJobs->execute([$companyId]);
    $jobs = $stmtJobs->fetchAll();
} catch (PDOException $e) {
    die("Database error loading jobs: " . $e->getMessage());
}
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-8 gap-4">
        <div>
            <h1 class="text-2xl font-bold font-outfit text-slate-900">Manage Job Openings</h1>
            <p class="text-sm text-slate-500 font-light mt-0.5">Control publication statuses, delete openings, and audit applicant metrics.</p>
        </div>
        <a href="/company/post-job.php" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl shadow-md hover:shadow-indigo-500/20 transition-all flex items-center space-x-2">
            <i class="fa-solid fa-plus"></i>
            <span>Post new Job</span>
        </a>
    </div>

    <!-- Error Banner -->
    <?php if (!empty($error)): ?>
        <div class="p-4 mb-6 text-sm text-rose-800 bg-rose-50 border border-rose-100 rounded-xl flex items-center space-x-2">
            <i class="fa-solid fa-triangle-exclamation text-rose-500"></i>
            <span><?php echo sanitize($error); ?></span>
        </div>
    <?php endif; ?>

    <!-- Flash message -->
    <?php flash('job_manage'); ?>

    <div class="bg-white rounded-3xl shadow-sm border border-slate-200/50 p-6">
        <?php if (count($jobs) > 0): ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm border-collapse">
                    <thead>
                        <tr class="text-slate-400 text-xs font-bold uppercase border-b border-slate-100 pb-3">
                            <th class="py-3 font-semibold">Job Title & location</th>
                            <th class="py-3 font-semibold">Type</th>
                            <th class="py-3 font-semibold text-center">Applicants</th>
                            <th class="py-3 font-semibold text-center">Shortlist / Schedule / Selection</th>
                            <th class="py-3 font-semibold">Status</th>
                            <th class="py-3 font-semibold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($jobs as $job): ?>
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="py-4">
                                    <span class="font-bold text-slate-800 block text-sm"><?php echo sanitize($job['title']); ?></span>
                                    <span class="text-xs text-slate-400 font-medium"><i class="fa-solid fa-location-dot mr-1"></i><?php echo sanitize($job['location']); ?> &bull; Posted <?php echo date('M d, Y', strtotime($job['created_at'])); ?></span>
                                </td>
                                <td class="py-4 text-xs text-slate-600 font-medium">
                                    <?php echo sanitize($job['type']); ?>
                                </td>
                                <td class="py-4 text-center font-extrabold text-slate-700 text-sm">
                                    <a href="/company/applicants.php?job_id=<?php echo $job['id']; ?>" class="text-indigo-600 hover:underline">
                                        <?php echo $job['total_apps']; ?>
                                    </a>
                                </td>
                                <td class="py-4 text-center text-xs text-slate-500 font-medium">
                                    <span class="text-emerald-600 font-semibold" title="Shortlisted"><?php echo $job['total_shortlisted']; ?></span>
                                    <span class="text-slate-300 mx-1">/</span>
                                    <span class="text-amber-600 font-semibold" title="Scheduled"><?php echo $job['total_scheduled']; ?></span>
                                    <span class="text-slate-300 mx-1">/</span>
                                    <span class="text-indigo-600 font-semibold" title="Offers Selected"><?php echo $job['total_selected']; ?></span>
                                </td>
                                <td class="py-4">
                                    <form action="/company/manage-jobs.php" method="POST" class="inline-block">
                                        <?php csrfInput(); ?>
                                        <input type="hidden" name="action" value="status">
                                        <input type="hidden" name="job_id" value="<?php echo $job['id']; ?>">
                                        <select name="status" onchange="this.form.submit()" 
                                            class="text-xs font-bold rounded-lg border border-slate-200 px-2 py-1 focus:outline-none transition-all <?php 
                                                echo $job['status'] === 'active' ? 'bg-emerald-50 text-emerald-800 border-emerald-100' : ($job['status'] === 'filled' ? 'bg-indigo-50 text-indigo-800 border-indigo-100' : 'bg-slate-50 text-slate-700 border-slate-200'); ?>">
                                            <option value="active" <?php echo $job['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                                            <option value="filled" <?php echo $job['status'] === 'filled' ? 'selected' : ''; ?>>Filled</option>
                                            <option value="expired" <?php echo $job['status'] === 'expired' ? 'selected' : ''; ?>>Expired</option>
                                        </select>
                                    </form>
                                </td>
                                <td class="py-4 text-right">
                                    <form action="/company/manage-jobs.php" method="POST" class="inline-block" onsubmit="return confirm('Are you sure you want to delete this job posting and all its applications? This action is irreversible.');">
                                        <?php csrfInput(); ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="job_id" value="<?php echo $job['id']; ?>">
                                        <button type="submit" class="text-rose-600 hover:text-rose-700 text-xs font-semibold flex items-center space-x-1 ml-auto">
                                            <i class="fa-solid fa-trash-can"></i>
                                            <span class="hidden sm:inline">Delete</span>
                                        </button>
                                    </form>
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
                <h4 class="font-bold text-slate-700 text-sm">No Jobs Posted Yet</h4>
                <p class="text-xs text-slate-400 mt-1 font-light">Get started by publishing your first campus job vacancy.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
