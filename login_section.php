<?php
require_once 'config.php';


if (isset($_SESSION['UserID']) && isset($_SESSION['Role'])) {
    switch ($_SESSION['Role']) {
        case 'admin':
            header("Location: admin_side/admin_dashboard/index.php");
            exit();
        case 'Senior Counselor':
            header("Location: senior_side/senior_dashboard/index.php");
            exit();
        case 'General Counselor':
        case 'Counselor': // legacy label
            header("Location: gencounselor_side/gencounselor_dashboard/index.php");
            exit();
        default:
            header("Location: student_side/index.php");
            exit();
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $username = sanitizeInput($_POST['username']);
    $password = $_POST['password'];
    
    try {
        // Check if user exists in users table (new simplified schema)
        $stmt = $pdo->prepare("SELECT UserID, Username, Password, Role FROM users WHERE Username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        // Debug: Log the fetched user data
        if ($user) {
            error_log("Login attempt for user: " . $user['Username'] . " | Role: " . $user['Role']);
        } else {
            error_log("Login failed: User not found - " . $username);
        }
        
        // Check password - support both hashed and plain text (for migration)
        $passwordValid = false;
        if ($user) {
            if (password_verify($password, $user['Password'])) {
                // Already hashed password
                $passwordValid = true;
            } elseif ($password === $user['Password']) {
                // Plain text password - upgrade to hash
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $updateStmt = $pdo->prepare("UPDATE users SET Password = ? WHERE UserID = ?");
                $updateStmt->execute([$hashedPassword, $user['UserID']]);
                $passwordValid = true;
                error_log("Password upgraded to hash for user: " . $user['Username']);
            }
        }
        
        if ($user && $passwordValid) {
            // Login successful
            $_SESSION['UserID'] = $user['UserID'];
            $_SESSION['Username'] = $user['Username'];
            $_SESSION['Role'] = $user['Role'];

            // Also set lowercase keys used by isLoggedIn() and admin pages
            $_SESSION['user_id'] = $user['UserID'];
            $_SESSION['username'] = $user['Username'];
            $_SESSION['user_role'] = $user['Role'];
            
            // Log the login activity
            logActivity('login', 'guidance_users', $user['UserID']);

            // Ensure Student accounts have a linked student + student_guidance record
            $roleLower = strtolower($user['Role'] ?? '');
            if ($roleLower === 'student') {
                try {
                    $pdo->beginTransaction();

                    // Find student by SchoolID = Username (student table should already exist from registration)
                    // Handle g-prefix: strip it if present
                    $studId = null;
                    $cleanUsername = (strpos($user['Username'], 'g-') === 0) ? substr($user['Username'], 2) : $user['Username'];
                    
                    $stmtSchool = $pdo->prepare("SELECT StudID FROM student WHERE SchoolID = ? LIMIT 1");
                    $stmtSchool->execute([$cleanUsername]);
                    $rowSchool = $stmtSchool->fetch(PDO::FETCH_ASSOC);
                    if ($rowSchool && !empty($rowSchool['StudID'])) {
                        $studId = (int)$rowSchool['StudID'];
                        
                        // Ensure student_guidance row exists (should have been created during registration)
                        $stmtSG = $pdo->prepare("SELECT StudGuidance_ID FROM student_guidance WHERE StudID = ? LIMIT 1");
                        $stmtSG->execute([$studId]);
                        $rowSG = $stmtSG->fetch(PDO::FETCH_ASSOC);
                        if (!$rowSG) {
                            // Create student_guidance if somehow missing
                            $insSG = $pdo->prepare("INSERT INTO student_guidance (StudID) VALUES (?)");
                            $insSG->execute([$studId]);
                        }
                    }
                    // Note: Do not auto-create student records during login
                    // Students must register first with a valid SchoolID from the student table

                    $pdo->commit();
                } catch (Exception $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    error_log('Student auto-provisioning error: ' . $e->getMessage());
                }
            }
            
            // Redirect based on role (case-insensitive)
            $roleUpper = strtoupper(trim($user['Role']));
            switch ($roleUpper) {
                case 'ADMIN':
                    header("Location: admin_side/admin_dashboard/index.php");
                    exit();
                case 'SENIOR COUNSELOR':
                    header("Location: senior_side/senior_dashboard/index.php");
                    exit();
                case 'GENERAL COUNSELOR':
                case 'COUNSELOR': // legacy label
                    header("Location: gencounselor_side/gencounselor_dashboard/index.php");
                    exit();
                case 'STUDENT':
                    header("Location: student_side/index.php");
                    exit();
                default:
                    header("Location: student_side/index.php");
                    exit();
            }
        } else {
            $error_message = "Invalid username or password.";
        }
    } catch (PDOException $e) {
        error_log("Login error: " . $e->getMessage());
        $error_message = "System error. Please try again later.";
    }
}

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register') {
    $first_name = sanitizeInput($_POST['first_name'] ?? '');
    $last_name = sanitizeInput($_POST['last_name'] ?? '');
    $school_id = sanitizeInput($_POST['school_id'] ?? ''); // ID number
    $email = sanitizeInput($_POST['email'] ?? '');
    $username = sanitizeInput($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm-password'] ?? '';
    $student_type = sanitizeInput($_POST['student_type'] ?? 'Regular');
    $name_ext = sanitizeInput($_POST['name_ext'] ?? '');

    // Basic validation
    if (empty($first_name) || empty($last_name) || empty($school_id) || empty($username) || empty($email)) {
        $error_message = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Invalid email format.";
    } elseif ($password !== $confirm_password) {
        $error_message = "Passwords do not match.";
    } elseif (!isStrongPassword($password)) {
        $error_message = "Password must be at least 8 characters with at least 1 uppercase letter, 1 number, and 1 special character.";
    } else {
        try {
            // Check if username already exists in users table
            $checkUserStmt = $pdo->prepare("SELECT UserID FROM users WHERE Username = ?");
            $checkUserStmt->execute([$username]);
            $existingUser = $checkUserStmt->fetch();

            // Check if SchoolID already exists in student table
            $checkStudentStmt = $pdo->prepare("SELECT StudID FROM student WHERE SchoolID = ?");
            $checkStudentStmt->execute([$school_id]);
            $existingStudent = $checkStudentStmt->fetch();

            if ($existingUser) {
                $error_message = "Username already exists.";
            } elseif ($existingStudent) {
                $error_message = "ID number is already registered.";
            } else {
                // Insert new user (simplified users table - only Username, Password, Role)
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $insertUserStmt = $pdo->prepare("INSERT INTO users (Username, Password, Role) VALUES (?, ?, 'student')");
                $insertUserStmt->execute([$username, $hashedPassword]);

                $newUserId = $pdo->lastInsertId();

                // Insert student profile (NO UserID field in new schema)
                $allowedTypes = ['Regular', 'Irregular'];
                $typeToInsert = in_array($student_type, $allowedTypes) ? $student_type : 'Regular';

                $insertStudentStmt = $pdo->prepare("INSERT INTO student (StudType, SchoolID, FName, LName, ExtName, EmailAddr) VALUES (?, ?, ?, ?, ?, ?)");
                $insertStudentStmt->execute([
                    $typeToInsert,
                    $school_id,
                    $first_name,
                    $last_name,
                    $name_ext,
                    $email
                ]);

                $studId = $pdo->lastInsertId();

                // Create student_guidance record
                $insertGuidanceStmt = $pdo->prepare("INSERT INTO student_guidance (StudID, PersonalEmail) VALUES (?, ?)");
                $insertGuidanceStmt->execute([$studId, $email]);

                $success_message = "Registration successful! You can now log in.";
            }
        } catch (PDOException $e) {
            error_log("Registration error: " . $e->getMessage());
            $error_message = "System error. Please try again later.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ADFC Guidance System - Login/Register</title>
    <link rel="stylesheet" href="login/login_section.css">
    <link rel="stylesheet" href="assets/css/autosuggest.css"> <!-- Added autosuggest.css -->
</head>
<body>
    <div class="container">
        <header class="header" style="display: flex; align-items: center; gap: 18px;">
            <div class="logo-placeholder">
                <img src="img/logo.png" alt="Asian Development Foundation College Logo">
            </div>
            <div style="flex: 1;">
                <h1 style="margin-bottom: 2px;">Asian Development Foundation College</h1>
                <h2 style="font-size: 1.1em; color: #6b7280;">Guidance Office Case Management System</h2>
            </div>
        </header>

        <!-- Display Messages (Moved to Modal) -->


        <div class="form-switcher">
            <button id="show-login-btn" class="active">Login</button>
            <button id="show-register-btn">Register</button>
        </div>

        <!-- Login Form -->
        <div id="login-form-container" class="form-container">
            <form id="login-form" method="POST">
                <input type="hidden" name="action" value="login">
                <h3>System Login</h3>
                <div class="input-group">
                    <label for="login-username">Username or ID</label>
                    <input type="text" id="login-username" name="username" required placeholder="Enter your ID or Username" value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>">
                </div>
                <div class="input-group">
                    <label for="login-password">Password</label>
                    <input type="password" id="login-password" name="password" required placeholder="Enter your password" autocomplete="current-password">
                </div>
                <div class="forgot-password">
                    <a href="#" id="forgot-password-link">Forgot Password?</a>
                </div>
                <button type="submit" class="submit-btn">Login to System</button>
                <div style="margin-top: 10px; text-align: center;">
                    <a href="index.php" style="color: #2563eb; font-size: 0.95em; text-decoration: none; background: none; border: none; padding: 0; font-weight: 500; cursor: pointer;">Back to Landing Page</a>
                </div>
            </form>
        </div>

        <!-- Register Form -->
        <div id="register-form-container" class="form-container hidden">
            <form id="register-form" method="POST">
                <input type="hidden" name="action" value="register">
                <h3>New User Registration</h3>
                <div class="input-group">
                    <label for="register-school-id">Student ID Number</label>
                    <div style="position:relative;">
                        <input type="text" id="register-school-id" name="school_id" required placeholder="Your official ID number" autocomplete="off" value="<?= isset($_POST['school_id']) ? htmlspecialchars($_POST['school_id']) : '' ?>">
                        <div id="register-id-suggest-dropdown" class="search-dropdown" style="display:none;"></div>
                    </div>
                </div>
                <div class="input-group">
                    <label for="register-first-name">First Name</label>
                    <input type="text" id="register-first-name" name="first_name" required placeholder="e.g., Juan" value="<?= isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : '' ?>">
                </div>
                <div class="input-group">
                    <label for="register-last-name">Last Name</label>
                    <input type="text" id="register-last-name" name="last_name" required placeholder="e.g., Dela Cruz" value="<?= isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : '' ?>">
                </div>
                <div class="input-group">
                    <label for="register-student-type">Student Type</label>
                    <select id="register-student-type" name="student_type" required>
                        <option value="Regular" <?= (isset($_POST['student_type']) && $_POST['student_type'] === 'Regular') ? 'selected' : '' ?>>Regular</option>
                        <option value="Irregular" <?= (isset($_POST['student_type']) && $_POST['student_type'] === 'Irregular') ? 'selected' : '' ?>>Irregular</option>
                    </select>
                </div>
                <div class="input-group">
                    <label for="register-name-ext">Name Extension</label>
                    <select id="register-name-ext" name="name_ext">
                        <option value="" <?= (isset($_POST['name_ext']) && $_POST['name_ext'] === '') ? 'selected' : 'selected' ?>>None</option>
                        <option value="Jr." <?= (isset($_POST['name_ext']) && $_POST['name_ext'] === 'Jr.') ? 'selected' : '' ?>>Jr.</option>
                        <option value="Sr." <?= (isset($_POST['name_ext']) && $_POST['name_ext'] === 'Sr.') ? 'selected' : '' ?>>Sr.</option>
                        <option value="I" <?= (isset($_POST['name_ext']) && $_POST['name_ext'] === 'I') ? 'selected' : '' ?>>I</option>
                        <option value="II" <?= (isset($_POST['name_ext']) && $_POST['name_ext'] === 'II') ? 'selected' : '' ?>>II</option>
                        <option value="III" <?= (isset($_POST['name_ext']) && $_POST['name_ext'] === 'III') ? 'selected' : '' ?>>III</option>
                        <option value="IV" <?= (isset($_POST['name_ext']) && $_POST['name_ext'] === 'IV') ? 'selected' : '' ?>>IV</option>
                        <option value="V" <?= (isset($_POST['name_ext']) && $_POST['name_ext'] === 'V') ? 'selected' : '' ?>>V</option>
                    </select>
                </div>
                <div class="input-group">
                    <label for="register-year-level">Year Level</label>
                    <select id="register-year-level" name="year_level" required>
                        <option value="">Select Year Level</option>
                        <option value="1st Year" <?= (isset($_POST['year_level']) && $_POST['year_level'] === '1st Year') ? 'selected' : '' ?>>1st Year</option>
                        <option value="2nd Year" <?= (isset($_POST['year_level']) && $_POST['year_level'] === '2nd Year') ? 'selected' : '' ?>>2nd Year</option>
                        <option value="3rd Year" <?= (isset($_POST['year_level']) && $_POST['year_level'] === '3rd Year') ? 'selected' : '' ?>>3rd Year</option>
                        <option value="4th Year" <?= (isset($_POST['year_level']) && $_POST['year_level'] === '4th Year') ? 'selected' : '' ?>>4th Year</option>
                        <option value="5th Year" <?= (isset($_POST['year_level']) && $_POST['year_level'] === '5th Year') ? 'selected' : '' ?>>5th Year</option>
                        <option value="Graduate Student" <?= (isset($_POST['year_level']) && $_POST['year_level'] === 'Graduate Student') ? 'selected' : '' ?>>Graduate Student</option>
                    </select>
                </div>
                <div class="input-group">
                    <label for="register-program">Course/Program</label>
                    <select id="register-program" name="program" required>
                        <option value="">Select Course/Program</option>
                        <optgroup label="Undergraduate Programs">
                            <option value="BS Computer Science" <?= (isset($_POST['program']) && $_POST['program'] === 'BS Computer Science') ? 'selected' : '' ?>>BS Computer Science</option>
                            <option value="BS Information Technology" <?= (isset($_POST['program']) && $_POST['program'] === 'BS Information Technology') ? 'selected' : '' ?>>BS Information Technology</option>
                            <option value="BS Business Administration" <?= (isset($_POST['program']) && $_POST['program'] === 'BS Business Administration') ? 'selected' : '' ?>>BS Business Administration</option>
                            <option value="BS Psychology" <?= (isset($_POST['program']) && $_POST['program'] === 'BS Psychology') ? 'selected' : '' ?>>BS Psychology</option>
                            <option value="BS Education" <?= (isset($_POST['program']) && $_POST['program'] === 'BS Education') ? 'selected' : '' ?>>BS Education</option>
                            <option value="BS Engineering" <?= (isset($_POST['program']) && $_POST['program'] === 'BS Engineering') ? 'selected' : '' ?>>BS Engineering</option>
                            <option value="BS Nursing" <?= (isset($_POST['program']) && $_POST['program'] === 'BS Nursing') ? 'selected' : '' ?>>BS Nursing</option>
                            <option value="AB Communication" <?= (isset($_POST['program']) && $_POST['program'] === 'AB Communication') ? 'selected' : '' ?>>AB Communication</option>
                        </optgroup>
                        <optgroup label="Graduate Programs">
                            <option value="MS Computer Science" <?= (isset($_POST['program']) && $_POST['program'] === 'MS Computer Science') ? 'selected' : '' ?>>MS Computer Science</option>
                            <option value="MBA" <?= (isset($_POST['program']) && $_POST['program'] === 'MBA') ? 'selected' : '' ?>>Master of Business Administration</option>
                            <option value="MA Education" <?= (isset($_POST['program']) && $_POST['program'] === 'MA Education') ? 'selected' : '' ?>>MA Education</option>
                            <option value="PhD in Psychology" <?= (isset($_POST['program']) && $_POST['program'] === 'PhD in Psychology') ? 'selected' : '' ?>>PhD in Psychology</option>
                        </optgroup>
                    </select>
                </div>
                <div class="input-group">
                    <label for="register-email">Email Address</label>
                    <input type="email" id="register-email" name="email" required placeholder="e.g., juan@example.com" value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
                </div>
                <div class="input-group">
                    <label for="register-username">Username</label>
                    <input type="text" id="register-username" name="username" required placeholder="Choose a username" value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>">
                </div>
                <div class="input-group">
                    <label for="register-password">New Password</label>
                    <input type="password" id="register-password" name="password" required placeholder="Min 8 chars, 1 uppercase, 1 number, 1 special char" title="Password must be at least 8 characters with uppercase, number, and special character" autocomplete="new-password">
                </div>
                <div class="input-group">
                    <label for="register-confirm-password">Confirm Password</label>
                    <input type="password" id="register-confirm-password" name="confirm-password" required placeholder="Re-enter your password" autocomplete="new-password">
                </div>
                <div style="display:flex; gap:8px; align-items:center;">
                    <button type="submit" class="submit-btn">Register Account</button>
                    <button type="button" id="register-clear-btn" class="btn-secondary">Clear</button>
                </div>
                <div style="text-align:center; margin-top:12px;">
                    <a href="#" id="back-to-login-link" style="color: var(--secondary-blue); text-decoration: none; font-size: 0.9em; cursor: pointer;">Back to Login</a>
                </div>
            </form>
        </div>

        <!-- Forgot Password Modal -->
        <div id="forgot-password-modal" class="modal hidden">
            <div class="modal-content">
                <span class="close-btn">&times;</span>
                <h3>Reset Password</h3>
                <p>Enter your registered email address to receive a password reset link.</p>
                <div class="input-group">
                    <label for="reset-email">Email Address</label>
                    <input type="email" id="reset-email" required placeholder="Enter your email">
                </div>
                <button type="button" id="reset-password-btn" class="submit-btn">Send Reset Link</button>
            </div>
        </div>

        <!-- Notification Modal -->
        <div id="notification-modal" class="modal hidden">
            <div class="modal-content">
                <span class="close-btn">&times;</span>
                <h3 id="notification-title">Notification</h3>
                <p id="notification-message"></p>
                <button type="button" class="submit-btn" id="notification-ok-btn">OK</button>
            </div>
        </div>

    </div>

    <?php if (isset($error_message) || isset($success_message)): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('notification-modal');
            const title = document.getElementById('notification-title');
            const message = document.getElementById('notification-message');
            const closeBtn = modal.querySelector('.close-btn');
            const okBtn = document.getElementById('notification-ok-btn');

            <?php if (isset($error_message)): ?>
                title.textContent = "Error";
                title.style.color = "#dc3545"; // Red color for error
                title.style.borderColor = "#dc3545";
                message.textContent = <?= json_encode($error_message) ?>;
            <?php elseif (isset($success_message)): ?>
                title.textContent = "Success";
                title.style.color = "#28a745"; // Green color for success
                title.style.borderColor = "#28a745";
                message.textContent = <?= json_encode($success_message) ?>;
            <?php endif; ?>

            modal.classList.remove('hidden');

            function closeModal() {
                modal.classList.add('hidden');
            }

            closeBtn.addEventListener('click', closeModal);
            okBtn.addEventListener('click', closeModal);
            window.addEventListener('click', function(event) {
                if (event.target == modal) {
                    closeModal();
                }
            });
        });
    </script>
    <?php endif; ?>

    <script src="login/script.js"></script>
</body>
</html>
