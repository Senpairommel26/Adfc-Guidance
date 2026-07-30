<?php
require_once '../../../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

header('Content-Type: application/json');

try {
    $studentId = isset($_GET['student_id']) ? intval($_GET['student_id']) : 0;

    if ($studentId <= 0) {
        throw new Exception('Invalid student ID');
    }

    // Get all active cases for this student
    $query = "
        SELECT 
            c.case_id,
            CONCAT('#ADFC-', c.case_id) as case_number,
            COALESCE(c.title, ct.type_name) as title,
            cs.status_name
        FROM cases c
        LEFT JOIN case_types ct ON c.case_type_id = ct.case_type_id
        LEFT JOIN case_statuses cs ON c.status_id = cs.status_id
        WHERE c.StudID = ? 
        AND (cs.status_name IS NULL OR cs.status_name != 'Closed')
        ORDER BY c.case_opened_date DESC
    ";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$studentId]);
    $cases = $stmt->fetchAll();

    echo json_encode([
        'success' => true,
        'cases' => $cases,
        'count' => count($cases)
    ]);

} catch (Exception $e) {
    error_log("Student cases error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch student cases: ' . $e->getMessage()
    ]);
}
?>