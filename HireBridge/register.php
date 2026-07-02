<?php
$pageTitle = "Register";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/helpers.php';

if (isLoggedIn()) {
    if ($_SESSION['role'] === 'student') redirect('/student/dashboard.php');
    if ($_SESSION['role'] === 'company') redirect('/company/dashboard.php');
    if ($_SESSION['role'] === 'admin') redirect('/admin/dashboard.php');
}

$error = '';
$role = $_GET['role'] ?? 'student';
if (!in_array($role, ['student', 'company'])) {
    $role = 'student';
}

$email = '';
$firstName = '';
$lastName = '';
$companyName = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = $_POST['reg_role'] ?? 'student';
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $token = $_POST['csrf_token'] ?? '';
    
    // Role-specific inputs
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $companyName = trim($_POST['company_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    // Validate CSRF
    if (!validateCsrfToken($token)) {
        $error = "Security validation failed. Please try again.";
    } elseif (empty($email) || empty($password) || empty($confirmPassword)) {
        $error = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } elseif ($password !== $confirmPassword) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } elseif ($role === 'student' && (empty($firstName) || empty($lastName))) {
        $error = "First name and last name are required for students.";
    } elseif ($role === 'company' && empty($companyName)) {
        $error = "Company name is required for companies.";
    } else {
        try {
            // Check if email already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = "This email is already registered.";
            } else {
                // Begin transaction
                $pdo->beginTransaction();
                
                // Hash password
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                
                // Insert User
                $stmtInsertUser = $pdo->prepare("INSERT INTO users (email, password, role, status) VALUES (?, ?, ?, ?)");
                // Companies start as 'pending' approval, students start as 'active'
                $userStatus = ($role === 'company') ? 'pending' : 'active';
                $stmtInsertUser->execute([$email, $hashedPassword, $role, 'active']);
                $newUserId = $pdo->lastInsertId();
                
                if ($role === 'student') {
                    // Insert Student Profile
                    $stmtInsertStudent = $pdo->prepare("INSERT INTO students (user_id, first_name, last_name, phone) VALUES (?, ?, ?, ?)");
                    $stmtInsertStudent->execute([$newUserId, $firstName, $lastName, $phone]);
                    
                    // Add notification
                    createNotification($newUserId, "Welcome to HireBridge! Please complete your profile to start applying for jobs.");
                } elseif ($role === 'company') {
                    // Insert Company Profile
                    $stmtInsertCompany = $pdo->prepare("INSERT INTO companies (user_id, company_name, phone, status) VALUES (?, ?, ?, 'pending')");
                    $stmtInsertCompany->execute([$newUserId, $companyName, $phone, 'pending']);
                    
                    // Add notification to admin
                    // Find admins
                    $stmtAdmins = $pdo->query("SELECT id FROM users WHERE role = 'admin'");
                    $admins = $stmtAdmins->fetchAll();
                    foreach ($admins as $admin) {
                        createNotification($admin['id'], "A new company, '$companyName', has registered and is pending approval.");
                    }
                }
                
                $pdo->commit();
                
                // Success redirect
                $successMsg = ($role === 'company') 
                    ? "Registration successful! Your corporate account is pending admin approval." 
                    : "Registration successful! Please log in.";
                
                flash('register_success', $successMsg, 'bg-emerald-50 text-emerald-800 border-emerald-100');
                redirect('/login.php');
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Registration failed. Please try again. " . $e->getMessage();
        }
    }
}
?>

<div class="flex-grow flex items-center justify-center py-16 px-4 bg-slate-100/50">
    <div class="w-full max-w-lg">
        <!-- Brand logo -->
        <div class="text-center mb-8">
            <a href="/index.php" class="inline-flex items-center space-x-2">
                <div class="w-10 h-10 rounded-xl bg-gradient-premium flex items-center justify-center text-white font-extrabold text-2xl font-outfit shadow-md">H</div>
                <span class="text-2xl font-black font-outfit text-indigo-700 tracking-tight">HireBridge</span>
            </a>
            <h2 class="mt-4 text-3xl font-extrabold text-slate-900 font-outfit">Create an Account</h2>
            <p class="mt-2 text-sm text-slate-500 font-light">Join the unified placement network</p>
        </div>
        
        <!-- Registration Card -->
        <div class="bg-white p-8 rounded-3xl shadow-sm border border-slate-200/80">
            <!-- Error Banner -->
            <?php if (!empty($error)): ?>
                <div class="p-4 mb-6 text-sm text-rose-800 bg-rose-50 border border-rose-100 rounded-xl flex items-center space-x-2">
                    <i class="fa-solid fa-triangle-exclamation text-rose-500"></i>
                    <span><?php echo sanitize($error); ?></span>
                </div>
            <?php endif; ?>
            
            <!-- Tabs selection -->
            <div class="flex border-b border-slate-200 mb-6">
                <button type="button" id="tab-student" 
                    class="w-1/2 pb-3 font-semibold text-sm border-b-2 text-center transition-colors <?php echo $role === 'student' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-400 hover:text-slate-600'; ?>">
                    <i class="fa-solid fa-user-graduate mr-2"></i>Student Registration
                </button>
                <button type="button" id="tab-company" 
                    class="w-1/2 pb-3 font-semibold text-sm border-b-2 text-center transition-colors <?php echo $role === 'company' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-400 hover:text-slate-600'; ?>">
                    <i class="fa-solid fa-building mr-2"></i>Company Recruiter
                </button>
            </div>
            
            <form action="/register.php" method="POST" class="space-y-4" id="registerForm">
                <?php csrfInput(); ?>
                <input type="hidden" name="reg_role" id="reg_role" value="<?php echo sanitize($role); ?>">
                
                <!-- Student Only Fields -->
                <div id="student-fields" class="<?php echo $role === 'company' ? 'hidden' : ''; ?> grid grid-cols-2 gap-4">
                    <div>
                        <label for="first_name" class="block text-xs font-bold text-slate-600 uppercase mb-1">First Name *</label>
                        <input type="text" name="first_name" id="first_name" value="<?php echo sanitize($firstName); ?>"
                            class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none transition-colors" placeholder="John">
                    </div>
                    <div>
                        <label for="last_name" class="block text-xs font-bold text-slate-600 uppercase mb-1">Last Name *</label>
                        <input type="text" name="last_name" id="last_name" value="<?php echo sanitize($lastName); ?>"
                            class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none transition-colors" placeholder="Doe">
                    </div>
                </div>
                
                <!-- Company Only Fields -->
                <div id="company-fields" class="<?php echo $role === 'student' ? 'hidden' : ''; ?>">
                    <label for="company_name" class="block text-xs font-bold text-slate-600 uppercase mb-1">Company Name *</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                            <i class="fa-solid fa-building"></i>
                        </span>
                        <input type="text" name="company_name" id="company_name" value="<?php echo sanitize($companyName); ?>"
                            class="pl-10 w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none transition-colors" placeholder="TechCorp Solutions Inc.">
                    </div>
                </div>
                
                <!-- Common: Email -->
                <div>
                    <label for="email" class="block text-xs font-bold text-slate-600 uppercase mb-1">Email Address *</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                            <i class="fa-solid fa-envelope"></i>
                        </span>
                        <input type="email" name="email" id="email" required value="<?php echo sanitize($email); ?>"
                            class="pl-10 w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none transition-colors" placeholder="name@domain.com">
                    </div>
                </div>
                
                <!-- Common: Phone -->
                <div>
                    <label for="phone" class="block text-xs font-bold text-slate-600 uppercase mb-1">Phone Number</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                            <i class="fa-solid fa-phone"></i>
                        </span>
                        <input type="text" name="phone" id="phone" value="<?php echo sanitize($phone); ?>"
                            class="pl-10 w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none transition-colors" placeholder="123-456-7890">
                    </div>
                </div>
                
                <!-- Common: Password -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="password" class="block text-xs font-bold text-slate-600 uppercase mb-1">Password *</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                                <i class="fa-solid fa-lock"></i>
                            </span>
                            <input type="password" name="password" id="password" required
                                class="pl-10 w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none transition-colors" placeholder="••••••">
                        </div>
                    </div>
                    <div>
                        <label for="confirm_password" class="block text-xs font-bold text-slate-600 uppercase mb-1">Confirm Password *</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                                <i class="fa-solid fa-lock"></i>
                            </span>
                            <input type="password" name="confirm_password" id="confirm_password" required
                                class="pl-10 w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none transition-colors" placeholder="••••••">
                        </div>
                    </div>
                </div>
                
                <!-- Submit -->
                <button type="submit" class="w-full py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl shadow-md hover:shadow-indigo-500/20 transition-all text-sm mt-4">
                    Register Account
                </button>
            </form>
            
            <div class="mt-6 border-t border-slate-100 pt-6 text-center text-sm text-slate-500">
                Already have an account? 
                <a href="/login.php" class="font-bold text-indigo-600 hover:text-indigo-700">Log in here</a>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    const $regRole = $('#reg_role');
    const $studentFields = $('#student-fields');
    const $companyFields = $('#company-fields');
    const $tabStudent = $('#tab-student');
    const $tabCompany = $('#tab-company');
    
    // Tab switching
    $tabStudent.on('click', function() {
        $regRole.val('student');
        $tabStudent.addClass('border-indigo-600 text-indigo-600').removeClass('border-transparent text-slate-400');
        $tabCompany.addClass('border-transparent text-slate-400').removeClass('border-indigo-600 text-indigo-600');
        $studentFields.removeClass('hidden');
        $companyFields.addClass('hidden');
    });
    
    $tabCompany.on('click', function() {
        $regRole.val('company');
        $tabCompany.addClass('border-indigo-600 text-indigo-600').removeClass('border-transparent text-slate-400');
        $tabStudent.addClass('border-transparent text-slate-400').removeClass('border-indigo-600 text-indigo-600');
        $companyFields.removeClass('hidden');
        $studentFields.addClass('hidden');
    });

    // Client side form validation
    $('#registerForm').on('submit', function(e) {
        const password = $('#password').val();
        const confirmPassword = $('#confirm_password').val();
        
        if (password.length < 6) {
            alert('Password must be at least 6 characters long.');
            e.preventDefault();
            return false;
        }
        
        if (password !== confirmPassword) {
            alert('Passwords do not match.');
            e.preventDefault();
            return false;
        }

        const role = $regRole.val();
        if (role === 'student') {
            if ($('#first_name').val().trim() === '' || $('#last_name').val().trim() === '') {
                alert('Please enter your first name and last name.');
                e.preventDefault();
                return false;
            }
        } else if (role === 'company') {
            if ($('#company_name').val().trim() === '') {
                alert('Please enter your company name.');
                e.preventDefault();
                return false;
            }
        }
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
