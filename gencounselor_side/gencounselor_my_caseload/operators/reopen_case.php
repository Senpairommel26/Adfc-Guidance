<?php
require_once '../../../config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['UserID'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$case_id = isset($_POST['case_id']) ? (int)$_POST['case_id'] : 0;
$reopen_reason = isset($_POST['reopen_reason']) ? trim($_POST['reopen_reason']) : '';
$counselor_id = $_SESSION['UserID'];

if ($case_id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid case ID.']);
    exit;
}

try {
    // Verify ownership - must be assigned to this counselor
    $checkSql = "SELECT assigned_to, status_id FROM cases WHERE case_id = ?";
    $checkStmt = $pdo->prepare($checkSql);
    $checkStmt->execute([$case_id]);
    $case = $checkStmt->fetch(PDO::FETCH_ASSOC);

    if (!$case || $case['assigned_to'] != $counselor_id) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'You do not have permission to reopen this case.']);
        exit;
    }

    // Get 'In Progress' status ID (or similar active status)
    $statusSql = "SELECT status_id FROM case_statuses WHERE status_name LIKE '%progress%' OR status_name LIKE '%active%' OR status_name LIKE '%open%' LIMIT 1";
    $statusStmt = $pdo->query($statusSql);
    $statusRow = $statusStmt->fetch(PDO::FETCH_ASSOC);

    if (!$statusRow) {
        // Fallback to status_id 1 or 2 (typically means active/in progress)
        $activeStatusId = 2;
    } else {
        $activeStatusId = $statusRow['status_id'];
    }

    // Update case status to active and clear closed dates
    $updateSql = "UPDATE cases SET 
        status_id = ?, 
        case_closed_date = NULL,
        outcome_summary = CONCAT_WS('\n\n', outcome_summary, ?),
        updated_at = NOW() 
        WHERE case_id = ?";
    $updateStmt = $pdo->prepare($updateSql);
    
    $reopenNote = !empty($reopen_reason) 
        ? "--- CASE REOPENED ---\nReason: " . $reopen_reason . "\nReopened on: " . date('Y-m-d H:i:s')
        : "--- CASE REOPENED on " . date('Y-m-d H:i:s') . " ---";
    
    $updateStmt->execute([$activeStatusId, $reopenNote, $case_id]);

    // Log activity if function exists
    if (function_exists('logActivity')) {
        logActivity('reopen_case', 'cases', $case_id, json_encode([
            'previous_status' => $case['status_id'],
            'new_status' => $activeStatusId,
            'reopen_reason' => $reopen_reason
        ]));
    }

    echo json_encode(['success' => true, 'message' => 'Case reopened successfully.']);

} catch (PDOException $e) {
    http_response_code(500);
    error_log("Reopen case error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'A database error occurred.']);
}
?>
