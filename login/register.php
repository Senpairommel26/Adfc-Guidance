<?php
// Prevent any output before JSON response
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Clear any output buffer and set JSON header
    ob_clean();
    header('Content-Type: application/json');
    
    if (!getGuidanceSettingBool('allow_registration', true)) {
        echo json_encode(['success' => false, 'message' => 'Registration is currently disabled.']);
        exit();
    }

    // Normalize input from both registration forms
    $firstName = sanitizeInput($_POST['first_name'] ?? '');
    $lastName = sanitizeInput($_POST['last_name'] ?? '');
    $name = trim(($firstName ? $firstName : '') . ' ' . ($lastName ? $lastName : '')) ?: sanitizeInput($_POST['name'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $student_id = sanitizeInput($_POST['student_id'] ?? $_POST['school_id'] ?? '');
    // Username = SchoolID for login (no extra database columns needed)
    $username = $student_id;
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? $_POST['confirm-password'] ?? '';
    
    $name_ext = sanitizeInput($_POST['name_ext'] ?? '');
    $student_type = sanitizeInput($_POST['student_type'] ?? 'Regular');
    $year_level = sanitizeInput($_POST['year_level'] ?? '');
    $program = sanitizeInput($_POST['program'] ?? '');
    
    $response = array('success' => false, 'message' => '');

    if (empty($name) || empty($student_id) || empty($username)) {
        $response['message'] = 'All fields are required.';
        echo json_encode($response);
        exit();
    } else {
        try {
            $pdo = getDB();

            // FIRST: Check if student record exists in student table (created by enrollment system)
            $stmtStudent = $pdo->prepare("
                SELECT StudID, SchoolID, FName, LName, MName, ExtName, Age, DateOfBirth, 
                       PlaceOfBirth, Province, Sex, CivilStatus, Religion, Nationality, 
                       PhoneNo, EmailAddr, FathersName, MothersMName, Course, YearLvl, 
                       Address, Guardian
                FROM student 
                WHERE SchoolID = ? 
                LIMIT 1
            ");
            $stmtStudent->execute([$student_id]);
            $studentRow = $stmtStudent->fetch(PDO::FETCH_ASSOC);
            
            if (!$studentRow || empty($studentRow['StudID'])) {
                $response['message'] = 'Student ID not found in enrollment records. Please verify your Student ID or contact the registrar office.';
                echo json_encode($response);
                exit();
            }

            $studId = $studentRow['StudID'];

            // Linking logic: if a user with this SchoolID already exists, link instead of creating a g- account
            $linkingUserId = null;
            $existingGUser = null;

            $stmt = $pdo->prepare("SELECT UserID, Role, Status, Email FROM users WHERE Username = ?");
            $stmt->execute([$username]);
            $existing_user = $stmt->fetch(PDO::FETCH_ASSOC);

            // Also check if a g- variant already exists to avoid duplicate registrations
            $gUsername = 'g-' . $student_id;
            $checkGPrefixed = $pdo->prepare("SELECT UserID FROM users WHERE Username = ?");
            $checkGPrefixed->execute([$gUsername]);
            $existingGUser = $checkGPrefixed->fetch(PDO::FETCH_ASSOC);

            if ($existing_user) {
                // Link to the existing user record and update to Student role
                $linkingUserId = (int)$existing_user['UserID'];
                $username = $existing_user['Username'];
            } elseif ($existingGUser) {
                // A g- prefixed account already exists for this student
                $response['message'] = 'You are already registered in the Guidance System. Please login with your existing credentials.';
                echo json_encode($response);
                exit();
            }

            // Check if email already exists
            if (!empty($email)) {
                if ($linkingUserId) {
                    // When linking: check if email is used by OTHER accounts
                    $stmt = $pdo->prepare("SELECT UserID FROM users WHERE Email = ? AND UserID != ?");
                    $stmt->execute([$email, $linkingUserId]);
                    if ($stmt->fetch()) {
                        $response['message'] = 'This email address is already registered to another account. Please use a different email.';
                        echo json_encode($response);
                        exit();
                    }
                } else {
                    // New account: check if email exists anywhere
                    $stmt = $pdo->prepare("SELECT UserID FROM users WHERE Email = ?");
                    $stmt->execute([$email]);
                    if ($stmt->fetch()) {
                        $response['message'] = 'This email address is already registered. Please use a different email or login with your existing account.';
                        echo json_encode($response);
                        exit();
                    }
                }
            }
            
            // Validate password requirements based on linking vs new account
            if (!$linkingUserId) {
                // New account creation: enforce password requirements
                if (empty($password)) {
                    $response['message'] = 'Password is required.';
                    echo json_encode($response);
                    exit();
                }
                if ($password !== $confirm_password) {
                    $response['message'] = 'Passwords do not match.';
                    echo json_encode($response);
                    exit();
                }
                if (getGuidanceSettingBool('password_policy', true) && !isStrongPassword($password)) {
                    $response['message'] = 'Password must be at least 8 characters with at least 1 uppercase letter, 1 number, and 1 special character.';
                    echo json_encode($response);
                    exit();
                }
            }
            // For linking: password is ignored, existing password is kept
            
            // Always set role as 'Student' for registration
            $role = 'Student';
            // Student type (Regular/Irregular)
            $allowedTypes = ['Regular', 'Irregular'];
            if (!in_array($student_type, $allowedTypes)) {
                $student_type = 'Regular';
            }
            $requireApproval = getGuidanceSettingBool('require_approval', false);
            $status = $requireApproval ? 'Inactive' : 'Active';

            $fullname = trim(($firstName ? $firstName : '') . ' ' . ($lastName ? $lastName : '')) ?: null;

            if ($linkingUserId) {
                // Update existing user and ensure supporting records exist (keep existing password)
                $stmt = $pdo->prepare("UPDATE users SET FirstName = ?, LastName = ?, fullname = ?, Role = ?, Status = ?, Email = ? WHERE UserID = ?");
                $stmt->execute([$firstName ?: null, $lastName ?: null, $fullname, $role, $status, $email ?: null, $linkingUserId]);

                $user_id = $linkingUserId;

                // Ensure guidance_users row exists
                $guidanceCheck = $pdo->prepare("SELECT 1 FROM guidance_users WHERE UserID = ? LIMIT 1");
                $guidanceCheck->execute([$user_id]);
                if (!$guidanceCheck->fetchColumn()) {
                    $insertGuidanceUser = $pdo->prepare("INSERT INTO guidance_users (UserID) VALUES (?)");
                    $insertGuidanceUser->execute([$user_id]);
                }

                // Ensure student_guidance record exists
                $sgCheck = $pdo->prepare("SELECT 1 FROM student_guidance WHERE StudID = ? LIMIT 1");
                $sgCheck->execute([$studId]);
                if (!$sgCheck->fetchColumn()) {
                    $insertGuidance = $pdo->prepare("
                        INSERT INTO student_guidance (
                            StudID, PersonalEmail, StudentPhone, GuardianPhone, 
                            GuardianName, CompleteAddress
                        ) VALUES (?, ?, ?, ?, ?, ?)
                    ");
                    $insertGuidance->execute([
                        $studId,
                        $studentRow['EmailAddr'] ?: $email,
                        $studentRow['PhoneNo'],
                        null, // GuardianPhone - to be filled by student
                        $studentRow['Guardian'],
                        $studentRow['Address']
                    ]);
                }

                logActivity('user_registration_linked', 'users', $user_id);

                $response['success'] = true;
                $response['message'] = $requireApproval
                    ? 'Account linked. Please wait for admin approval.'
                    : 'Account linked. You can now login.';
            } else {
                // Insert new user into users table
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (Username, FirstName, LastName, fullname, Password, Role, Status, Email) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$username, $firstName ?: null, $lastName ?: null, $fullname, $hashed, $role, $status, $email ?: null]);

                if ($stmt->rowCount() > 0) {
                    $user_id = $pdo->lastInsertId();
                    // Insert into guidance_users with UserID
                    $stmt = $pdo->prepare("INSERT INTO guidance_users (UserID) VALUES (?)");
                    $stmt->execute([$user_id]);

                    // Create student_guidance record
                    $insertGuidance = $pdo->prepare("
                        INSERT INTO student_guidance (
                            StudID, PersonalEmail, StudentPhone, GuardianPhone, 
                            GuardianName, CompleteAddress
                        ) VALUES (?, ?, ?, ?, ?, ?)
                    ");
                    $insertGuidance->execute([
                        $studId,
                        $studentRow['EmailAddr'] ?: $email,
                        $studentRow['PhoneNo'],
                        null, // GuardianPhone - to be filled by student
                        $studentRow['Guardian'],
                        $studentRow['Address']
                    ]);

                    // Log registration activity
                    logActivity('user_registration', 'users', $user_id);

                    $response['success'] = true;
                    $response['message'] = $requireApproval
                        ? 'Registration submitted. Please wait for admin approval.'
                        : 'Registration successful! You can now login.';
                } else {
                    $response['message'] = 'Registration failed. Please try again.';
                }
            }
            
        } catch (PDOException $e) {
            $response['message'] = 'Registration error: ' . $e->getMessage();
            // For debugging only
            error_log("Registration error: " . $e->getMessage());
        } catch (Exception $e) {
            $response['message'] = 'Unexpected error: ' . $e->getMessage();
            error_log("Registration unexpected error: " . $e->getMessage());
        }
    }
    
    echo json_encode($response);
    exit();
}
?>