<?php
// admin_side/misconducts/operations/get_history.php
require_once '../../../config.php';
if (!isAdmin() && !isSeniorCounselor()) {
    die(json_encode(['success'=>false,'error'=>'Unauthorized']));
}

header('Content-Type: application/json; charset=utf-8');

$student_id = trim($_GET['student_id'] ?? '');

if (!$student_id) {
    die(json_encode(['success'=>false,'error'=>'Student ID required']));
}

try {
    // Get current misconduct record first (gives us a stable record_id to query logs)
    $currentStmt = $pdo->prepare('SELECT * FROM misconducts WHERE student_id = ?');
    $currentStmt->execute([$student_id]);
    $current = $currentStmt->fetch(PDO::FETCH_ASSOC);
    $misconductId = $current['id'] ?? null;

    // Get misconduct history from activity_logs
    $like = '%' . $student_id . '%';
    $historySql = "
        SELECT 
            al.action,
            al.description,
            al.created_at,
            al.new_values,
            al.old_values,
            CONCAT(u.FirstName, ' ', u.LastName) as modified_by
        FROM activity_logs al
        LEFT JOIN users u ON al.UserID = u.UserID
        WHERE al.table_name = 'misconducts'
          AND (
                (:rid IS NOT NULL AND al.record_id = :rid)
                OR (al.description IS NOT NULL AND al.description LIKE :q)
                OR (al.new_values IS NOT NULL AND al.new_values LIKE :q)
              )
        ORDER BY al.created_at DESC
        LIMIT 50
    ";

    $historyStmt = $pdo->prepare($historySql);
    $historyStmt->execute([
        ':rid' => $misconductId,
        ':q' => $like
    ]);
    $history = $historyStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get linked cases if any
    $linkedCases = [];
    if ($current && $current['reason']) {
        // Check if reason contains case references
        preg_match_all('/\[Case: ([^\]]+)\]/', $current['reason'], $matches);
        if (!empty($matches[1])) {
            foreach ($matches[1] as $caseNumber) {
                $caseStmt = $pdo->prepare("
                    SELECT case_number, title, presenting_issue 
                    FROM cases 
                    WHERE case_number = ?
                ");
                $caseStmt->execute([$caseNumber]);
                $case = $caseStmt->fetch(PDO::FETCH_ASSOC);
                if ($case) {
                    $linkedCases[] = $case;
                }
            }
        }
    }
    
    echo json_encode([
        'success' => true,
        'history' => $history,
        'current' => $current,
        'linked_cases' => $linkedCases
    ]);
    
} catch (Exception $e) {
    error_log("Error in get_history: " . $e->getMessage());
    echo json_encode(['success'=>false,'error'=>'Database error']);
}
