<?php
require_once __DIR__ . '/../../config.php';

// Check if user is logged in and is admin or senior counselor or min
$role = strtolower($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? ''));
if (!isAdmin() && $role !== 'senior counselor' && $role !== 'min') {
    header("Location: ../../login_section.php");
    exit();
}

require_once __DIR__ . '/../appointments/includes/appointment_functions.php';
require_once 'includes/case_functions.php';

// Get current user info
$userQuery = "SELECT Username FROM users WHERE UserID = ?";
$stmt = $pdo->prepare($userQuery);
$stmt->execute([$_SESSION['UserID']]);
$currentUser = $stmt->fetch();

// Get counselors for dropdowns
$counselors = getCounselors($pdo);

// Get case types and priorities for dropdowns
$caseTypes = getCaseTypes($pdo);
$priorities = getPriorityLevels($pdo);

// Get pending student reports
$pendingReports = getPendingStudentReports($pdo);

$todayAppointments = getTodaysAppointments($pdo);
$todayCount        = is_array($todayAppointments) ? count($todayAppointments) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Reports - ADFC Guidance System</title>
    <link rel="stylesheet" href="../admin_base.css">
    <link rel="stylesheet" href="case_management.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-layout">
        
        <?php include '../sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <header class="topbar">
                <div class="topbar-left">
                    <h1 class="page-title">Student Reports</h1>
                    <p class="page-subtitle">Review and process student-submitted reports</p>
                </div>
                <div class="topbar-actions">
                    <button class="action-btn primary-btn" onclick="window.location.href='index.php'">
                        <i class="fas fa-arrow-left"></i> Back to Cases
                    </button>
                </div>
            </header>

            <section class="content-area">
                <div class="case-list-panel">
                    <div class="panel-header">
                        <h3>Pending Student Reports</h3>
                        <div class="case-count-badge"><?= count($pendingReports) ?></div>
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
                            <div class="case-item" data-id="<?= $report['case_id'] ?>">
                                <div class="case-item-header">
                                    <span class="case-id">Report #<?= $report['case_id'] ?></span>
                                    <span class="case-status status-pending">Pending Review</span>
                                </div>
                                <div class="case-item-content">
                                    <div class="student-info">
                                        <strong><?= htmlspecialchars($report['student_name']) ?></strong>
                                        <?php if (!empty($report['SchoolID'])): ?>
                                            <span class="student-id">(ID: <?= htmlspecialchars($report['SchoolID']) ?>)</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="case-meta">
                                        <span class="case-date">
                                            <i class="fas fa-calendar"></i>
                                            <?= date('M d, Y', strtotime($report['case_opened_date'])) ?>
                                        </span>
                                        <?php if ($report['type_name']): ?>
                                        <span class="case-type">
                                            <i class="fas fa-tag"></i>
                                            <?= htmlspecialchars($report['type_name']) ?>
                                        </span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($report['description']): ?>
                                    <div class="case-description-preview">
                                        <?= htmlspecialchars(substr($report['description'], 0, 100)) ?><?= strlen($report['description']) > 100 ? '...' : '' ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <div class="case-item-actions">
                                    <button class="action-btn secondary-btn view-report-btn" data-id="<?= $report['case_id'] ?>">
                                        <i class="fas fa-eye"></i> View Report
                                    </button>
                                    <button class="action-btn primary-btn evaluate-report-btn" data-id="<?= $report['case_id'] ?>">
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
                <div id="report-details" style="margin-bottom:20px; padding:15px; background:#f8f9fa; border-radius:5px;">
                    <!-- Report details will be loaded here -->
                </div>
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
                <div id="eval-report-details" style="margin-bottom:20px; padding:15px; background:#f8f9fa; border-radius:5px;">
                    <!-- Report details will be loaded here -->
                </div>
                <form id="evaluate-report-form">
                    <input type="hidden" id="report-case-id" name="case_id">
                    <!-- Student Info (read-only/editable as needed) -->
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

                    <!-- Case Details -->
                    <div class="form-section">
                        <h4>Case Details</h4>
                        <div class="form-row">
                            <div class="input-group">
                                <label for="report-priority">Priority Level <span style="color:red">*</span></label>
                                <select id="report-priority" name="priority_id" required>
                                    <?php foreach ($priorities as $priority): ?>
                                    <option value="<?= $priority['priority_id'] ?>"><?= $priority['priority_name'] ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="input-group">
                                <label for="report-type">Case Type <span style="color:red">*</span></label>
                                <select id="report-type" name="case_type_id" required>
                                    <?php foreach ($caseTypes as $type): ?>
                                    <option value="<?= $type['case_type_id'] ?>"><?= $type['type_name'] ?></option>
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
                                    <option value="<?= $counselor['UserID'] ?>"><?= $counselor['Username'] ?></option>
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

                    <!-- Evaluation/Remarks removed to match DB schema -->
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

    <!-- Success Notification -->
    <div id="success-notification" class="notification success" style="display:none;">
        <div class="notification-content">
            <i class="fas fa-check-circle"></i>
            <div class="notification-text">
                <h4>Case Created Successfully!</h4>
                <p>New case has been added to the system.</p>
            </div>
            <button class="notification-close">&times;</button>
        </div>
    </div>

    <script src="../admin_script.js"></script>
    <script src="student_reports.js"></script>
</body>
</html>