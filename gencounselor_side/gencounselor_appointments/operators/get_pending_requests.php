<?php
require_once __DIR__ . '/../../../config.php';

header('Content-Type: application/json');

if (!isLoggedIn() || (($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? '')) !== 'General Counselor')) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$currentUser = $_SESSION['user_id'] ?? ($_SESSION['UserID'] ?? null);

try {
    // Get pending student appointment requests for this counselor
    // Show appointments assigned to them OR unassigned (so they can be claimed)
    $query = "
        SELECT 
            a.appointment_id,
            a.StudID,
            a.appointment_date,
            a.duration_minutes,
            a.appointment_type,
            a.notes,
            a.status,
            a.created_at,
            CONCAT(s.LName, ', ', s.FName, ' ', COALESCE(s.MName, '')) as student_name,
            s.SchoolID,
            creator.Username as created_by_name,
            creator.Role as created_by_role
        FROM appointments a
        LEFT JOIN student s ON a.StudID = s.StudID
        LEFT JOIN users creator ON a.created_by = creator.UserID
        WHERE (a.UserID = :counselor_id OR a.UserID IS NULL)
          AND a.status = 'scheduled'
          AND a.created_by IS NOT NULL
          AND LOWER(TRIM(creator.Role)) = 'student'
        ORDER BY a.appointment_date ASC
    ";

    $stmt = $pdo->prepare($query);
    $stmt->execute([':counselor_id' => $currentUser]);
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true, 
        'requests' => $requests,
        'count' => count($requests)
    ]);

} catch (PDOException $e) {
    error_log("GC Get pending requests error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
