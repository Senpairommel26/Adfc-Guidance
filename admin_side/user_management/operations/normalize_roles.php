<?php
require_once '../../../config.php';

$role = strtolower($_SESSION['role'] ?? $_SESSION['user_role'] ?? $_SESSION['Role'] ?? '');
if (!isLoggedIn() || $role !== 'admin') {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

header('Content-Type: application/json');

try {
    $pdo->beginTransaction();

    // Trim all role values
    $pdo->exec("UPDATE users SET Role = TRIM(Role)");

    // Canonical mappings (case-insensitive)
    $mappings = [
        'admin' => 'Admin',
        'student' => 'Student',
        'senior counselor' => 'Senior Counselor',
        'general counselor' => 'General Counselor',
        'junior counselor' => 'General Counselor', // unify naming
        'registrar' => 'Registrar',
        'instructor' => 'Instructor',
        'librarian' => 'Librarian',
        'staff' => 'Staff'
    ];

    $updated = 0;
    foreach ($mappings as $from => $to) {
        $stmt = $pdo->prepare("UPDATE users SET Role = ? WHERE LOWER(Role) = ?");
        $stmt->execute([$to, $from]);
        $updated += $stmt->rowCount();
    }

    $pdo->commit();

    // Report distinct roles after normalization
    $rolesStmt = $pdo->query("SELECT Role, COUNT(*) as cnt FROM users GROUP BY Role ORDER BY Role");
    $roles = $rolesStmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'message' => 'Roles normalized successfully',
        'updated_rows' => $updated,
        'roles' => $roles
    ]);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
