<?php
require_once '../../../config.php';

header('Content-Type: application/json');

if (!isLoggedIn() || (($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? '')) !== 'Senior Counselor')) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$currentUser = $_SESSION['user_id'];

$caseIdsJson = $_POST['case_ids'] ?? '[]';
$caseIds = json_decode($caseIdsJson, true);

if (!is_array($caseIds) || empty($caseIds)) {
    echo json_encode(['success' => false, 'message' => 'No cases provided for assignment.']);
    exit();
}

try {
    $pdo->beginTransaction();

    // Get all available counselors with their current workload
    $stmt = $pdo->prepare("SELECT u.UserID, u.Username, 
               COALESCE(COUNT(c.case_id), 0) as case_count
        FROM guidance_users u
        LEFT JOIN cases c ON u.UserID = c.assigned_to 
            AND (c.status_id IS NULL OR c.status_id IN (SELECT status_id FROM case_statuses WHERE status_name != 'Closed'))
        WHERE u.Role IN ('Counselor', 'Senior Counselor', 'General Counselor')
        GROUP BY u.UserID, u.Username
        ORDER BY case_count ASC, u.UserID ASC");
    $stmt->execute();
    $counselors = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($counselors)) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'No available counselors found.']);
        exit();
    }

    // Get priority levels for each case to assign high priority cases to least loaded counselors first
    $placeholders = implode(',', array_fill(0, count($caseIds), '?'));
    $stmt = $pdo->prepare("
        SELECT c.case_id, c.assigned_to, c.StudID, pl.priority_name
        FROM cases c
        LEFT JOIN priority_levels pl ON c.priority_id = pl.priority_id
        WHERE c.case_id IN ($placeholders)
        ORDER BY 
            CASE pl.priority_name 
                WHEN 'High' THEN 1 
                WHEN 'Medium' THEN 2 
                WHEN 'Low' THEN 3 
                ELSE 4 
            END,
            c.case_id ASC
    ");
    $stmt->execute($caseIds);
    $cases = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($cases)) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'No valid cases found.']);
        exit();
    }

    $assignedCount = 0;
    $counselorIndex = 0;
    $counselorWorkload = array_column($counselors, 'case_count', 'UserID');

    foreach ($cases as $case) {
        $caseId = (int)$case['case_id'];
        
        // Find counselor with minimum workload
        $minWorkload = min($counselorWorkload);
        $availableCounselors = array_filter($counselors, function($c) use ($counselorWorkload, $minWorkload) {
            return $counselorWorkload[$c['UserID']] === $minWorkload;
        });
        
        if (empty($availableCounselors)) {
            continue;
        }
        
        $selectedCounselor = reset($availableCounselors);
        $userId = (int)$selectedCounselor['UserID'];

        // Skip if already assigned to this counselor
        if ((int)$case['assigned_to'] === $userId) {
            continue;
        }

        // Update case assignment
        $updateSql = 'UPDATE cases SET assigned_to = :user_id, updated_at = NOW() WHERE case_id = :case_id';
        $stmt = $pdo->prepare($updateSql);
        $stmt->execute([
            ':user_id' => $userId,
            ':case_id' => $caseId,
        ]);

        // Update case_counselors - remove old assignments
        $stmt = $pdo->prepare('UPDATE case_counselors SET removed_date = CURDATE() WHERE case_id = :case_id AND removed_date IS NULL');
        $stmt->execute([':case_id' => $caseId]);

        // Insert new assignment
        $insertSql = '
            INSERT INTO case_counselors (case_id, UserID, role_in_case, assigned_date, removed_date)
            VALUES (:case_id, :user_id, :role_in_case, CURDATE(), NULL)
        ';
        $stmt = $pdo->prepare($insertSql);
        $stmt->execute([
            ':case_id'      => $caseId,
            ':user_id'      => $userId,
            ':role_in_case' => 'Primary Counselor',
        ]);

        // Log the activity
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

        $oldValues = ['assigned_to' => $case['assigned_to']];
        $newValues = ['assigned_to' => $userId];

        $logSql = '
            INSERT INTO activity_logs 
                (UserID, action, table_name, record_id, old_values, new_values, ip_address, user_agent, created_at)
            VALUES
                (:user_id, :action, :table_name, :record_id, :old_values, :new_values, :ip_address, :user_agent, NOW())
        ';
        $stmt = $pdo->prepare($logSql);
        $stmt->execute([
            ':user_id'    => $currentUser,
            ':action'     => 'auto_assign',
            ':table_name' => 'cases',
            ':record_id'  => $caseId,
            ':old_values' => json_encode($oldValues),
            ':new_values' => json_encode($newValues),
            ':ip_address' => $ipAddress,
            ':user_agent' => $userAgent,
        ]);

        // Update workload for next iteration
        $counselorWorkload[$userId]++;
        $assignedCount++;
    }

    $pdo->commit();

    if ($assignedCount > 0) {
        echo json_encode([
            'success' => true, 
            'message' => "Successfully auto-assigned $assignedCount case" . ($assignedCount !== 1 ? 's' : '') . " across your team!"
        ]);
    } else {
        echo json_encode([
            'success' => false, 
            'message' => 'No cases were assigned. They may already be assigned to counselors.'
        ]);
    }

} catch (PDOException $e) {
    $pdo->rollBack();
    error_log('auto_assign_cases error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error during auto-assignment.']);
}
