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
$counselor_id = $_SESSION['UserID'];

if ($case_id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid case ID.']);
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
    $statusSql = "SELECT status_id FROM case_statuses WHERE status_name = 'Closed' LIMIT 1";
    $statusStmt = $pdo->query($statusSql);
    $statusRow = $statusStmt->fetch(PDO::FETCH_ASSOC);

    if (!$statusRow) {
        // Create if not exists (fallback)
        $pdo->exec("INSERT INTO case_statuses (status_name) VALUES ('Closed')");
        $status_id = $pdo->lastInsertId();
    } else {
        $status_id = $statusRow['status_id'];
    }

    // Update case status
    $updateSql = "UPDATE cases SET status_id = ?, updated_at = NOW() WHERE case_id = ?";
    $updateStmt = $pdo->prepare($updateSql);
    $updateStmt->execute([$status_id, $case_id]);

    if (function_exists('logActivity')) {
        logActivity('close_case', 'cases', $case_id, json_encode(['status' => 'Closed']));
    }

    echo json_encode(['success' => true, 'message' => 'Case closed successfully.']);

} catch (PDOException $e) {
    http_response_code(500);
    error_log("Close case error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'A database error occurred.']);
}
?>