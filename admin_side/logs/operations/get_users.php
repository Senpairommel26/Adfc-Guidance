<?php
require_once '../../../config.php';

// Check if user is logged in and is admin
$role = strtolower($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? ($_SESSION['role'] ?? '')));
if (!isLoggedIn() || $role !== 'admin') {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

try {
    $query = "SELECT u.UserID, u.Username, u.Role 
              FROM users u 
              INNER JOIN guidance_users gu ON u.UserID = gu.UserID 
              ORDER BY u.Username";
    $stmt = $pdo->query($query);
    $users = $stmt->fetchAll();

    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'users' => $users
    ]);

} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>