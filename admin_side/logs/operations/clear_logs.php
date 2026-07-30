<?php
require_once '../../../config.php';
require_once '../includes/logs_functions.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || ($_SESSION['user_role'] ?? '') !== 'Admin') {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('HTTP/1.1 405 Method Not Allowed');
    exit('Method not allowed');
}

$days = isset($_POST['days']) ? (int)$_POST['days'] : 90;
$result = clearOldLogs($days);

header('Content-Type: application/json');
echo json_encode($result);
?>