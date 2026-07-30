<?php
require_once '../../../config.php';
require_once '../includes/gc_functions.php';

header('Content-Type: application/json');

// Allow only logged-in General Counselors
if (!isLoggedIn() || (($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? '')) !== 'General Counselor')) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Access denied.'
    ]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed.'
    ]);
    exit();
}

try {
    $currentUserId = $_SESSION['user_id'] ?? ($_SESSION['UserID'] ?? null);
    if (!$currentUserId) {
        throw new Exception('Invalid session user.');
    }

    $gc = new GeneralCounselorFunctions($currentUserId);

    $data = [
        'activeCaseload' => $gc->getActiveCaseloadCount(),
        'highPriority'   => $gc->getHighPriorityCount(),
        'dueThisWeek'    => $gc->getDueThisWeekCount(),
        'resolutionRate' => $gc->getResolutionRate(),
        'overdueActions' => $gc->getOverdueActionsCount(),
        'todaysSchedule' => $gc->getTodaysSchedule(),
        'urgentFeed'     => $gc->getUrgentActionFeed(10),
    ];

    echo json_encode([
        'success' => true,
        'data'    => $data,
    ]);

} catch (Exception $e) {
    error_log('GC get_dashboard_data error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch dashboard data.',
    ]);
}
