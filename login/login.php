<?php
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitizeInput($_POST['username']);
    $password = $_POST['password'];
    
    $response = array('success' => false, 'message' => '');
    
    try {
        $pdo = getDB();
        
        // Check if user exists in users table
        $stmt = $pdo->prepare("SELECT UserID, Username, Password, Role, Status FROM users WHERE Username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user) {
            $stored = $user['Password'];
            $authenticated = false;

            if (password_verify($password, $stored)) {
                $authenticated = true;
            } else if ($password === $stored) {
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                try {
                    $up = $pdo->prepare('UPDATE users SET Password = ? WHERE UserID = ?');
                    $up->execute([$newHash, $user['UserID']]);
                } catch (PDOException $e) {
                }
                $authenticated = true;
            }

            if ($authenticated) {
                $status = strtolower((string)($user['Status'] ?? 'active'));
                if ($status !== 'active') {
                    $response['message'] = 'Your account is not active. Please contact the guidance office.';
                    header('Content-Type: application/json');
                    echo json_encode($response);
                    exit();
                }

                $_SESSION['user_id'] = $user['UserID'];
                $_SESSION['username'] = $user['Username'];
                $_SESSION['role'] = $user['Role'];
                $_SESSION['logged_in'] = true;
                
                // Log successful login
                logActivity('login', 'users', $user['UserID']);
                
                $response['success'] = true;
                $response['message'] = 'Login successful! Redirecting...';
                $response['redirect'] = '../dashboard.php';
            } else {
                $response['message'] = 'Invalid password. Please try again.';
            }
        } else {
            $response['message'] = 'Username not found. Please check your credentials.';
        }
        
    } catch (PDOException $e) {
        $response['message'] = 'Database error: ' . $e->getMessage();
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit();
}
?>