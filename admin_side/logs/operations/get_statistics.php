<?php
require_once '../../../config.php';
require_once '../includes/logs_functions.php';

// Check if user is logged in and is admin
$role = strtolower($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? ($_SESSION['role'] ?? '')));
if (!isLoggedIn() || $role !== 'admin') {

    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

$stats = getLogsStatistics();

header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'stats' => $stats
]);
?>