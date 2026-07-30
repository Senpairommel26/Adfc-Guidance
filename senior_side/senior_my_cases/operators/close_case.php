<?php
require_once '../../../config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || (($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? '')) !== 'Senior Counselor')) {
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
$outcome_summary = isset($_POST['outcome_summary']) ? trim($_POST['outcome_summary']) : '';
$counselor_id = $_SESSION['user_id'];

if ($case_id <= 0 || empty($outcome_summary)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid input.']);
    exit;
}

try {
    // Verify ownership
    $checkSql = "SELECT assigned_to FROM cases WHERE case_id = ?";
    $checkStmt = $pdo->prepare($checkSql);
    $checkStmt->execute([$case_id]);
    $case = $checkStmt->fetch(PDO::FETCH_ASSOC);

    if (!$case || $case['assigned_to'] != $counselor_id) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'You do not have permission to close this case.']);
        exit;
    }

    // Get 'Closed' status ID
    $statusStmt = $pdo->prepare("SELECT status_id FROM case_statuses WHERE status_name LIKE '%closed%' OR status_name LIKE '%inactive%' LIMIT 1");
    $statusStmt->execute();
    $statusRow = $statusStmt->fetch();
    $closedStatusId = $statusRow ? $statusRow['status_id'] : 3;

    // Update case status and outcome
    $updateSql = "UPDATE cases SET status_id = ?, outcome_summary = ?, closed_at = NOW() WHERE case_id = ?";
    $updateStmt = $pdo->prepare($updateSql);
    $updateStmt->execute([$closedStatusId, $outcome_summary, $case_id]);

    // Log activity
    logActivity('close_case', 'cases', $case_id, json_encode([
        'status' => 'Closed',
        'outcome_summary' => $outcome_summary
    ]));

    echo json_encode(['success' => true, 'message' => 'Case closed successfully.']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
