<?php
// Case Management Functions

function getActiveCasesCount($pdo) {
    $query = "SELECT COUNT(*) as count FROM cases WHERE status_id IS NOT NULL AND status_id NOT IN (SELECT status_id FROM case_statuses WHERE status_name = 'Closed')";
    $stmt = $pdo->query($query);
    $row = $stmt->fetch();
    return (int)($row['count'] ?? 0);
}

function getAllCases($pdo) {
    $query = "
        SELECT c.*, ct.type_name, ps.priority_name, cs.status_name,
               stu.FName, stu.LName, stu.MName, stu.ExtName,
               CONCAT(stu.LName, ', ', stu.FName, ' ', COALESCE(stu.MName, '')) as student_name
        FROM cases c
        LEFT JOIN case_types ct ON c.case_type_id = ct.case_type_id
        LEFT JOIN priority_levels ps ON c.priority_id = ps.priority_id
        LEFT JOIN case_statuses cs ON c.status_id = cs.status_id
        LEFT JOIN student_guidance sg ON c.StudGuidance_ID = sg.StudGuidance_ID
        LEFT JOIN student stu ON sg.StudID = stu.StudID
        WHERE c.status_id IS NOT NULL AND COALESCE(cs.status_name, '') != 'Closed'
        ORDER BY c.case_opened_date DESC
    ";
    $stmt = $pdo->query($query);
    return $stmt->fetchAll();
}

function getCaseById($pdo, $caseId) {
    $query = "
        SELECT c.*, ct.type_name, ps.priority_name, cs.status_name,
               st.FName, st.LName, st.MName, st.ExtName, st.SchoolID, st.Age,
               CONCAT(st.LName, ', ', st.FName, ' ', COALESCE(st.MName, '')) as student_name
        FROM cases c
        LEFT JOIN case_types ct ON c.case_type_id = ct.case_type_id
        LEFT JOIN priority_levels ps ON c.priority_id = ps.priority_id
        LEFT JOIN case_statuses cs ON c.status_id = cs.status_id
        LEFT JOIN student_guidance sg ON c.StudGuidance_ID = sg.StudGuidance_ID
        LEFT JOIN student st ON sg.StudID = st.StudID
        WHERE c.case_id = ?
    ";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$caseId]);
    return $stmt->fetch();
}

function getCaseTypes($pdo) {
    $query = "SELECT * FROM case_types ORDER BY type_name";
    $stmt = $pdo->query($query);
    return $stmt->fetchAll();
}

function getPriorityLevels($pdo) {
    $query = "SELECT * FROM priority_levels ORDER BY priority_value DESC";
    $stmt = $pdo->query($query);
    return $stmt->fetchAll();
}

function getCaseStatuses($pdo) {
    $query = "SELECT * FROM case_statuses ORDER BY status_id";
    $stmt = $pdo->query($query);
    return $stmt->fetchAll();
}

if (!function_exists('getCounselors')) {
    function getCounselors($pdo) {
        $query = "SELECT u.UserID, u.Username 
                  FROM users u 
                  INNER JOIN guidance_users gu ON u.UserID = gu.UserID 
                  WHERE u.Role IN ('Counselor', 'Senior Counselor', 'General Counselor', 'Admin') 
                  ORDER BY u.Username";
        $stmt = $pdo->query($query);
        return $stmt->fetchAll();
    }
}

function getCaseNotes($pdo, $caseId) {
    $query = "
        SELECT s.session_id AS note_id, s.session_date, s.session_notes, s.interventions_used, u.Username AS counselor_name
        FROM sessions s
        LEFT JOIN users u ON s.counselor_id = u.UserID
        WHERE s.case_id = ?
        ORDER BY s.session_date DESC
    ";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$caseId]);
    return $stmt->fetchAll();
}

function getCaseDocuments($pdo, $caseId) {
    $query = "
        SELECT * FROM case_documents 
        WHERE case_id = ? 
        ORDER BY upload_date DESC
    ";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$caseId]);
    return $stmt->fetchAll();
}

function getCaseActivityHistory($pdo, $caseId) {
    $query = "
        SELECT al.*, u.Username 
        FROM activity_logs al 
        LEFT JOIN users u ON al.UserID = u.UserID 
        WHERE al.table_name = 'cases' AND al.record_id = ? 
        ORDER BY al.created_at DESC
    ";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$caseId]);
    return $stmt->fetchAll();
}

function getStudentById($pdo, $studentId) {
    // Handle g-prefix: strip it if present for SchoolID comparison
    $cleanStudentId = (strpos($studentId, 'g-') === 0) ? substr($studentId, 2) : $studentId;
    $query = "SELECT st.*, sg.StudentPhone, sg.GuardianName, sg.GuardianPhone, sg.CompleteAddress 
              FROM student st 
              LEFT JOIN student_guidance sg ON st.StudID = sg.StudID 
              WHERE st.SchoolID = ? OR st.StudID = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$cleanStudentId, $studentId]);  // Use clean for SchoolID, original for StudID
    return $stmt->fetch();
}

function createStudent($pdo, $studentData) {
    $query = "
        INSERT INTO student_guidance (StudType, SchoolID, FName, LName, MName, Age, DateOfBirth, Sex) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ";
    $stmt = $pdo->prepare($query);
    $stmt->execute([
        $studentData['StudType'],
        $studentData['SchoolID'],
        $studentData['FName'],
        $studentData['LName'],
        $studentData['MName'],
        $studentData['Age'],
        $studentData['DateOfBirth'],
        $studentData['Sex']
    ]);
    return $pdo->lastInsertId();
}

function getPendingStudentReports($pdo) {
    $query = "
        SELECT c.*, ct.type_name, ps.priority_name,
               stu.FName, stu.LName, stu.MName, stu.ExtName, stu.SchoolID,
               CONCAT(stu.LName, ', ', stu.FName, ' ', COALESCE(stu.MName, '')) as student_name,
               u.Username as created_by_username, u.Role as created_by_role
        FROM cases c
        LEFT JOIN case_types ct ON c.case_type_id = ct.case_type_id
        LEFT JOIN priority_levels ps ON c.priority_id = ps.priority_id
        LEFT JOIN student_guidance sg ON c.StudGuidance_ID = sg.StudGuidance_ID
        LEFT JOIN student stu ON sg.StudID = stu.StudID
        LEFT JOIN users u ON c.created_by = u.UserID
        WHERE c.status_id IS NULL AND u.Role = 'Student'
        ORDER BY c.case_opened_date DESC
    ";
    $stmt = $pdo->query($query);
    return $stmt->fetchAll();
}

// Activity logging is handled by the global logActivity() helper in config.php
?>