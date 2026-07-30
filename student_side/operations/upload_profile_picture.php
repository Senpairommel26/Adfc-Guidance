<?php
require_once '../../config.php';
header('Content-Type: application/json');

if (!isLoggedIn() || ($_SESSION['user_role'] ?? '') !== 'Student') {
    echo json_encode(['success' => false, 'message' => 'Authentication required.']);
    exit();
}

$user_id = $_SESSION['user_id'];

require_once '../include/student_functions.php';

$studId = getStudIdByUserId($user_id);
if (!$studId) {
    echo json_encode(['success' => false, 'message' => 'Student record not found. Please contact the front office.']);
    exit();
}

// Ensure student_guidance row exists
try {
    $stmtSG = $pdo->prepare("SELECT StudGuidance_ID FROM student_guidance WHERE StudID = ? LIMIT 1");
    $stmtSG->execute([$studId]);
    if (!$stmtSG->fetch(PDO::FETCH_ASSOC)) {
        $insSG = $pdo->prepare("INSERT INTO student_guidance (StudID) VALUES (?)");
        $insSG->execute([$studId]);
    }
} catch (PDOException $e) {
    error_log('Ensure student_guidance failed (upload): ' . $e->getMessage());
}

// --- Handle the uploaded file ---
if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
    $file = $_FILES['profile_picture'];

    // --- Validate the file type ---
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
    if (!in_array($file['type'], $allowed_types)) {
        echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, and GIF are allowed.']);
        exit();
    }

    // --- Validate the file size (max 2MB) ---
    if ($file['size'] > 2000000) {
        echo json_encode(['success' => false, 'message' => 'File size exceeds the limit of 2MB.']);
        exit();
    }

    // --- Generate a unique file name ---
    $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $new_file_name = uniqid() . '.' . $file_extension;

    // --- Define the upload directory (project_root/uploads/avatars) ---
    // __DIR__ is student_side/operations, so we go up two levels to reach project root
    $upload_dir = __DIR__ . '/../../uploads/avatars/';

    if (!is_dir($upload_dir) && !mkdir($upload_dir, 0777, true)) {
        echo json_encode(['success' => false, 'message' => 'Failed to create upload directory.']);
        exit();
    }

    // --- Move the uploaded file ---
    $destination = $upload_dir . $new_file_name;
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        echo json_encode(['success' => false, 'message' => 'Failed to move uploaded file.']);
        exit();
    }

    // --- Save the file path to the database ---
    // Store relative path from adfc_guidance root: uploads/avatars/
    $profile_picture_path = 'uploads/avatars/' . $new_file_name;

    try {
        $stmt = $pdo->prepare("UPDATE student_guidance SET profile_picture = ? WHERE StudID = ?");
        $stmt->execute([$profile_picture_path, $studId]);

        if ($stmt->rowCount() > 0) {
            // Log the activity
            $log_details = json_encode(['profile_picture' => $profile_picture_path]);
            logActivity('upload_profile_picture', 'student_guidance', $studId, $log_details);
            echo json_encode(['success' => true, 'message' => 'Profile picture uploaded successfully.', 'file_path' => $profile_picture_path]);
        } else {
            // This can happen if the new value is the same as the old one
            echo json_encode(['success' => true, 'message' => 'No changes were made.', 'file_path' => $profile_picture_path]);
        }
    } catch (PDOException $e) {
        // If there is a database error, delete the uploaded file
        if (file_exists($destination)) {
            unlink($destination);
        }

        error_log("Profile picture update failed: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'An error occurred while updating your profile picture.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error.']);
}
?>