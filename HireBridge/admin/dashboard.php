<?php
$pageTitle = "Admin Panel";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';

requireRole('admin');

try {
    // Metric Counters
    // Students
    $stmtStuds = $pdo->query("SELECT COUNT(*) FROM students");
    $totalStudents = $stmtStuds->fetchColumn();

    // Companies
    $stmtComps = $pdo->query("SELECT COUNT(*) FROM companies");
    $totalCompanies = $stmtComps->fetchColumn();

    // Pending Companies
    $stmtCompsPending = $pdo->query("SELECT COUNT(*) FROM companies WHERE status = 'pending'");
    $pendingCompanies = $stmtCompsPending->fetchColumn();

    // Active Jobs
    $stmtJobs = $pdo->query("SELECT COUNT(*) FROM jobs WHERE status = 'active'");
    $activeJobs = $stmtJobs->fetchColumn();

    // Placed Students (offers selected)
    $stmtPlaced = $pdo->query("SELECT COUNT(DISTINCT student_id) FROM applications WHERE status = 'selected'");
    $totalPlaced = $stmtPlaced->fetchColumn();

    // Fetch Application status distribution for Pie Chart
    $stmtChartPie = $pdo->query("
        SELECT status, COUNT(*) as count 
        FROM applications 
        GROUP BY status
    ");
    $pieData = $stmtChartPie->fetchAll();
    
    // Format for JS
    $pieLabels = [];
    $pieValues = [];
    foreach ($pieData as $item) {
        $pieLabels[] = ucfirst($item['status']);
        $pieValues[] = (int)$item['count'];
    }

    // Fetch Top Companies by placement numbers for Bar Chart
    $stmtChartBar = $pdo->query("
        SELECT c.company_name, COUNT(a.id) as placements
        FROM applications a
        JOIN jobs j ON a.job_id = j.id
        JOIN companies c ON j.company_id = c.id
        WHERE a.status = 'selected'
        GROUP BY c.id
        ORDER BY placements DESC
        LIMIT 5
    ");
    $barData = $stmtChartBar->fetchAll();
    
    // Format for JS
    $barLabels = [];
    $barValues = [];
    foreach ($barData as $item) {
        $barLabels[] = $item['company_name'];
        $barValues[] = (int)$item['placements'];
    }
    
    // Fetch recent registrations
    $stmtRecentComps = $pdo->query("
        SELECT * FROM companies 
        ORDER BY created_at DESC 
        LIMIT 3
    ");
    $recentCompanies = $stmtRecentComps->fetchAll();
    
} catch (PDOException $e) {
    die("Database stats loading failed: " . $e->getMessage());
}
?>

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <!-- Header banner -->
    <div class="mb-8 flex flex-col sm:flex-row justify-between items-start sm:items-center space-y-4 sm:space-y-0 bg-slate-900 text-white p-6 rounded-3xl border border-slate-800 shadow-xl relative overflow-hidden">
        <div class="absolute inset-0 bg-[radial-gradient(circle_at_70%_120%,rgba(99,102,241,0.15),transparent_50%)]"></div>
        <div class="relative z-10">
            <h1 class="text-2xl font-bold font-outfit">HireBridge Administration Dashboard</h1>
            <p class="text-sm text-slate-300 font-light mt-0.5">Campus Placements, user authentications, and platform job audit panels.</p>
        </div>
        <div class="flex space-x-2 relative z-10">
            <a href="/admin/users.php" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl transition-all shadow-md">
                Manage Users
            </a>
            <a href="/admin/reports.php" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold rounded-xl border border-slate-700 transition-all">
                Export Placement Reports
            </a>
        </div>
    </div>

    <!-- Admin Metric Counters -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-8">
        <div class="bg-white p-5 rounded-3xl shadow-sm border border-slate-200/50 flex items-center space-x-4 hover-scale">
            <div class="p-3 bg-indigo-50 text-indigo-600 rounded-2xl text-xl"><i class="fa-solid fa-user-graduate"></i></div>
            <div>
                <span class="text-2xl font-bold font-outfit text-slate-800"><?php echo $totalStudents; ?></span>
                <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Students</p>
            </div>
        </div>
        
        <div class="bg-white p-5 rounded-3xl shadow-sm border border-slate-200/50 flex items-center space-x-4 hover-scale">
            <div class="p-3 bg-sky-50 text-sky-600 rounded-2xl text-xl"><i class="fa-solid fa-building"></i></div>
            <div>
                <span class="text-2xl font-bold font-outfit text-slate-800"><?php echo $totalCompanies; ?></span>
                <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Companies</p>
            </div>
        </div>
        
        <div class="bg-white p-5 rounded-3xl shadow-sm border border-slate-200/50 flex items-center space-x-4 hover-scale">
            <div class="p-3 bg-amber-50 text-amber-600 rounded-2xl text-xl"><i class="fa-solid fa-clock-rotate-left"></i></div>
            <div>
                <span class="text-2xl font-bold font-outfit text-slate-800"><?php echo $pendingCompanies; ?></span>
                <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Pending Approval</p>
            </div>
        </div>
        
        <div class="bg-white p-5 rounded-3xl shadow-sm border border-slate-200/50 flex items-center space-x-4 hover-scale">
            <div class="p-3 bg-emerald-50 text-emerald-600 rounded-2xl text-xl"><i class="fa-solid fa-briefcase"></i></div>
            <div>
                <span class="text-2xl font-bold font-outfit text-slate-800"><?php echo $activeJobs; ?></span>
                <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Active Jobs</p>
            </div>
        </div>
        
        <div class="bg-white p-5 rounded-3xl shadow-sm border border-slate-200/50 flex items-center space-x-4 hover-scale col-span-2 lg:col-span-1">
            <div class="p-3 bg-purple-50 text-purple-600 rounded-2xl text-xl"><i class="fa-solid fa-trophy"></i></div>
            <div>
                <span class="text-2xl font-bold font-outfit text-slate-800"><?php echo $totalPlaced; ?></span>
                <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Placed Students</p>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
        <!-- Pie Chart container -->
        <div class="bg-white p-6 rounded-3xl border border-slate-200/50 shadow-sm flex flex-col justify-between h-[450px]">
            <div>
                <h2 class="text-base font-bold font-outfit text-slate-900">Application Pipeline Distribution</h2>
                <p class="text-xs text-slate-400 font-light mt-0.5">Real-time status tracking statistics for student job applications.</p>
            </div>
            <div class="relative flex-grow flex items-center justify-center py-4">
                <canvas id="applicationPieChart" class="max-h-[300px]"></canvas>
            </div>
        </div>

        <!-- Bar Chart container -->
        <div class="bg-white p-6 rounded-3xl border border-slate-200/50 shadow-sm flex flex-col justify-between h-[450px]">
            <div>
                <h2 class="text-base font-bold font-outfit text-slate-900">Top Placements by Campus Recruiter</h2>
                <p class="text-xs text-slate-400 font-light mt-0.5">Companies with the highest number of student offer selections.</p>
            </div>
            <div class="relative flex-grow flex items-center justify-center py-4">
                <canvas id="placementsBarChart" class="max-h-[300px]"></canvas>
            </div>
        </div>
    </div>

    <!-- User Audit Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Pending Companies List -->
        <div class="lg:col-span-2 bg-white rounded-3xl shadow-sm border border-slate-200/50 p-6">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-base font-bold font-outfit text-slate-900">Corporate Recruiter Approvals</h2>
                <a href="/admin/users.php?role=company&status=pending" class="text-xs font-semibold text-indigo-600 hover:underline">View All approvals</a>
            </div>
            
            <?php if (count($recentCompanies) > 0): ?>
                <div class="space-y-4">
                    <?php foreach ($recentCompanies as $comp): ?>
                        <div class="p-4 bg-slate-50 border border-slate-100 rounded-2xl flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                            <div>
                                <span class="font-bold text-slate-800 block text-sm"><?php echo sanitize($comp['company_name']); ?></span>
                                <span class="text-xs text-slate-400 font-medium"><?php echo sanitize($comp['industry']) ?: 'Unspecified Industry'; ?> &bull; <?php echo sanitize($comp['location']) ?: 'No Address'; ?></span>
                            </div>
                            <div class="flex items-center space-x-2">
                                <span class="badge-pill bg-<?php echo $comp['status'] === 'approved' ? 'emerald' : ($comp['status'] === 'pending' ? 'amber' : 'rose'); ?>-50 text-<?php echo $comp['status'] === 'approved' ? 'emerald' : ($comp['status'] === 'pending' ? 'amber' : 'rose'); ?>-700">
                                    <?php echo ucfirst(sanitize($comp['status'])); ?>
                                </span>
                                <a href="/admin/users.php" class="px-3.5 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-[10px] font-bold rounded-lg transition-all">
                                    Review Details
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-12 text-slate-400 text-xs font-light">
                    No recent company registrations to display.
                </div>
            <?php endif; ?>
        </div>

        <!-- Quick Platform Stats -->
        <div class="bg-white rounded-3xl shadow-sm border border-slate-200/50 p-6">
            <h2 class="text-base font-bold font-outfit text-slate-900 mb-6">Database Health Summary</h2>
            <div class="space-y-4 text-xs">
                <div class="flex justify-between items-center pb-3 border-b border-slate-100">
                    <span class="text-slate-500 font-medium">PHP Environment Version</span>
                    <span class="font-bold text-slate-800"><?php echo phpversion(); ?></span>
                </div>
                <div class="flex justify-between items-center pb-3 border-b border-slate-100">
                    <span class="text-slate-500 font-medium">Database Server Engine</span>
                    <span class="font-bold text-slate-800">MySQL InnoDB</span>
                </div>
                <div class="flex justify-between items-center pb-3 border-b border-slate-100">
                    <span class="text-slate-500 font-medium">Authentication Hash standard</span>
                    <span class="font-bold text-slate-800">Bcrypt (2y)</span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-slate-500 font-medium">CSRF Status protection</span>
                    <span class="font-bold text-emerald-600">Enabled (hash-equals)</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart initialization scripts -->
<script>
    // 1. Pie Chart Configuration
    const pieCtx = document.getElementById('applicationPieChart').getContext('2d');
    const pieLabels = <?php echo json_encode($pieLabels); ?>;
    const pieValues = <?php echo json_encode($pieValues); ?>;
    
    if (pieLabels.length > 0) {
        new Chart(pieCtx, {
            type: 'doughnut',
            data: {
                labels: pieLabels,
                datasets: [{
                    data: pieValues,
                    backgroundColor: [
                        '#6366f1', // applied (indigo)
                        '#10b981', // shortlisted (emerald)
                        '#ef4444', // rejected (rose)
                        '#f59e0b', // scheduled (amber)
                        '#8b5cf6'  // selected (purple)
                    ],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            font: {
                                family: 'Inter',
                                size: 11
                            },
                            boxWidth: 12
                        }
                    }
                },
                cutout: '65%'
            }
        });
    } else {
        // Draw dummy/empty chart placeholder
        document.getElementById('applicationPieChart').outerHTML = '<div class="text-xs text-slate-400 italic">No job application data generated yet to chart.</div>';
    }

    // 2. Bar Chart Configuration
    const barCtx = document.getElementById('placementsBarChart').getContext('2d');
    const barLabels = <?php echo json_encode($barLabels); ?>;
    const barValues = <?php echo json_encode($barValues); ?>;
    
    if (barLabels.length > 0) {
        new Chart(barCtx, {
            type: 'bar',
            data: {
                labels: barLabels,
                datasets: [{
                    label: 'Offers Selected',
                    data: barValues,
                    backgroundColor: '#4f46e5',
                    borderRadius: 8,
                    barThickness: 24
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            font: {
                                family: 'Inter',
                                size: 10
                            }
                        }
                    },
                    y: {
                        grid: {
                            borderDash: [5, 5]
                        },
                        ticks: {
                            stepSize: 1,
                            font: {
                                family: 'Inter',
                                size: 10
                            }
                        }
                    }
                }
            }
        });
    } else {
        document.getElementById('placementsBarChart').outerHTML = '<div class="text-xs text-slate-400 italic">No placement offers finalized yet to chart.</div>';
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
