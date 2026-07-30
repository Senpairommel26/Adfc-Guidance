<?php
require_once '../../../config.php';

// Check if user is logged in and is admin (case-insensitive, accept any session key)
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
    
    // Validate required fields
    if (empty($input['username']) || empty($input['password']) || empty($input['role']) || empty($input['email'])) {
        throw new Exception('Username, Password, Role, and Email are required fields.');
    }
    
    if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Invalid email format');
    }
    
    if ($input['password'] !== $input['confirm_password']) {
        throw new Exception('Passwords do not match');
    }

    // Enforce global strong password policy (min 8 chars, 1 uppercase, 1 number, 1 special char)
    if (!isStrongPassword($input['password'])) {
        throw new Exception('Password must be at least 8 characters with at least 1 uppercase letter, 1 number, and 1 special character.');
    }
    
    // Check if username already exists
    if (checkUsernameExists($input['username'])) {
        throw new Exception('Username already exists');
    }
    
    // Validate student-specific fields
    if ($input['role'] === 'Student') {
        if (empty($input['school_id']) || empty($input['fname']) || empty($input['lname'])) {
            throw new Exception('Student requires School ID, First Name, and Last Name');
        }
    }

    // --- Handle Profile Picture Upload ---
    $profile_picture_path = null;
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
        // We can't use user ID yet, so use a temp unique name
        $new_file_name = 'user_temp_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $file_extension;
        $upload_dir = __DIR__ . '/../../../uploads/avatars/';
        if (!is_dir($upload_dir) && !mkdir($upload_dir, 0777, true)) {
            throw new Exception('Failed to create upload directory.');
        }
        $destination = $upload_dir . $new_file_name;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new Exception('Failed to move uploaded file.');
        }

        $profile_picture_path = 'uploads/avatars/' . $new_file_name;
        // Add the path to the input array to be passed to createUser function
        $input['profile_picture'] = $profile_picture_path;
    }
    
    $result = createUser($input);
    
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