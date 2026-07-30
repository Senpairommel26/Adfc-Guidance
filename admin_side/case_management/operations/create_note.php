<?php
require_once '../../../config.php';

header('Content-Type: application/json');

$role = strtolower($_SESSION['user_role'] ?? '');
if (!isAdmin() && $role !== 'senior counselor' && $role !== 'min') {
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
$note_id = isset($_POST['note_id']) && $_POST['note_id'] !== '' ? (int)$_POST['note_id'] : 0;
$is_edit = ($note_id > 0);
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
$counselor_id = $_SESSION['UserID'] ?? null;

if ($case_id <= 0 || empty($session_notes) || !$counselor_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required fields.']);
    exit;
}

// If session_date not provided, use current datetime
if (empty($session_date)) {
    $session_date = date('Y-m-d H:i:s');
} else {
    // Convert datetime-local format to MySQL datetime
    $session_date = str_replace('T', ' ', $session_date) . ':00';
}

try {
    // Generate session token
    $session_token = bin2hex(random_bytes(32));
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
    
    if ($note_id > 0) {
        // Update existing note
        $sql = "UPDATE sessions SET 
                    session_date = :session_date, 
                    duration_minutes = :duration_minutes, 
                    session_type = :session_type, 
                    location = :location, 
                    session_notes = :session_notes, 
                    interventions_used = :interventions_used, 
                    student_response = :student_response, 
                    homework_assigned = :homework_assigned, 
                    next_session_plan = :next_session_plan, 
                    session_outcome = :session_outcome
                WHERE session_id = :note_id";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':session_date' => $session_date,
            ':duration_minutes' => $duration_minutes,
            ':session_type' => $session_type,
            ':location' => $location,
            ':session_notes' => $session_notes,
            ':interventions_used' => $interventions_used,
            ':student_response' => $student_response,
            ':homework_assigned' => $homework_assigned,
            ':next_session_plan' => $next_session_plan,
            ':session_outcome' => $session_outcome,
            ':note_id' => $note_id
        ]);

        logActivity('update_note', 'sessions', $note_id, json_encode(['case_id' => $case_id]));
        echo json_encode(['success' => true, 'message' => 'Note updated successfully.']);
    } else {
        // Create new note
        $sql = "INSERT INTO sessions (case_id, UserID, session_date, duration_minutes, session_type, location, session_notes, interventions_used, student_response, homework_assigned, next_session_plan, session_outcome, session_token, ip_address, user_agent) 
                VALUES (:case_id, :counselor_id, :session_date, :duration_minutes, :session_type, :location, :session_notes, :interventions_used, :student_response, :homework_assigned, :next_session_plan, :session_outcome, :session_token, :ip_address, :user_agent)";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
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
            ':session_outcome' => $session_outcome,
            ':session_token' => $session_token,
            ':ip_address' => $ip_address,
            ':user_agent' => $user_agent
        ]);

        $note_id = $pdo->lastInsertId();
        logActivity('create_note', 'sessions', $note_id, json_encode(['case_id' => $case_id]));
    }
    
    // Update case with session count and last session date
    $updateCaseStmt = $pdo->prepare("
        UPDATE cases SET 
            total_sessions = (SELECT COUNT(*) FROM sessions WHERE case_id = ?),
            last_session_date = (SELECT DATE(MAX(session_date)) FROM sessions WHERE case_id = ?)
        WHERE case_id = ?
    ");
    $updateCaseStmt->execute([$case_id, $case_id, $case_id]);

    $message = $is_edit ? 'Note updated successfully.' : 'Note added successfully.';
    echo json_encode(['success' => true, 'message' => $message]);

} catch (PDOException $e) {
    http_response_code(500);
    error_log("Create note error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'A database error occurred.']);
}
?>