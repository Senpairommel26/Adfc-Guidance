<?php
require_once '../../../config.php';

// Check if user is logged in and is admin
$role = strtolower($_SESSION['role'] ?? $_SESSION['user_role'] ?? $_SESSION['Role'] ?? '');
if (!isLoggedIn() || $role !== 'admin') {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

try {
    $search_term = $_GET['search'] ?? '';

    // Fetch users based on the search term
        $sql = "SELECT u.UserID, u.Username, u.Role, s.FName, s.LName, s.MName, s.SchoolID, s.StudType
            FROM guidance_users u
            LEFT JOIN student_guidance s ON u.UserID = s.StudID
            WHERE (u.Username LIKE :search_username OR u.UserID LIKE :search_userid)";
    
    $params = [
        ':search_username' => '%' . $search_term . '%',
        ':search_userid' => '%' . $search_term . '%'
    ];

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll();
    
    
    // Set headers for CSV download
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=users_' . date('Y-m-d') . '.csv');
    
    // Create output stream
    $output = fopen('php://output', 'w');
    
    // Add CSV headers
    fputcsv($output, ['User ID', 'Username', 'Role', 'First Name', 'Last Name', 'Middle Name', 'School ID', 'Student Type']);
    
    // Add data rows
    foreach ($users as $user) {
        fputcsv($output, [
            $user['UserID'],
            $user['Username'],
            $user['Role'],
            $user['FName'] ?? '',
            $user['LName'] ?? '',
            $user['MName'] ?? '',
            $user['SchoolID'] ?? '',
            $user['StudType'] ?? ''
        ]);
    }
    
    fclose($output);
    exit;
    
} catch (Exception $e) {
    // If CSV fails, return JSON
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Export failed: ' . $e->getMessage()
    ]);
}
?>