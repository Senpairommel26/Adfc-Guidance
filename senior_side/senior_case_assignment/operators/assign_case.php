<?php
require_once '../../../config.php';

header('Content-Type: application/json');

if (!isLoggedIn() || (($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? '')) !== 'Senior Counselor')) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$currentUser = $_SESSION['user_id'];

$caseId    = isset($_POST['case_id']) ? (int)$_POST['case_id'] : 0;
$userId    = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
$autoAssign = isset($_POST['auto_assign']) && $_POST['auto_assign'] === '1';

if ($caseId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Missing or invalid case ID.']);
    exit();
}

// If auto-assign, find the least loaded counselor
if ($autoAssign) {
    try {
        $stmt = $pdo->prepare("
            SELECT u.UserID, u.Username, 
                       COALESCE(COUNT(c.case_id), 0) as case_count
            FROM guidance_users u
            LEFT JOIN cases c ON u.UserID = c.assigned_to 
                AND (c.status_id IS NULL OR c.status_id IN (SELECT status_id FROM case_statuses WHERE status_name != 'Closed'))
            WHERE u.Role IN ('Counselor', 'Senior Counselor', 'General Counselor')
            GROUP BY u.UserID, u.Username
            ORDER BY case_count ASC, u.UserID ASC
            LIMIT 1
        ");
        $stmt->execute();
        $leastLoadedCounselor = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($leastLoadedCounselor) {
            $userId = (int)$leastLoadedCounselor['UserID'];
        } else {
            echo json_encode(['success' => false, 'message' => 'No available counselors found.']);
            exit();
        }
    } catch (PDOException $e) {
        error_log('Auto-assign query error: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error finding available counselor.']);
        exit();
    }
}

if ($userId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Missing or invalid counselor ID.']);
    exit();
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT case_id, assigned_to, StudID FROM cases WHERE case_id = ? FOR UPDATE');
    $stmt->execute([$caseId]);
    $case = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$case) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Case not found.']);
        exit();
    }

    if ((int)$case['assigned_to'] === $userId) {
        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Case is already assigned to this counselor.']);
        exit();
    }

    $userStmt = $pdo->prepare('SELECT UserID, Username, Role FROM guidance_users WHERE UserID = ? LIMIT 1');
    $userStmt->execute([$userId]);
    $counselor = $userStmt->fetch(PDO::FETCH_ASSOC);

    if (!$counselor) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Selected counselor not found.']);
        exit();
    }

    $oldValues = [
        'assigned_to' => $case['assigned_to'],
    ];

    $updateSql = 'UPDATE cases SET assigned_to = :user_id, updated_at = NOW() WHERE case_id = :case_id';
    $stmt = $pdo->prepare($updateSql);
    $stmt->execute([
        ':user_id' => $userId,
        ':case_id' => $caseId,
    ]);

    $stmt = $pdo->prepare('UPDATE case_counselors SET removed_date = CURDATE() WHERE case_id = :case_id AND removed_date IS NULL');
    $stmt->execute([':case_id' => $caseId]);

    $insertSql = '
        INSERT INTO case_counselors (case_id, UserID, role_in_case, assigned_date, removed_date)
        VALUES (:case_id, :user_id, :role_in_case, CURDATE(), NULL)
    ';
    $stmt = $pdo->prepare($insertSql);
    $stmt->execute([
        ':case_id'     => $caseId,
        ':user_id'     => $userId,
        ':role_in_case'=> 'Primary Counselor',
    ]);

    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

    $newValues = $oldValues;
    $newValues['assigned_to'] = $userId;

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

    $message = $autoAssign 
        ? 'Case auto-assigned to ' . htmlspecialchars($counselor['Username']) . ' successfully!'
        : 'Case assigned successfully to ' . htmlspecialchars($counselor['Username']) . '.';
    
    echo json_encode(['success' => true, 'message' => $message]);
} catch (PDOException $e) {
    $pdo->rollBack();
    error_log('assign_case error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error while assigning case.']);
}
