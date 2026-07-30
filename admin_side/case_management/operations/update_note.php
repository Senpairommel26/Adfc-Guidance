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

$note_id = isset($_POST['note_id']) ? (int)$_POST['note_id'] : 0; // note_id maps to sessions.session_id
$session_date = $_POST['session_date'] ?? '';
$duration_minutes = isset($_POST['duration_minutes']) && $_POST['duration_minutes'] !== '' ? (int)$_POST['duration_minutes'] : null;
$session_type = $_POST['session_type'] ?? '';
$location = $_POST['location'] ?? '';
$session_notes = $_POST['session_notes'] ?? '';
$interventions_used = $_POST['interventions_used'] ?? '';
$student_response = $_POST['student_response'] ?? '';
$homework_assigned = $_POST['homework_assigned'] ?? '';
$next_session_plan = $_POST['next_session_plan'] ?? '';
$session_outcome = $_POST['session_outcome'] ?? '';

if ($note_id <= 0 || empty($session_notes)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required fields.']);
    exit;
}

// Convert datetime-local format to MySQL datetime if provided
if (!empty($session_date)) {
    $session_date = str_replace('T', ' ', $session_date) . ':00';
}

try {
    $sql = "UPDATE sessions SET 
            session_date = COALESCE(NULLIF(?, ''), session_date),
            duration_minutes = ?,
            session_type = ?,
            location = ?,
            session_notes = ?,
            interventions_used = ?,
            student_response = ?,
            homework_assigned = ?,
            next_session_plan = ?,
            session_outcome = ?
            WHERE session_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $session_date,
        $duration_minutes,
        $session_type,
        $location,
        $session_notes,
        $interventions_used,
        $student_response,
        $homework_assigned,
        $next_session_plan,
        $session_outcome,
        $note_id
    ]);

    logActivity('update_note', 'sessions', $note_id);

    echo json_encode(['success' => true, 'message' => 'Note updated successfully.']);

} catch (PDOException $e) {
    http_response_code(500);
    error_log("Update note error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'A database error occurred.']);
}
?>