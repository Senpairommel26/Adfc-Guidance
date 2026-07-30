<?php
require_once __DIR__ . '/../../../config.php';

header('Content-Type: application/json');

if (!isLoggedIn() || !isAdmin()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

try {
    $counselorId = isset($_GET['counselor_id']) ? sanitizeInput($_GET['counselor_id']) : 'all';

    $query = "
        SELECT a.*, 
               CONCAT(stu.LName, ', ', stu.FName, ' ', COALESCE(stu.MName, '')) as student_name,
               u.Username as counselor_name,
               creator.Username as created_by_name,
               creator.Role as created_by_role
        FROM appointments a
        LEFT JOIN student stu ON a.StudID = stu.StudID
        LEFT JOIN users u ON a.UserID = u.UserID
        LEFT JOIN users creator ON a.created_by = creator.UserID
        WHERE a.status = 'scheduled'
          AND a.created_by IS NOT NULL
          AND LOWER(TRIM(creator.Role)) = 'student'
    ";

    $params = [];
    
    // For admin, when a specific counselor is selected, show only their requests
    // When "all" is selected, show all requests including unassigned ones
    if ($counselorId && $counselorId !== 'all') {
        $query   .= " AND a.UserID = ?";
        $params[] = (int)$counselorId;
    }

    $query .= " ORDER BY a.appointment_date ASC";

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $requests = $stmt->fetchAll();
    
    echo json_encode(['success' => true, 'requests' => $requests]);

} catch (PDOException $e) {
    error_log("Get pending requests error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>