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
    error_log('Ensure student_guidance failed: ' . $e->getMessage());
}

$field = $_POST['field'] ?? '';
$value = $_POST['value'] ?? '';

// --- Whitelist of editable fields and their corresponding DB targets ---
// Keys match the `data-field` attributes used by the front-end (student_profile.js)
// target: ['table' => 'student'|'student_guidance'|'users', 'column' => '...']
$allowed_fields = [
    // Student table
    'date_of_birth'   => ['table' => 'student', 'column' => 'DateOfBirth'],
    'sex'             => ['table' => 'student', 'column' => 'Sex'],
    'civil_status'    => ['table' => 'student', 'column' => 'CivilStatus'],
    'religion'        => ['table' => 'student', 'column' => 'Religion'],
    'place_of_birth'  => ['table' => 'student', 'column' => 'PlaceOfBirth'],
    'province'        => ['table' => 'student', 'column' => 'Province'],
    'year_level'      => ['table' => 'student', 'column' => 'YearLvl'],
    'program'         => ['table' => 'student', 'column' => 'Course'],
    'student_phone'   => ['table' => 'student', 'column' => 'PhoneNo'],
    'complete_address'=> ['table' => 'student', 'column' => 'Address'],
    // Student guidance table
    'guardian_phone'  => ['table' => 'student_guidance', 'column' => 'GuardianPhone'],
    'guardian_name'   => ['table' => 'student_guidance', 'column' => 'GuardianName'],
    // Email is stored in users; we also keep student.EmailAddr in sync
    'email'           => ['table' => 'users', 'column' => 'Email'],
];

if (!array_key_exists($field, $allowed_fields)) {
    echo json_encode(['success' => false, 'message' => 'Invalid field specified.']);
    exit();
}

// Special handling for email (users + student)
if ($field === 'email') {
    if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format.']);
        exit();
    }

    try {
        $pdo->beginTransaction();

        $stmtOld = $pdo->prepare("SELECT Email FROM users WHERE UserID = ?");
        $stmtOld->execute([$user_id]);
        $old_value = $stmtOld->fetchColumn();

        $stmtUsers = $pdo->prepare("UPDATE users SET Email = ? WHERE UserID = ?");
        $stmtUsers->execute([$value, $user_id]);

        $stmtStudent = $pdo->prepare("UPDATE student SET EmailAddr = ? WHERE StudID = ?");
        $stmtStudent->execute([$value, $studId]);

        $pdo->commit();

        if ($stmtUsers->rowCount() > 0 || $stmtStudent->rowCount() > 0) {
            $log_details = json_encode([
                'field' => 'Email',
                'old_value' => $old_value,
                'new_value' => $value
            ]);
            logActivity('update_profile', 'users', $user_id, $log_details);
            echo json_encode(['success' => true, 'message' => 'Email updated successfully!']);
        } else {
            echo json_encode(['success' => true, 'message' => 'No changes were made.']);
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log("Email update failed: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'An error occurred while updating your email.']);
    }
    exit();
}

$target = $allowed_fields[$field];
$table = $target['table'];
$column_name = $target['column'];

// Normalize date format for DateOfBirth
if ($field === 'date_of_birth' && !empty($value)) {
    $timestamp = strtotime($value);
    if ($timestamp === false) {
        echo json_encode(['success' => false, 'message' => 'Invalid date format.']);
        exit();
    }
    $value = date('Y-m-d', $timestamp);
}

// --- Get old value for logging ---
try {
    if ($table === 'student') {
        $stmt_old = $pdo->prepare("SELECT {$column_name} FROM student WHERE StudID = ?");
        $stmt_old->execute([$studId]);
    } else {
        $stmt_old = $pdo->prepare("SELECT {$column_name} FROM student_guidance WHERE StudID = ?");
        $stmt_old->execute([$studId]);
    }
    $old_value = $stmt_old->fetchColumn();
} catch (PDOException $e) {
    error_log("Could not fetch old value for logging: " . $e->getMessage());
    $old_value = null;
}

// --- Update the database ---
try {
    $pdo->beginTransaction();

    if ($table === 'student') {
        $stmt = $pdo->prepare("UPDATE student SET {$column_name} = ? WHERE StudID = ?");
        $stmt->execute([$value, $studId]);

        // Keep phone/address mirrored into student_guidance when possible
        if ($field === 'student_phone') {
            try {
                $mirror = $pdo->prepare("UPDATE student_guidance SET StudentPhone = ? WHERE StudID = ?");
                $mirror->execute([$value, $studId]);
            } catch (PDOException $e) {
                error_log('Mirror StudentPhone failed: ' . $e->getMessage());
            }
        }
        if ($field === 'complete_address') {
            try {
                $mirror = $pdo->prepare("UPDATE student_guidance SET CompleteAddress = ? WHERE StudID = ?");
                $mirror->execute([$value, $studId]);
            } catch (PDOException $e) {
                error_log('Mirror CompleteAddress failed: ' . $e->getMessage());
            }
        }

        // Auto-calculate Age if DateOfBirth updated
        if ($field === 'date_of_birth' && !empty($value)) {
            $dob = new DateTime($value);
            $today = new DateTime();
            $age = $today->diff($dob)->y;
            try {
                $ageStmt = $pdo->prepare("UPDATE student SET Age = ? WHERE StudID = ?");
                $ageStmt->execute([$age, $studId]);
            } catch (PDOException $e) {
                error_log("Could not auto-update Age: " . $e->getMessage());
            }
        }
    } else {
        $stmt = $pdo->prepare("UPDATE student_guidance SET {$column_name} = ? WHERE StudID = ?");
        $stmt->execute([$value, $studId]);

        // Mirror guardian name into student.Guardian for consistency
        if ($field === 'guardian_name') {
            try {
                $mirror = $pdo->prepare("UPDATE student SET Guardian = ? WHERE StudID = ?");
                $mirror->execute([$value, $studId]);
            } catch (PDOException $e) {
                error_log('Mirror Guardian failed: ' . $e->getMessage());
            }
        }
    }

    $pdo->commit();

    if ($stmt->rowCount() > 0) {
        $log_details = json_encode([
            'field' => ucwords(str_replace('_', ' ', $field)),
            'old_value' => $old_value,
            'new_value' => $value
        ]);
        logActivity('update_profile', $table, $studId, $log_details);

        $response_data = ['success' => true, 'message' => 'Profile updated successfully!'];
        if ($field === 'date_of_birth') {
            $response_data['new_age'] = calculateAge($value);
        }
        echo json_encode($response_data);
    } else {
        echo json_encode(['success' => true, 'message' => 'No changes were made.']);
    }

} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log("Profile update failed: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred while updating your profile.']);
}
?>