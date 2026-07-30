<?php
require_once '../config.php';

$token = $_GET['token'] ?? '';
$error_message = '';
$success_message = '';
$token_valid = false;

if (empty($token)) {
    $error_message = "No reset token provided. Please use the link from your email.";
} else {
    try {
        // Validate the token
        $stmt = $pdo->prepare("SELECT * FROM password_resets WHERE token = ? AND expires >= ?");
        $stmt->execute([$token, time()]);
        $reset_request = $stmt->fetch();

        if ($reset_request) {
            $token_valid = true;
        } else {
            $error_message = "This password reset link is invalid or has expired. Please request a new one.";
        }
    } catch (PDOException $e) {
        error_log("Token validation error: " . $e->getMessage());
        $error_message = "A database error occurred.";
    }
}

// Handle form submission
if ($token_valid && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($password) || empty($confirm_password)) {
        $error_message = "Please enter and confirm your new password.";
    } elseif ($password !== $confirm_password) {
        $error_message = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error_message = "Password must be at least 6 characters long.";
    } else {
        try {
            $pdo->beginTransaction();

            // Find the user associated with the email
            $email = $reset_request['email'];
            $stmt = $pdo->prepare("SELECT u.UserID FROM guidance_users u WHERE u.Username = ? 
                                   UNION 
                                   SELECT s.StudID FROM student_guidance s WHERE s.PersonalEmail = ?");
            $stmt->execute([$email, $email]);
            $user = $stmt->fetch();

            if ($user) {
                // Update the user's password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $update_stmt = $pdo->prepare("UPDATE guidance_users SET Password = ? WHERE UserID = ?");
                $update_stmt->execute([$hashed_password, $user['UserID']]);

                // Delete the used token
                $delete_stmt = $pdo->prepare("DELETE FROM password_resets WHERE email = ?");
                $delete_stmt->execute([$email]);

                // Log password reset activity
                logActivity('password_reset', 'users', $user['UserID']);

                $pdo->commit();

                $success_message = "Your password has been successfully reset! You will be redirected to the login page shortly.";
                header("refresh:5;url=index.php");
                $token_valid = false; // Hide form after success
            } else {
                throw new Exception("User not found for email " . $email);
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log("Password update error: " . $e->getMessage());
            $error_message = "An error occurred while updating your password. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - ADFC Guidance</title>
    <link rel="stylesheet" href="login_section.css">
</head>
<body>
    <div class="container">
        <header class="header">
            <div class="logo-placeholder">
                <img src="../img/logo.png" alt="Asian Development Foundation College Logo">
            </div>
            <h1>Asian Development Foundation College</h1>
            <h2>Guidance Office Case Management System</h2>
        </header>

        <?php if ($error_message): ?>
            <div class="message-container error" style="opacity: 1; max-height: 100px; transform: scale(1);"><?= htmlspecialchars($error_message) ?></div>
        <?php endif; ?>
        <?php if ($success_message): ?>
            <div class="message-container success" style="opacity: 1; max-height: 100px; transform: scale(1);"><?= htmlspecialchars($success_message) ?></div>
        <?php endif; ?>

        <?php if ($token_valid): ?>
        <div class="form-container" style="display: block;">
            <h3>Reset Your Password</h3>
            <form method="POST">
                <div class="input-group">
                    <label for="password">New Password</label>
                    <input type="password" id="password" name="password" required placeholder="Enter a new strong password">
                </div>
                <div class="input-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required placeholder="Re-enter your new password">
                </div>
                <button type="submit" class="submit-btn">Reset Password</button>
            </form>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>