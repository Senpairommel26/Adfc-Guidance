<?php
require_once '../../config.php';
require_once '../includes/case_functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

header('Content-Type: application/json');

try {
    $search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
    $status = isset($_GET['status']) ? sanitizeInput($_GET['status']) : 'all';
    
    $query = "
        SELECT c.*, ct.type_name, ps.priority_name, cs.status_name,
               s.FName, s.LName, s.MName, s.ExtName,
               CONCAT(s.LName, ', ', s.FName, ' ', COALESCE(s.MName, '')) as student_name
        FROM cases c
        LEFT JOIN case_types ct ON c.case_type_id = ct.case_type_id
        LEFT JOIN priority_levels ps ON c.priority_id = ps.priority_id
        LEFT JOIN case_statuses cs ON c.status_id = cs.status_id
        LEFT JOIN student_guidance s ON c.StudGuidance_ID = s.StudGuidance_ID
        WHERE 1=1
    ";
    
    $params = [];
    
    // Apply search filter
    if (!empty($search)) {
        $query .= " AND (c.case_number LIKE ? OR s.FName LIKE ? OR s.LName LIKE ? OR s.SchoolID LIKE ?)";
        $searchTerm = "%$search%";
        $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    }
    
    // Apply status filter
    if ($status !== 'all') {
        if ($status === 'closed') {
            $query .= " AND cs.status_name = 'Closed'";
        } else {
            $query .= " AND ps.priority_name = ? AND (cs.status_name IS NULL OR cs.status_name != 'Closed')";
            $params[] = ucfirst($status);
        }
    }
    
    $query .= " ORDER BY c.case_opened_date DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $cases = $stmt->fetchAll();
    
    $formattedCases = [];
    foreach ($cases as $case) {
        $formattedCases[] = [
            'case_id' => $case['case_id'],
            'case_number' => $case['case_number'],
            'student_name' => $case['student_name'],
            'type_name' => $case['type_name'],
            'priority_name' => $case['priority_name'],
            'status_name' => $case['status_name'],
            'case_opened_date' => $case['case_opened_date'],
            'student_id' => $case['StudID']
        ];
    }

    echo json_encode([
        'success' => true,
        'cases' => $formattedCases,
        'count' => count($formattedCases)
    ]);

} catch (Exception $e) {
    error_log("Cases read error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch cases: ' . $e->getMessage()
    ]);
}
?>