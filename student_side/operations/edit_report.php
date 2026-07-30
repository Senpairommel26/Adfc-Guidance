<?php
session_start();
require_once __DIR__ . '/../include/student_functions.php';
require_once __DIR__ . '/../../config.php';

ob_start();

// Helper to send JSON and clear any buffered output
function send_json_and_exit($payload) {
    $buffer = ob_get_clean();
    if (!empty($buffer)) {
        error_log('edit_report unexpected output before JSON: ' . substr($buffer, 0, 2000));
    }
    header('Content-Type: application/json');
    echo json_encode($payload);
    exit;
}

$session_key = isset($_SESSION['user_id']) ? 'user_id' : (isset($_SESSION['UserID']) ? 'UserID' : (isset($_SESSION['student_id']) ? 'student_id' : null));
if (!$session_key || !isset($_SESSION[$session_key])) {
    send_json_and_exit(['success' => false, 'message' => 'Not logged in']);
}
$student_id = $_SESSION[$session_key];
$case_id = isset($_POST['case_id']) ? intval($_POST['case_id']) : 0;
$case_type_id = isset($_POST['case_type_id']) ? intval($_POST['case_type_id']) : 0;
$description = trim($_POST['description'] ?? '');
$case_date = isset($_POST['case_date']) ? $_POST['case_date'] : null;
// Involves student edits
$involves_student = isset($_POST['involves_student']) && $_POST['involves_student'] === 'true';
$reported_student_id = trim($_POST['reported_student_id'] ?? '');

if (!$case_id || !$case_type_id || !$description) {
    send_json_and_exit(['success' => false, 'message' => 'Missing required fields']);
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

$pdo = getDB();
// Only allow editing if the case belongs to the student and is still pending (status_id IS NULL)
$stmt = $pdo->prepare("SELECT * FROM cases WHERE case_id = ? AND StudGuidance_ID = ? AND status_id IS NULL");
$stmt->execute([$case_id, $studGuidanceId]);
$case = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$case) {
    send_json_and_exit(['success' => false, 'message' => 'Case not found or cannot be edited']);
}

$update = $pdo->prepare("UPDATE cases SET case_type_id = ?, description = ?, case_opened_date = ? WHERE case_id = ?");
$update->execute([$case_type_id, $description, $case_date ?: $case['case_opened_date'], $case_id]);

// Handle optional new evidence upload
if (isset($_FILES['case_evidence']) && $_FILES['case_evidence']['error'] === UPLOAD_ERR_OK) {
    $file = $_FILES['case_evidence'];
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
    $max_size = 5 * 1024 * 1024;
    if ($file['size'] <= $max_size && in_array($file['type'], $allowed_types)) {
        $upload_dir = __DIR__ . '/../../uploads/case_evidence/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'evidence_' . $student_id . '_' . time() . '_' . uniqid() . '.' . $extension;
        $target_path = $upload_dir . $filename;
        if (move_uploaded_file($file['tmp_name'], $target_path)) {
            $evidence_path = 'uploads/case_evidence/' . $filename;
            $docStmt = $pdo->prepare("INSERT INTO case_documents (case_id, UserID, document_name, file_path, file_type, document_category, description, upload_date) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
            $file_type = $extension;
            $docStmt->execute([
                $case_id,
                $student_id,
                'Case Evidence',
                $evidence_path,
                $file_type,
                'Evidence',
                'Evidence added during report edit'
            ]);
        }
    }
}

// Update reported student involvement via activity log
try {
    if ($involves_student && !empty($reported_student_id)) {
        // Validate student exists
        // Handle g-prefix: strip it if present
        $cleanReportedId = (strpos($reported_student_id, 'g-') === 0) ? substr($reported_student_id, 2) : $reported_student_id;
        $chk = $pdo->prepare('SELECT SchoolID, CONCAT(FName, " ", LName) as name, Course, YearLvl FROM student WHERE SchoolID = ?');
        $chk->execute([$cleanReportedId]);
        $rs = $chk->fetch(PDO::FETCH_ASSOC);
        if ($rs && function_exists('logActivity')) {
            logActivity('flag_student_involvement', 'cases', $case_id, json_encode([
                'reported_student_id' => $rs['SchoolID'],
                'reported_student_name' => $rs['name'],
                'reported_student_course' => $rs['Course'],
                'reported_student_year' => $rs['YearLvl'],
                'pending_admin_review' => true
            ]));
        }
    } else {
        if (function_exists('logActivity')) {
            logActivity('flag_student_involvement_cleared', 'cases', $case_id, null);
        }
    }
} catch (Exception $e) {
    // Continue even if logging fails
}

// Log activity
if (function_exists('logActivity')) {
    try {
        logActivity('edit_case', 'cases', $case_id);
    } catch (Exception $e) {}
}
send_json_and_exit(['success' => true]);
