<?php
require_once '../../../config.php';

header('Content-Type: application/json');

if (!isLoggedIn() || (($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? '')) !== 'General Counselor')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit();
}

$currentUser = $_SESSION['user_id'] ?? ($_SESSION['UserID'] ?? null);
if (!$currentUser) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid session user']);
    exit();
}

$query = isset($_GET['q']) ? trim($_GET['q']) : '';

if (strlen($query) < 2) {
    echo json_encode(['success' => true, 'results' => []]);
    exit();
}

try {
    // Search for cases assigned to this counselor matching the query
    // Exclude Closed cases to match "Active Caseload" context
    $sql = "
        SELECT 
            c.case_number,
            c.title,
            s.FName,
            s.LName,
            s.SchoolID
        FROM cases c
        INNER JOIN student_guidance s ON c.StudGuidance_ID = s.StudGuidance_ID
        LEFT JOIN case_statuses cs ON c.status_id = cs.status_id
        WHERE c.assigned_to = :uid
        AND (cs.status_name IS NULL OR cs.status_name != 'Closed')
        AND (
            c.case_number LIKE :search
            OR s.FName LIKE :search
            OR s.LName LIKE :search
            OR s.SchoolID LIKE :search
            OR c.title LIKE :search
            OR CONCAT(s.FName, ' ', s.LName) LIKE :search
        )
        LIMIT 10
    ";

    $stmt = $pdo->prepare($sql);
    $like = '%' . $query . '%';
    $stmt->execute([
        ':uid' => $currentUser,
        ':search' => $like
    ]);

    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Format results for the frontend
    $formattedResults = [];
    foreach ($results as $row) {
        $studentName = trim($row['FName'] . ' ' . $row['LName']);
        $formattedResults[] = [
            'type' => 'case',
            'label' => $row['case_number'] . ' - ' . $studentName,
            'value' => $row['case_number'], // Value to put in search box
            'subtext' => $row['SchoolID'] . ' • ' . ($row['title'] ?: 'No Title')
        ];
    }

    echo json_encode(['success' => true, 'results' => $formattedResults]);

} catch (PDOException $e) {
    error_log("Search suggestions error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
