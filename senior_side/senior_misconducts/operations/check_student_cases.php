<?php
// admin_side/misconducts/operations/check_student_cases.php
require_once '../../../config.php';
if (!isAdmin() && !isSeniorCounselor()) {
    die(json_encode(['success'=>false,'error'=>'Unauthorized']));
}

$student_id = trim($_GET['student_id'] ?? '');

if (!$student_id) {
    die(json_encode(['success'=>false,'error'=>'Student ID required']));
}

try {
    // Get student's StudID and StudGuidance_ID
    // Handle g-prefix in student_id
    $cleanStudentId = (strpos($student_id, 'g-') === 0) ? substr($student_id, 2) : $student_id;
    
    $stmt = $pdo->prepare('SELECT StudID FROM student WHERE SchoolID = ?');
    $stmt->execute([$cleanStudentId]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$student) {
        die(json_encode(['success'=>true, 'active_cases'=>[], 'previous_strikes'=>0]));
    }
    
    $studId = $student['StudID'];
    
    // Get StudGuidance_ID
    $sgStmt = $pdo->prepare('SELECT StudGuidance_ID FROM student_guidance WHERE StudID = ?');
    $sgStmt->execute([$studId]);
    $sgRow = $sgStmt->fetch(PDO::FETCH_ASSOC);
    
    $activeCases = [];
    
    if ($sgRow) {
        $studGuidanceId = $sgRow['StudGuidance_ID'];
        
        // Get active behavioral/emotional/family cases
        $casesStmt = $pdo->prepare("
            SELECT 
                c.case_id,
                c.case_number,
                c.title,
                c.presenting_issue,
                ct.type_name,
                cs.status_name,
                pl.priority_name,
                c.case_opened_date,
                CONCAT(u.FirstName, ' ', u.LastName) as counselor_name
            FROM cases c
            LEFT JOIN case_types ct ON c.case_type_id = ct.case_type_id
            LEFT JOIN case_statuses cs ON c.status_id = cs.status_id
            LEFT JOIN priority_levels pl ON c.priority_id = pl.priority_id
            LEFT JOIN users u ON c.assigned_to = u.UserID
            WHERE c.StudGuidance_ID = ?
            AND (cs.status_name IS NULL OR cs.status_name != 'Closed')
            AND ct.type_name IN ('Behavioral', 'Social-Emotional', 'Family')
            ORDER BY c.case_opened_date DESC
        ");
        $casesStmt->execute([$studGuidanceId]);
        $activeCases = $casesStmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Get previous strikes (use ORDER BY to get the most recent one if there are duplicates)
    $strikesStmt = $pdo->prepare('SELECT COALESCE(strikes, 0) as strikes FROM misconducts WHERE student_id = ? ORDER BY date_recorded DESC LIMIT 1');
    $strikesStmt->execute([$student_id]);
    $strikesRow = $strikesStmt->fetch(PDO::FETCH_ASSOC);
    $previousStrikes = $strikesRow ? (int)$strikesRow['strikes'] : 0;
    
    // Get all active cases for the case dropdown (not just behavioral)
    // Include cases where this student is the primary subject AND cases where they were reported
    $allCasesStmt = $pdo->prepare("
        SELECT DISTINCT
            c.case_id,
            c.case_number,
            c.title,
            ct.type_name,
            CASE 
                WHEN c.StudGuidance_ID = ? THEN 'primary'
                ELSE 'reported'
            END as involvement_type
        FROM cases c
        LEFT JOIN case_types ct ON c.case_type_id = ct.case_type_id
        LEFT JOIN case_statuses cs ON c.status_id = cs.status_id
        WHERE (
            c.StudGuidance_ID = ?
            OR c.case_id IN (
                SELECT DISTINCT al.table_id 
                FROM activity_logs al 
                WHERE al.table_name = 'cases' 
                AND al.action = 'flag_student_involvement'
                AND al.new_values LIKE ?
            )
        )
        AND (cs.status_name IS NULL OR cs.status_name != 'Closed')
        ORDER BY c.case_opened_date DESC
    ");
    $allCasesStmt->execute([
        $studGuidanceId ?? 0, 
        $studGuidanceId ?? 0,
        '%"reported_student_id":"' . $cleanStudentId . '"%'
    ]);
    $allCases = $allCasesStmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'active_cases' => $activeCases,
        'all_cases' => $allCases,
        'previous_strikes' => $previousStrikes
    ]);
    
} catch (Exception $e) {
    error_log("Error in check_student_cases: " . $e->getMessage());
    echo json_encode(['success'=>false,'error'=>'Database error']);
}
