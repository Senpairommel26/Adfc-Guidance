<?php
require_once '../config.php';

// Check if user is logged in and is a student
if (!isLoggedIn() || ($_SESSION['user_role'] ?? '') !== 'Student') {
    header('Location: ../login_section.php');
    exit();
}

$student_id = $_SESSION['user_id'];

require_once 'include/student_functions.php';

$student_profile = getStudentProfile($student_id);
$student_cases = getStudentCases($student_id);
$activity_logs = getStudentActivityLogs($student_id, 5);

// Debug: Log what fields we have
error_log("Student Profile Debug for UserID $student_id:");
if ($student_profile) {
    error_log("CompleteAddress: " . ($student_profile['CompleteAddress'] ?? 'NULL'));
    error_log("StudentPhone: " . ($student_profile['StudentPhone'] ?? 'NULL'));
    error_log("GuardianName: " . ($student_profile['GuardianName'] ?? 'NULL'));
    error_log("GuardianPhone: " . ($student_profile['GuardianPhone'] ?? 'NULL'));
    error_log("Course: " . ($student_profile['Course'] ?? 'NULL'));
    error_log("YearLvl: " . ($student_profile['YearLvl'] ?? 'NULL'));
}

if (!$student_profile) {
    // Debug: Show more helpful error
    global $pdo;
    try {
        $debugStmt = $pdo->prepare("SELECT UserID, Username, Role FROM users WHERE UserID = ?");
        $debugStmt->execute([$student_id]);
        $userInfo = $debugStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($userInfo) {
            // Handle g-prefix: strip it if present
            $cleanUsername = (strpos($userInfo['Username'], 'g-') === 0) ? substr($userInfo['Username'], 2) : $userInfo['Username'];
            $checkStudent = $pdo->prepare("SELECT StudID, SchoolID FROM student WHERE SchoolID = ?");
            $checkStudent->execute([$cleanUsername]);
            $studentInfo = $checkStudent->fetch(PDO::FETCH_ASSOC);
            
            $debugMsg = "Student profile not found.<br><br>";
            $debugMsg .= "Debug Info:<br>";
            $debugMsg .= "- User ID: " . htmlspecialchars($userInfo['UserID']) . "<br>";
            $debugMsg .= "- Username: " . htmlspecialchars($userInfo['Username']) . "<br>";
            $debugMsg .= "- Role: " . htmlspecialchars($userInfo['Role']) . "<br>";
            
            if ($studentInfo) {
                $debugMsg .= "- Student Record Found: StudID=" . htmlspecialchars($studentInfo['StudID']) . ", SchoolID=" . htmlspecialchars($studentInfo['SchoolID']) . "<br>";
                
                $checkGuidance = $pdo->prepare("SELECT StudGuidance_ID FROM student_guidance WHERE StudID = ?");
                $checkGuidance->execute([$studentInfo['StudID']]);
                $guidanceInfo = $checkGuidance->fetch(PDO::FETCH_ASSOC);
                
                if ($guidanceInfo) {
                    $debugMsg .= "- Student Guidance Record Found: StudGuidance_ID=" . htmlspecialchars($guidanceInfo['StudGuidance_ID']) . "<br>";
                } else {
                    $debugMsg .= "- <strong>ERROR: No student_guidance record found for this student.</strong><br>";
                    $debugMsg .= "- Please contact the guidance office or try re-registering.<br>";
                }
            } else {
                $debugMsg .= "- <strong>ERROR: No student record found with SchoolID matching username.</strong><br>";
                $debugMsg .= "- Your username must match an existing SchoolID in the student table.<br>";
            }
            
            die($debugMsg);
        }
    } catch (Exception $e) {
        error_log("Debug error: " . $e->getMessage());
    }
    die("Student profile not found. Please contact the guidance office.");
}

function getProfileDisplayValue(array $profile, string $fieldKey): string {
    switch ($fieldKey) {
        case 'program':
            return trim((string)($profile['Course'] ?? $profile['Program'] ?? ''));
        case 'year_level':
            return trim((string)($profile['YearLvl'] ?? $profile['YearLevel'] ?? ''));
        case 'email':
            return trim((string)($profile['PersonalEmail'] ?? $profile['Email'] ?? ($profile['email'] ?? $profile['EmailAddr'] ?? '')));
        case 'student_phone':
            return trim((string)($profile['StudentPhone'] ?? $profile['ContactNumber'] ?? $profile['student_phone'] ?? $profile['PhoneNo'] ?? ''));
        case 'guardian_name':
            return trim((string)($profile['GuardianName'] ?? $profile['Guardian'] ?? ''));
        case 'guardian_phone':
            return trim((string)($profile['GuardianPhone'] ?? $profile['guardian_phone'] ?? ''));
        case 'complete_address':
            return trim((string)($profile['CompleteAddress'] ?? $profile['Address'] ?? ''));
        case 'date_of_birth':
            return trim((string)($profile['DateOfBirth'] ?? ''));
        case 'sex':
            return trim((string)($profile['Sex'] ?? ''));
        case 'place_of_birth':
            return trim((string)($profile['PlaceOfBirth'] ?? ''));
        case 'province':
            return trim((string)($profile['Province'] ?? ''));
        case 'civil_status':
            return trim((string)($profile['CivilStatus'] ?? ''));
        case 'religion':
            return trim((string)($profile['Religion'] ?? ''));
        default:
            return trim((string)($profile[$fieldKey] ?? ''));
    }
}

function isMissingProfileField(array $profile, string $fieldKey): bool {
    $value = getProfileDisplayValue($profile, $fieldKey);
    if ($fieldKey === 'date_of_birth') {
        return $value === '' || $value === '0000-00-00';
    }
    return $value === '';
}

function formatFieldLabel(string $fieldKey): string {
    $labels = [
        'date_of_birth' => 'Date of Birth',
        'sex' => 'Sex',
        'place_of_birth' => 'Place of Birth',
        'province' => 'Province/City',
        'civil_status' => 'Civil Status',
        'religion' => 'Religion',
        'complete_address' => 'Complete Address',
        'year_level' => 'Year Level',
        'program' => 'Course/Program',
        'email' => 'Personal Email',
        'student_phone' => 'Student Phone',
        'guardian_name' => 'Guardian Name',
        'guardian_phone' => 'Guardian Phone',
        'profile_picture' => 'Profile Picture',
    ];
    return $labels[$fieldKey] ?? ucwords(str_replace('_', ' ', $fieldKey));
}

// Required fields for portal access
$required_fields = ['year_level', 'program', 'date_of_birth', 'sex', 'complete_address', 'student_phone'];
$incomplete_fields = [];
foreach ($required_fields as $fieldKey) {
    if (isMissingProfileField($student_profile, $fieldKey)) {
        $incomplete_fields[] = $fieldKey;
    }
}
$profile_incomplete = !empty($incomplete_fields);

// Fields to highlight on the profile page (all editable fields)
$highlight_fields = [
    'date_of_birth', 'sex', 'place_of_birth', 'province', 'civil_status', 'religion', 'complete_address',
    'year_level', 'program', 'email', 'student_phone', 'guardian_name', 'guardian_phone'
];
$missing_highlight_fields = [];
foreach ($highlight_fields as $fieldKey) {
    if (isMissingProfileField($student_profile, $fieldKey)) {
        $missing_highlight_fields[$fieldKey] = true;
    }
}

$current_case = !empty($student_cases) ? $student_cases[0] : null;

function get_activity_color_class($action) {
    $action = strtolower($action);
    if (strpos($action, 'update') !== false || strpos($action, 'edit') !== false) {
        return 'log-action-warning'; // orange
    }
    if (strpos($action, 'login') !== false) {
        return 'log-action-info'; // blue
    }
    if (strpos($action, 'appointment') !== false) {
        return 'log-action-success'; // green
    }
    if (strpos($action, 'logout') !== false) {
        return 'log-action-danger'; // red
    }
    return 'log-action-default'; // gray
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ADFC Guidance - My Profile</title>
    <link rel="stylesheet" href="../admin_side/admin_base.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <!-- Reuse student dashboard theme for consistent header/nav styling -->
    <link rel="stylesheet" href="dashboard/student_dashboard.css">
    <link rel="stylesheet" href="student_profile.css">
    <link rel="stylesheet" href="student_mobile.css">
    <style>
        .log-details {
            padding: 2px 8px;
            border-radius: 12px;
            font-weight: 500;
            display: inline-block;
        }
        .log-action-default { background-color: var(--medium-gray); color: var(--text-dark); }
        .log-action-info { background-color: var(--accent-blue); color: var(--primary-blue); }
        .log-action-warning { background-color: #fffaf0; color: #d69e2e; }
        .log-action-success { background-color: #f0fff4; color: #38a169; }
        .log-action-danger { background-color: #fff5f5; color: #c53030; }

        .log-entry {
            display: flex;
            align-items: center;
            gap: 15px;
        }
    </style>
</head>
<body class="student-body">
    <div class="student-header">
        <div class="header-content">
            <div class="logo-section">
                <div class="logo-placeholder">
                    <img src="../img/logo.png" alt="ADFC Logo">
                </div>
                <div class="logo-text">
                    <h3>ADFC Student Guidance Portal</h3>
                    <p class="role-text">Student Access</p>
                </div>
            </div>
            <nav class="student-nav">
                <a href="dashboard/" class="nav-link">
                    <i class="fas fa-home"></i> Dashboard
                </a>
                <a href="appointments/" class="nav-link">
                    <i class="fas fa-calendar-alt"></i> Appointments
                </a>
                <a href="dashboard/pending_reports.php" class="nav-link">
                    <i class="fas fa-hourglass-half"></i> Pending Reports
                </a>
                <a href="index.php" class="nav-link active">
                    <i class="fas fa-user-circle"></i> My Profile
                </a>
                <a href="../login/logout.php" class="action-btn logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </nav>
        </div>
    </div>

    <main class="student-main-content">
        <?php if ($profile_incomplete): ?>
        <!-- Profile Completion Modal/Overlay -->
        <div id="profile-completion-modal" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 9999; display: flex; align-items: center; justify-content: center;">
            <div style="background: white; padding: 30px; border-radius: 12px; max-width: 600px; width: 90%; box-shadow: 0 4px 20px rgba(0,0,0,0.3);">
                <h2 style="margin-top: 0; color: #d32f2f;">
                    <i class="fas fa-exclamation-triangle"></i> Complete Your Profile
                </h2>
                <p style="margin-bottom: 20px; font-size: 16px; line-height: 1.6;">
                    Before you can access the student portal, you must complete the following required fields in your profile:
                </p>
                <ul style="margin-bottom: 24px; padding-left: 24px; line-height: 1.8;">
                    <?php foreach ($incomplete_fields as $field): ?>
                        <li><strong><?php echo htmlspecialchars(formatFieldLabel($field)); ?></strong></li>
                    <?php endforeach; ?>
                </ul>
                <p style="margin-bottom: 24px; font-size: 14px; color: #666;">
                    Please scroll down and fill in the missing information to continue using the system.
                </p>
                <button id="start-completing-btn" class="submit-btn" style="width: 100%; padding: 12px; font-size: 16px;">
                    <i class="fas fa-edit"></i> Start Completing Profile
                </button>
            </div>
        </div>
        <script>
            document.getElementById('start-completing-btn').addEventListener('click', function() {
                document.getElementById('profile-completion-modal').style.display = 'none';
            });
        </script>
        <?php endif; ?>

        <div class="welcome-section">
            <h1>My Personal Information and Profile</h1>
            <p>Your data is kept confidential. Please contact the front office if any academic information is incorrect.</p>
        </div>

            <!-- Report a Case: moved to Dashboard quick-actions -->


        <?php if ($profile_incomplete): ?>
        <div class="profile-reminder-banner" style="background: #fff3cd; border: 2px solid #ffc107; padding: 16px; margin: 16px 0; border-radius: 8px;">
            <div class="banner-content" style="display:flex; gap:12px; align-items:center;">
                <i class="fas fa-exclamation-triangle" style="color: #ff9800; font-size: 24px;"></i>
                <div style="flex: 1;">
                    <strong style="display: block; margin-bottom: 4px;">Profile Incomplete</strong>
                    <span>Please complete all required fields: <?php echo implode(', ', array_map(function($f) { return htmlspecialchars(formatFieldLabel($f)); }, $incomplete_fields)); ?></span>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="dashboard-grid profile-grid">
            <!-- Profile Header Card -->
            <div class="chart-section profile-header-section">
                <div class="chart-header">
                    <h3>Student Profile</h3>
                    <div class="chart-actions">
                        <span class="section-badge">Active</span>
                    </div>
                </div>
                <div class="chart-content">
                    <div class="profile-header">
                    <div class="profile-avatar">
                        <?php if (!empty($student_profile['profile_picture'])): ?>
                            <img src="../<?= htmlspecialchars($student_profile['profile_picture']) . '?v=' . time() ?>" alt="Profile Picture">
                        <?php else: ?>
                            <i class="fas fa-user-graduate"></i>
                        <?php endif; ?>
                    </div>
                        <div class="profile-details">
                            <h4><?= htmlspecialchars(formatStudentName($student_profile)) ?></h4>
                            <p>Student ID: <?= htmlspecialchars($student_profile['SchoolID'] ?? $student_profile['Username']) ?></p>
                            <div class="profile-actions">
                                    <button type="button" class="action-btn secondary-btn<?= empty($student_profile['profile_picture']) ? ' required-highlight' : '' ?>" id="open-upload-pic-modal">
                                    <i class="fas fa-camera"></i> Update Photo
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Personal Information -->
            <div class="chart-section">
                <div class="chart-header">
                    <h3>Personal Information</h3>
                    <div class="chart-actions">
                        <i class="fas fa-user"></i>
                    </div>
                </div>
                <div class="chart-content">
                    <div class="info-grid">
                        <div class="info-item" data-field="name">
                            <strong>Full Name:</strong>
                            <span id="name-value"><?= htmlspecialchars(formatStudentName($student_profile)) ?></span>
                        </div>
                        <div class="info-item editable<?= isset($missing_highlight_fields['date_of_birth']) ? ' required-highlight' : '' ?>" data-field="date_of_birth">
                            <strong>Date of Birth:</strong>
                            <div class="info-value">
                                <span id="date_of_birth-value"><?= !empty($student_profile['DateOfBirth']) ? date('m/d/Y', strtotime($student_profile['DateOfBirth'])) : 'Not set' ?></span>
                                <?php if (isset($missing_highlight_fields['date_of_birth'])): ?><small class="field-reminder">Please complete this field</small><?php endif; ?>
                            </div>
                        </div>
                        <div class="info-item" data-field="age">
                            <strong>Age:</strong>
                            <span id="age-value"><?= calculateAge($student_profile['DateOfBirth']) ?: 'N/A' ?></span>
                        </div>
                        <div class="info-item editable<?= isset($missing_highlight_fields['sex']) ? ' required-highlight' : '' ?>" data-field="sex">
                            <strong>Sex:</strong>
                            <div class="info-value">
                                <span id="sex-value"><?= htmlspecialchars($student_profile['Sex'] ?? 'Not set') ?></span>
                                <?php if (isset($missing_highlight_fields['sex'])): ?><small class="field-reminder">Please complete this field</small><?php endif; ?>
                            </div>
                        </div>
                        <div class="info-item editable<?= isset($missing_highlight_fields['place_of_birth']) ? ' required-highlight' : '' ?>" data-field="place_of_birth">
                            <strong>Place of Birth:</strong>
                            <div class="info-value">
                                <span id="place_of_birth-value"><?= htmlspecialchars($student_profile['PlaceOfBirth'] ?? 'Not set') ?></span>
                                <?php if (isset($missing_highlight_fields['place_of_birth'])): ?><small class="field-reminder">Please complete this field</small><?php endif; ?>
                            </div>
                        </div>
                        <div class="info-item editable<?= isset($missing_highlight_fields['province']) ? ' required-highlight' : '' ?>" data-field="province">
                            <strong>Province/City:</strong>
                            <div class="info-value">
                                <span id="province-value"><?= htmlspecialchars($student_profile['Province'] ?? 'Not set') ?></span>
                                <?php if (isset($missing_highlight_fields['province'])): ?><small class="field-reminder">Please complete this field</small><?php endif; ?>
                            </div>
                        </div>
                        <div class="info-item editable<?= isset($missing_highlight_fields['civil_status']) ? ' required-highlight' : '' ?>" data-field="civil_status">
                            <strong>Civil Status:</strong>
                            <div class="info-value">
                                <span id="civil_status-value"><?= htmlspecialchars($student_profile['CivilStatus'] ?? 'Not set') ?></span>
                                <?php if (isset($missing_highlight_fields['civil_status'])): ?><small class="field-reminder">Please complete this field</small><?php endif; ?>
                            </div>
                        </div>
                        <div class="info-item editable<?= isset($missing_highlight_fields['religion']) ? ' required-highlight' : '' ?>" data-field="religion">
                            <strong>Religion:</strong>
                            <div class="info-value">
                                <span id="religion-value"><?= htmlspecialchars($student_profile['Religion'] ?? 'Not set') ?></span>
                                <?php if (isset($missing_highlight_fields['religion'])): ?><small class="field-reminder">Please complete this field</small><?php endif; ?>
                            </div>
                        </div>
                        <div class="info-item editable<?= isset($missing_highlight_fields['complete_address']) ? ' required-highlight' : '' ?>" data-field="complete_address">
                            <strong>Complete Address:</strong>
                            <div class="info-value">
                                <span id="complete_address-value"><?= htmlspecialchars(($student_profile['CompleteAddress'] ?? ($student_profile['Address'] ?? 'Not set'))) ?></span>
                                <?php if (isset($missing_highlight_fields['complete_address'])): ?><small class="field-reminder">Please complete this field</small><?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Academic Information -->
            <div class="chart-section">
                <div class="chart-header">
                    <h3>Academic Information</h3>
                    <div class="chart-actions">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                </div>
                <div class="chart-content">
                    <div class="info-grid">
                        <div class="info-item editable<?= isset($missing_highlight_fields['year_level']) ? ' required-highlight' : '' ?>" data-field="year_level">
                            <strong>Year Level:</strong>
                            <div class="info-value">
                                <span id="year_level-value"><?= htmlspecialchars($student_profile['YearLvl'] ?? ($student_profile['YearLevel'] ?? 'Not set')) ?></span>
                                <?php if (isset($missing_highlight_fields['year_level'])): ?><small class="field-reminder">Please complete this field</small><?php endif; ?>
                            </div>
                        </div>
                        <div class="info-item editable<?= isset($missing_highlight_fields['program']) ? ' required-highlight' : '' ?>" data-field="program">
                            <strong>Course/Program:</strong>
                            <div class="info-value">
                                <span id="program-value"><?= htmlspecialchars($student_profile['Course'] ?? ($student_profile['Program'] ?? 'Not set')) ?></span>
                                <?php if (isset($missing_highlight_fields['program'])): ?><small class="field-reminder">Please complete this field</small><?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Contact & Guardian Information -->
            <div class="chart-section">
                <div class="chart-header">
                    <h3>Contact & Guardian Information</h3>
                    <div class="chart-actions">
                        <i class="fas fa-address-book"></i>
                    </div>
                </div>
                <div class="chart-content">
                    <div class="info-grid">
                        <div class="info-item editable<?= isset($missing_highlight_fields['email']) ? ' required-highlight' : '' ?>" data-field="email">
                            <strong>Personal Email:</strong>
                            <div class="info-value">
                                <span id="email-value"><?= htmlspecialchars(getProfileDisplayValue($student_profile, 'email') ?: 'Not set') ?></span>
                                <?php if (isset($missing_highlight_fields['email'])): ?><small class="field-reminder">Please complete this field</small><?php endif; ?>
                            </div>
                        </div>
                        <div class="info-item editable<?= isset($missing_highlight_fields['student_phone']) ? ' required-highlight' : '' ?>" data-field="student_phone">
                            <strong>Student Phone:</strong>
                            <div class="info-value">
                                <span id="student_phone-value"><?= htmlspecialchars(getProfileDisplayValue($student_profile, 'student_phone') ?: 'Not set') ?></span>
                                <?php if (isset($missing_highlight_fields['student_phone'])): ?><small class="field-reminder">Please complete this field</small><?php endif; ?>
                            </div>
                        </div>
                        <div class="info-item editable<?= isset($missing_highlight_fields['guardian_name']) ? ' required-highlight' : '' ?>" data-field="guardian_name">
                            <strong>Guardian Name:</strong>
                            <div class="info-value">
                                <span id="guardian_name-value"><?= htmlspecialchars(getProfileDisplayValue($student_profile, 'guardian_name') ?: 'Not set') ?></span>
                                <?php if (isset($missing_highlight_fields['guardian_name'])): ?><small class="field-reminder">Please complete this field</small><?php endif; ?>
                            </div>
                        </div>
                        <div class="info-item editable<?= isset($missing_highlight_fields['guardian_phone']) ? ' required-highlight' : '' ?>" data-field="guardian_phone">
                            <strong>Guardian Phone:</strong>
                            <div class="info-value">
                                <span id="guardian_phone-value"><?= htmlspecialchars($student_profile['GuardianPhone'] ?? $student_profile['guardian_phone'] ?? 'Not set') ?></span>
                                <?php if (isset($missing_highlight_fields['guardian_phone'])): ?><small class="field-reminder">Please complete this field</small><?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Student Status Information -->
            <div class="chart-section">
                <div class="chart-header">
                    <h3>Student Status Information</h3>
                    <div class="chart-actions">
                        <i class="fas fa-id-card"></i>
                    </div>
                </div>
                <div class="chart-content">
                    <div class="info-grid">
                        <div class="info-item" data-field="school_id">
                            <strong>School ID:</strong>
                            <span id="school_id-value"><?= htmlspecialchars($student_profile['SchoolID'] ?? 'Not set') ?></span>
                        </div>
                        <div class="info-item" data-field="student_type">
                            <strong>Student Type:</strong>
                            <span id="student_type-value"><?= htmlspecialchars($student_profile['StudType'] ?? 'Not set') ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- System Log -->
            <div class="chart-section">
                <div class="chart-header">
                    <h3>Recent Activity</h3>
                    <div class="chart-actions">
                        <i class="fas fa-history"></i>
                    </div>
                </div>
                <div class="chart-content">
                    <div class="log-list">
                        <?php if (empty($activity_logs)): ?>
                            <div class="log-entry">
                                <div class="log-details">No recent activity</div>
                            </div>
                        <?php else: ?>
                            <?php foreach ($activity_logs as $log): ?>
                            <div class="log-entry">
                                <div class="log-date"><?= date('M d, Y', strtotime($log['created_at'])) ?></div>
                                <?php $color_class = get_activity_color_class($log['action']); ?>
                                <div class="log-details <?= $color_class ?>">                                    
                                    <?php
                                        $action_text = htmlspecialchars(ucfirst(str_replace('_', ' ', $log['action'])));
                                        $details = json_decode($log['new_values'], true);
                                        if ($log['action'] === 'update_profile' && isset($details['field'])) {
                                            echo "Updated " . htmlspecialchars($details['field']);
                                        } else {
                                            echo $action_text;
                                        }
                                    ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

        <!-- Report Case moved to dashboard; modal logic handled in dashboard script -->

    <!-- Upload Profile Picture Modal -->
    <div id="upload-pic-modal" class="modal-overlay">
        <div class="modal-container">
            <div class="modal-header">
                <h3>Update Profile Picture</h3>
                <button class="close-modal" type="button">&times;</button>
            </div>
            <div class="modal-body">
                <div class="upload-preview-avatar">
                    <img id="upload-preview-image" src="<?= !empty($student_profile['profile_picture']) ? '../' . htmlspecialchars($student_profile['profile_picture']) . '?v=' . time() : '' ?>" alt="Profile Picture Preview">
                </div>
                <form id="upload-profile-pic-form" action="operations/upload_profile_picture.php" method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="profile-picture">Choose a new photo</label>
                        <input type="file" id="profile-picture" name="profile_picture" accept="image/jpeg,image/png,image/gif">
                        <input type="hidden" name="student_id" value="<?= htmlspecialchars($student_id) ?>">
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="action-btn secondary-btn" id="cancel-upload-pic">Cancel</button>
                <button type="button" class="action-btn" id="confirm-upload-pic">
                    <span class="btn-text">Upload</span>
                    <span class="btn-spinner"><i class="fas fa-spinner fa-spin"></i></span>
                </button>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="edit-modal" class="modal-overlay">
        <div class="modal-container">
            <div class="modal-header">
                <h3>Edit Information</h3>
                <button class="close-modal">&times;</button>
            </div>
            <div class="modal-body">
                <form id="edit-form">
                    <input type="hidden" id="edit-field">
                    <div class="form-group">
                        <label id="edit-field-label">Field</label>
                        <!-- Input will be dynamically generated here by JS -->
                        <div id="edit-input-container">
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="action-btn secondary-btn" onclick="hideEditModal()">Cancel</button>
                <button type="button" id="save-changes-btn" class="action-btn" onclick="submitEditRequest()">
                    <span class="btn-text">Save Changes</span>
                    <span class="btn-spinner"><i class="fas fa-spinner fa-spin"></i></span>
                </button>
            </div>
        </div>
    </div>

    <!-- Toast Notification Container -->
    <div id="toast-container"></div>

    <script src="../admin_side/admin_script.js"></script>
    <script src="student_profile.js"></script>
    <script src="student_mobile.js"></script>
</body>
</html>