<?php
require_once '../../config.php';

// Check if user is logged in and is a student
if (!isLoggedIn() || ($_SESSION['user_role'] ?? '') !== 'Student') {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

require_once '../include/student_functions.php';

$student_id = $_SESSION['user_id'];
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;

try {
    $logs = getStudentActivityLogs($student_id, $limit);
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'logs' => $logs
    ]);
    
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>