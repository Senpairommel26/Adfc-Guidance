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
    $reopen_reason = isset($_POST['reopen_reason']) ? sanitizeInput($_POST['reopen_reason']) : '';
    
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
    
    // Get the status ID for "In Progress" or "Active" status
    $statusStmt = $pdo->prepare("SELECT status_id FROM case_statuses WHERE status_name LIKE '%progress%' OR status_name LIKE '%active%' OR status_name LIKE '%open%' LIMIT 1");
    $statusStmt->execute();
    $statusRow = $statusStmt->fetch();
    $activeStatusId = $statusRow ? $statusRow['status_id'] : 2; // Default to 2 if not found
    
    // Create reopen note
    $reopenNote = !empty($reopen_reason) 
        ? "--- CASE REOPENED ---\nReason: " . $reopen_reason . "\nReopened on: " . date('Y-m-d H:i:s')
        : "--- CASE REOPENED on " . date('Y-m-d H:i:s') . " ---";
    
    // Update case status to active and clear closed dates
    $updateStmt = $pdo->prepare("
        UPDATE cases SET 
            status_id = ?,
            case_closed_date = NULL,
            closed_at = NULL,
            outcome_summary = CONCAT_WS('\n\n', outcome_summary, ?)
        WHERE case_id = ?
    ");
    $updateStmt->execute([$activeStatusId, $reopenNote, $case_id]);
    
    // Log activity
    logActivity('reopen_case', 'cases', $case_id, json_encode([
        'previous_status' => $case['status_id'], 
        'new_status' => $activeStatusId,
        'reopen_reason' => $reopen_reason
    ]));
    
    echo json_encode([
        'success' => true,
        'message' => 'Case reopened successfully'
    ]);
    
} catch (Exception $e) {
    error_log("Reopen case error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to reopen case: ' . $e->getMessage()
    ]);
}
?>
