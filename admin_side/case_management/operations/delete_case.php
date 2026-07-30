<?php
require_once '../../../config.php';
require_once '../includes/case_functions.php';

$role = strtolower($_SESSION['user_role'] ?? '');
if (!isAdmin() && $role !== 'senior counselor' && $role !== 'min') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

header('Content-Type: application/json');

try {
    $caseId = intval($_POST['case_id']);
    
    // Verify case exists
    $case = getCaseById($pdo, $caseId);
    if (!$case) {
        throw new Exception('Case not found');
    }

    $pdo->beginTransaction();

    // ...existing code...

    // Delete sessions
    $deleteSessions = $pdo->prepare("DELETE FROM sessions WHERE case_id = ?");
    $deleteSessions->execute([$caseId]);

    // Delete case documents
    $deleteDocuments = $pdo->prepare("DELETE FROM case_documents WHERE case_id = ?");
    $deleteDocuments->execute([$caseId]);

    // Delete case counselors
    $deleteCounselors = $pdo->prepare("DELETE FROM case_counselors WHERE case_id = ?");
    $deleteCounselors->execute([$caseId]);

    // Delete appointments
    $deleteAppointments = $pdo->prepare("DELETE FROM appointments WHERE case_id = ?");
    $deleteAppointments->execute([$caseId]);

    // Delete the case
    $deleteCase = $pdo->prepare("DELETE FROM cases WHERE case_id = ?");
    $deleteCase->execute([$caseId]);

    // Log activity (case deleted by admin)
    logActivity('delete_case', 'cases', $caseId);

    // Also notify the student that their report was rejected/deleted
    if (!empty($case['StudID']) && function_exists('logActivity')) {
        logActivity('report_rejected', 'cases', $caseId, null, $case['StudID']);
    }

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Case deleted successfully'
    ]);

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Case deletion error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to delete case: ' . $e->getMessage()
    ]);
}
?>