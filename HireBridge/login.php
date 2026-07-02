<?php
$pageTitle = "Log In";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/helpers.php';

// Redirect if already logged in
if (isLoggedIn()) {
    if ($_SESSION['role'] === 'student') redirect('/student/dashboard.php');
    if ($_SESSION['role'] === 'company') redirect('/company/dashboard.php');
    if ($_SESSION['role'] === 'admin') redirect('/admin/dashboard.php');
}

$error = '';
$email = '';

// Handle POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $token = $_POST['csrf_token'] ?? '';
    
    // Validate CSRF
    if (!validateCsrfToken($token)) {
        $error = "Security validation failed. Please try again.";
    } elseif (empty($email) || empty($password)) {
        $error = "Please fill in all fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        try {
            // Find user
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                if ($user['status'] === 'inactive') {
                    $error = "Your account has been deactivated. Please contact the administrator.";
                } else {
                    // Start secure session
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['created_time'] = time();
                    
                    // Route based on role
                    if ($user['role'] === 'student') {
                        redirect('/student/dashboard.php');
                    } elseif ($user['role'] === 'company') {
                        // Check company approval status
                        $stmtComp = $pdo->prepare("SELECT status FROM companies WHERE user_id = ?");
                        $stmtComp->execute([$user['id']]);
                        $compStatus = $stmtComp->fetchColumn();
                        
                        if ($compStatus === 'pending') {
                            // Let them log in, but warning displays in their dashboard
                            redirect('/company/dashboard.php');
                        } elseif ($compStatus === 'rejected') {
                            unset($_SESSION['user_id'], $_SESSION['role'], $_SESSION['email']);
                            $error = "Your company registration request was rejected.";
                        } else {
                            redirect('/company/dashboard.php');
                        }
                    } elseif ($user['role'] === 'admin') {
                        redirect('/admin/dashboard.php');
                    }
                }
            } else {
                $error = "Invalid email or password.";
            }
        } catch (PDOException $e) {
            $error = "An error occurred. Please try again later.";
        }
    }
}
?>

<div class="flex-grow flex items-center justify-center py-16 px-4 bg-slate-100/50">
    <div class="w-full max-w-md">
        <!-- Brand logo -->
        <div class="text-center mb-8">
            <a href="/index.php" class="inline-flex items-center space-x-2">
                <div class="w-10 h-10 rounded-xl bg-gradient-premium flex items-center justify-center text-white font-extrabold text-2xl font-outfit shadow-md">H</div>
                <span class="text-2xl font-black font-outfit text-indigo-700 tracking-tight">HireBridge</span>
            </a>
            <h2 class="mt-4 text-3xl font-extrabold text-slate-900 font-outfit">Welcome Back</h2>
            <p class="mt-2 text-sm text-slate-500 font-light">Sign in to your HireBridge dashboard</p>
        </div>
        
        <!-- Login Card -->
        <div class="bg-white p-8 rounded-3xl shadow-sm border border-slate-200/80">
            <!-- Flash Message -->
            <?php flash('register_success'); ?>
            
            <!-- Error Banner -->
            <?php if (!empty($error)): ?>
                <div class="p-4 mb-6 text-sm text-rose-800 bg-rose-50 border border-rose-100 rounded-xl flex items-center space-x-2">
                    <i class="fa-solid fa-triangle-exclamation text-rose-500"></i>
                    <span><?php echo sanitize($error); ?></span>
                </div>
            <?php endif; ?>
            
            <form action="/login.php" method="POST" class="space-y-5" id="loginForm">
                <?php csrfInput(); ?>
                
                <!-- Email Address -->
                <div>
                    <label for="email" class="block text-sm font-semibold text-slate-700 mb-1.5">Email Address</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                            <i class="fa-solid fa-envelope"></i>
                        </span>
                        <input type="email" name="email" id="email" required value="<?php echo sanitize($email); ?>"
                            class="pl-10 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500 transition-colors" 
                            placeholder="you@university.edu or partner@company.com">
                    </div>
                </div>
                
                <!-- Password -->
                <div>
                    <div class="flex justify-between items-center mb-1.5">
                        <label for="password" class="block text-sm font-semibold text-slate-700">Password</label>
                        <a href="#" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">Forgot password?</a>
                    </div>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                            <i class="fa-solid fa-lock"></i>
                        </span>
                        <input type="password" name="password" id="password" required
                            class="pl-10 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500 transition-colors" 
                            placeholder="••••••••">
                    </div>
                </div>
                
                <!-- Sign In Button -->
                <button type="submit" class="w-full py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl shadow-md hover:shadow-indigo-500/20 transition-all text-sm">
                    Sign In
                </button>
            </form>
            
            <div class="mt-6 border-t border-slate-100 pt-6 text-center text-sm text-slate-500">
                Don't have an account? 
                <a href="/register.php" class="font-bold text-indigo-600 hover:text-indigo-700">Create one here</a>
            </div>
        </div>
        
        <!-- Dev accounts note -->
        <div class="mt-8 bg-amber-50 border border-amber-200 rounded-2xl p-4 text-xs text-amber-800">
            <h4 class="font-bold mb-1"><i class="fa-solid fa-info-circle mr-1"></i> Demo Login Accounts (Password: <code>password123</code>)</h4>
            <ul class="list-disc pl-4 space-y-1 mt-1 font-mono">
                <li>Admin: admin@hirebridge.com</li>
                <li>Student: john.doe@university.edu</li>
                <li>Company: careers@techcorp.com</li>
            </ul>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
