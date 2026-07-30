<?php
require_once '../../../config.php';

header('Content-Type: application/json');

// Only logged-in General Counselors can update case status via this endpoint
if (!isLoggedIn() || (($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? '')) !== 'General Counselor')) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Access denied.'
    ]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed.'
    ]);
    exit();
}

$caseId     = isset($_POST['case_id']) ? (int)$_POST['case_id'] : 0;
$statusId   = isset($_POST['status_id']) ? (int)$_POST['status_id'] : 0;
$priorityId = isset($_POST['priority_id']) && $_POST['priority_id'] !== ''
    ? (int)$_POST['priority_id']
    : null;

if ($caseId <= 0 || $statusId <= 0) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid case or status.'
    ]);
    exit();
}

try {
    $currentUserId = $_SESSION['user_id'] ?? ($_SESSION['UserID'] ?? null);
    if (!$currentUserId) {
        throw new Exception('Invalid session user.');
    }

    // Ensure the case is assigned to this counselor
    $stmt = $pdo->prepare('SELECT case_id, assigned_to FROM cases WHERE case_id = ?');
    $stmt->execute([$caseId]);
    $case = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$case) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Case not found.'
        ]);
        exit();
    }

    if ((int)$case['assigned_to'] !== (int)$currentUserId) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'You can only update cases assigned to you.'
        ]);
        exit();
    }

    // Build update SQL with optional priority change
    $sql = 'UPDATE cases SET status_id = :status_id';
    $params = [
        ':status_id' => $statusId,
        ':case_id'   => $caseId,
    ];

    if ($priorityId !== null) {
        $sql .= ', priority_id = :priority_id';
        $params[':priority_id'] = $priorityId;
    }

    $sql .= ', last_updated = NOW() WHERE case_id = :case_id';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    // Log the update
    if (function_exists('logActivity')) {
        logActivity('update_case', 'cases', $caseId);
    }

    echo json_encode([
        'success' => true,
        'message' => 'Case status updated successfully.'
    ]);

} catch (PDOException $e) {
    error_log('GC update_case_status PDO error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'A database error occurred while updating the case.'
    ]);
} catch (Exception $e) {
    error_log('GC update_case_status error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An unexpected error occurred.'
    ]);
}
