<?php
require_once '../../../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

header('Content-Type: application/json');

try {
    $studentId = isset($_GET['student_id']) ? sanitizeInput($_GET['student_id']) : '';
    $lastName  = isset($_GET['last_name']) ? sanitizeInput($_GET['last_name']) : '';

    if ($studentId === '' && $lastName === '') {
        echo json_encode([
            'success' => false,
            'message' => 'No search parameter provided.'
        ]);
        exit();
    }

    $conditions = [];
    $params = [];

    if ($studentId !== '') {
        // Handle g-prefix: strip it if present for SchoolID comparison
        $cleanStudentId = (strpos($studentId, 'g-') === 0) ? substr($studentId, 2) : $studentId;
        $conditions[] = '(SchoolID = ? OR StudID = ?)';
        $params[] = $cleanStudentId;
        $params[] = $studentId;  // Keep original for StudID comparison
    }

    if ($lastName !== '') {
        $conditions[] = 'LName LIKE ?';
        $params[] = $lastName . '%';
    }

    $query = "SELECT StudID, SchoolID, FName, LName, MName FROM student_guidance";
    if (!empty($conditions)) {
        $query .= ' WHERE ' . implode(' AND ', $conditions);
    }
    $query .= ' ORDER BY LName, FName LIMIT 10';

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $students = $stmt->fetchAll();

    echo json_encode([
        'success' => true,
        'students' => $students
    ]);
} catch (Exception $e) {
    error_log('Find student error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to search students: ' . $e->getMessage()
    ]);
}
