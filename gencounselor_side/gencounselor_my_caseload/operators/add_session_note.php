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
$session_date = $_POST['session_date'] ?? '';
$duration_minutes = isset($_POST['duration_minutes']) && $_POST['duration_minutes'] !== '' ? (int)$_POST['duration_minutes'] : null;
$session_type = $_POST['session_type'] ?? 'Individual';
$location = $_POST['location'] ?? 'Counseling Office';
$session_notes = $_POST['session_notes'] ?? '';
$interventions_used = $_POST['interventions_used'] ?? '';
$student_response = $_POST['student_response'] ?? '';
$homework_assigned = $_POST['homework_assigned'] ?? '';
$next_session_plan = $_POST['next_session_plan'] ?? '';
$session_outcome = $_POST['session_outcome'] ?? '';
$counselor_id = $_SESSION['UserID'];

if ($case_id <= 0 || empty($session_notes)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required fields.']);
    exit;
}

if (empty($session_date)) {
    $session_date = date('Y-m-d H:i:s');
} else {
    $session_date = str_replace('T', ' ', $session_date);
    if (strlen($session_date) == 16) $session_date .= ':00';
}

try {
    $sql = "INSERT INTO sessions (case_id, UserID, session_date, duration_minutes, session_type, location, session_notes, interventions_used, student_response, homework_assigned, next_session_plan, session_outcome) 
            VALUES (:case_id, :counselor_id, :session_date, :duration_minutes, :session_type, :location, :session_notes, :interventions_used, :student_response, :homework_assigned, :next_session_plan, :session_outcome)";

    $stmt = $pdo->prepare($sql);
    $params = [
        ':case_id' => $case_id,
        ':counselor_id' => $counselor_id,
        ':session_date' => $session_date,
        ':duration_minutes' => $duration_minutes,
        ':session_type' => $session_type,
        ':location' => $location,
        ':session_notes' => $session_notes,
        ':interventions_used' => $interventions_used,
        ':student_response' => $student_response,
        ':homework_assigned' => $homework_assigned,
        ':next_session_plan' => $next_session_plan,
        ':session_outcome' => $session_outcome
    ];
    $stmt->execute($params);

    $note_id = $pdo->lastInsertId();

    $updateCaseStmt = $pdo->prepare("
        UPDATE cases SET 
            total_sessions = (SELECT COUNT(*) FROM sessions WHERE case_id = ?),
            last_session_date = (SELECT DATE(MAX(session_date)) FROM sessions WHERE case_id = ?)
        WHERE case_id = ?
    ");
    $updateCaseStmt->execute([$case_id, $case_id, $case_id]);

    if (function_exists('logActivity')) {
        logActivity('create_note', 'sessions', $note_id, json_encode(['case_id' => $case_id]));
    }

    echo json_encode(['success' => true, 'message' => 'Note added successfully.']);

} catch (PDOException $e) {
    http_response_code(500);
    error_log("Create note error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'A database error occurred: ' . $e->getMessage()]);
}
?>