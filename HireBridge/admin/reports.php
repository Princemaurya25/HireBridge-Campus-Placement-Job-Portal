<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

// Restrict to admin
requireRole('admin');

// Handle CSV Export
if (isset($_GET['action']) && $_GET['action'] === 'export') {
    // Clear output buffer
    if (ob_get_level()) {
        ob_end_clean();
    }
    
    // Set headers for download
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=hirebridge_placement_report_' . date('Ymd') . '.csv');
    
    // Open stdout for output
    $output = fopen('php://output', 'w');
    
    // Output column headings
    fputcsv($output, [
        'Student ID', 
        'Student Name', 
        'Student Email', 
        'Phone', 
        'Graduation Year', 
        'Job Title', 
        'Job Type',
        'Company Name', 
        'Applied Date', 
        'Placement Status',
        'Interview Date',
        'Interview Notes'
    ]);
    
    try {
        // Query details
        $stmtReport = $pdo->query("
            SELECT s.id as student_id, CONCAT(s.first_name, ' ', s.last_name) as student_name, u.email as student_email, s.phone, s.graduation_year,
                   j.title as job_title, j.type as job_type, c.company_name,
                   a.applied_at, a.status as placement_status,
                   i.interview_date, i.notes as interview_notes
            FROM applications a
            JOIN students s ON a.student_id = s.id
            JOIN users u ON s.user_id = u.id
            JOIN jobs j ON a.job_id = j.id
            JOIN companies c ON j.company_id = c.id
            LEFT JOIN interviews i ON a.id = i.application_id
            ORDER BY a.applied_at DESC
        ");
        
        while ($row = $stmtReport->fetch()) {
            fputcsv($output, [
                $row['student_id'],
                $row['student_name'],
                $row['student_email'],
                $row['phone'],
                $row['graduation_year'],
                $row['job_title'],
                $row['job_type'],
                $row['company_name'],
                date('Y-m-d H:i', strtotime($row['applied_at'])),
                ucfirst($row['placement_status']),
                $row['interview_date'] ? date('Y-m-d H:i', strtotime($row['interview_date'])) : 'N/A',
                $row['interview_notes'] ?: ''
            ]);
        }
    } catch (PDOException $e) {
        // Handle error in CSV silently or print error row
        fputcsv($output, ['Error generating report: ' . $e->getMessage()]);
    }
    
    fclose($output);
    exit;
}

$pageTitle = "Placement Reports";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';

// Fetch aggregate reporting variables for display
try {
    // Total Applications
    $totalApplications = $pdo->query("SELECT COUNT(*) FROM applications")->fetchColumn();
    
    // Placements
    $placedStudents = $pdo->query("SELECT COUNT(DISTINCT student_id) FROM applications WHERE status = 'selected'")->fetchColumn();
    
    // Placement Rate
    $totalStudents = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
    $placementRate = $totalStudents > 0 ? round(($placedStudents / $totalStudents) * 100, 1) : 0;
    
    // Scheduled Interviews
    $scheduledInterviews = $pdo->query("SELECT COUNT(*) FROM interviews")->fetchColumn();

    // Query detailed placements summary list
    $stmtSummary = $pdo->query("
        SELECT a.applied_at, a.status, CONCAT(s.first_name, ' ', s.last_name) as student_name, s.graduation_year,
               j.title as job_title, c.company_name
        FROM applications a
        JOIN students s ON a.student_id = s.id
        JOIN jobs j ON a.job_id = j.id
        JOIN companies c ON j.company_id = c.id
        ORDER BY a.applied_at DESC
        LIMIT 10
    ");
    $recentPlacements = $stmtSummary->fetchAll();
    
} catch (PDOException $e) {
    die("Database report details loading failed: " . $e->getMessage());
}
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-8 gap-4">
        <div>
            <h1 class="text-2xl font-bold font-outfit text-slate-900">Placement & Recruitment Reports</h1>
            <p class="text-sm text-slate-500 font-light mt-0.5">Audit placement outcomes, calculate selection percentage, and download raw CSV datasets.</p>
        </div>
        
        <a href="?action=export" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl shadow-md hover:shadow-indigo-500/20 transition-all flex items-center space-x-2">
            <i class="fa-solid fa-file-csv text-base"></i>
            <span>Export CSV Data</span>
        </a>
    </div>

    <!-- Reports Cards Grid -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <div class="bg-white p-5 rounded-3xl shadow-sm border border-slate-200/50 flex items-center space-x-4">
            <div class="p-3 bg-indigo-50 text-indigo-600 rounded-2xl text-xl"><i class="fa-solid fa-file-lines"></i></div>
            <div>
                <span class="text-2xl font-bold font-outfit text-slate-800"><?php echo $totalApplications; ?></span>
                <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Total Applications</p>
            </div>
        </div>
        
        <div class="bg-white p-5 rounded-3xl shadow-sm border border-slate-200/50 flex items-center space-x-4">
            <div class="p-3 bg-purple-50 text-purple-600 rounded-2xl text-xl"><i class="fa-solid fa-trophy"></i></div>
            <div>
                <span class="text-2xl font-bold font-outfit text-slate-800"><?php echo $placedStudents; ?></span>
                <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Offers Accepted</p>
            </div>
        </div>
        
        <div class="bg-white p-5 rounded-3xl shadow-sm border border-slate-200/50 flex items-center space-x-4">
            <div class="p-3 bg-emerald-50 text-emerald-600 text-xl rounded-2xl"><i class="fa-solid fa-chart-line"></i></div>
            <div>
                <span class="text-2xl font-bold font-outfit text-slate-800"><?php echo $placementRate; ?>%</span>
                <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Placement Rate</p>
            </div>
        </div>
        
        <div class="bg-white p-5 rounded-3xl shadow-sm border border-slate-200/50 flex items-center space-x-4">
            <div class="p-3 bg-amber-50 text-amber-600 rounded-2xl text-xl"><i class="fa-solid fa-calendar-check"></i></div>
            <div>
                <span class="text-2xl font-bold font-outfit text-slate-800"><?php echo $scheduledInterviews; ?></span>
                <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Interviews Tracked</p>
            </div>
        </div>
    </div>

    <!-- Table of recent records -->
    <div class="bg-white rounded-3xl shadow-sm border border-slate-200/50 p-6">
        <h2 class="text-base font-bold font-outfit text-slate-900 mb-6">Recent Placement Registries (Last 10 Actions)</h2>
        
        <?php if (count($recentPlacements) > 0): ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm border-collapse">
                    <thead>
                        <tr class="text-slate-400 text-xs font-bold uppercase border-b border-slate-100 pb-3">
                            <th class="py-3 font-semibold">Student Candidate</th>
                            <th class="py-3 font-semibold">Graduation Year</th>
                            <th class="py-3 font-semibold">Job Title</th>
                            <th class="py-3 font-semibold">Recruiter</th>
                            <th class="py-3 font-semibold">Applied Date</th>
                            <th class="py-3 font-semibold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($recentPlacements as $item): ?>
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="py-4 font-bold text-slate-800"><?php echo sanitize($item['student_name']); ?></td>
                                <td class="py-4 text-xs text-slate-600 font-medium"><?php echo sanitize($item['graduation_year']); ?></td>
                                <td class="py-4 text-xs text-slate-700 font-medium"><?php echo sanitize($item['job_title']); ?></td>
                                <td class="py-4 text-xs text-slate-600 font-medium"><?php echo sanitize($item['company_name']); ?></td>
                                <td class="py-4 text-xs text-slate-500 font-medium"><?php echo date('Y-m-d H:i', strtotime($item['applied_at'])); ?></td>
                                <td class="py-4">
                                    <span class="badge-pill badge-<?php echo sanitize($item['status']); ?>">
                                        <?php echo ucfirst(sanitize($item['status'])); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-16 text-slate-400 text-xs font-light">No placement actions to display.</div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
