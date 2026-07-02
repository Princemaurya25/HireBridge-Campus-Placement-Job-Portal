<?php
$pageTitle = "Search Jobs";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';

requireRole('student');

$userId = $_SESSION['user_id'];

// Get student details (specifically to check resume path)
try {
    $stmtStudent = $pdo->prepare("SELECT id, resume_path FROM students WHERE user_id = ?");
    $stmtStudent->execute([$userId]);
    $student = $stmtStudent->fetch();
    $studentId = $student['id'];
    $resumePath = $student['resume_path'];
} catch (PDOException $e) {
    die("Error retrieving profile: " . $e->getMessage());
}

// AJAX Application handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'apply') {
    header('Content-Type: application/json');
    $jobId = filter_var($_POST['job_id'], FILTER_VALIDATE_INT);
    $token = $_POST['csrf_token'] ?? '';
    
    if (!validateCsrfToken($token)) {
        echo json_encode(['success' => false, 'message' => 'CSRF security token check failed.']);
        exit;
    }
    
    if (!$jobId) {
        echo json_encode(['success' => false, 'message' => 'Invalid Job Identifier.']);
        exit;
    }
    
    if (empty($resumePath)) {
        echo json_encode(['success' => false, 'message' => 'Please upload your resume in the Profile tab before applying.']);
        exit;
    }
    
    try {
        // Check if already applied
        $stmtCheck = $pdo->prepare("SELECT id FROM applications WHERE job_id = ? AND student_id = ?");
        $stmtCheck->execute([$jobId, $studentId]);
        if ($stmtCheck->fetch()) {
            echo json_encode(['success' => false, 'message' => 'You have already applied for this job.']);
            exit;
        }
        
        // Insert application
        $stmtApply = $pdo->prepare("INSERT INTO applications (job_id, student_id, resume_path, status) VALUES (?, ?, ?, 'applied')");
        $stmtApply->execute([$jobId, $studentId, $resumePath]);
        
        // Fetch company user ID to send notification
        $stmtCompUser = $pdo->prepare("
            SELECT c.user_id, c.company_name, j.title 
            FROM jobs j 
            JOIN companies c ON j.company_id = c.id 
            WHERE j.id = ?
        ");
        $stmtCompUser->execute([$jobId]);
        $compInfo = $stmtCompUser->fetch();
        
        if ($compInfo) {
            // Notify company
            createNotification($compInfo['user_id'], "New application received from student for role '" . $compInfo['title'] . "'.");
        }
        
        // Notify student
        createNotification($userId, "You successfully applied for the '" . $compInfo['title'] . "' position at " . $compInfo['company_name'] . ".");
        
        echo json_encode(['success' => true, 'message' => 'Application submitted successfully!']);
        exit;
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}

// Build Search filters
$search = trim($_GET['q'] ?? '');
$type = trim($_GET['type'] ?? '');
$location = trim($_GET['location'] ?? '');

$params = [];
$sql = "
    SELECT j.*, c.company_name, c.logo_path, c.location as comp_loc
    FROM jobs j
    JOIN companies c ON j.company_id = c.id
    WHERE j.status = 'active'
";

if (!empty($search)) {
    $sql .= " AND (j.title LIKE ? OR j.description LIKE ? OR c.company_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($type)) {
    $sql .= " AND j.type = ?";
    $params[] = $type;
}

if (!empty($location)) {
    $sql .= " AND (j.location LIKE ? OR c.location LIKE ?)";
    $params[] = "%$location%";
    $params[] = "%$location%";
}

// Pagination setup
$limit = 5;
$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
if ($page === false || $page < 1) $page = 1;

try {
    // Count total results for pagination
    $stmtCount = $pdo->prepare($sql);
    $stmtCount->execute($params);
    $totalJobs = count($stmtCount->fetchAll());
    $totalPages = ceil($totalJobs / $limit);
    if ($totalPages < 1) $totalPages = 1;
    if ($page > $totalPages) $page = $totalPages;
    
    $offset = ($page - 1) * $limit;
    
    // Add pagination limit
    $sql .= " ORDER BY j.created_at DESC LIMIT $limit OFFSET $offset";
    
    $stmtJobs = $pdo->prepare($sql);
    $stmtJobs->execute($params);
    $jobs = $stmtJobs->fetchAll();
    
    // Get applied job IDs for current student
    $stmtAppliedJobs = $pdo->prepare("SELECT job_id, status FROM applications WHERE student_id = ?");
    $stmtAppliedJobs->execute([$studentId]);
    $appliedRows = $stmtAppliedJobs->fetchAll();
    $appliedJobStatus = [];
    foreach ($appliedRows as $row) {
        $appliedJobStatus[$row['job_id']] = $row['status'];
    }
} catch (PDOException $e) {
    die("Query error: " . $e->getMessage());
}
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <!-- Header info -->
    <div class="mb-8">
        <h1 class="text-2xl font-bold font-outfit text-slate-900">Explore Placements & Vacancies</h1>
        <p class="text-sm text-slate-500 font-light mt-0.5">Filter through hundreds of active placement roles and internships posted by campus partners.</p>
    </div>

    <!-- Search Form Block -->
    <form method="GET" action="/student/search.php" class="bg-white p-5 rounded-3xl border border-slate-200/50 shadow-sm mb-8 space-y-4 md:space-y-0 md:flex md:items-center md:space-x-4">
        <!-- Search Query input -->
        <div class="flex-grow relative">
            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400">
                <i class="fa-solid fa-magnifying-glass text-sm"></i>
            </span>
            <input type="text" name="q" value="<?php echo sanitize($search); ?>"
                class="pl-10 w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500 transition-all"
                placeholder="Search job title, skills, or company name...">
        </div>
        
        <!-- Job Type Filter -->
        <div class="w-full md:w-48">
            <select name="type" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none transition-all">
                <option value="">All Job Types</option>
                <option value="Full-time" <?php echo $type === 'Full-time' ? 'selected' : ''; ?>>Full-time</option>
                <option value="Part-time" <?php echo $type === 'Part-time' ? 'selected' : ''; ?>>Part-time</option>
                <option value="Internship" <?php echo $type === 'Internship' ? 'selected' : ''; ?>>Internship</option>
                <option value="Contract" <?php echo $type === 'Contract' ? 'selected' : ''; ?>>Contract</option>
            </select>
        </div>
        
        <!-- Location filter -->
        <div class="w-full md:w-48 relative">
            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400">
                <i class="fa-solid fa-location-dot text-sm"></i>
            </span>
            <input type="text" name="location" value="<?php echo sanitize($location); ?>"
                class="pl-10 w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500 transition-all"
                placeholder="City or Remote">
        </div>
        
        <!-- Filter Action -->
        <div class="flex space-x-2 w-full md:w-auto">
            <button type="submit" class="w-full md:w-auto px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm rounded-xl shadow-md hover:shadow-indigo-500/20 transition-all">
                Filter
            </button>
            <?php if (!empty($search) || !empty($type) || !empty($location)): ?>
                <a href="/student/search.php" class="px-4 py-2.5 bg-slate-50 border border-slate-200 text-slate-600 rounded-xl hover:bg-slate-100 flex items-center justify-center">
                    <i class="fa-solid fa-rotate-right"></i>
                </a>
            <?php endif; ?>
        </div>
    </form>

    <!-- Content Split -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        
        <!-- Job List Block (Left) -->
        <div class="lg:col-span-7 space-y-5">
            <?php if (count($jobs) > 0): ?>
                <?php foreach ($jobs as $job): ?>
                    <?php 
                        $jobId = $job['id'];
                        $isApplied = isset($appliedJobStatus[$jobId]);
                        $appStatus = $isApplied ? $appliedJobStatus[$jobId] : '';
                    ?>
                    <div class="bg-white p-6 rounded-3xl border border-slate-200/50 shadow-sm hover-scale flex flex-col justify-between" id="job-card-<?php echo $jobId; ?>">
                        <div>
                            <div class="flex justify-between items-start mb-3">
                                <div>
                                    <h3 class="text-lg font-bold font-outfit text-slate-900"><?php echo sanitize($job['title']); ?></h3>
                                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-500"><?php echo sanitize($job['company_name']); ?></span>
                                </div>
                                <span class="badge-pill bg-brand-50 text-brand-700 border border-brand-100"><?php echo sanitize($job['type']); ?></span>
                            </div>
                            
                            <!-- Location / Salary meta -->
                            <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500 font-medium my-4">
                                <div class="flex items-center"><i class="fa-solid fa-location-dot text-indigo-500 mr-1.5"></i><?php echo sanitize($job['location']); ?></div>
                                <div class="flex items-center"><i class="fa-solid fa-money-bill-wave text-emerald-500 mr-1.5"></i><?php echo formatSalary($job['salary']); ?></div>
                                <div class="flex items-center"><i class="fa-solid fa-briefcase text-sky-500 mr-1.5"></i><?php echo sanitize($job['experience_level']); ?></div>
                            </div>
                            
                            <p class="text-sm text-slate-600 font-light line-clamp-2 mt-2"><?php echo sanitize($job['description']); ?></p>
                        </div>
                        
                        <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between">
                            <!-- View Details button triggers Right Drawer update -->
                            <button type="button" 
                                class="text-xs font-bold text-indigo-600 hover:text-indigo-700 inline-flex items-center space-x-1 view-details-btn" 
                                data-title="<?php echo sanitize($job['title']); ?>"
                                data-company="<?php echo sanitize($job['company_name']); ?>"
                                data-location="<?php echo sanitize($job['location']); ?>"
                                data-salary="<?php echo formatSalary($job['salary']); ?>"
                                data-type="<?php echo sanitize($job['type']); ?>"
                                data-experience="<?php echo sanitize($job['experience_level']); ?>"
                                data-description="<?php echo sanitize(nl2br($job['description'])); ?>"
                                data-requirements="<?php echo sanitize(nl2br($job['requirements'])); ?>"
                                data-jobid="<?php echo $jobId; ?>"
                                data-applied="<?php echo $isApplied ? 'true' : 'false'; ?>"
                                data-status="<?php echo sanitize($appStatus); ?>">
                                <span>View Full Details</span>
                                <i class="fa-solid fa-arrow-right"></i>
                            </button>
                            
                            <?php if ($isApplied): ?>
                                <span class="badge-pill badge-<?php echo $appStatus; ?>">
                                    <i class="fa-solid fa-circle-check mr-1 text-[10px]"></i><?php echo ucfirst($appStatus); ?>
                                </span>
                            <?php else: ?>
                                <button type="button" 
                                    class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-sm transition-all apply-job-btn" 
                                    data-jobid="<?php echo $jobId; ?>">
                                    Apply Now
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <!-- Pagination Links -->
                <?php if ($totalPages > 1): ?>
                    <nav class="flex items-center justify-center space-x-1.5 mt-8">
                        <?php if ($page > 1): ?>
                            <a href="?q=<?php echo urlencode($search); ?>&type=<?php echo urlencode($type); ?>&location=<?php echo urlencode($location); ?>&page=<?php echo $page - 1; ?>" 
                                class="w-9 h-9 rounded-xl border border-slate-200 bg-white flex items-center justify-center text-slate-500 hover:bg-slate-50 font-semibold transition-all">
                                <i class="fa-solid fa-angle-left"></i>
                            </a>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="?q=<?php echo urlencode($search); ?>&type=<?php echo urlencode($type); ?>&location=<?php echo urlencode($location); ?>&page=<?php echo $i; ?>" 
                                class="w-9 h-9 rounded-xl flex items-center justify-center font-bold text-sm transition-all <?php echo $i === $page ? 'bg-indigo-600 text-white shadow-sm shadow-indigo-600/20' : 'border border-slate-200 bg-white text-slate-500 hover:bg-slate-50'; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>

                        <?php if ($page < $totalPages): ?>
                            <a href="?q=<?php echo urlencode($search); ?>&type=<?php echo urlencode($type); ?>&location=<?php echo urlencode($location); ?>&page=<?php echo $page + 1; ?>" 
                                class="w-9 h-9 rounded-xl border border-slate-200 bg-white flex items-center justify-center text-slate-500 hover:bg-slate-50 font-semibold transition-all">
                                <i class="fa-solid fa-angle-right"></i>
                            </a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>

            <?php else: ?>
                <div class="bg-white p-12 text-center rounded-3xl border border-slate-200/50 shadow-sm">
                    <div class="w-16 h-16 bg-slate-100 text-slate-400 rounded-full flex items-center justify-center text-2xl mx-auto mb-4">
                        <i class="fa-solid fa-folder-open"></i>
                    </div>
                    <h3 class="text-lg font-bold font-outfit text-slate-800">No Jobs Match Filters</h3>
                    <p class="text-sm text-slate-500 mt-1 font-light">Try expanding your keyword search, selecting different job types, or checking spelling.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Job Details Panel (Right Drawer) -->
        <div class="lg:col-span-5">
            <div id="details-placeholder" class="bg-slate-100 border-2 border-dashed border-slate-200 rounded-3xl p-8 text-center h-[500px] flex flex-col justify-center items-center">
                <i class="fa-solid fa-briefcase text-3xl text-slate-400 mb-4 animate-bounce"></i>
                <h3 class="font-bold text-slate-700 font-outfit">Select a Job Listing</h3>
                <p class="text-xs text-slate-400 font-light mt-1 max-w-xs">Click "View Full Details" on any job card to inspect requirements, skills, and apply instantly.</p>
            </div>
            
            <div id="details-card" class="bg-white border border-slate-200/60 rounded-3xl p-6 shadow-sm hidden h-auto sticky top-24">
                <div class="flex justify-between items-start border-b border-slate-100 pb-4 mb-5">
                    <div>
                        <h2 id="det-title" class="text-xl font-bold font-outfit text-slate-900">Job Title</h2>
                        <span id="det-company" class="text-xs font-semibold text-indigo-600 uppercase tracking-wider block mt-0.5">Company Name</span>
                    </div>
                    <span id="det-type" class="badge-pill bg-brand-50 text-brand-700 border border-brand-100">Full-time</span>
                </div>
                
                <div class="grid grid-cols-2 gap-4 bg-slate-50 p-4 rounded-2xl text-xs text-slate-600 font-medium mb-6">
                    <div><i class="fa-solid fa-location-dot text-indigo-500 mr-2 w-4"></i><span id="det-location">Location</span></div>
                    <div><i class="fa-solid fa-money-bill-wave text-emerald-500 mr-2 w-4"></i><span id="det-salary">Salary</span></div>
                    <div class="col-span-2 mt-1.5"><i class="fa-solid fa-briefcase text-sky-500 mr-2 w-4"></i>Experience: <span id="det-experience" class="font-bold text-slate-800">0-1 Years</span></div>
                </div>
                
                <div class="space-y-4 overflow-y-auto max-h-[300px] pr-2">
                    <div>
                        <h4 class="text-xs font-bold uppercase text-slate-400 tracking-wider mb-1.5">Job Description</h4>
                        <p id="det-description" class="text-sm text-slate-700 font-light leading-relaxed whitespace-pre-line">Description details.</p>
                    </div>
                    
                    <div>
                        <h4 class="text-xs font-bold uppercase text-slate-400 tracking-wider mb-1.5">Key Requirements & Skills</h4>
                        <p id="det-requirements" class="text-sm text-slate-700 font-light leading-relaxed whitespace-pre-line">Requirements details.</p>
                    </div>
                </div>
                
                <div class="mt-6 pt-5 border-t border-slate-100 flex items-center justify-between">
                    <span class="text-xs text-slate-400 font-light">Status: <span id="det-status-label" class="font-bold">Not Applied</span></span>
                    
                    <div id="det-action-container">
                        <!-- Instantiated by JS -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    const $placeholder = $('#details-placeholder');
    const $card = $('#details-card');
    const csrfToken = '<?php echo getCsrfToken(); ?>';
    
    // Resume path check for JS alert
    const studentHasResume = <?php echo empty($resumePath) ? 'false' : 'true'; ?>;
    
    // View Details Click handler
    $('.view-details-btn').on('click', function() {
        const title = $(this).data('title');
        const company = $(this).data('company');
        const loc = $(this).data('location');
        const salary = $(this).data('salary');
        const type = $(this).data('type');
        const exp = $(this).data('experience');
        const desc = $(this).data('description');
        const req = $(this).data('requirements');
        const jobId = $(this).data('jobid');
        const isApplied = $(this).data('applied');
        const status = $(this).data('status');
        
        // Populate Right Drawer details
        $('#det-title').text(title);
        $('#det-company').text(company);
        $('#det-location').text(loc);
        $('#det-salary').text(salary);
        $('#det-type').text(type);
        $('#det-experience').text(exp);
        $('#det-description').html(desc);
        $('#det-requirements').html(req || 'No specific requirements listed.');
        
        let actionHtml = '';
        if (isApplied) {
            $('#det-status-label').html('<span class="text-indigo-600 font-semibold">' + status.charAt(0).toUpperCase() + status.slice(1) + '</span>');
            actionHtml = '<button disabled class="px-5 py-2.5 bg-slate-100 text-slate-400 text-xs font-bold rounded-xl cursor-not-allowed">Applied</button>';
        } else {
            $('#det-status-label').html('<span class="text-slate-500 font-medium">Not Applied</span>');
            actionHtml = '<button type="button" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-md hover:shadow-indigo-500/20 transition-all apply-btn-ajax" data-jobid="' + jobId + '">Apply Instantly</button>';
        }
        $('#det-action-container').html(actionHtml);
        
        $placeholder.addClass('hidden');
        $card.removeClass('hidden');
    });

    // Apply Button click handler (both inline card buttons & details card buttons)
    $(document).on('click', '.apply-job-btn, .apply-btn-ajax', function() {
        const jobId = $(this).data('jobid');
        const $btn = $(this);
        
        if (!studentHasResume) {
            alert('Please go to the "My Profile" tab and upload your resume PDF first before applying.');
            window.location.href = '/student/profile.php';
            return;
        }
        
        if (confirm('Are you sure you want to apply for this job? Your current uploaded resume will be shared with the recruiter.')) {
            $btn.prop('disabled', true).text('Applying...');
            
            $.ajax({
                url: '/student/search.php',
                type: 'POST',
                data: {
                    action: 'apply',
                    job_id: jobId,
                    csrf_token: csrfToken
                },
                success: function(response) {
                    if (response.success) {
                        alert(response.message);
                        // Refresh page or update DOM to reflect applied status
                        location.reload();
                    } else {
                        alert(response.message);
                        $btn.prop('disabled', false).text('Apply Now');
                    }
                },
                error: function() {
                    alert('An error occurred during application processing. Please try again.');
                    $btn.prop('disabled', false).text('Apply Now');
                }
            });
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
