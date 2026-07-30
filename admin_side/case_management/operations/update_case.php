<?php
// Enable error reporting temporarily for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../../../config.php';

header('Content-Type: application/json');

$role = strtolower($_SESSION['role'] ?? $_SESSION['user_role'] ?? $_SESSION['Role'] ?? '');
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

if ($case_id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid Case ID.']);
    exit;
}

try {
    // Start transaction so updates to cases and case_counselors stay in sync
    $pdo->beginTransaction();

    // Fetch current assigned counselor for this case
    $curStmt = $pdo->prepare("SELECT assigned_to FROM cases WHERE case_id = ? LIMIT 1");
    $curStmt->execute([$case_id]);
    $cur = $curStmt->fetch(PDO::FETCH_ASSOC);
    $currentAssigned = $cur ? intval($cur['assigned_to']) : 0;

    $newAssigned = isset($_POST['assigned_to']) ? intval($_POST['assigned_to']) : 0;

    $sql = "UPDATE cases SET 
                case_type_id = :case_type_id,
                status_id = :status_id,
                priority_id = :priority_id,
                assigned_to = :assigned_to,
                description = :description,
                presenting_issue = :presenting_issue
            WHERE case_id = :case_id";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':case_type_id' => $_POST['case_type_id'],
        ':status_id' => $_POST['status_id'],
        ':priority_id' => $_POST['priority_id'],
        ':assigned_to' => $newAssigned,
        ':description' => $_POST['description'],
        ':presenting_issue' => $_POST['presenting_issue'],
        ':case_id' => $case_id
    ]);

    // If the assigned counselor changed, close previous assignments and add a new one
    if ($currentAssigned !== $newAssigned) {
        // Mark existing active assignments as removed
        $closeStmt = $pdo->prepare("UPDATE case_counselors SET removed_date = CURDATE() WHERE case_id = ? AND removed_date IS NULL");
        $closeStmt->execute([$case_id]);

        // Log removal of previous counselor if any
        if ($currentAssigned && $currentAssigned > 0) {
            logActivity('remove_case_counselor', 'case_counselors', null, json_encode(['case_id' => $case_id, 'UserID' => $currentAssigned]));
        }

        // Insert new assignment if provided
        if ($newAssigned && $newAssigned > 0) {
            $assignStmt = $pdo->prepare("INSERT INTO case_counselors (case_id, UserID, role_in_case, assigned_date, removed_date) VALUES (?, ?, ?, CURDATE(), NULL)");
            $assignStmt->execute([$case_id, $newAssigned, 'primary']);
            $caseCounselorId = $pdo->lastInsertId();
            logActivity('assign_case_counselor', 'case_counselors', $caseCounselorId, json_encode(['case_id' => $case_id, 'UserID' => $newAssigned]));
        }
    }

    // Log the update activity for the case itself
    $current_user_id = $_SESSION['user_id'] ?? $_SESSION['UserID'] ?? null;
    error_log("About to log activity - UserID: " . ($current_user_id ?? 'NULL') . ", Case ID: " . $case_id);
    
    logActivity('update_case', 'cases', $case_id);
    
    error_log("After logActivity call");

    $pdo->commit();

    echo json_encode(['success' => true, 'message' => 'Case details updated successfully.']);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    error_log("Case update error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'A database error occurred while updating the case.']);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    error_log("Case update error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>