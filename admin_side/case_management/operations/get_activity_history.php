<?php
require_once '../../../config.php';
require_once '../includes/case_functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

header('Content-Type: application/json');

try {
    $caseId = intval($_GET['case_id']);
    $activities = getCaseActivityHistory($pdo, $caseId);
    
    $formattedActivities = [];
    foreach ($activities as $activity) {
        $formattedActivities[] = [
            'action' => $activity['action'],
            'username' => $activity['Username'],
            'created_at' => date('Y-m-d H:i', strtotime($activity['created_at'])),
            'table_name' => $activity['table_name']
        ];
    }

    echo json_encode([
        'success' => true,
        'activities' => $formattedActivities
    ]);

} catch (Exception $e) {
    error_log("Activity history error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch activity history: ' . $e->getMessage()
    ]);
}
?>