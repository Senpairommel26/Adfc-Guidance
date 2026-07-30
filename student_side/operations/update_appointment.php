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
    
    if (!$input || empty($input['appointment_id'])) {
        throw new Exception('Appointment ID is required');
    }
    
    // Validate required fields
    $required_fields = ['appointment_id', 'appointment_type', 'preferred_date', 'preferred_time', 'duration', 'concern'];
    foreach ($required_fields as $field) {
        if (empty($input[$field])) {
            throw new Exception("Field '$field' is required");
        }
    }
    
    // Validate date is not in the past
    $appointment_date = $input['preferred_date'] . ' ' . $input['preferred_time'] . ':00';
    if (strtotime($appointment_date) < time()) {
        throw new Exception('Appointment date cannot be in the past');
    }
    
    $result = updateAppointment($input['appointment_id'], $student_id, $input);
    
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
