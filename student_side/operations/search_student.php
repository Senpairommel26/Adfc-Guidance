<?php
// student_side/operations/search_student.php
session_start();
require_once '../../config.php';

header('Content-Type: application/json');

// Only logged-in students can search
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$query = trim($_GET['q'] ?? '');

if (strlen($query) < 2) {
    echo json_encode(['success' => true, 'students' => []]);
    exit;
}

try {
    // Search by SchoolID or Name
    $sql = "SELECT SchoolID, CONCAT(FName, ' ', LName) as full_name, Course, YearLvl 
            FROM student 
            WHERE SchoolID LIKE ? 
               OR FName LIKE ? 
               OR LName LIKE ? 
               OR CONCAT(FName, ' ', LName) LIKE ?
            ORDER BY LName, FName
            LIMIT 10";
    
    $searchParam = "%$query%";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$searchParam, $searchParam, $searchParam, $searchParam]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'students' => $students]);
} catch (Exception $e) {
    error_log("Student search error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Search failed']);
}
