<?php
session_start();
require_once __DIR__ . '/../include/student_functions.php';
require_once __DIR__ . '/../../config.php';

ob_start();

// Helper to send JSON and clear any buffered output
function send_json_and_exit($payload) {
    $buffer = ob_get_clean();
    if (!empty($buffer)) {
        error_log('get_report unexpected output before JSON: ' . substr($buffer, 0, 2000));
    }
    header('Content-Type: application/json');
    echo json_encode($payload);
    exit;
}

$session_key = isset($_SESSION['user_id']) ? 'user_id' : (isset($_SESSION['UserID']) ? 'UserID' : null);
if (!$session_key || !isset($_SESSION[$session_key])) {
    send_json_and_exit(['success' => false, 'message' => 'Not logged in']);
}
$student_id = $_SESSION[$session_key];
$case_id = isset($_GET['case_id']) ? intval($_GET['case_id']) : 0;
if (!$case_id) {
    send_json_and_exit(['success' => false, 'message' => 'Missing case_id']);
}

// Get student's StudGuidance_ID
$studId = getStudIdByUserId($student_id);
if (!$studId) {
    send_json_and_exit(['success' => false, 'message' => 'Student record not found']);
}

$studGuidanceId = getStudGuidanceIdByStudId($studId);
if (!$studGuidanceId) {
    send_json_and_exit(['success' => false, 'message' => 'Student guidance record not found']);
}

// Only allow access to own reports
$pdo = getDB();
$stmt = $pdo->prepare("SELECT c.*, ct.type_name FROM cases c LEFT JOIN case_types ct ON c.case_type_id = ct.case_type_id WHERE c.case_id = ? AND c.StudGuidance_ID = ?");
$stmt->execute([$case_id, $studGuidanceId]);
$case = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$case) {
    send_json_and_exit(['success' => false, 'message' => 'Case not found']);
}

// Fetch evidence/documents for this case
$docStmt = $pdo->prepare("SELECT document_id, document_name, file_path, file_type, document_category, upload_date FROM case_documents WHERE case_id = ? ORDER BY upload_date DESC");
$docStmt->execute([$case_id]);
$case['evidence'] = $docStmt->fetchAll(PDO::FETCH_ASSOC);

// Check if there's a misconduct record associated with this case
// Look for misconducts created around the same time as this case
// Look up reported student via activity_logs flag for this case
$case['reported_student'] = null;
try {
    $activityStmt = $pdo->prepare("\n        SELECT new_values\n        FROM activity_logs\n        WHERE table_name = 'cases'\n          AND record_id = ?\n          AND action = 'flag_student_involvement'\n        ORDER BY created_at DESC\n        LIMIT 1\n    ");
    $activityStmt->execute([$case_id]);
    $activityRow = $activityStmt->fetch(PDO::FETCH_ASSOC);
    if ($activityRow && !empty($activityRow['new_values'])) {
        $payload = json_decode($activityRow['new_values'], true);
        if (!empty($payload['reported_student_id'])) {
            // Handle g-prefix: strip it if present
            $cleanReportedId = (strpos($payload['reported_student_id'], 'g-') === 0) ? substr($payload['reported_student_id'], 2) : $payload['reported_student_id'];
            $studentStmt = $pdo->prepare("\n                SELECT SchoolID as student_id,\n                       CONCAT(FName,' ',LName) as name,\n                       Course as course,\n                       YearLvl as year_level\n                FROM student\n                WHERE SchoolID = ?\n            ");
            $studentStmt->execute([$cleanReportedId]);
            $rs = $studentStmt->fetch(PDO::FETCH_ASSOC);
            if ($rs) {
                $case['reported_student'] = $rs;
            }
        }
    }
} catch (PDOException $e) {
    error_log('get_report reported_student lookup failed: ' . $e->getMessage());
}

send_json_and_exit(['success' => true, 'data' => $case]);
