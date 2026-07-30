<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);

header('Content-Type: application/json');

require_once '../../../config.php';
require_once '../includes/case_functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

try {
    $pdo->beginTransaction();

    // Extract and validate data
    $studentId = sanitizeInput($_POST['student_id']);
    $studentName = sanitizeInput($_POST['student_name']);
    $yearLevel = sanitizeInput($_POST['year_level']);
    $program = sanitizeInput($_POST['program']);
    $contactNumber = sanitizeInput($_POST['contact_number'] ?? '');
    $guardianName = sanitizeInput($_POST['guardian_name'] ?? '');
    $guardianPhone = sanitizeInput($_POST['guardian_phone'] ?? '');
    
    $caseTypeId = intval($_POST['case_type']);
    $priorityId = intval($_POST['priority_level']);
    $assignedCounselor = intval($_POST['assigned_counselor']);
    $referralSource = sanitizeInput($_POST['referral_source'] ?? '');
    $initialComplaint = sanitizeInput($_POST['initial_complaint']);
    $additionalNotes = sanitizeInput($_POST['additional_notes'] ?? '');

    // Check if student exists, if not just use the data provided
    // Don't create new student records - only work with existing ones
    $student = getStudentById($pdo, $studentId);
    if (!$student) {
        // Student doesn't exist - we'll just use the provided data for the case
        // without creating a student record (to avoid foreign key constraint issues)
        $studGuidanceId = null;
        
        // Still try to find by SchoolID
        // Handle g-prefix: strip it if present
        $cleanStudentId = (strpos($studentId, 'g-') === 0) ? substr($studentId, 2) : $studentId;
        $stmt = $pdo->prepare("SELECT sg.StudGuidance_ID FROM student st LEFT JOIN student_guidance sg ON st.StudID = sg.StudID WHERE st.SchoolID = ? LIMIT 1");
        $stmt->execute([$cleanStudentId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($result) {
            $studGuidanceId = $result['StudGuidance_ID'];
            // Update guardian and contact info if provided
            if ($guardianName || $contactNumber) {
                $updateQuery = "UPDATE student_guidance SET ";
                $updateFields = [];
                $updateValues = [];
                
                if ($guardianName) {
                    $updateFields[] = "GuardianName = ?";
                    $updateValues[] = $guardianName;
                }
                if ($guardianPhone) {
                    $updateFields[] = "GuardianPhone = ?";
                    $updateValues[] = $guardianPhone;
                }
                if ($contactNumber) {
                    $updateFields[] = "StudentPhone = ?";
                    $updateValues[] = $contactNumber;
                }
                
                if (!empty($updateFields)) {
                    $updateQuery .= implode(", ", $updateFields) . " WHERE StudGuidance_ID = ?";
                    $updateValues[] = $studGuidanceId;
                    
                    $updateStmt = $pdo->prepare($updateQuery);
                    $updateStmt->execute($updateValues);
                }
            }
        }
    } else {
        // Get StudGuidance_ID from student
        $stmt = $pdo->prepare("SELECT StudGuidance_ID FROM student_guidance WHERE StudID = ?");
        $stmt->execute([$student['StudID']]);
        $sgResult = $stmt->fetch(PDO::FETCH_ASSOC);
        $studGuidanceId = $sgResult ? $sgResult['StudGuidance_ID'] : null;
        // Update guardian and contact info if provided
        if ($guardianName || $contactNumber) {
            $updateQuery = "UPDATE student_guidance SET ";
            $updateFields = [];
            $updateValues = [];
            
            if ($guardianName) {
                $updateFields[] = "GuardianName = ?";
                $updateValues[] = $guardianName;
            }
            if ($guardianPhone) {
                $updateFields[] = "GuardianPhone = ?";
                $updateValues[] = $guardianPhone;
            }
            if ($contactNumber) {
                $updateFields[] = "StudentPhone = ?";
                $updateValues[] = $contactNumber;
            }
            
            if (!empty($updateFields)) {
                $updateQuery .= implode(", ", $updateFields) . " WHERE StudGuidance_ID = ?";
                $updateValues[] = $studGuidanceId;
                
                $updateStmt = $pdo->prepare($updateQuery);
                $updateStmt->execute($updateValues);
            }
        }
    }

    // Generate case number
    $caseNumber = 'ADFC-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);

    // Create case - StudGuidance_ID can be null if student doesn't exist in system yet
    $query = "
        INSERT INTO cases (
            case_number, StudGuidance_ID, case_type_id, status_id, priority_id, 
            created_by, assigned_to, title, description, presenting_issue,
            case_opened_date
        ) VALUES (?, ?, ?, 1, ?, ?, ?, ?, ?, ?, CURDATE())
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([
        $caseNumber,
        $studGuidanceId,
        $caseTypeId,
        $priorityId,
        $_SESSION['UserID'],
        $assignedCounselor,
        "Case for " . $studentName,
        $initialComplaint,
        $additionalNotes
    ]);
    
    $caseId = $pdo->lastInsertId();

    // Log activity (case created)
    logActivity('create_case', 'cases', $caseId);

    // Assign counselor to case in case_counselors table (if provided)
    if (!empty($assignedCounselor) && intval($assignedCounselor) > 0) {
        $assignStmt = $pdo->prepare("INSERT INTO case_counselors (case_id, UserID, role_in_case, assigned_date, removed_date) VALUES (?, ?, ?, CURDATE(), NULL)");
        $assignStmt->execute([$caseId, $assignedCounselor, 'primary']);
        $caseCounselorId = $pdo->lastInsertId();
        // Log the counselor assignment
        logActivity('assign_case_counselor', 'case_counselors', $caseCounselorId, json_encode(['case_id' => $caseId, 'UserID' => $assignedCounselor]));
    }

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Case created successfully',
        'case_id' => $caseId,
        'case_number' => $caseNumber
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Case creation error: " . $e->getMessage() . " | " . $e->getFile() . ":" . $e->getLine());
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to create case: ' . $e->getMessage()
    ]);
}
?>