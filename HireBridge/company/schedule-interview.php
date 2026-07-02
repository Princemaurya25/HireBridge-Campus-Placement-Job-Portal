<?php
$pageTitle = "Schedule Interview";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';

requireRole('company');

$userId = $_SESSION['user_id'];
$appId = filter_var($_GET['application_id'] ?? '', FILTER_VALIDATE_INT);
$error = '';

try {
    // Get Company Profile info
    $stmtComp = $pdo->prepare("SELECT id, company_name FROM companies WHERE user_id = ?");
    $stmtComp->execute([$userId]);
    $company = $stmtComp->fetch();
    $companyId = $company['id'];
    
    if (!$companyId) {
        throw new Exception("Company profile not found.");
    }
    
    if (!$appId) {
        throw new Exception("Application Identifier is required.");
    }

    // Verify ownership and get student details
    $stmtVerify = $pdo->prepare("
        SELECT a.id, a.status, j.title as job_title, s.user_id as student_user_id, s.first_name, s.last_name
        FROM applications a
        JOIN jobs j ON a.job_id = j.id
        JOIN students s ON a.student_id = s.id
        WHERE a.id = ? AND j.company_id = ?
    ");
    $stmtVerify->execute([$appId, $companyId]);
    $appInfo = $stmtVerify->fetch();
    
    if (!$appInfo) {
        throw new Exception("Unauthorized access or invalid application ID.");
    }
} catch (Exception $e) {
    die("<div style='padding: 40px; font-family: sans-serif; text-align: center;'>
        <h1 style='color: #dc2626;'>Access Denied</h1>
        <p>" . htmlspecialchars($e->getMessage()) . "</p>
        <p><a href='/company/applicants.php' style='color: #2563eb;'>Return to Applicants List</a></p>
    </div>");
}

// Handle Interview Booking Form Submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $interviewDate = $_POST['interview_date'] ?? '';
    $type = $_POST['interview_type'] ?? 'online';
    $locationLink = trim($_POST['location_link'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    $token = $_POST['csrf_token'] ?? '';
    
    // Convert datetime-local format to mysql compatible datetime
    $mysqlDateTime = date('Y-m-d H:i:s', strtotime($interviewDate));
    
    if (!validateCsrfToken($token)) {
        $error = "CSRF verification check failed.";
    } elseif (empty($interviewDate) || empty($locationLink)) {
        $error = "Please fill in Interview Date/Time and Location/URL link.";
    } else {
        try {
            $pdo->beginTransaction();
            
            // Delete any existing interview scheduled for this application to overwrite
            $stmtDel = $pdo->prepare("DELETE FROM interviews WHERE application_id = ?");
            $stmtDel->execute([$appId]);
            
            // Insert new interview record
            $stmtInsert = $pdo->prepare("
                INSERT INTO interviews (application_id, interview_date, interview_type, location_link, notes)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmtInsert->execute([$appId, $mysqlDateTime, $type, $locationLink, $notes]);
            
            // Update application status to 'scheduled'
            $stmtStatus = $pdo->prepare("UPDATE applications SET status = 'scheduled' WHERE id = ?");
            $stmtStatus->execute([$appId]);
            
            // Notify Student
            $formattedDate = date('F j, Y \a\t g:i A', strtotime($interviewDate));
            $notifMsg = "Your interview for '" . $appInfo['job_title'] . "' at " . $company['company_name'] . " has been scheduled for " . $formattedDate . ". Type: " . ucfirst($type) . ". Meeting Link/Address: " . $locationLink;
            createNotification($appInfo['student_user_id'], $notifMsg);
            
            $pdo->commit();
            
            flash('job_manage', "Interview scheduled successfully for " . sanitize($appInfo['first_name'] . ' ' . $appInfo['last_name']) . "!", 'bg-emerald-50 text-emerald-800 border-emerald-100');
            redirect('/company/applicants.php');
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = "Database failed to schedule: " . $e->getMessage();
        }
    }
}
?>

<div class="max-w-xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="mb-8">
        <h1 class="text-2xl font-bold font-outfit text-slate-900">Schedule Interview Details</h1>
        <p class="text-sm text-slate-500 font-light mt-0.5">Define slots, meeting room links, and recruiter notes for the candidate.</p>
    </div>
    
    <div class="bg-white rounded-3xl shadow-sm border border-slate-200/50 p-8">
        <!-- Candidate Card Header -->
        <div class="mb-6 p-4 bg-slate-50 border border-slate-100 rounded-2xl flex items-center space-x-3 text-xs">
            <div class="w-9 h-9 bg-indigo-50 text-indigo-600 rounded-lg flex items-center justify-center font-bold text-sm">
                <?php echo strtoupper(substr($appInfo['first_name'], 0, 1) . substr($appInfo['last_name'], 0, 1)); ?>
            </div>
            <div>
                <span class="font-bold text-slate-800 block text-sm"><?php echo sanitize($appInfo['first_name'] . ' ' . $appInfo['last_name']); ?></span>
                <span class="text-slate-400 block mt-0.5">Role Applied: <strong class="text-slate-500"><?php echo sanitize($appInfo['job_title']); ?></strong></span>
            </div>
        </div>

        <!-- Error Banner -->
        <?php if (!empty($error)): ?>
            <div class="p-4 mb-6 text-sm text-rose-800 bg-rose-50 border border-rose-100 rounded-xl flex items-center space-x-2">
                <i class="fa-solid fa-triangle-exclamation text-rose-500"></i>
                <span><?php echo sanitize($error); ?></span>
            </div>
        <?php endif; ?>
        
        <form action="/company/schedule-interview.php?application_id=<?php echo $appId; ?>" method="POST" class="space-y-5" id="scheduleForm">
            <?php csrfInput(); ?>
            
            <!-- Date Time -->
            <div>
                <label for="interview_date" class="block text-xs font-bold text-slate-600 uppercase mb-1">Interview Date & Time *</label>
                <input type="datetime-local" name="interview_date" id="interview_date" required
                    class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none transition-all">
            </div>
            
            <!-- Interview Type -->
            <div>
                <label for="interview_type" class="block text-xs font-bold text-slate-600 uppercase mb-1">Interview Format *</label>
                <select name="interview_type" id="interview_type" required
                    class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none transition-all">
                    <option value="online">Online (Zoom, Google Meet, MS Teams)</option>
                    <option value="offline">Offline (In-Person Office Address)</option>
                </select>
            </div>
            
            <!-- Link / Address -->
            <div>
                <label for="location_link" class="block text-xs font-bold text-slate-600 uppercase mb-1">Meeting Link or Office Address *</label>
                <input type="text" name="location_link" id="location_link" required
                    class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none transition-all" 
                    placeholder="https://meet.google.com/abc-defg-hij or 123 Tech Lane, NY">
            </div>
            
            <!-- Notes -->
            <div>
                <label for="notes" class="block text-xs font-bold text-slate-600 uppercase mb-1">Notes / Instructions</label>
                <textarea name="notes" id="notes" rows="3"
                    class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none transition-all"
                    placeholder="e.g. Please join 5 minutes early. Keep your student ID card ready."></textarea>
            </div>
            
            <!-- Submit -->
            <div class="flex justify-end pt-4 border-t border-slate-100 space-x-3">
                <a href="/company/applicants.php" class="px-5 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-sm font-semibold rounded-xl transition-all">Cancel</a>
                <button type="submit" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl shadow-md hover:shadow-indigo-500/20 transition-all">
                    Schedule Slot
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
