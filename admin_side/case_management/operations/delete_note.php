<?php
require_once '../../../config.php';

header('Content-Type: application/json');

if (!isAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$note_id = isset($input['note_id']) ? (int)$input['note_id'] : 0; // note_id maps to sessions.session_id

if ($note_id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid Note ID.']);
    exit;
}

try {
    // Optional: Get case_id for more detailed logging before deleting
    $stmt_case = $pdo->prepare("SELECT case_id FROM sessions WHERE session_id = ?");
    $stmt_case->execute([$note_id]);
    $case_id = ($stmt_case->fetch())['case_id'] ?? null;

    $stmt = $pdo->prepare("DELETE FROM sessions WHERE session_id = ?");
    $stmt->execute([$note_id]);

    if ($stmt->rowCount() > 0) {
        // Update case with updated session count and last session date
        if ($case_id) {
            $updateCaseStmt = $pdo->prepare("
                UPDATE cases SET 
                    total_sessions = (SELECT COUNT(*) FROM sessions WHERE case_id = ?),
                    last_session_date = (SELECT DATE(MAX(session_date)) FROM sessions WHERE case_id = ?)
                WHERE case_id = ?
            ");
            $updateCaseStmt->execute([$case_id, $case_id, $case_id]);
        }
        
        logActivity('delete_note', 'sessions', $note_id, json_encode(['case_id' => $case_id]));
        echo json_encode(['success' => true, 'message' => 'Note deleted successfully.']);
    } else {
        throw new Exception('Note not found or already deleted.');
    }

} catch (Exception $e) {
    http_response_code(500);
    error_log("Delete note error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to delete note: ' . $e->getMessage()]);
}
?>