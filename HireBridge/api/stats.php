<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

try {
    // Collect counts
    $stmtStuds = $pdo->query("SELECT COUNT(*) FROM students");
    $totalStudents = (int)$stmtStuds->fetchColumn();

    $stmtComps = $pdo->query("SELECT COUNT(*) FROM companies WHERE status = 'approved'");
    $totalCompanies = (int)$stmtComps->fetchColumn();

    $stmtJobs = $pdo->query("SELECT COUNT(*) FROM jobs WHERE status = 'active'");
    $totalActiveJobs = (int)$stmtJobs->fetchColumn();

    $stmtApps = $pdo->query("SELECT COUNT(*) FROM applications");
    $totalApplications = (int)$stmtApps->fetchColumn();

    $stmtOffers = $pdo->query("SELECT COUNT(DISTINCT student_id) FROM applications WHERE status = 'selected'");
    $totalPlaced = (int)$stmtOffers->fetchColumn();
    
    // Status distribution
    $stmtStatus = $pdo->query("SELECT status, COUNT(*) as count FROM applications GROUP BY status");
    $statusRows = $stmtStatus->fetchAll();
    $statusStats = [
        'applied' => 0,
        'shortlisted' => 0,
        'scheduled' => 0,
        'selected' => 0,
        'rejected' => 0
    ];
    foreach ($statusRows as $row) {
        $statusStats[$row['status']] = (int)$row['count'];
    }

    $response = [
        'status' => 'success',
        'timestamp' => date('c'),
        'data' => [
            'metrics' => [
                'total_students' => $totalStudents,
                'total_approved_companies' => $totalCompanies,
                'total_active_jobs' => $totalActiveJobs,
                'total_applications' => $totalApplications,
                'total_placed_students' => $totalPlaced,
                'placement_rate_percent' => $totalStudents > 0 ? round(($totalPlaced / $totalStudents) * 100, 2) : 0
            ],
            'application_pipeline' => $statusStats
        ]
    ];
    
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Internal Server Error',
        'details' => $e->getMessage()
    ]);
}
?>
