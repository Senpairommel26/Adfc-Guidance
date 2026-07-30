<?php
require_once '../../../config.php';

if (!isLoggedIn() || (($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? '')) !== 'Senior Counselor')) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$currentUser = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit();
}

$caseId = isset($_POST['case_id']) ? (int)$_POST['case_id'] : 0;
$description = $_POST['description'] ?? '';
$presentingIssue = $_POST['presenting_issue'] ?? '';

if ($caseId <= 0) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid case ID.']);
    exit();
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT case_id, assigned_to, description, presenting_issue FROM cases WHERE case_id = ? FOR UPDATE');
    $stmt->execute([$caseId]);
    $case = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$case || (int)$case['assigned_to'] !== (int)$currentUser) {
        $pdo->rollBack();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Case not found or not assigned to you.']);
        exit();
    }

    $oldValues = [
        'description' => $case['description'],
        'presenting_issue' => $case['presenting_issue'],
    ];

    $updateSql = 'UPDATE cases SET description = :description, presenting_issue = :presenting_issue, updated_at = NOW() WHERE case_id = :case_id';
    $stmt = $pdo->prepare($updateSql);
    $stmt->execute([
        ':description' => $description,
        ':presenting_issue' => $presentingIssue,
        ':case_id' => $caseId,
    ]);

    $newValues = [
        'description' => $description,
        'presenting_issue' => $presentingIssue,
    ];

    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

    $logSql = '
        INSERT INTO activity_logs 
            (UserID, action, table_name, record_id, old_values, new_values, ip_address, user_agent, created_at)
        VALUES
            (:user_id, :action, :table_name, :record_id, :old_values, :new_values, :ip_address, :user_agent, NOW())
    ';
    $stmt = $pdo->prepare($logSql);
    $stmt->execute([
        ':user_id'    => $currentUser,
        ':action'     => 'update',
        ':table_name' => 'cases',
        ':record_id'  => $caseId,
        ':old_values' => json_encode($oldValues),
        ':new_values' => json_encode($newValues),
        ':ip_address' => $ipAddress,
        ':user_agent' => $userAgent,
    ]);

    $pdo->commit();

    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Case updated successfully.']);
} catch (PDOException $e) {
    $pdo->rollBack();
    error_log('senior update_case error: ' . $e->getMessage());
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Database error while updating case.']);
}
