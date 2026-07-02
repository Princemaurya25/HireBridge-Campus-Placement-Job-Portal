<?php
$pageTitle = "Manage Users";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';

requireRole('admin');

$error = '';
$tab = $_GET['tab'] ?? 'students';
if (!in_array($tab, ['students', 'companies'])) {
    $tab = 'students';
}

// Handle Status Changes & Deletions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $userId = filter_var($_POST['user_id'], FILTER_VALIDATE_INT);
    $token = $_POST['csrf_token'] ?? '';
    
    if (!validateCsrfToken($token)) {
        $error = "CSRF verification failed.";
    } elseif ($userId) {
        try {
            if ($action === 'approve_company') {
                $status = $_POST['status'] ?? 'approved';
                if (in_array($status, ['approved', 'rejected'])) {
                    // Update company status
                    $stmtComp = $pdo->prepare("UPDATE companies SET status = ? WHERE user_id = ?");
                    $stmtComp->execute([$status, $userId]);
                    
                    // Notify Company recruiter
                    $msg = ($status === 'approved') 
                        ? "Congratulations! Your HireBridge corporate recruitment account has been Approved." 
                        : "Unfortunately, your HireBridge recruiter registration request was rejected.";
                    createNotification($userId, $msg);
                    
                    flash('users_msg', "Company recruiter status updated to '$status'.", 'bg-emerald-50 text-emerald-800 border-emerald-100');
                }
            } elseif ($action === 'delete_user') {
                // Delete user from base table (foreign keys handle cascading delete on profiles)
                $stmtDel = $pdo->prepare("DELETE FROM users WHERE id = ?");
                $stmtDel->execute([$userId]);
                flash('users_msg', "User account deleted successfully.", 'bg-emerald-50 text-emerald-800 border-emerald-100');
            } elseif ($action === 'toggle_user_status') {
                $newStatus = $_POST['status'] ?? 'active';
                if (in_array($newStatus, ['active', 'inactive'])) {
                    $stmtStat = $pdo->prepare("UPDATE users SET status = ? WHERE id = ?");
                    $stmtStat->execute([$newStatus, $userId]);
                    flash('users_msg', "User login access updated to '$newStatus'.", 'bg-emerald-50 text-emerald-800 border-emerald-100');
                }
            }
            redirect('/admin/users.php?tab=' . $tab);
        } catch (PDOException $e) {
            $error = "Database failed to process action: " . $e->getMessage();
        }
    }
}

// Fetch lists
try {
    // Fetch all students
    $stmtStudents = $pdo->query("
        SELECT u.email, u.status as user_status, s.* 
        FROM students s
        JOIN users u ON s.user_id = u.id
        ORDER BY s.first_name ASC
    ");
    $students = $stmtStudents->fetchAll();

    // Fetch all companies
    $stmtCompanies = $pdo->query("
        SELECT u.email, u.status as user_status, c.* 
        FROM companies c
        JOIN users u ON c.user_id = u.id
        ORDER BY c.company_name ASC
    ");
    $companies = $stmtCompanies->fetchAll();
} catch (PDOException $e) {
    die("Database error loading user tables: " . $e->getMessage());
}
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="mb-8">
        <h1 class="text-2xl font-bold font-outfit text-slate-900">Manage Portal Accounts</h1>
        <p class="text-sm text-slate-500 font-light mt-0.5 font-outfit">Audit user lists, enable login permissions, de-activate abusers, and approve company recruiters.</p>
    </div>

    <!-- Error Banner -->
    <?php if (!empty($error)): ?>
        <div class="p-4 mb-6 text-sm text-rose-800 bg-rose-50 border border-rose-100 rounded-xl flex items-center space-x-2">
            <i class="fa-solid fa-triangle-exclamation text-rose-500"></i>
            <span><?php echo sanitize($error); ?></span>
        </div>
    <?php endif; ?>

    <!-- Flash message -->
    <?php flash('users_msg'); ?>

    <!-- Tabs selector -->
    <div class="flex border-b border-slate-200 mb-8 bg-white p-3 rounded-2xl shadow-sm border border-slate-100">
        <a href="?tab=students" 
            class="w-1/2 py-2 text-center font-bold text-sm rounded-xl transition-all <?php echo $tab === 'students' ? 'bg-indigo-600 text-white shadow-sm shadow-indigo-600/20' : 'text-slate-400 hover:text-slate-600'; ?>">
            <i class="fa-solid fa-user-graduate mr-2"></i>Students List (<?php echo count($students); ?>)
        </a>
        <a href="?tab=companies" 
            class="w-1/2 py-2 text-center font-bold text-sm rounded-xl transition-all <?php echo $tab === 'companies' ? 'bg-indigo-600 text-white shadow-sm shadow-indigo-600/20' : 'text-slate-400 hover:text-slate-600'; ?>">
            <i class="fa-solid fa-building mr-2"></i>Companies List (<?php echo count($companies); ?>)
        </a>
    </div>

    <!-- Tables Block -->
    <div class="bg-white rounded-3xl shadow-sm border border-slate-200/50 p-6">
        
        <!-- Students Tab Content -->
        <?php if ($tab === 'students'): ?>
            <?php if (count($students) > 0): ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead>
                            <tr class="text-slate-400 text-xs font-bold uppercase border-b border-slate-100 pb-3">
                                <th class="py-3 font-semibold">Student Name & phone</th>
                                <th class="py-3 font-semibold">Email</th>
                                <th class="py-3 font-semibold">Grad Year</th>
                                <th class="py-3 font-semibold">Portfolio Resume</th>
                                <th class="py-3 font-semibold">Access</th>
                                <th class="py-3 font-semibold text-right">Delete Account</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($students as $stud): ?>
                                <tr class="hover:bg-slate-50/50 transition-colors">
                                    <td class="py-4">
                                        <span class="font-bold text-slate-800 block text-sm"><?php echo sanitize($stud['first_name'] . ' ' . $stud['last_name']); ?></span>
                                        <span class="text-xs text-slate-400 font-medium"><?php echo sanitize($stud['phone']) ?: 'No phone'; ?></span>
                                    </td>
                                    <td class="py-4 text-xs text-slate-600 font-medium">
                                        <?php echo sanitize($stud['email']); ?>
                                    </td>
                                    <td class="py-4 text-xs text-slate-700 font-bold">
                                        <?php echo sanitize($stud['graduation_year'] ?? 'Not set'); ?>
                                    </td>
                                    <td class="py-4 text-xs text-indigo-600">
                                        <?php if (!empty($stud['resume_path'])): ?>
                                            <a href="/<?php echo sanitize($stud['resume_path']); ?>" target="_blank" class="font-bold underline flex items-center space-x-1">
                                                <i class="fa-solid fa-file-pdf text-rose-500"></i>
                                                <span>View PDF</span>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-slate-400 font-light italic">No resume uploaded</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-4">
                                        <form action="/admin/users.php?tab=students" method="POST">
                                            <?php csrfInput(); ?>
                                            <input type="hidden" name="action" value="toggle_user_status">
                                            <input type="hidden" name="user_id" value="<?php echo $stud['user_id']; ?>">
                                            <select name="status" onchange="this.form.submit()" 
                                                class="text-xs font-bold rounded-lg border border-slate-200 px-2 py-1 focus:outline-none transition-all <?php 
                                                    echo $stud['user_status'] === 'active' ? 'bg-emerald-50 text-emerald-800 border-emerald-100' : 'bg-rose-50 text-rose-800 border-rose-100'; ?>">
                                                <option value="active" <?php echo $stud['user_status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                                                <option value="inactive" <?php echo $stud['user_status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                            </select>
                                        </form>
                                    </td>
                                    <td class="py-4 text-right">
                                        <form action="/admin/users.php?tab=students" method="POST" onsubmit="return confirm('Are you sure you want to permanently delete this student profile and login?');">
                                            <?php csrfInput(); ?>
                                            <input type="hidden" name="action" value="delete_user">
                                            <input type="hidden" name="user_id" value="<?php echo $stud['user_id']; ?>">
                                            <button type="submit" class="text-rose-600 hover:text-rose-700 text-xs font-semibold">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-16 text-slate-400 text-xs font-light">No students registered yet.</div>
            <?php endif; ?>

        <!-- Companies Tab Content -->
        <?php elseif ($tab === 'companies'): ?>
            <?php if (count($companies) > 0): ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead>
                            <tr class="text-slate-400 text-xs font-bold uppercase border-b border-slate-100 pb-3">
                                <th class="py-3 font-semibold">Company & website</th>
                                <th class="py-3 font-semibold">Recruiter Email</th>
                                <th class="py-3 font-semibold">Location</th>
                                <th class="py-3 font-semibold">Verification Status</th>
                                <th class="py-3 font-semibold">Portal Access</th>
                                <th class="py-3 font-semibold text-right">Delete</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($companies as $comp): ?>
                                <tr class="hover:bg-slate-50/50 transition-colors">
                                    <td class="py-4">
                                        <span class="font-bold text-slate-800 block text-sm"><?php echo sanitize($comp['company_name']); ?></span>
                                        <span class="text-xs text-slate-400 font-medium"><?php echo sanitize($comp['website']) ?: 'No website'; ?></span>
                                    </td>
                                    <td class="py-4 text-xs text-slate-600 font-medium">
                                        <?php echo sanitize($comp['email']); ?>
                                    </td>
                                    <td class="py-4 text-xs text-slate-600 font-medium">
                                        <?php echo sanitize($comp['location']) ?: 'Unspecified'; ?>
                                    </td>
                                    <td class="py-4">
                                        <!-- Approve / Reject Corporate accounts -->
                                        <form action="/admin/users.php?tab=companies" method="POST">
                                            <?php csrfInput(); ?>
                                            <input type="hidden" name="action" value="approve_company">
                                            <input type="hidden" name="user_id" value="<?php echo $comp['user_id']; ?>">
                                            <select name="status" onchange="this.form.submit()" 
                                                class="text-xs font-bold rounded-lg border border-slate-200 px-2 py-1 focus:outline-none transition-all <?php 
                                                    echo $comp['status'] === 'approved' ? 'bg-emerald-50 text-emerald-800 border-emerald-100' : ($comp['status'] === 'pending' ? 'bg-amber-50 text-amber-800 border-amber-100' : 'bg-rose-50 text-rose-800 border-rose-100'); ?>">
                                                <option value="pending" <?php echo $comp['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                <option value="approved" <?php echo $comp['status'] === 'approved' ? 'selected' : ''; ?>>Approved</option>
                                                <option value="rejected" <?php echo $comp['status'] === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                            </select>
                                        </form>
                                    </td>
                                    <td class="py-4">
                                        <form action="/admin/users.php?tab=companies" method="POST">
                                            <?php csrfInput(); ?>
                                            <input type="hidden" name="action" value="toggle_user_status">
                                            <input type="hidden" name="user_id" value="<?php echo $comp['user_id']; ?>">
                                            <select name="status" onchange="this.form.submit()" 
                                                class="text-xs font-bold rounded-lg border border-slate-200 px-2 py-1 focus:outline-none transition-all <?php 
                                                    echo $comp['user_status'] === 'active' ? 'bg-emerald-50 text-emerald-800 border-emerald-100' : 'bg-rose-50 text-rose-800 border-rose-100'; ?>">
                                                <option value="active" <?php echo $comp['user_status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                                                <option value="inactive" <?php echo $comp['user_status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                            </select>
                                        </form>
                                    </td>
                                    <td class="py-4 text-right">
                                        <form action="/admin/users.php?tab=companies" method="POST" onsubmit="return confirm('Are you sure you want to permanently delete this company profile, job postings, and user credentials?');">
                                            <?php csrfInput(); ?>
                                            <input type="hidden" name="action" value="delete_user">
                                            <input type="hidden" name="user_id" value="<?php echo $comp['user_id']; ?>">
                                            <button type="submit" class="text-rose-600 hover:text-rose-700 text-xs font-semibold">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-16 text-slate-400 text-xs font-light">No companies registered yet.</div>
            <?php endif; ?>
        <?php endif; ?>
        
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
