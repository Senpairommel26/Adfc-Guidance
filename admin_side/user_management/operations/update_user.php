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

require_once '../includes/user_functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $input = $_POST;
    
    if (empty($input['user_id']) || empty($input['username']) || empty($input['role']) || empty($input['email'])) {
        throw new Exception('User ID, username, role, and email are required');
    }

    if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Invalid email format');
    }
    
    // Check if username already exists (excluding current user)
    if (checkUsernameExists($input['username'], $input['user_id'])) {
        throw new Exception('Username already exists');
    }
    
    // Validate password if provided
    if (!empty($input['password'])) {
        if ($input['password'] !== $input['confirm_password']) {
            throw new Exception('Passwords do not match');
        }

        // Enforce global strong password policy (min 8 chars, 1 uppercase, 1 number, 1 special char)
        if (!isStrongPassword($input['password'])) {
            throw new Exception('Password must be at least 8 characters with at least 1 uppercase letter, 1 number, and 1 special character.');
        }
    }
    
    // Validate student-specific fields if role is student
    if ($input['role'] === 'Student') {
        if (empty($input['school_id']) || empty($input['fname']) || empty($input['lname'])) {
            throw new Exception('Student requires School ID, First Name, and Last Name');
        }
    }

    // --- Handle Profile Picture Upload ---
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['profile_picture'];

        // Validate file type and size
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        if (!in_array($file['type'], $allowed_types)) {
            throw new Exception('Invalid file type. Only JPG, PNG, and GIF are allowed.');
        }
        if ($file['size'] > 2000000) { // 2MB
            throw new Exception('File size exceeds the 2MB limit.');
        }

        // Generate a unique file name and define path
        $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $new_file_name = 'user_' . $input['user_id'] . '_' . time() . '.' . $file_extension;
        $upload_dir = __DIR__ . '/../../../uploads/avatars/';
        if (!is_dir($upload_dir) && !mkdir($upload_dir, 0777, true)) {
            throw new Exception('Failed to create upload directory.');
        }
        $destination = $upload_dir . $new_file_name;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new Exception('Failed to move uploaded file.');
        }

        $profile_picture_path = 'uploads/avatars/' . $new_file_name;
        // Add the path to the input array to be passed to updateUser function
        $input['profile_picture'] = $profile_picture_path;

        // Optional: Delete old picture from server
        if ($input['role'] === 'Student') {
            $stmt_old = $pdo->prepare("SELECT profile_picture FROM student_guidance WHERE StudID = ?");
        } else {
            $stmt_old = $pdo->prepare("SELECT profile_picture FROM staff_profiles WHERE UserID = ?");
        }
        $stmt_old->execute([$input['user_id']]);
        $old_pic = $stmt_old->fetchColumn();

        if ($old_pic && file_exists(__DIR__ . '/../../../' . $old_pic)) {
            unlink(__DIR__ . '/../../../' . $old_pic);
        }
    }
    
    $result = updateUser($input['user_id'], $input);
    
    // If the update was successful and a new picture was uploaded, add its path to the response
    if ($result['success'] && isset($input['profile_picture'])) {
        $result['new_picture_path'] = $input['profile_picture'];
    }

    // If a new picture was uploaded, add its path to the response
    if (isset($input['profile_picture'])) {
        $result['new_picture_path'] = $input['profile_picture'];
    }
    
    header('Content-Type: application/json');
    echo json_encode($result);
    
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>