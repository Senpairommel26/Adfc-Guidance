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

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$user_filter = isset($_GET['user']) ? $_GET['user'] : 'all';
$action_filter = isset($_GET['action']) ? $_GET['action'] : 'all';
$date_filter = isset($_GET['date']) ? $_GET['date'] : 'all';
$sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'created_at';
$sort_order = isset($_GET['order']) ? $_GET['order'] : 'desc';

$filters = [
    'search' => $search,
    'user_id' => $user_filter,
    'action' => $action_filter,
    'date_range' => $date_filter
];

$result = getActivityLogs($filters, $page, 10, $sort_by, $sort_order);

header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'logs' => $result['logs'],
    'pagination' => $result['pagination']
]);
?>