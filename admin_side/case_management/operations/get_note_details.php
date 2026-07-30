<?php
require_once '../../../config.php';

header('Content-Type: application/json');

if (!isAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied.']);
    exit;
}

$note_id = isset($_GET['note_id']) ? (int)$_GET['note_id'] : 0;

if ($note_id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid Note ID.']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT 
                            session_id AS note_id, 
                            DATE_FORMAT(session_date, '%Y-%m-%dT%H:%i') as session_date,
                            duration_minutes,
                            session_type,
                            location,
                            session_notes, 
                            interventions_used,
                            student_response,
                            homework_assigned,
                            next_session_plan,
                            session_outcome
                            FROM sessions WHERE session_id = ?");
    $stmt->execute([$note_id]);
    $note = $stmt->fetch();

    if ($note) {
        echo json_encode(['success' => true, 'note' => $note]);
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Note not found.']);
    }

} catch (PDOException $e) {
    http_response_code(500);
    error_log("Get note details error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'A database error occurred.']);
}
?>