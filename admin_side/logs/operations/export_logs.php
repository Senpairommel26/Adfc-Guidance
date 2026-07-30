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

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$user_filter = isset($_GET['user']) ? $_GET['user'] : 'all';
$action_filter = isset($_GET['action']) ? $_GET['action'] : 'all';
$date_filter = isset($_GET['date']) ? $_GET['date'] : 'all';

$filters = [
    'search' => $search,
    'user_id' => $user_filter,
    'action' => $action_filter,
    'date_range' => $date_filter
];

$logs = exportLogsToCSV($filters);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=activity_logs_' . date('Y-m-d') . '.csv');

$output = fopen('php://output', 'w');
fputcsv($output, ['Date/Time', 'User', 'Action', 'Table', 'Record ID', 'IP Address', 'User Agent']);

foreach ($logs as $row) {
    fputcsv($output, [
        $row['created_at'],
        $row['Username'] ?: 'System',
        $row['action'],
        $row['table_name'],
        $row['record_id'],
        $row['ip_address'],
        $row['user_agent']
    ]);
}

fclose($output);
exit;
?>