<?php
$pageTitle = "Manage Jobs";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';

requireRole('admin');

$error = '';

// Handle Job Deletion (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $jobId = filter_var($_POST['job_id'], FILTER_VALIDATE_INT);
    $token = $_POST['csrf_token'] ?? '';
    
    if (!validateCsrfToken($token)) {
        $error = "CSRF verification failed.";
    } elseif ($jobId) {
        try {
            $stmtDel = $pdo->prepare("DELETE FROM jobs WHERE id = ?");
            $stmtDel->execute([$jobId]);
            flash('admin_jobs_msg', 'Job posting deleted successfully by Administrator.', 'bg-emerald-50 text-emerald-800 border-emerald-100');
            redirect('/admin/jobs.php');
        } catch (PDOException $e) {
            $error = "Failed to delete job: " . $e->getMessage();
        }
    }
}

// Fetch Filters
$compFilter = filter_var($_GET['company_id'] ?? '', FILTER_VALIDATE_INT);

// Fetch Companies list for filtering
try {
    $companiesList = $pdo->query("SELECT id, company_name FROM companies ORDER BY company_name ASC")->fetchAll();
} catch (PDOException $e) {
    $companiesList = [];
}

// Build query
$sql = "
    SELECT j.*, c.company_name, c.logo_path,
           COUNT(a.id) as app_count
    FROM jobs j
    JOIN companies c ON j.company_id = c.id
    LEFT JOIN applications a ON j.id = a.job_id
";
$params = [];

if ($compFilter) {
    $sql .= " WHERE j.company_id = ?";
    $params[] = $compFilter;
}

$sql .= " GROUP BY j.id ORDER BY j.created_at DESC";

try {
    $stmtJobs = $pdo->prepare($sql);
    $stmtJobs->execute($params);
    $jobs = $stmtJobs->fetchAll();
} catch (PDOException $e) {
    die("Database error loading jobs: " . $e->getMessage());
}
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="mb-8">
        <h1 class="text-2xl font-bold font-outfit text-slate-900">Manage Job Listings</h1>
        <p class="text-sm text-slate-500 font-light mt-0.5">Moderate corporate job openings, examine applicant metrics, and delete listings violating campus policies.</p>
    </div>

    <!-- Filters Block -->
    <form method="GET" action="/admin/jobs.php" class="bg-white p-5 rounded-3xl border border-slate-200/50 shadow-sm mb-8 space-y-4 md:space-y-0 md:flex md:items-center md:space-x-4">
        <div class="flex-grow">
            <select name="company_id" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none transition-all">
                <option value="">Filter by Recruiter Company (All)</option>
                <?php foreach ($companiesList as $comp): ?>
                    <option value="<?php echo $comp['id']; ?>" <?php echo $compFilter == $comp['id'] ? 'selected' : ''; ?>><?php echo sanitize($comp['company_name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div>
            <button type="submit" class="w-full md:w-auto px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm rounded-xl shadow-md transition-all">
                Filter Listings
            </button>
        </div>
        <?php if ($compFilter): ?>
            <a href="/admin/jobs.php" class="px-4 py-2.5 bg-slate-50 border border-slate-200 text-slate-600 rounded-xl hover:bg-slate-100 flex items-center justify-center">
                <i class="fa-solid fa-rotate-right"></i>
            </a>
        <?php endif; ?>
    </form>

    <!-- Error Banner -->
    <?php if (!empty($error)): ?>
        <div class="p-4 mb-6 text-sm text-rose-800 bg-rose-50 border border-rose-100 rounded-xl flex items-center space-x-2">
            <i class="fa-solid fa-triangle-exclamation text-rose-500"></i>
            <span><?php echo sanitize($error); ?></span>
        </div>
    <?php endif; ?>

    <!-- Flash message -->
    <?php flash('admin_jobs_msg'); ?>

    <div class="bg-white rounded-3xl shadow-sm border border-slate-200/50 p-6">
        <?php if (count($jobs) > 0): ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm border-collapse">
                    <thead>
                        <tr class="text-slate-400 text-xs font-bold uppercase border-b border-slate-100 pb-3">
                            <th class="py-3 font-semibold">Job Title & location</th>
                            <th class="py-3 font-semibold">Company Name</th>
                            <th class="py-3 font-semibold">Type</th>
                            <th class="py-3 font-semibold text-center">Applicants</th>
                            <th class="py-3 font-semibold">Status</th>
                            <th class="py-3 font-semibold text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($jobs as $job): ?>
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="py-4">
                                    <span class="font-bold text-slate-800 block text-sm"><?php echo sanitize($job['title']); ?></span>
                                    <span class="text-xs text-slate-400 font-medium"><i class="fa-solid fa-location-dot mr-1"></i><?php echo sanitize($job['location']); ?> &bull; Posted <?php echo date('M d, Y', strtotime($job['created_at'])); ?></span>
                                </td>
                                <td class="py-4 text-xs text-slate-700 font-bold uppercase">
                                    <?php echo sanitize($job['company_name']); ?>
                                </td>
                                <td class="py-4 text-xs text-slate-600 font-medium">
                                    <?php echo sanitize($job['type']); ?>
                                </td>
                                <td class="py-4 text-center font-extrabold text-slate-800 text-sm">
                                    <?php echo $job['app_count']; ?> applied
                                </td>
                                <td class="py-4">
                                    <span class="badge-pill bg-<?php echo $job['status'] === 'active' ? 'emerald' : 'slate'; ?>-50 text-<?php echo $job['status'] === 'active' ? 'emerald' : 'slate'; ?>-700">
                                        <?php echo ucfirst(sanitize($job['status'])); ?>
                                    </span>
                                </td>
                                <td class="py-4 text-right">
                                    <form action="/admin/jobs.php" method="POST" onsubmit="return confirm('Are you sure you want to delete this job posting and all its related applications?');" class="inline-block">
                                        <?php csrfInput(); ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="job_id" value="<?php echo $job['id']; ?>">
                                        <button type="submit" class="text-rose-600 hover:text-rose-700 text-xs font-semibold flex items-center space-x-1 ml-auto">
                                            <i class="fa-solid fa-trash-can"></i>
                                            <span class="hidden sm:inline">Moderate / Delete</span>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-16 text-slate-400 text-xs font-light">No jobs found matching criteria.</div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
