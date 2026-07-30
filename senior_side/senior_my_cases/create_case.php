<?php
require_once '../../config.php';

if (!isLoggedIn() || (($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? '')) !== 'Senior Counselor')) {
    header('Location: ../../login_section.php');
    exit();
}

$currentUser = $_SESSION['user_id'];
$userName    = $_SESSION['username'];

$stmt = $pdo->prepare('
    SELECT u.FirstName AS FName, u.LastName AS LName, sp.profile_picture 
    FROM staff_profiles sp 
    LEFT JOIN users u ON u.UserID = sp.UserID 
    WHERE sp.UserID = ?
');
$stmt->execute([$currentUser]);
$staffProfile = $stmt->fetch(PDO::FETCH_ASSOC);

$fullName = $staffProfile ? $staffProfile['FName'] . ' ' . $staffProfile['LName'] : $userName;
$profilePicPath = !empty($staffProfile['profile_picture'])
    ? '../../' . htmlspecialchars($staffProfile['profile_picture'])
    : 'https://ui-avatars.com/api/?name=' . urlencode($fullName) . '&background=004aad&color=fff';

require_once '../../admin_side/case_management/includes/case_functions.php';
$caseTypes   = getCaseTypes($pdo);
$priorities  = getPriorityLevels($pdo);
$counselors  = getCounselors($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ADFC Guidance - Create New Case</title>
    <link rel="stylesheet" href="../../admin_side/admin_base.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../sidebar.css">
    <link rel="stylesheet" href="../senior_dashboard/senior_counselor_dashboard.css">
    <link rel="stylesheet" href="senior_counselor_my_cases.css">
</head>
<body>
    <div class="dashboard-layout">
        <?php require_once('../sidebar.php'); ?>

        <main class="main-content">
            <header class="topbar">
                <div class="page-title">Create New Case</div>
                <div class="topbar-actions">
                    <a href="index.php" class="action-btn secondary-btn"><i class="fas fa-arrow-left"></i> Back to My Cases</a>
                </div>
            </header>

            <section class="content-area create-case-page">
                <div class="welcome-section">
                    <h1>Create New Case</h1>
                    <p>Fill out all required information to open a new counseling case</p>
                </div>

                <div class="chart-section">
                    <div class="chart-header">
                        <h3>Student & Case Information</h3>
                    </div>
                    <div class="chart-content">
                        <form id="senior-create-case-form">
                            <div class="form-section">
                                <h3>Student Information</h3>
                                <div class="form-row">
                                    <div class="input-group">
                                        <label for="student-id">Student ID <span class="required">*</span></label>
                                        <input type="text" id="student-id" name="student_id" placeholder="e.g., 2023-00123" required autocomplete="off">
                                        <div id="student-search-dropdown" class="search-suggestions-dropdown" style="display: none;"></div>
                                    </div>
                                    <div class="input-group">
                                        <label for="student-name">Student Name <span class="required">*</span></label>
                                        <input type="text" id="student-name" name="student_name" placeholder="Last Name, First Name Middle Initial" required autocomplete="off">
                                    </div>
                                    <div class="input-group">
                                        <label for="year-level">Year Level <span class="required">*</span></label>
                                        <div class="select-wrapper">
                                            <select id="year-level" name="year_level" required>
                                                <option value="">Select Year Level</option>
                                                <option value="1st Year">1st Year</option>
                                                <option value="2nd Year">2nd Year</option>
                                                <option value="3rd Year">3rd Year</option>
                                                <option value="4th Year">4th Year</option>
                                                <option value="5th Year">5th Year</option>
                                                <option value="Graduate Student">Graduate Student</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="input-group">
                                        <label for="course-program">Course/Program <span class="required">*</span></label>
                                        <div class="select-wrapper">
                                            <select id="course-program" name="course_program" required>
                                                <option value="">Select Course/Program</option>
                                                <optgroup label="Undergraduate Programs">
                                                    <option value="BS Computer Science">BS Computer Science</option>
                                                    <option value="BS Information Technology">BS Information Technology</option>
                                                    <option value="BS Business Administration">BS Business Administration</option>
                                                    <option value="BS Psychology">BS Psychology</option>
                                                    <option value="BS Education">BS Education</option>
                                                    <option value="BS Engineering">BS Engineering</option>
                                                    <option value="BS Nursing">BS Nursing</option>
                                                    <option value="AB Communication">AB Communication</option>
                                                </optgroup>
                                                <optgroup label="Graduate Programs">
                                                    <option value="MS Computer Science">MS Computer Science</option>
                                                    <option value="MBA">Master of Business Administration</option>
                                                    <option value="MA Education">MA Education</option>
                                                    <option value="PhD in Psychology">PhD in Psychology</option>
                                                </optgroup>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="input-group">
                                        <label for="contact-number">Contact Number</label>
                                        <input type="tel" id="contact-number" name="contact_number" placeholder="e.g., 0912-345-6789">
                                    </div>
                                </div>
                            </div>

                            <div class="form-section">
                                <h3>Case Details</h3>
                                <div class="form-row two-col">
                                    <div class="input-group">
                                        <label for="case-type">Case Type <span class="required">*</span></label>
                                        <div class="select-wrapper">
                                            <select id="case-type" name="case_type" required>
                                                <option value="">Select Case Type</option>
                                                <?php foreach ($caseTypes as $type): ?>
                                                    <option value="<?php echo (int)$type['case_type_id']; ?>"><?php echo htmlspecialchars($type['type_name']); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="input-group">
                                        <label for="priority-level">Priority Level <span class="required">*</span></label>
                                        <div class="select-wrapper">
                                            <select id="priority-level" name="priority_level" required>
                                                <option value="">Select Priority</option>
                                                <?php foreach ($priorities as $priority): ?>
                                                    <option value="<?php echo (int)$priority['priority_id']; ?>"><?php echo htmlspecialchars($priority['priority_name']); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-row two-col">
                                    <div class="input-group">
                                        <label for="assigned-counselor">Assigned Counselor <span class="required">*</span></label>
                                        <div class="select-wrapper">
                                            <select id="assigned-counselor" name="assigned_counselor" required>
                                                <option value="">Select Counselor</option>
                                                <?php foreach ($counselors as $counselor): ?>
                                                    <?php
                                                        $cid = (int)$counselor['UserID'];
                                                        $isCurrent = ($cid === (int)$currentUser);
                                                        $label = $counselor['Username'];
                                                        if ($isCurrent) {
                                                            $label .= ' (You)';
                                                        }
                                                    ?>
                                                    <option value="<?php echo $cid; ?>" <?php echo $isCurrent ? 'selected' : ''; ?>><?php echo htmlspecialchars($label); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="input-group">
                                        <label for="referral-source">Referral Source</label>
                                        <div class="select-wrapper">
                                            <select id="referral-source" name="referral_source">
                                                <option value="">Select Source</option>
                                                <option value="Self">Self</option>
                                                <option value="Faculty">Faculty</option>
                                                <option value="Administration">Administration</option>
                                                <option value="Parent/Guardian">Parent/Guardian</option>
                                                <option value="Peer">Peer</option>
                                                <option value="Other">Other</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="input-group full-width">
                                    <label for="initial-complaint">Initial Complaint/Reason for Referral <span class="required">*</span></label>
                                    <textarea id="initial-complaint" name="initial_complaint" rows="4" placeholder="Please provide details about the reason for this case..." required></textarea>
                                </div>
                                <div class="input-group full-width">
                                    <label for="additional-notes">Additional Notes</label>
                                    <textarea id="additional-notes" name="additional_notes" rows="3" placeholder="Any additional information that might be helpful..."></textarea>
                                </div>
                            </div>

                            <div class="form-section">
                                <h3>Emergency Contact Information</h3>
                                <div class="form-row two-col">
                                    <div class="input-group">
                                        <label for="emergency-contact-name">Emergency Contact Name</label>
                                        <input type="text" id="emergency-contact-name" name="emergency_contact_name" placeholder="Full name of emergency contact">
                                    </div>
                                    <div class="input-group">
                                        <label for="emergency-contact-number">Contact Number</label>
                                        <input type="tel" id="emergency-contact-number" name="emergency_contact_number" placeholder="Emergency contact phone number">
                                    </div>
                                </div>
                            </div>

                            <div class="form-section">
                                <button type="button" class="action-btn secondary-btn" id="senior-clear-case"><span class="btn-text"><i class="fas fa-eraser"></i> Clear All</span></button>
                                <button type="submit" class="action-btn"><span class="btn-text"><i class="fas fa-save"></i> Create Case</span></button>
                            </div>
                        </form>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <script src="../../admin_side/admin_script.js"></script>
    <script src="../senior_dashboard/senior_counselor_dashboard.js"></script>
    <script src="senior_create_case.js"></script>
</body>
</html>
