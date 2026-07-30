<?php
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../includes/case_functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

header('Content-Type: application/json');

try {
    $caseId = intval($_GET['case_id']);
    // Query directly from sessions to avoid relying on external helpers
    $stmt = $pdo->prepare("SELECT s.session_id AS note_id, s.session_date, s.duration_minutes, s.session_type, s.location, s.session_notes, s.interventions_used, s.student_response, s.homework_assigned, s.next_session_plan, s.session_outcome, u.Username AS counselor_name
                           FROM sessions s
                           LEFT JOIN users u ON s.UserID = u.UserID
                           WHERE s.case_id = ?
                           ORDER BY s.session_date DESC");
    $stmt->execute([$caseId]);
    $notes = $stmt->fetchAll();

    $formattedNotes = [];
    foreach ($notes as $note) {
        $formattedNotes[] = [
            'note_id' => $note['note_id'],
            'session_date' => date('F j, Y', strtotime($note['session_date'])),
            'duration_minutes' => $note['duration_minutes'],
            'session_type' => $note['session_type'],
            'location' => $note['location'],
            'counselor_name' => $note['counselor_name'],
            'session_notes' => $note['session_notes'],
            'interventions_used' => $note['interventions_used'],
            'student_response' => $note['student_response'],
            'homework_assigned' => $note['homework_assigned'],
            'next_session_plan' => $note['next_session_plan'],
            'session_outcome' => $note['session_outcome']
        ];
    }

    echo json_encode([
        'success' => true,
        'notes' => $formattedNotes,
        'count' => count($formattedNotes)
    ]);

} catch (Exception $e) {
    error_log("Notes read error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch notes: ' . $e->getMessage()
    ]);
}
?>