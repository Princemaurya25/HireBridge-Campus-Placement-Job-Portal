<?php
$pageTitle = "Modern Campus Placement & Job Portal";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
require_once __DIR__ . '/config/db.php';

// Fetch stats for landing page
try {
    // Active jobs count
    $stmtJobs = $pdo->query("SELECT COUNT(*) FROM jobs WHERE status = 'active'");
    $activeJobsCount = $stmtJobs->fetchColumn();

    // Registered students count
    $stmtStuds = $pdo->query("SELECT COUNT(*) FROM students");
    $studentsCount = $stmtStuds->fetchColumn();

    // Approved companies count
    $stmtComps = $pdo->query("SELECT COUNT(*) FROM companies WHERE status = 'approved'");
    $companiesCount = $stmtComps->fetchColumn();

    // Placed students count (status = 'selected')
    $stmtPlaced = $pdo->query("SELECT COUNT(DISTINCT student_id) FROM applications WHERE status = 'selected'");
    $placedCount = $stmtPlaced->fetchColumn();

    // Fetch 3 most recent jobs
    $stmtRecentJobs = $pdo->query("
        SELECT j.*, c.company_name, c.logo_path, c.location as comp_loc
        FROM jobs j
        JOIN companies c ON j.company_id = c.id
        WHERE j.status = 'active'
        ORDER BY j.created_at DESC
        LIMIT 3
    ");
    $recentJobs = $stmtRecentJobs->fetchAll();
} catch (PDOException $e) {
    $activeJobsCount = 0;
    $studentsCount = 0;
    $companiesCount = 0;
    $placedCount = 0;
    $recentJobs = [];
}
?>

<!-- Hero Section -->
<header class="relative bg-slate-900 overflow-hidden py-24 sm:py-32">
    <!-- Background glow/effects -->
    <div class="absolute inset-0 bg-[radial-gradient(circle_at_30%_30%,rgba(79,70,229,0.18),transparent_50%)]"></div>
    <div class="absolute inset-0 bg-[radial-gradient(circle_at_70%_80%,rgba(14,165,233,0.15),transparent_50%)]"></div>
    
    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
            <!-- Text Content -->
            <div class="lg:col-span-7 space-y-6 text-center lg:text-left">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-indigo-500/10 text-indigo-400 border border-indigo-500/20">
                    <i class="fa-solid fa-graduation-cap mr-2"></i> Campus Recruitment Reimagined
                </span>
                <h1 class="text-4xl sm:text-6xl font-extrabold text-white tracking-tight font-outfit leading-tight">
                    Bridge the gap between <br>
                    <span class="text-gradient">Campus & Career</span>
                </h1>
                <p class="text-lg text-slate-300 max-w-2xl mx-auto lg:mx-0 font-light">
                    HireBridge connects talented college students with industry-leading companies. Post jobs, schedule interviews, and track applications with ease.
                </p>
                <div class="flex flex-col sm:flex-row justify-center lg:justify-start gap-4">
                    <a href="/register.php" class="px-8 py-4 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl transition-all shadow-lg hover:shadow-indigo-500/30 text-center flex items-center justify-center space-x-2">
                        <span>Get Started Today</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>
                    <a href="/login.php" class="px-8 py-4 bg-slate-800 hover:bg-slate-700 text-slate-200 font-semibold rounded-xl border border-slate-700 transition-all text-center flex items-center justify-center">
                        Explore Dashboards
                    </a>
                </div>
            </div>
            
            <!-- Graphic/Illustrative panel -->
            <div class="lg:col-span-5 relative flex justify-center">
                <div class="w-full max-w-md p-6 glass-panel rounded-3xl border border-white/10 shadow-2xl relative bg-slate-900/60 overflow-hidden hover-scale">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-4 mb-6">
                        <div class="flex items-center space-x-2">
                            <span class="w-3 h-3 rounded-full bg-rose-500"></span>
                            <span class="w-3 h-3 rounded-full bg-amber-500"></span>
                            <span class="w-3 h-3 rounded-full bg-emerald-500"></span>
                        </div>
                        <span class="text-xs font-semibold text-slate-500 uppercase tracking-widest font-outfit">Stats Tracker</span>
                    </div>
                    
                    <div class="space-y-4">
                        <div class="flex items-center justify-between p-3 bg-slate-800/40 rounded-xl">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 rounded-lg bg-indigo-600/20 text-indigo-400 flex items-center justify-center text-lg">
                                    <i class="fa-solid fa-briefcase"></i>
                                </div>
                                <span class="text-sm font-semibold text-white">Active Openings</span>
                            </div>
                            <span class="text-lg font-bold text-indigo-400 font-outfit"><?php echo $activeJobsCount; ?>+</span>
                        </div>
                        <div class="flex items-center justify-between p-3 bg-slate-800/40 rounded-xl">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 rounded-lg bg-sky-600/20 text-sky-400 flex items-center justify-center text-lg">
                                    <i class="fa-solid fa-user-graduate"></i>
                                </div>
                                <span class="text-sm font-semibold text-white">Talents Registered</span>
                            </div>
                            <span class="text-lg font-bold text-sky-400 font-outfit"><?php echo $studentsCount; ?>+</span>
                        </div>
                        <div class="flex items-center justify-between p-3 bg-slate-800/40 rounded-xl">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 rounded-lg bg-emerald-600/20 text-emerald-400 flex items-center justify-center text-lg">
                                    <i class="fa-solid fa-handshake"></i>
                                </div>
                                <span class="text-sm font-semibold text-white">Placed Students</span>
                            </div>
                            <span class="text-lg font-bold text-emerald-400 font-outfit"><?php echo $placedCount; ?>+</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

<!-- Portal Stats Metrics -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-8 relative z-10">
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <!-- Card 1 -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center space-x-4 hover-scale">
            <div class="p-3 bg-indigo-50 text-indigo-600 rounded-xl text-2xl">
                <i class="fa-solid fa-briefcase"></i>
            </div>
            <div>
                <p class="text-2xl font-bold font-outfit text-slate-800"><?php echo $activeJobsCount; ?></p>
                <p class="text-xs text-slate-500 font-medium uppercase tracking-wider">Active Jobs</p>
            </div>
        </div>
        <!-- Card 2 -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center space-x-4 hover-scale">
            <div class="p-3 bg-sky-50 text-sky-600 rounded-xl text-2xl">
                <i class="fa-solid fa-user-graduate"></i>
            </div>
            <div>
                <p class="text-2xl font-bold font-outfit text-slate-800"><?php echo $studentsCount; ?></p>
                <p class="text-xs text-slate-500 font-medium uppercase tracking-wider">Students</p>
            </div>
        </div>
        <!-- Card 3 -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center space-x-4 hover-scale">
            <div class="p-3 bg-emerald-50 text-emerald-600 rounded-xl text-2xl">
                <i class="fa-solid fa-building"></i>
            </div>
            <div>
                <p class="text-2xl font-bold font-outfit text-slate-800"><?php echo $companiesCount; ?></p>
                <p class="text-xs text-slate-500 font-medium uppercase tracking-wider">Approved Partners</p>
            </div>
        </div>
        <!-- Card 4 -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center space-x-4 hover-scale">
            <div class="p-3 bg-purple-50 text-purple-600 rounded-xl text-2xl">
                <i class="fa-solid fa-trophy"></i>
            </div>
            <div>
                <p class="text-2xl font-bold font-outfit text-slate-800"><?php echo $placedCount; ?></p>
                <p class="text-xs text-slate-500 font-medium uppercase tracking-wider">Placements</p>
            </div>
        </div>
    </div>
</section>

<!-- Job Seekers and Recruiter Pillars -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20">
    <div class="text-center max-w-3xl mx-auto mb-16 space-y-4">
        <h2 class="text-3xl font-bold font-outfit text-slate-900 sm:text-4xl">One Portal. Three Unified Roles.</h2>
        <p class="text-slate-600 font-light">Whether you are starting your professional journey, looking for the best campus talent, or managing the university statistics—HireBridge has custom features designed for you.</p>
    </div>
    
    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
        <!-- Student Pillar -->
        <div class="bg-white p-8 rounded-3xl shadow-sm border border-slate-100 hover-scale flex flex-col justify-between">
            <div class="space-y-6">
                <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl shadow-sm font-semibold">
                    <i class="fa-solid fa-user-graduate"></i>
                </div>
                <h3 class="text-2xl font-bold font-outfit text-slate-900">For Students</h3>
                <ul class="space-y-3 text-slate-600 text-sm">
                    <li class="flex items-center"><i class="fa-solid fa-circle-check text-indigo-500 mr-2 text-xs"></i> Register & build professional profile</li>
                    <li class="flex items-center"><i class="fa-solid fa-circle-check text-indigo-500 mr-2 text-xs"></i> Securely upload resumes</li>
                    <li class="flex items-center"><i class="fa-solid fa-circle-check text-indigo-500 mr-2 text-xs"></i> Search and instantly apply to jobs</li>
                    <li class="flex items-center"><i class="fa-solid fa-circle-check text-indigo-500 mr-2 text-xs"></i> Track application status dynamically</li>
                    <li class="flex items-center"><i class="fa-solid fa-circle-check text-indigo-500 mr-2 text-xs"></i> Receive email and site notifications</li>
                </ul>
            </div>
            <a href="/register.php?role=student" class="mt-8 text-center py-3 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold rounded-xl transition-all">Sign Up as Student</a>
        </div>

        <!-- Company Pillar -->
        <div class="bg-white p-8 rounded-3xl shadow-sm border border-slate-100 hover-scale flex flex-col justify-between">
            <div class="space-y-6">
                <div class="w-12 h-12 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center text-xl shadow-sm font-semibold">
                    <i class="fa-solid fa-building"></i>
                </div>
                <h3 class="text-2xl font-bold font-outfit text-slate-900">For Companies</h3>
                <ul class="space-y-3 text-slate-600 text-sm">
                    <li class="flex items-center"><i class="fa-solid fa-circle-check text-sky-500 mr-2 text-xs"></i> Custom corporate profile creation</li>
                    <li class="flex items-center"><i class="fa-solid fa-circle-check text-sky-500 mr-2 text-xs"></i> Post job listings & requirements</li>
                    <li class="flex items-center"><i class="fa-solid fa-circle-check text-sky-500 mr-2 text-xs"></i> Review applications & download resumes</li>
                    <li class="flex items-center"><i class="fa-solid fa-circle-check text-sky-500 mr-2 text-xs"></i> Shortlist or reject candidates</li>
                    <li class="flex items-center"><i class="fa-solid fa-circle-check text-sky-500 mr-2 text-xs"></i> Schedule online/offline interviews</li>
                </ul>
            </div>
            <a href="/register.php?role=company" class="mt-8 text-center py-3 bg-sky-50 hover:bg-sky-100 text-sky-700 font-bold rounded-xl transition-all">Sign Up as Company</a>
        </div>

        <!-- Admin Pillar -->
        <div class="bg-white p-8 rounded-3xl shadow-sm border border-slate-100 hover-scale flex flex-col justify-between">
            <div class="space-y-6">
                <div class="w-12 h-12 rounded-2xl bg-slate-900 text-white flex items-center justify-center text-xl shadow-sm font-semibold">
                    <i class="fa-solid fa-user-shield"></i>
                </div>
                <h3 class="text-2xl font-bold font-outfit text-slate-900">For System Admins</h3>
                <ul class="space-y-3 text-slate-600 text-sm">
                    <li class="flex items-center"><i class="fa-solid fa-circle-check text-slate-800 mr-2 text-xs"></i> Manage student and company accounts</li>
                    <li class="flex items-center"><i class="fa-solid fa-circle-check text-slate-800 mr-2 text-xs"></i> Approve pending company registrations</li>
                    <li class="flex items-center"><i class="fa-solid fa-circle-check text-slate-800 mr-2 text-xs"></i> Audit and delete active job listings</li>
                    <li class="flex items-center"><i class="fa-solid fa-circle-check text-slate-800 mr-2 text-xs"></i> Rich analytical placements dashboard</li>
                    <li class="flex items-center"><i class="fa-solid fa-circle-check text-slate-800 mr-2 text-xs"></i> CSV exportable analytics placement reports</li>
                </ul>
            </div>
            <a href="/login.php" class="mt-8 text-center py-3 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl transition-all">Admin Dashboard Login</a>
        </div>
    </div>
</section>

<!-- Recent Job Listings -->
<section class="bg-slate-100/60 py-20 border-t border-slate-200/50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col sm:flex-row justify-between items-center mb-12">
            <div>
                <h2 class="text-3xl font-bold font-outfit text-slate-900">Recent Job Opportunities</h2>
                <p class="text-sm text-slate-500 font-light mt-1">Apply for the latest vacancies posted by our verified partners.</p>
            </div>
            <a href="/student/search.php" class="mt-4 sm:mt-0 px-5 py-2.5 bg-white border border-slate-200 hover:border-indigo-600 hover:text-indigo-600 font-semibold text-sm rounded-xl shadow-sm transition-all flex items-center space-x-2">
                <span>View All Openings</span>
                <i class="fa-solid fa-magnifying-glass"></i>
            </a>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <?php if (count($recentJobs) > 0): ?>
                <?php foreach ($recentJobs as $job): ?>
                    <div class="bg-white p-6 rounded-2xl border border-slate-200/60 shadow-sm hover-scale flex flex-col justify-between h-full">
                        <div>
                            <div class="flex items-start justify-between mb-4">
                                <div class="p-3 bg-indigo-50 text-indigo-600 rounded-xl text-xl">
                                    <i class="fa-solid fa-briefcase"></i>
                                </div>
                                <span class="badge-pill bg-brand-50 text-brand-700 border border-brand-100"><?php echo sanitize($job['type']); ?></span>
                            </div>
                            
                            <h3 class="text-lg font-bold font-outfit text-slate-900 line-clamp-1"><?php echo sanitize($job['title']); ?></h3>
                            <p class="text-xs text-slate-500 font-medium uppercase mt-0.5"><?php echo sanitize($job['company_name']); ?></p>
                            
                            <p class="text-sm text-slate-600 font-light mt-4 line-clamp-3"><?php echo sanitize($job['description']); ?></p>
                            
                            <!-- Location / Salary Meta -->
                            <div class="mt-6 space-y-2 border-t border-slate-100 pt-4 text-xs text-slate-500 font-medium">
                                <div class="flex items-center"><i class="fa-solid fa-location-dot text-indigo-500 mr-2 w-4"></i><?php echo sanitize($job['location']); ?></div>
                                <div class="flex items-center"><i class="fa-solid fa-money-bill-wave text-emerald-500 mr-2 w-4"></i><?php echo formatSalary($job['salary']); ?></div>
                            </div>
                        </div>
                        
                        <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between">
                            <span class="text-[10px] text-slate-400 font-light">Posted <?php echo date('M d, Y', strtotime($job['created_at'])); ?></span>
                            <a href="/student/search.php?id=<?php echo $job['id']; ?>" class="text-xs font-bold text-indigo-600 hover:text-indigo-700 flex items-center space-x-1">
                                <span>Apply Now</span>
                                <i class="fa-solid fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-span-3 bg-white p-8 text-center rounded-2xl border border-slate-200/50">
                    <div class="w-16 h-16 bg-slate-100 text-slate-400 rounded-full flex items-center justify-center text-2xl mx-auto mb-4">
                        <i class="fa-solid fa-folder-open"></i>
                    </div>
                    <h3 class="text-lg font-bold font-outfit text-slate-800">No Jobs Posted Yet</h3>
                    <p class="text-sm text-slate-500 mt-1 font-light">Check back later or register to post jobs.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
