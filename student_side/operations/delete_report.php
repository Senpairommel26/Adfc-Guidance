<?php
require_once __DIR__ . '/../include/student_functions.php';
require_once __DIR__ . '/../../config.php';

header('Content-Type: application/json');

$is_cli = (php_sapi_name() === 'cli' || defined('STDIN'));
if (session_status() === PHP_SESSION_NONE && !$is_cli) {
    session_start();
}
$session_key = isset($_SESSION['user_id']) ? 'user_id' : (isset($_SESSION['UserID']) ? 'UserID' : (isset($_SESSION['student_id']) ? 'student_id' : null));
if (!$session_key || !isset($_SESSION[$session_key])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}
$student_id = $_SESSION[$session_key];
$case_id = isset($_POST['case_id']) ? (int)$_POST['case_id'] : 0;
if ($case_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid case id']);
    exit;
}

$result = deleteStudentPendingCase($student_id, $case_id);
if ($result['success']) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => $result['message'] ?? 'Could not delete']);
}
