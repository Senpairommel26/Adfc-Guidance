<?php
// Handles admin evaluation and acceptance of a case
require_once '../../../config.php';
header('Content-Type: application/json');

// Allow Admin and Senior Counselor (and MIN if present)
$role = strtolower($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? ''));
if (!isAdmin() && $role !== 'senior counselor' && $role !== 'min') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$case_id = isset($_POST['case_id']) ? (int)$_POST['case_id'] : 0;
$priority_id = isset($_POST['priority_id']) ? (int)$_POST['priority_id'] : 0;
$case_type_id = isset($_POST['case_type_id']) ? (int)$_POST['case_type_id'] : 0;
$assigned_to = isset($_POST['assigned_to']) ? (int)$_POST['assigned_to'] : 0;

// Optional fields to mirror create_case.php
$description = isset($_POST['description']) ? trim($_POST['description']) : null; // initial_complaint
$presenting_issue = isset($_POST['presenting_issue']) ? trim($_POST['presenting_issue']) : null; // additional_notes
$case_date = isset($_POST['case_date']) && $_POST['case_date'] !== '' ? $_POST['case_date'] : null;
$student_id_input = isset($_POST['student_id']) ? trim($_POST['student_id']) : null;
$student_contact = isset($_POST['contact_number']) ? trim($_POST['contact_number']) : null;
$guardian_name = isset($_POST['guardian_name']) ? trim($_POST['guardian_name']) : null;
$guardian_phone = isset($_POST['guardian_phone']) ? trim($_POST['guardian_phone']) : null;

if (!$case_id || !$priority_id || !$case_type_id || !$assigned_to) {
    echo json_encode(['success' => false, 'message' => 'All required fields are required.']);
    exit;
}

try {
    // Verify the case exists (cases table uses StudGuidance_ID)
    $checkCase = $pdo->prepare('SELECT case_id, StudGuidance_ID FROM cases WHERE case_id = ?');
    $checkCase->execute([$case_id]);
    $caseRow = $checkCase->fetch(PDO::FETCH_ASSOC);
    if (!$caseRow) {
        echo json_encode(['success' => false, 'message' => 'Specified case not found.']);
        exit;
    }

    // Capture student guidance id for notification after accept
    $studGuidanceIdForNotification = $caseRow['StudGuidance_ID'] ?? null;

    // Verify referenced foreign keys exist
    $chk = $pdo->prepare('SELECT COUNT(*) FROM case_types WHERE case_type_id = ?');
    $chk->execute([$case_type_id]);
    if (!$chk->fetchColumn()) {
        echo json_encode(['success' => false, 'message' => 'Invalid case type.']);
        exit;
    }

    $chk = $pdo->prepare('SELECT COUNT(*) FROM priority_levels WHERE priority_id = ?');
    $chk->execute([$priority_id]);
    if (!$chk->fetchColumn()) {
        echo json_encode(['success' => false, 'message' => 'Invalid priority.']);
        exit;
    }

    $chk = $pdo->prepare('SELECT COUNT(*) FROM guidance_users WHERE UserID = ?');
    $chk->execute([$assigned_to]);
    if (!$chk->fetchColumn()) {
        echo json_encode(['success' => false, 'message' => 'Assigned user not found.']);
        exit;
    }

    $pdo->beginTransaction();

    // Build update for cases table
    $updateFields = [
        'status_id = 1',
        'priority_id = :priority_id',
        'case_type_id = :case_type_id',
        'assigned_to = :assigned_to',
        'updated_at = NOW()'
    ];

    $params = [
        ':priority_id' => $priority_id,
        ':case_type_id' => $case_type_id,
        ':assigned_to' => $assigned_to,
        ':case_id' => $case_id
    ];

    if ($description !== null) {
        $updateFields[] = 'description = :description';
        $params[':description'] = $description;
    }
    if ($presenting_issue !== null) {
        $updateFields[] = 'presenting_issue = :presenting_issue';
        $params[':presenting_issue'] = $presenting_issue;
    }
    if ($case_date !== null) {
        // Basic validation for YYYY-MM-DD format
        $d = DateTime::createFromFormat('Y-m-d', $case_date);
        if ($d && $d->format('Y-m-d') === $case_date) {
            $updateFields[] = 'case_opened_date = :case_opened_date';
            $params[':case_opened_date'] = $case_date;
        }
    }

    $sql = 'UPDATE cases SET ' . implode(', ', $updateFields) . ' WHERE case_id = :case_id';
    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) {
        if (is_int($v)) {
            $stmt->bindValue($k, $v, PDO::PARAM_INT);
        } else {
            $stmt->bindValue($k, $v, PDO::PARAM_STR);
        }
    }
    $stmt->execute();

    // If student exists for this case, update guardian/contact info
    if ($student_id_input) {
        // Try to locate StudID by SchoolID
        // Handle g-prefix: strip it if present
        $cleanStudentId = (strpos($student_id_input, 'g-') === 0) ? substr($student_id_input, 2) : $student_id_input;
        $sStmt = $pdo->prepare('SELECT StudID FROM student_guidance WHERE SchoolID = ? LIMIT 1');
        $sStmt->execute([$cleanStudentId]);
        $studentRow = $sStmt->fetch(PDO::FETCH_ASSOC);
        if ($studentRow) {
            $studId = $studentRow['StudID'];
            $studentUpdateFields = [];
            $studentParams = [];
            if ($guardian_name) {
                $studentUpdateFields[] = 'GuardianName = ?';
                $studentParams[] = $guardian_name;
            }
            if ($guardian_phone) {
                $studentUpdateFields[] = 'GuardianPhone = ?';
                $studentParams[] = $guardian_phone;
            }
            if ($student_contact) {
                $studentUpdateFields[] = 'StudentPhone = ?';
                $studentParams[] = $student_contact;
            }
            if (!empty($studentUpdateFields)) {
                $studentParams[] = $studId;
                $uSql = 'UPDATE student_guidance SET ' . implode(', ', $studentUpdateFields) . ' WHERE StudID = ?';
                $uStmt = $pdo->prepare($uSql);
                $uStmt->execute($studentParams);
            }
        }
    }

    $pdo->commit();
    // Log a notification for the student that their report has been accepted
    if (!empty($studGuidanceIdForNotification) && function_exists('logActivity')) {
        // Get the student's UserID from StudGuidance_ID for activity logging
        $getUserStmt = $pdo->prepare('SELECT sg.StudID FROM student_guidance sg WHERE sg.StudGuidance_ID = ?');
        $getUserStmt->execute([$studGuidanceIdForNotification]);
        $studIdRow = $getUserStmt->fetch(PDO::FETCH_ASSOC);
        if ($studIdRow) {
            // Now get UserID from StudID via student.SchoolID = users.Username
            $getUserIdStmt = $pdo->prepare('SELECT u.UserID FROM users u INNER JOIN student s ON IF(u.Username LIKE "g-%", SUBSTRING(u.Username, 3), u.Username) = s.SchoolID WHERE s.StudID = ?');
            $getUserIdStmt->execute([$studIdRow['StudID']]);
            $userIdRow = $getUserIdStmt->fetch(PDO::FETCH_ASSOC);
            if ($userIdRow) {
                logActivity('report_accepted', 'cases', $case_id, null, $userIdRow['UserID']);
            }
        }
    }

    echo json_encode(['success' => true, 'message' => 'Case accepted and assigned successfully.']);
    exit;
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $msg = $e->getMessage();
    error_log('accept_case error: ' . $msg . " in " . $e->getFile() . ':' . $e->getLine());
    // Return error message for debugging on local/dev environment
    echo json_encode(['success' => false, 'message' => 'An internal error occurred.', 'error' => $msg]);
    exit;
}
