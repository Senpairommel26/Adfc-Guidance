<?php
require_once '../../config.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Authentication required.']);
    exit();
}

$uploader_id = $_SESSION['user_id'];
$target_user_id = $_POST['user_id'] ?? null;

// Security Check: Senior counselors can only change their own picture
if ($uploader_id != $target_user_id) {
    echo json_encode(['success' => false, 'message' => 'You can only update your own profile picture.']);
    exit();
}

// Additional role check
if (($_SESSION['user_role'] ?? '') !== 'Senior Counselor') {
    echo json_encode(['success' => false, 'message' => 'Access denied.']);
    exit();
}

if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
    $file = $_FILES['profile_picture'];

    // --- Validate file type and size ---
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
    if (!in_array($file['type'], $allowed_types)) {
        echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, and GIF are allowed.']);
        exit();
    }
    if ($file['size'] > 2000000) { // 2MB
        echo json_encode(['success' => false, 'message' => 'File size exceeds the 2MB limit.']);
        exit();
    }

    // --- Generate a unique file name and define path ---
    $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $new_file_name = 'user_' . $target_user_id . '_' . time() . '.' . $file_extension;
    $upload_dir = __DIR__ . '/../../../uploads/avatars/';
    if (!is_dir($upload_dir) && !mkdir($upload_dir, 0777, true)) {
        echo json_encode(['success' => false, 'message' => 'Failed to create upload directory.']);
        exit();
    }
    $destination = $upload_dir . $new_file_name;

    // --- Move the uploaded file ---
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        echo json_encode(['success' => false, 'message' => 'Failed to move uploaded file.']);
        exit();
    }

    // --- Save the file path to the database ---
    $profile_picture_path = 'uploads/avatars/' . $new_file_name;

    try {
        // Optional: Delete old picture from server
        $stmt_old = $pdo->prepare("SELECT profile_picture FROM staff_profiles WHERE UserID = ?");
        $stmt_old->execute([$target_user_id]);
        $old_pic = $stmt_old->fetchColumn();
        if ($old_pic && file_exists(__DIR__ . '/../../../' . $old_pic)) {
            unlink(__DIR__ . '/../../../' . $old_pic);
        }

        // Update database in staff_profiles table
        $stmt = $pdo->prepare("UPDATE staff_profiles SET profile_picture = ? WHERE UserID = ?");
        $stmt->execute([$profile_picture_path, $target_user_id]);

        // Log activity if function exists
        if (function_exists('logActivity')) {
            logActivity('upload_profile_picture', 'guidance_users', $target_user_id);
        }

        echo json_encode(['success' => true, 'message' => 'Profile picture updated successfully.', 'new_path' => $profile_picture_path]);

    } catch (PDOException $e) {
        // If DB error, delete the newly uploaded file
        if (file_exists($destination)) {
            unlink($destination);
        }
        error_log("User profile picture update failed: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'A database error occurred.']);
    }
} else {
    $error_code = $_FILES['profile_picture']['error'] ?? 'unknown';
    echo json_encode(['success' => false, 'message' => 'No file uploaded or an upload error occurred. Code: ' . $error_code]);
}
?>
