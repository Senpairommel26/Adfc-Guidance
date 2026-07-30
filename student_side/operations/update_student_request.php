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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$student_id = $_SESSION['user_id'];

try {
    // Get JSON data from request
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input || empty($input['field']) || empty($input['new_value'])) {
        throw new Exception('Field and new value are required');
    }
    
    $result = submitUpdateRequest($student_id, $input['field'], $input['new_value']);
    
    header('Content-Type: application/json');
    echo json_encode($result);
    
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>