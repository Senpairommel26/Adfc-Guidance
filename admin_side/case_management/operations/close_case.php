<?php
require_once '../../../config.php';

header('Content-Type: application/json');

if (!isAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

try {
    $case_id = isset($_POST['case_id']) ? intval($_POST['case_id']) : 0;
    $outcome_summary = isset($_POST['outcome_summary']) ? sanitizeInput($_POST['outcome_summary']) : '';
    
    if ($case_id <= 0) {
        throw new Exception('Invalid case ID');
    }
    
    // Check if case exists
    $stmt = $pdo->prepare("SELECT case_id, status_id FROM cases WHERE case_id = ?");
    $stmt->execute([$case_id]);
    $case = $stmt->fetch();
    
    if (!$case) {
        throw new Exception('Case not found');
    }
    
    // Get the status ID for "Closed" status (usually 3 or similar)
    // First try to find closed status, if not use status_id = 3
    $statusStmt = $pdo->prepare("SELECT status_id FROM case_statuses WHERE status_name LIKE '%closed%' OR status_name LIKE '%inactive%' LIMIT 1");
    $statusStmt->execute();
    $statusRow = $statusStmt->fetch();
    $closedStatusId = $statusRow ? $statusRow['status_id'] : 3; // Default to 3 if not found
    
    // Update case status to closed and set closed date
    $updateStmt = $pdo->prepare("
        UPDATE cases SET 
            status_id = ?,
            case_closed_date = CURDATE(),
            outcome_summary = ?
        WHERE case_id = ?
    ");
    $updateStmt->execute([$closedStatusId, $outcome_summary, $case_id]);
    
    // Log activity
    logActivity('close_case', 'cases', $case_id, json_encode([
        'previous_status' => $case['status_id'], 
        'new_status' => $closedStatusId,
        'outcome_summary' => $outcome_summary
    ]));
    
    echo json_encode([
        'success' => true,
        'message' => 'Case closed successfully'
    ]);
    
} catch (Exception $e) {
    error_log("Close case error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to close case: ' . $e->getMessage()
    ]);
}
?>