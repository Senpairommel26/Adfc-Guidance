<?php
require_once '../../../config.php';

// Allow Admin and Senior Counselor (and MIN if present)
$role = strtolower($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? ''));
if (!isAdmin() && $role !== 'senior counselor' && $role !== 'min') {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

$case_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($case_id <= 0) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid Case ID provided.']);
    exit;
}

try {
    $sql = "SELECT 
                c.case_id, c.title, c.description, c.presenting_issue,
                c.case_type_id, c.case_opened_date, c.status_id, c.priority_id, c.assigned_to,
                st.StudID, st.FName, st.MName, st.LName, st.SchoolID, st.YearLvl as YearLevel, st.Course as Program,
                sg.StudentPhone, sg.GuardianPhone, sg.GuardianName,
                CONCAT(COALESCE(st.LName,''), ', ', COALESCE(st.FName,''), ' ', COALESCE(st.MName,'')) as student_name,
                ct.type_name,
                u.Username as counselor_name
            FROM cases c
            LEFT JOIN student_guidance sg ON c.StudGuidance_ID = sg.StudGuidance_ID
            LEFT JOIN student st ON sg.StudID = st.StudID
            LEFT JOIN case_types ct ON c.case_type_id = ct.case_type_id
            LEFT JOIN users u ON c.assigned_to = u.UserID
            WHERE c.case_id = ?";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$case_id]);
    $case_details = $stmt->fetch();

    if ($case_details) {
        // Check if this case involves a reported student (from activity log)
        $reportedStudent = null;
        
        try {
            // Check activity_logs for flagged student involvement
            $activityStmt = $pdo->prepare("
                SELECT new_values 
                FROM activity_logs 
                WHERE table_name = 'cases' 
                AND record_id = ? 
                AND action = 'flag_student_involvement'
                ORDER BY created_at DESC
                LIMIT 1
            ");
            $activityStmt->execute([$case_id]);
            $activityRow = $activityStmt->fetch(PDO::FETCH_ASSOC);
            
            if ($activityRow && $activityRow['new_values']) {
                $activityData = json_decode($activityRow['new_values'], true);
                if (isset($activityData['reported_student_id'])) {
                    // Fetch current student info
                    // Handle g-prefix: strip it if present
                    $cleanReportedId = (strpos($activityData['reported_student_id'], 'g-') === 0) ? substr($activityData['reported_student_id'], 2) : $activityData['reported_student_id'];
                    $studentStmt = $pdo->prepare("
                        SELECT SchoolID as student_id, 
                               CONCAT(FName, ' ', LName) as name, 
                               Course as course, 
                               YearLvl as year_level
                        FROM student 
                        WHERE SchoolID = ?
                    ");
                    $studentStmt->execute([$cleanReportedId]);
                    $reportedStudent = $studentStmt->fetch(PDO::FETCH_ASSOC);
                }
            }
        } catch (PDOException $e) {
            // If activity_log query fails, just log it and continue without reported student info
            error_log("Could not fetch reported student info: " . $e->getMessage());
        }
        
        if ($reportedStudent) {
            $case_details['reported_student'] = $reportedStudent;
        }
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'data' => $case_details
        ]);
    } else {
        http_response_code(404);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Case not found.']);
    }

} catch (PDOException $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    error_log("Get case details error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'A database error occurred.']);
}
?>