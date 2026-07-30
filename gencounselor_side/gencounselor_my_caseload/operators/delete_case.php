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
        echo json_encode(['success' => false, 'message' => 'You do not have permission to delete this case.']);
        exit;
    }

    // Start transaction
    $pdo->beginTransaction();

    // ...existing code...

    // Delete sessions
    $pdo->prepare("DELETE FROM sessions WHERE case_id = ?")->execute([$case_id]);

    // Delete case documents
    $pdo->prepare("DELETE FROM case_documents WHERE case_id = ?")->execute([$case_id]);

    // Delete case counselors
    $pdo->prepare("DELETE FROM case_counselors WHERE case_id = ?")->execute([$case_id]);

    // Delete appointments
    $pdo->prepare("DELETE FROM appointments WHERE case_id = ?")->execute([$case_id]);

    // Delete the case
    $deleteStmt = $pdo->prepare("DELETE FROM cases WHERE case_id = ?");
    $deleteStmt->execute([$case_id]);

    $pdo->commit();

    if (function_exists('logActivity')) {
        logActivity('delete_case', 'cases', $case_id, json_encode(['action' => 'deleted']));
    }

    echo json_encode(['success' => true, 'message' => 'Case deleted successfully.']);

} catch (PDOException $e) {
    $pdo->rollBack();
    http_response_code(500);
    error_log("Delete case error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'A database error occurred.']);
}
?>