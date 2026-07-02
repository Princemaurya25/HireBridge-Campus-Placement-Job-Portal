<?php
$pageTitle = "Post a Job";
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
    $stmtComp = $pdo->prepare("SELECT id, status FROM companies WHERE user_id = ?");
    $stmtComp->execute([$userId]);
    $company = $stmtComp->fetch();
    
    if (!$company) {
        throw new Exception("Company profile not found.");
    }
    
    $companyId = $company['id'];
} catch (Exception $e) {
    die("Error loading profile: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $requirements = trim($_POST['requirements'] ?? '');
    $type = trim($_POST['type'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $salary = trim($_POST['salary'] ?? '');
    $experience = trim($_POST['experience'] ?? '');
    $token = $_POST['csrf_token'] ?? '';
    
    // Validate CSRF
    if (!validateCsrfToken($token)) {
        $error = "Security validation failed. Please try again.";
    } elseif (empty($title) || empty($description) || empty($type) || empty($location)) {
        $error = "Job Title, Description, Type, and Location are required.";
    } elseif (!in_array($type, ['Full-time', 'Part-time', 'Internship', 'Contract'])) {
        $error = "Invalid Job Type selected.";
    } else {
        try {
            // Insert Job
            $stmtInsert = $pdo->prepare("
                INSERT INTO jobs (company_id, title, description, requirements, type, location, salary, experience_level, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active')
            ");
            $stmtInsert->execute([
                $companyId, $title, $description, $requirements, $type, $location, $salary, $experience
            ]);
            
            // If company is approved, notify students
            if ($company['status'] === 'approved') {
                // Find all active students
                $stmtStudents = $pdo->query("SELECT user_id FROM students");
                $students = $stmtStudents->fetchAll();
                foreach ($students as $student) {
                    createNotification($student['user_id'], "New Job Opening: '" . $title . "' has been posted by our campus partner.");
                }
            }
            
            flash('job_success', "Job opening posted successfully!", 'bg-emerald-50 text-emerald-800 border-emerald-100');
            redirect('/company/manage-jobs.php');
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}
?>

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="mb-8">
        <h1 class="text-2xl font-bold font-outfit text-slate-900">Post New Campus Job opening</h1>
        <p class="text-sm text-slate-500 font-light mt-0.5">Reach registered graduates and interns with specific training requirements.</p>
    </div>
    
    <div class="bg-white rounded-3xl shadow-sm border border-slate-200/50 p-8">
        <!-- Error Banner -->
        <?php if (!empty($error)): ?>
            <div class="p-4 mb-6 text-sm text-rose-800 bg-rose-50 border border-rose-100 rounded-xl flex items-center space-x-2">
                <i class="fa-solid fa-triangle-exclamation text-rose-500"></i>
                <span><?php echo sanitize($error); ?></span>
            </div>
        <?php endif; ?>
        
        <form action="/company/post-job.php" method="POST" class="space-y-6" id="jobForm">
            <?php csrfInput(); ?>
            
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <label for="title" class="block text-xs font-bold text-slate-600 uppercase mb-1">Job Title *</label>
                    <input type="text" name="title" id="title" required
                        class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none transition-all" placeholder="e.g. Associate Software Engineer">
                </div>
                <div>
                    <label for="type" class="block text-xs font-bold text-slate-600 uppercase mb-1">Job Type *</label>
                    <select name="type" id="type" required
                        class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none transition-all">
                        <option value="Full-time">Full-time</option>
                        <option value="Part-time">Part-time</option>
                        <option value="Internship">Internship</option>
                        <option value="Contract">Contract</option>
                    </select>
                </div>
            </div>
            
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="location" class="block text-xs font-bold text-slate-600 uppercase mb-1">Location *</label>
                    <input type="text" name="location" id="location" required
                        class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none transition-all" placeholder="e.g. San Francisco, CA or Remote">
                </div>
                <div>
                    <label for="salary" class="block text-xs font-bold text-slate-600 uppercase mb-1">Salary Range</label>
                    <input type="text" name="salary" id="salary"
                        class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none transition-all" placeholder="e.g. $80,000 - $95,000">
                </div>
                <div>
                    <label for="experience" class="block text-xs font-bold text-slate-600 uppercase mb-1">Experience Level Required</label>
                    <input type="text" name="experience" id="experience"
                        class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none transition-all" placeholder="e.g. Entry Level (0-2 years)">
                </div>
            </div>
            
            <div>
                <label for="description" class="block text-xs font-bold text-slate-600 uppercase mb-1">Job Description *</label>
                <textarea name="description" id="description" rows="6" required
                    class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none transition-all"
                    placeholder="Provide a detailed description of the role, team, and day-to-day operations..."></textarea>
            </div>
            
            <div>
                <label for="requirements" class="block text-xs font-bold text-slate-600 uppercase mb-1">Key Requirements / Minimum Qualifications</label>
                <textarea name="requirements" id="requirements" rows="4"
                    class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none transition-all"
                    placeholder="e.g.&#10;1. Basic proficiency in SQL database management&#10;2. B.S. in computer science or related engineering field&#10;3. Effective oral and written communication skills"></textarea>
            </div>
            
            <!-- Action buttons -->
            <div class="flex justify-end pt-4 border-t border-slate-100 space-x-3">
                <a href="/company/dashboard.php" class="px-5 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-sm font-semibold rounded-xl transition-all">Cancel</a>
                <button type="submit" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl shadow-md hover:shadow-indigo-500/20 transition-all">
                    Publish Opening
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
