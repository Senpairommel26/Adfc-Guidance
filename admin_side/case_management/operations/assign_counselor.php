<?php
// Handles assigning a counselor to a case
require_once '../../../config.php';

if (!isAdmin() && strtolower($_SESSION['user_role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$case_id = $_POST['case_id'] ?? null;
$assigned_to = $_POST['assigned_to'] ?? null;

if (!$case_id || !$assigned_to) {
    echo json_encode(['success' => false, 'message' => 'All fields are required.']);
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE cases SET assigned_to = ?, status_id = 3 WHERE case_id = ?");
    $stmt->execute([$assigned_to, $case_id]);
    // Optionally log activity here
    echo json_encode(['success' => true, 'message' => 'Counselor assigned successfully.']);
} catch (PDOException $e) {
    error_log('Assign counselor error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error.']);
}
