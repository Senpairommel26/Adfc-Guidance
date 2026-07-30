<?php
// Handles student case report submission
session_start();
// Start output buffering to capture any stray output (warnings/HTML) so we can return valid JSON
ob_start();
require_once __DIR__ . '/../include/student_functions.php';  // Corrected path

// Suppress error output to prevent headers from failing
ini_set('display_errors', 0);
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');

// Helper to send JSON and clear any buffered output
function send_json_and_exit($payload) {
    $buffer = ob_get_clean();
    if (!empty($buffer)) {
        error_log('report_case unexpected output before JSON: ' . substr($buffer, 0, 2000));
    }
    echo json_encode($payload);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_json_and_exit(['success' => false, 'message' => 'Invalid request method.']);
}

$student_id = $_SESSION['user_id'] ?? null;
$case_type_id = trim($_POST['case_type_id'] ?? '');
$case_description = trim($_POST['case_description'] ?? '');
$case_date = trim($_POST['case_date'] ?? '');
$involves_student = isset($_POST['involves_student']) && $_POST['involves_student'] === 'true';
$reported_student_id = trim($_POST['reported_student_id_confirmed'] ?? trim($_POST['reported_student_id'] ?? ''));

if (!$student_id || $case_type_id === '' || !$case_description) {
    send_json_and_exit(['success' => false, 'message' => 'All fields are required.']);
}

if (!ctype_digit((string)$case_type_id)) {
    send_json_and_exit(['success' => false, 'message' => 'Invalid case category selected.']);
}

// If involves another student, validate the reported student ID
if ($involves_student && empty($reported_student_id)) {
    send_json_and_exit(['success' => false, 'message' => 'Please provide the student ID of the person you are reporting.']);
}

// Handle file upload if evidence is provided
$evidence_path = null;
if (isset($_FILES['case_evidence']) && $_FILES['case_evidence']['error'] === UPLOAD_ERR_OK) {
    $file = $_FILES['case_evidence'];
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
    $max_size = 5 * 1024 * 1024; // 5MB
    
    if ($file['size'] > $max_size) {
        send_json_and_exit(['success' => false, 'message' => 'File size must be less than 5MB.']);
    }
    
    if (!in_array($file['type'], $allowed_types)) {
        send_json_and_exit(['success' => false, 'message' => 'Invalid file type. Only images, PDFs, and documents are allowed.']);
    }
    
    // Create upload directory if it doesn't exist
    $upload_dir = __DIR__ . '/../../uploads/case_evidence/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'evidence_' . $student_id . '_' . time() . '_' . uniqid() . '.' . $extension;
    $target_path = $upload_dir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $target_path)) {
        $evidence_path = 'uploads/case_evidence/' . $filename;
    } else {
        error_log("Failed to move uploaded file for student $student_id");
    }
}

// Save to database (implement updated signature in student_functions.php)
$result = reportStudentCase($student_id, (int)$case_type_id, $case_description, $case_date, $involves_student, $reported_student_id, $evidence_path);

if (is_array($result)) {
    if (!empty($result['success'])) {
        send_json_and_exit(['success' => true, 'message' => 'Case reported successfully.']);
    } else {
        $err = $result['error'] ?? 'Failed to report case. Please try again.';
        send_json_and_exit(['success' => false, 'message' => 'Failed to report case. ' . $err]);
    }
} else {
    if ($result) {
        send_json_and_exit(['success' => true, 'message' => 'Case reported successfully.']);
    } else {
        send_json_and_exit(['success' => false, 'message' => 'Failed to report case. Please try again.']);
    }
}
