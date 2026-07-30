<?php
require_once '../../../config.php';
require_once '../includes/user_functions.php';

// Check if user is logged in and is admin
$role = strtolower($_SESSION['role'] ?? $_SESSION['user_role'] ?? $_SESSION['Role'] ?? '');
if (!isLoggedIn() || $role !== 'admin') {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

$user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;

header('Content-Type: application/json');

if ($user_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid user ID', 'debug' => ['received_id' => $_GET['user_id'] ?? 'none']]);
    exit;
}

$user = getUserWithDetails($user_id);

if ($user) {
    echo json_encode(['success' => true, 'user' => $user]);
} else {
    echo json_encode(['success' => false, 'message' => 'User not found', 'debug' => ['user_id' => $user_id]]);
}
