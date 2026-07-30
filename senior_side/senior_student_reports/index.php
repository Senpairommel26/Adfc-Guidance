<?php
require_once __DIR__ . '/../../config.php';

// Allow only Senior Counselor (and Admin/MIN fallback if session role allows)
if (!isLoggedIn() || !in_array(strtolower($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? '')), ['senior counselor', 'admin', 'min'])) {
    header('Location: ../../login_section.php');
    exit();
}

$currentUser = $_SESSION['user_id'] ?? ($_SESSION['UserID'] ?? null);
$userName    = $_SESSION['username'] ?? '';

// Staff profile for header avatar/name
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

// For topbar notifications
require_once __DIR__ . '/../senior_appointments/includes/appointments_functions.php';
$appointmentsHelper = new SeniorAppointmentsFunctions($currentUser);
$todayAppointments  = $appointmentsHelper->getTodayAppointments();

// Case helpers (reuse admin includes)
require_once __DIR__ . '/../../admin_side/case_management/includes/case_functions.php';
$counselors  = getCounselors($pdo);
$caseTypes   = getCaseTypes($pdo);
$priorities  = getPriorityLevels($pdo);
$pendingReports = getPendingStudentReports($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Reports - Senior Counselor</title>
    <link rel="stylesheet" href="../../admin_side/admin_base.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../sidebar.css">
    <link rel="stylesheet" href="../senior_dashboard/senior_counselor_dashboard.css">
    <!-- Reuse admin case list styles -->
    <link rel="stylesheet" href="../../admin_side/case_management/case_management.css">
</head>
<body>
    <div class="dashboard-layout">
        <?php require_once('../sidebar.php'); ?>

        <main class="main-content">
            <header class="topbar">
                <div class="page-title">Student Reports</div>
                <div class="topbar-actions">
                    <div class="notification-icon">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge"><?php echo (int)(is_array($todayAppointments) ? count($todayAppointments) : 0); ?></span>
                    </div>
                    <div class="user-profile" data-user-id="<?php echo htmlspecialchars($currentUser); ?>">
                        <div class="user-avatar">
                            <img src="<?php echo $profilePicPath; ?>" alt="<?php echo htmlspecialchars($fullName); ?>">
                        </div>
                        <span><?php echo htmlspecialchars($fullName); ?></span>
                    </div>
                    <a href="../../login/logout.php" class="action-btn logout-btn">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </header>

            <section class="content-area">
                <div class="case-list-panel">
                    <div class="panel-header">
                        <h3>Pending Student Reports</h3>
                        <div class="case-count-badge"><?php echo count($pendingReports); ?></div>
                    </div>

                    <div class="search-bar-container">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" id="report-search" placeholder="Search by Student Name or ID...">
                        <button class="search-btn"><i class="fas fa-filter"></i></button>
                    </div>

                    <div id="student-reports-list" class="case-list">
                        <?php if (empty($pendingReports)): ?>
                            <div class="no-cases">
                                <i class="fas fa-inbox"></i>
                                <p>No pending student reports</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($pendingReports as $report): ?>
                            <div class="case-item" data-id="<?php echo (int)$report['case_id']; ?>">
                                <div class="case-item-header">
                                    <span class="case-id">Report #<?php echo (int)$report['case_id']; ?></span>
                                    <span class="case-status status-pending">Pending Review</span>
                                </div>
                                <div class="case-item-content">
                                    <div class="student-info">
                                        <strong><?php echo htmlspecialchars($report['student_name']); ?></strong>
                                        <?php if (!empty($report['SchoolID'])): ?>
                                            <span class="student-id">(ID: <?php echo htmlspecialchars($report['SchoolID']); ?>)</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="case-meta">
                                        <span class="case-date">
                                            <i class="fas fa-calendar"></i>
                                            <?php echo date('M d, Y', strtotime($report['case_opened_date'])); ?>
                                        </span>
                                        <?php if (!empty($report['type_name'])): ?>
                                        <span class="case-type">
                                            <i class="fas fa-tag"></i>
                                            <?php echo htmlspecialchars($report['type_name']); ?>
                                        </span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($report['description'])): ?>
                                    <div class="case-description-preview">
                                        <?php 
                                            $desc = (string)$report['description'];
                                            echo htmlspecialchars(mb_substr($desc, 0, 100));
                                            echo (mb_strlen($desc) > 100) ? '...' : '';
                                        ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <div class="case-item-actions">
                                    <button class="action-btn secondary-btn view-report-btn" data-id="<?php echo (int)$report['case_id']; ?>">
                                        <i class="fas fa-eye"></i> View Report
                                    </button>
                                    <button class="action-btn primary-btn evaluate-report-btn" data-id="<?php echo (int)$report['case_id']; ?>">
                                        <i class="fas fa-check"></i> Evaluate & Create Case
                                    </button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <!-- View Report Modal -->
    <div id="view-report-modal" class="modal-overlay" style="display:none;">
        <div class="modal-container">
            <div class="modal-header">
                <h2><i class="fas fa-eye"></i> Student Report Details</h2>
                <button class="close-modal">&times;</button>
            </div>
            <div class="modal-body">
                <div id="report-details" style="margin-bottom:20px; padding:15px; background:#f8f9fa; border-radius:5px;"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary close-modal">Close</button>
                <button type="button" class="btn-primary evaluate-report-btn" id="evaluate-from-view" style="display:none;" data-id="">
                    <i class="fas fa-check"></i> Evaluate & Create Case
                </button>
            </div>
        </div>
    </div>

    <!-- Evaluate Student Report Modal -->
    <div id="evaluate-report-modal" class="modal-overlay" style="display:none;">
        <div class="modal-container">
            <div class="modal-header">
                <h2><i class="fas fa-check-circle"></i> Evaluate Student Report & Create Case</h2>
                <button class="close-modal" type="button">&times;</button>
            </div>
            <div class="modal-body">
                <div id="eval-report-details" style="margin-bottom:20px; padding:15px; background:#f8f9fa; border-radius:5px;"></div>
                <form id="evaluate-report-form">
                    <input type="hidden" id="report-case-id" name="case_id">
                    <div class="form-section">
                        <h4>Student Information</h4>
                        <div class="form-row">
                            <div class="input-group">
                                <label for="report-student-id">Student ID</label>
                                <input type="text" id="report-student-id" name="student_id" disabled>
                            </div>
                            <div class="input-group">
                                <label for="report-student-name">Student Name</label>
                                <input type="text" id="report-student-name" name="student_name" disabled>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="input-group">
                                <label for="report-year-level">Year Level</label>
                                <input type="text" id="report-year-level" name="year_level" disabled>
                            </div>
                            <div class="input-group">
                                <label for="report-program">Program</label>
                                <input type="text" id="report-program" name="program" disabled>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="input-group">
                                <label for="report-contact-number">Contact Number</label>
                                <input type="tel" id="report-contact-number" name="contact_number">
                            </div>
                            <div class="input-group">
                                <label for="report-guardian-name">Guardian Name</label>
                                <input type="text" id="report-guardian-name" name="guardian_name">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="input-group">
                                <label for="report-guardian-phone">Guardian Phone</label>
                                <input type="tel" id="report-guardian-phone" name="guardian_phone">
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h4>Case Details</h4>
                        <div class="form-row">
                            <div class="input-group">
                                <label for="report-priority">Priority Level <span style="color:red">*</span></label>
                                <select id="report-priority" name="priority_id" required>
                                    <?php foreach ($priorities as $priority): ?>
                                    <option value="<?php echo (int)$priority['priority_id']; ?>"><?php echo htmlspecialchars($priority['priority_name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="input-group">
                                <label for="report-type">Case Type <span style="color:red">*</span></label>
                                <select id="report-type" name="case_type_id" required>
                                    <?php foreach ($caseTypes as $type): ?>
                                    <option value="<?php echo (int)$type['case_type_id']; ?>"><?php echo htmlspecialchars($type['type_name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="input-group">
                                <label for="report-assign-counselor">Assign Counselor <span style="color:red">*</span></label>
                                <select id="report-assign-counselor" name="assigned_to" required>
                                    <option value="">Select Counselor...</option>
                                    <?php foreach ($counselors as $counselor): ?>
                                    <option value="<?php echo (int)$counselor['UserID']; ?>"><?php echo htmlspecialchars($counselor['Username']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="input-group">
                                <label for="report-case-date">Report Date</label>
                                <input type="date" id="report-case-date" name="case_date">
                            </div>
                        </div>
                        <div class="input-group full-width">
                            <label for="report-initial-complaint">Initial Complaint/Reason for Referral <span style="color:red">*</span></label>
                            <textarea id="report-initial-complaint" name="description" rows="3" required></textarea>
                        </div>
                        <div class="input-group full-width">
                            <label for="report-additional-notes">Additional Notes</label>
                            <textarea id="report-additional-notes" name="presenting_issue" rows="3"></textarea>
                        </div>
                    </div>

                    <div id="report-message" style="margin-bottom:10px;"></div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary close-modal">Cancel</button>
                <button type="button" class="btn-primary danger" id="reject-report">Reject Report</button>
                <button type="submit" class="btn-primary" id="submit-report-evaluation">
                    <span class="btn-text">Create Case</span>
                    <span class="btn-spinner" style="display:none;"><i class="fas fa-spinner fa-spin"></i></span>
                </button>
            </div>
        </div>
    </div>

    <script src="../../admin_side/admin_script.js"></script>
    <script src="../senior_dashboard/senior_counselor_dashboard.js"></script>
    <script src="senior_student_reports.js"></script>
</body>
</html>
