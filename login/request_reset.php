<?php
require_once '../config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$email = filter_var($input['email'] ?? '', FILTER_VALIDATE_EMAIL);

if (!$email) {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
    exit;
}

try {
    global $pdo;

    $stmt = $pdo->prepare("SELECT u.UserID, u.Username FROM users u WHERE u.Username = ? OR u.Email = ?");
    $stmt->execute([$email, $email]);
    $user = $stmt->fetch();

    if (!$user) {
        echo json_encode(['success' => true, 'message' => 'If an account with that email exists, a password reset link has been sent.']);
        exit;
    }

    $token = bin2hex(random_bytes(32));
    $expires = time() + 3600; // Token expires in 1 hour

    $stmt = $pdo->prepare("INSERT INTO password_resets (email, token, expires) VALUES (?, ?, ?)");
    $stmt->execute([$email, $token, $expires]);

    $reset_link = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]/adfc_guidance/login/reset_password.php?token=" . $token;

    $response = ['success' => true, 'message' => 'Password reset link generated. Use the link below.', 'reset_link' => $reset_link];
    echo json_encode($response);

} catch (PDOException $e) {
    error_log("Database error during password reset request: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'A database error occurred. Please try again later.']);
} catch (Exception $e) {
    error_log("General error during password reset request: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An unexpected error occurred.']);
}
?>