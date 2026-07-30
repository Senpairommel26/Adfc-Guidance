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
$type = $_GET['type'] ?? 'upcoming';
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : null;

header('Content-Type: application/json');

try {
    $appointments = getStudentAppointments($student_id, $type, $limit);
    
    echo json_encode([
        'success' => true,
        'appointments' => $appointments,
        'debug' => [
            'student_id' => $student_id,
            'type' => $type,
            'count' => count($appointments)
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage(),
        'student_id' => $student_id
    ]);
}
?>