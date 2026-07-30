<?php
require_once '../../../config.php';

header('Content-Type: application/json');

try {
    if (!isset($_GET['studid'])) {
        echo json_encode(['success' => false, 'message' => 'Missing student id']);
        exit;
    }

    $studId = $_GET['studid'];
    // allow numeric StudID or SchoolID; prioritize numeric StudID
    $stmt = $pdo->prepare("SELECT StudID FROM student_guidance WHERE StudID = ? LIMIT 1");
    $stmt->execute([$studId]);
    $found = $stmt->fetchColumn();
    if (!$found) {
        // try SchoolID
        $stmt2 = $pdo->prepare("SELECT StudID FROM student_guidance WHERE SchoolID = ? LIMIT 1");
        $stmt2->execute([$studId]);
        $found = $stmt2->fetchColumn();
    }

    if (!$found) {
        echo json_encode(['success' => true, 'counselor' => null]);
        exit;
    }

    // Get latest assigned counselor from case_counselors for this student's cases
    $q = "SELECT cc.UserID AS counselor_id,
                 CONCAT(COALESCE(sp.LName, ''), ', ', COALESCE(sp.FName, ''), ' ', COALESCE(u.Username, '')) AS counselor_name,
                 u.Role AS counselor_role
          FROM case_counselors cc
          JOIN cases c ON cc.case_id = c.case_id
          JOIN guidance_users u ON cc.UserID = u.UserID
          LEFT JOIN staff_profiles sp ON u.UserID = sp.UserID
          WHERE c.StudID = ? AND cc.removed_date IS NULL
          ORDER BY cc.assigned_date DESC
          LIMIT 1";

    $s = $pdo->prepare($q);
    $s->execute([$found]);
    $row = $s->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        // Fallback: check cases.assigned_to if case_counselors has no entries
        $fb = $pdo->prepare("SELECT c.assigned_to AS counselor_id, u.Role AS counselor_role, CONCAT(COALESCE(sp.LName,''), ', ', COALESCE(sp.FName,''), ' ', COALESCE(u.Username,'')) AS counselor_name
                             FROM cases c
                             LEFT JOIN guidance_users u ON c.assigned_to = u.UserID
                             LEFT JOIN staff_profiles sp ON u.UserID = sp.UserID
                             WHERE c.StudID = ? AND c.assigned_to IS NOT NULL
                             ORDER BY c.case_opened_date DESC
                             LIMIT 1");
        $fb->execute([$found]);
        $crow = $fb->fetch(PDO::FETCH_ASSOC);
        if ($crow) {
            echo json_encode(['success' => true, 'counselor' => $crow]);
            exit;
        }

        echo json_encode(['success' => true, 'counselor' => null]);
        exit;
    }

    echo json_encode(['success' => true, 'counselor' => $row]);
} catch (PDOException $e) {
    error_log('[get_student_counselor.php] PDOException: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
} catch (Exception $e) {
    error_log('[get_student_counselor.php] Exception: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error']);
}

?>
