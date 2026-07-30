<?php
require_once '../../../config.php';

header('Content-Type: application/json');

if (!isLoggedIn() || (($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? '')) !== 'Senior Counselor')) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$currentUser = $_SESSION['user_id'];

$caseIdsRaw = $_POST['case_ids'] ?? '[]';
$userId     = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;

$caseIds = json_decode($caseIdsRaw, true);
if (!is_array($caseIds)) {
    $caseIds = [];
}
$caseIds = array_unique(array_map('intval', $caseIds));
$caseIds = array_values(array_filter($caseIds, function ($id) { return $id > 0; }));

if (empty($caseIds) || $userId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Missing or invalid case list / counselor.']);
    exit();
}

try {
    $pdo->beginTransaction();

    $userStmt = $pdo->prepare('SELECT UserID, Username, Role FROM guidance_users WHERE UserID = ? LIMIT 1');
    $userStmt->execute([$userId]);
    $counselor = $userStmt->fetch(PDO::FETCH_ASSOC);

    if (!$counselor) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Selected counselor not found.']);
        exit();
    }

    $caseSelectStmt = $pdo->prepare('SELECT case_id, assigned_to, StudID FROM cases WHERE case_id = ? FOR UPDATE');
    $caseUpdateStmt = $pdo->prepare('UPDATE cases SET assigned_to = :user_id, updated_at = NOW() WHERE case_id = :case_id');
    $clearCounselorsStmt = $pdo->prepare('UPDATE case_counselors SET removed_date = CURDATE() WHERE case_id = :case_id AND removed_date IS NULL');
    $insertCounselorStmt = $pdo->prepare('INSERT INTO case_counselors (case_id, UserID, role_in_case, assigned_date, removed_date) VALUES (:case_id, :user_id, :role_in_case, CURDATE(), NULL)');
    $logStmt = $pdo->prepare('
        INSERT INTO activity_logs 
            (UserID, action, table_name, record_id, old_values, new_values, ip_address, user_agent, created_at)
        VALUES
            (:user_id, :action, :table_name, :record_id, :old_values, :new_values, :ip_address, :user_agent, NOW())
    ');

    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

    $updatedCount = 0;

    foreach ($caseIds as $caseId) {
        $caseSelectStmt->execute([$caseId]);
        $case = $caseSelectStmt->fetch(PDO::FETCH_ASSOC);

        if (!$case) {
            continue;
        }

        if ((int)$case['assigned_to'] === $userId) {
            continue;
        }

        $oldValues = [
            'assigned_to' => $case['assigned_to'],
        ];

        $caseUpdateStmt->execute([
            ':user_id' => $userId,
            ':case_id' => $caseId,
        ]);

        $clearCounselorsStmt->execute([':case_id' => $caseId]);

        $insertCounselorStmt->execute([
            ':case_id'     => $caseId,
            ':user_id'     => $userId,
            ':role_in_case'=> 'Primary Counselor',
        ]);

        $newValues = $oldValues;
        $newValues['assigned_to'] = $userId;

        $logStmt->execute([
            ':user_id'    => $currentUser,
            ':action'     => 'update',
            ':table_name' => 'cases',
            ':record_id'  => $caseId,
            ':old_values' => json_encode($oldValues),
            ':new_values' => json_encode($newValues),
            ':ip_address' => $ipAddress,
            ':user_agent' => $userAgent,
        ]);

        $updatedCount++;
    }

    $pdo->commit();

    if ($updatedCount === 0) {
        echo json_encode(['success' => true, 'message' => 'No cases required reassignment.']);
    } else {
        echo json_encode(['success' => true, 'message' => 'Assigned ' . $updatedCount . ' case(s) successfully.']);
    }
} catch (PDOException $e) {
    $pdo->rollBack();
    error_log('bulk_assign_cases error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error while assigning cases.']);
}
