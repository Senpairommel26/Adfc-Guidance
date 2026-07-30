<?php
require_once '../../../config.php';

// Only admins can request the next staff ID
$role = strtolower($_SESSION['role'] ?? $_SESSION['user_role'] ?? $_SESSION['Role'] ?? '');
if (!isLoggedIn() || $role !== 'admin') {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

header('Content-Type: application/json');

try {
    // Next visible staff ID will be MAX(StaffProfileID) + 1
    $stmt = $pdo->query('SELECT COALESCE(MAX(StaffProfileID), 0) + 1 AS next_id FROM staff_profiles');
    $row = $stmt->fetch();
    $nextId = $row ? (int)$row['next_id'] : 1;

    echo json_encode([
        'success' => true,
        'next_id' => $nextId
    ]);
} catch (PDOException $e) {
    error_log('Error fetching next staff ID: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch next staff ID.'
    ]);
}
