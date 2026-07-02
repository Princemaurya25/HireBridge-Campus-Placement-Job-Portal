<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

try {
    $limit = isset($_GET['limit']) ? filter_var($_GET['limit'], FILTER_VALIDATE_INT) : 10;
    if ($limit === false || $limit < 1 || $limit > 50) {
        $limit = 10;
    }
    
    $companyId = isset($_GET['company_id']) ? filter_var($_GET['company_id'], FILTER_VALIDATE_INT) : null;
    
    $sql = "
        SELECT j.id as job_id, j.title, j.description, j.requirements, j.type, j.location, j.salary, j.experience_level, j.created_at,
               c.company_name, c.website, c.industry
        FROM jobs j
        JOIN companies c ON j.company_id = c.id
        WHERE j.status = 'active'
    ";
    
    $params = [];
    if ($companyId) {
        $sql .= " AND j.company_id = ?";
        $params[] = $companyId;
    }
    
    $sql .= " ORDER BY j.created_at DESC LIMIT " . $limit;
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $jobs = $stmt->fetchAll();
    
    // Clean output structure
    $response = [
        'status' => 'success',
        'count' => count($jobs),
        'timestamp' => date('c'),
        'data' => []
    ];
    
    foreach ($jobs as $job) {
        $response['data'][] = [
            'id' => $job['job_id'],
            'title' => $job['title'],
            'description' => $job['description'],
            'requirements' => $job['requirements'],
            'type' => $job['type'],
            'location' => $job['location'],
            'salary' => $job['salary'],
            'experience_level' => $job['experience_level'],
            'created_at' => $job['created_at'],
            'company' => [
                'name' => $job['company_name'],
                'website' => $job['website'],
                'industry' => $job['industry']
            ]
        ];
    }
    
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
