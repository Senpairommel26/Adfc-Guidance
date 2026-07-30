<?php
require_once '../../config.php';
header('Content-Type: application/json');
try {
    // Get pending student reports (status_id IS NULL and created by students)
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM cases c INNER JOIN users u ON c.created_by = u.UserID WHERE c.status_id IS NULL AND u.Role = 'Student'");
    $row = $stmt->fetch();
    echo json_encode(['success' => true, 'pending_reports' => (int)$row['total']]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
