<?php
$pageTitle = "Job Applicants";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';

requireRole('company');

$userId = $_SESSION['user_id'];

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

// AJAX Status Update Handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    header('Content-Type: application/json');
    $appId = filter_var($_POST['application_id'], FILTER_VALIDATE_INT);
    $status = $_POST['status'] ?? '';
    $token = $_POST['csrf_token'] ?? '';
    
    if (!validateCsrfToken($token)) {
        echo json_encode(['success' => false, 'message' => 'CSRF security token check failed.']);
        exit;
    }
    
    if (!$appId || !in_array($status, ['applied', 'shortlisted', 'rejected', 'scheduled', 'selected'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid parameters.']);
        exit;
    }
    
    try {
        // Verify company owns the job this application is for
        $stmtVerify = $pdo->prepare("
            SELECT a.id, j.title, s.user_id, s.first_name 
            FROM applications a
            JOIN jobs j ON a.job_id = j.id
            JOIN students s ON a.student_id = s.id
            WHERE a.id = ? AND j.company_id = ?
        ");
        $stmtVerify->execute([$appId, $companyId]);
        $appInfo = $stmtVerify->fetch();
        
        if (!$appInfo) {
            echo json_encode(['success' => false, 'message' => 'Permission denied: ownership verification failed.']);
            exit;
        }
        
        // Update application status
        $stmtUpdate = $pdo->prepare("UPDATE applications SET status = ? WHERE id = ?");
        $stmtUpdate->execute([$status, $appId]);
        
        // Create custom notification message
        $notifMsg = "Your application for the '" . $appInfo['title'] . "' position has been updated to: " . strtoupper($status) . ".";
        if ($status === 'shortlisted') {
            $notifMsg = "Congratulations! You have been Shortlisted for '" . $appInfo['title'] . "'. The recruiter will schedule your interview shortly.";
        } elseif ($status === 'selected') {
            $notifMsg = "Congratulations! You have received a Job Offer for '" . $appInfo['title'] . "'!";
        } elseif ($status === 'rejected') {
            $notifMsg = "Thank you for applying to '" . $appInfo['title'] . "'. Unfortunately, your application will not be moving forward at this time.";
        }
        
        createNotification($appInfo['user_id'], $notifMsg);
        
        echo json_encode(['success' => true, 'message' => 'Applicant status updated successfully!', 'status' => $status]);
        exit;
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}

// Fetch filter selections
$jobFilter = filter_var($_GET['job_id'] ?? '', FILTER_VALIDATE_INT);
$statusFilter = trim($_GET['status'] ?? '');

// Fetch jobs list for the dropdown filter
try {
    $stmtJobs = $pdo->prepare("SELECT id, title FROM jobs WHERE company_id = ? ORDER BY title ASC");
    $stmtJobs->execute([$companyId]);
    $jobsList = $stmtJobs->fetchAll();
} catch (PDOException $e) {
    $jobsList = [];
}

// Build query for applicants list
$params = [$companyId];
$sql = "
    SELECT a.*, 
           s.first_name, s.last_name, s.phone, s.bio, s.skills, s.education, s.graduation_year,
           j.title as job_title,
           i.interview_date, i.interview_type, i.location_link
    FROM applications a
    JOIN jobs j ON a.job_id = j.id
    JOIN students s ON a.student_id = s.id
    LEFT JOIN interviews i ON a.id = i.application_id
    WHERE j.company_id = ?
";

if ($jobFilter) {
    $sql .= " AND j.id = ?";
    $params[] = $jobFilter;
}

if (!empty($statusFilter)) {
    $sql .= " AND a.status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY a.applied_at DESC";

try {
    $stmtApps = $pdo->prepare($sql);
    $stmtApps->execute($params);
    $applicants = $stmtApps->fetchAll();
} catch (PDOException $e) {
    die("Database error loading applicants: " . $e->getMessage());
}
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="mb-8">
        <h1 class="text-2xl font-bold font-outfit text-slate-900">Manage Campus Applicants</h1>
        <p class="text-sm text-slate-500 font-light mt-0.5">Review portfolios, shortlist prospective candidates, schedule interviews, and finalize hiring selections.</p>
    </div>

    <!-- Filters Block -->
    <form method="GET" action="/company/applicants.php" class="bg-white p-5 rounded-3xl border border-slate-200/50 shadow-sm mb-8 space-y-4 md:space-y-0 md:flex md:items-center md:space-x-4">
        <!-- Job Dropdown -->
        <div class="flex-grow">
            <select name="job_id" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none transition-all">
                <option value="">Filter by Job Opening (All)</option>
                <?php foreach ($jobsList as $j): ?>
                    <option value="<?php echo $j['id']; ?>" <?php echo $jobFilter == $j['id'] ? 'selected' : ''; ?>><?php echo sanitize($j['title']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <!-- Status Dropdown -->
        <div class="w-full md:w-56">
            <select name="status" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none transition-all">
                <option value="">Filter by Application Status (All)</option>
                <option value="applied" <?php echo $statusFilter === 'applied' ? 'selected' : ''; ?>>Applied</option>
                <option value="shortlisted" <?php echo $statusFilter === 'shortlisted' ? 'selected' : ''; ?>>Shortlisted</option>
                <option value="scheduled" <?php echo $statusFilter === 'scheduled' ? 'selected' : ''; ?>>Interview Scheduled</option>
                <option value="selected" <?php echo $statusFilter === 'selected' ? 'selected' : ''; ?>>Selected / Hired</option>
                <option value="rejected" <?php echo $statusFilter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
            </select>
        </div>
        
        <div class="flex space-x-2">
            <button type="submit" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm rounded-xl shadow-md transition-all">
                Filter
            </button>
            <?php if ($jobFilter || !empty($statusFilter)): ?>
                <a href="/company/applicants.php" class="px-4 py-2.5 bg-slate-50 border border-slate-200 text-slate-600 rounded-xl hover:bg-slate-100 flex items-center justify-center">
                    <i class="fa-solid fa-rotate-right"></i>
                </a>
            <?php endif; ?>
        </div>
    </form>

    <!-- Applicants List -->
    <div class="grid grid-cols-1 gap-6">
        <?php if (count($applicants) > 0): ?>
            <?php foreach ($applicants as $app): ?>
                <div class="bg-white p-6 rounded-3xl border border-slate-200/50 shadow-sm hover-scale grid grid-cols-1 md:grid-cols-12 gap-6 items-center" id="app-card-<?php echo $app['id']; ?>">
                    
                    <!-- Candidate Details -->
                    <div class="md:col-span-4 space-y-2">
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 bg-indigo-50 text-indigo-600 rounded-xl flex items-center justify-center font-bold text-sm">
                                <?php echo strtoupper(substr($app['first_name'], 0, 1) . substr($app['last_name'], 0, 1)); ?>
                            </div>
                            <div>
                                <h3 class="font-bold text-slate-900 text-sm leading-tight"><?php echo sanitize($app['first_name'] . ' ' . $app['last_name']); ?></h3>
                                <span class="text-[10px] text-slate-400 font-semibold block mt-0.5">Applied: <span class="text-slate-500 underline"><?php echo sanitize($app['job_title']); ?></span></span>
                            </div>
                        </div>
                        <p class="text-xs text-slate-600 font-light font-outfit mt-1"><i class="fa-solid fa-graduation-cap text-slate-400 mr-1.5"></i><?php echo sanitize($app['education']); ?> (Graduation: <?php echo $app['graduation_year']; ?>)</p>
                        <p class="text-xs text-slate-500 font-medium"><i class="fa-solid fa-phone text-slate-400 mr-1.5"></i><?php echo sanitize($app['phone']); ?></p>
                    </div>

                    <!-- Skills & Bio -->
                    <div class="md:col-span-4 space-y-2 text-xs">
                        <div>
                            <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Bio Summary</span>
                            <p class="text-slate-600 font-light line-clamp-2"><?php echo sanitize($app['bio']) ?: 'No bio provided.'; ?></p>
                        </div>
                        <div>
                            <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Key Skills</span>
                            <div class="flex flex-wrap gap-1">
                                <?php 
                                    $skillsArr = array_filter(explode(',', $app['skills']));
                                    if(count($skillsArr) > 0) {
                                        foreach($skillsArr as $skill) {
                                            echo '<span class="bg-slate-100 text-slate-600 px-2 py-0.5 rounded-md text-[9px] font-medium border border-slate-200/50">' . sanitize(trim($skill)) . '</span>';
                                        }
                                    } else {
                                        echo '<span class="text-slate-400 font-light italic">None listed</span>';
                                    }
                                ?>
                            </div>
                        </div>
                    </div>

                    <!-- Status Display / Interview Details -->
                    <div class="md:col-span-2 space-y-2">
                        <div>
                            <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Status</span>
                            <span class="badge-pill badge-<?php echo $app['status']; ?>" id="status-badge-<?php echo $app['id']; ?>">
                                <?php echo ucfirst(sanitize($app['status'])); ?>
                            </span>
                        </div>
                        
                        <?php if ($app['status'] === 'scheduled' && !empty($app['interview_date'])): ?>
                            <div class="bg-amber-50 p-2.5 rounded-xl border border-amber-100 text-[10px] text-amber-800 leading-normal">
                                <span class="font-bold block uppercase tracking-wider text-[9px]"><i class="fa-regular fa-clock mr-1"></i>Interview Details</span>
                                <span><?php echo date('M d, g:i a', strtotime($app['interview_date'])); ?></span>
                                <span class="block mt-0.5 italic truncate font-light">(<?php echo ucfirst($app['interview_type']); ?>)</span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Action Buttons -->
                    <div class="md:col-span-2 flex flex-col space-y-2 text-right">
                        <a href="/<?php echo sanitize($app['resume_path']); ?>" target="_blank" class="w-full text-center py-2 bg-slate-50 border border-slate-200 hover:bg-slate-100 text-slate-700 text-xs font-bold rounded-xl transition-all flex items-center justify-center space-x-1 shadow-sm">
                            <i class="fa-solid fa-file-pdf text-rose-500"></i>
                            <span>Resume</span>
                        </a>

                        <!-- AJAX Action updates -->
                        <div class="space-y-1.5" id="action-buttons-<?php echo $app['id']; ?>">
                            <?php if ($app['status'] === 'applied'): ?>
                                <button type="button" class="w-full py-2 bg-indigo-50 border border-indigo-200 hover:bg-indigo-100 text-indigo-700 text-xs font-bold rounded-xl transition-all update-status-btn" data-appid="<?php echo $app['id']; ?>" data-status="shortlisted">
                                    Shortlist
                                </button>
                                <button type="button" class="w-full py-2 bg-rose-50 border border-rose-100 hover:bg-rose-100 text-rose-700 text-xs font-bold rounded-xl transition-all update-status-btn" data-appid="<?php echo $app['id']; ?>" data-status="rejected">
                                    Reject
                                </button>
                            <?php elseif ($app['status'] === 'shortlisted'): ?>
                                <a href="/company/schedule-interview.php?application_id=<?php echo $app['id']; ?>" class="w-full block text-center py-2 bg-amber-50 border border-amber-200 hover:bg-amber-100 text-amber-700 text-xs font-bold rounded-xl transition-all">
                                    Schedule Interview
                                </a>
                                <button type="button" class="w-full py-2 bg-rose-50 border border-rose-100 hover:bg-rose-100 text-rose-700 text-xs font-bold rounded-xl transition-all update-status-btn" data-appid="<?php echo $app['id']; ?>" data-status="rejected">
                                    Reject
                                </button>
                            <?php elseif ($app['status'] === 'scheduled'): ?>
                                <button type="button" class="w-full py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl transition-all update-status-btn shadow-sm" data-appid="<?php echo $app['id']; ?>" data-status="selected">
                                    Select / Hire
                                </button>
                                <button type="button" class="w-full py-2 bg-rose-50 border border-rose-100 hover:bg-rose-100 text-rose-700 text-xs font-bold rounded-xl transition-all update-status-btn" data-appid="<?php echo $app['id']; ?>" data-status="rejected">
                                    Reject
                                </button>
                            <?php elseif ($app['status'] === 'selected'): ?>
                                <span class="text-xs text-emerald-600 font-bold block text-center py-2"><i class="fa-solid fa-circle-check mr-1"></i>Hired</span>
                            <?php elseif ($app['status'] === 'rejected'): ?>
                                <span class="text-xs text-rose-600 font-bold block text-center py-2"><i class="fa-solid fa-circle-xmark mr-1"></i>Rejected</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="bg-white p-12 text-center rounded-3xl border border-slate-200/50 shadow-sm">
                <div class="w-16 h-16 bg-slate-100 text-slate-400 rounded-full flex items-center justify-center text-2xl mx-auto mb-4">
                    <i class="fa-solid fa-folder-open"></i>
                </div>
                <h3 class="text-lg font-bold font-outfit text-slate-800">No Applicants Found</h3>
                <p class="text-sm text-slate-500 mt-1 font-light">Try selecting a different job filter or status option above.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
$(document).ready(function() {
    const csrfToken = '<?php echo getCsrfToken(); ?>';

    // AJAX Action handler for shortlisting/rejecting/selecting
    $('.update-status-btn').on('click', function() {
        const $btn = $(this);
        const appId = $btn.data('appid');
        const nextStatus = $btn.data('status');
        
        if (confirm('Are you sure you want to change the applicant status to: ' + nextStatus.toUpperCase() + '?')) {
            $btn.prop('disabled', true);
            
            $.ajax({
                url: '/company/applicants.php',
                type: 'POST',
                data: {
                    action: 'update_status',
                    application_id: appId,
                    status: nextStatus,
                    csrf_token: csrfToken
                },
                success: function(response) {
                    if (response.success) {
                        alert(response.message);
                        // Refresh to show updated actions & notifications
                        location.reload();
                    } else {
                        alert(response.message);
                        $btn.prop('disabled', false);
                    }
                },
                error: function() {
                    alert('An error occurred during AJAX status update. Please try again.');
                    $btn.prop('disabled', false);
                }
            });
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
