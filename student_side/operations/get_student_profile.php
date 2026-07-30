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

try {
    $student_profile = getStudentProfile($student_id);
    $student_cases = getStudentCases($student_id);
    
    if (!$student_profile) {
        throw new Exception('Student profile not found');
    }
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'profile' => $student_profile,
        'cases' => $student_cases
    ]);
    
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>