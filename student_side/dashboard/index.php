<?php
require_once '../../config.php';

// Check if user is logged in and is a student
if (!isLoggedIn() || ($_SESSION['user_role'] ?? '') !== 'Student') {
    header('Location: ../../login_section.php');
    exit();
}

$student_id = $_SESSION['user_id'];
require_once '../include/student_functions.php';

$student_profile = getStudentProfile($student_id);
// Enforce profile completion before allowing navigation
$required_fields = ['DateOfBirth', 'Sex', 'PhoneNo', 'Address', 'Course', 'YearLvl'];
$incomplete = false;
if (!$student_profile) {
    $incomplete = true;
} else {
    foreach ($required_fields as $field) {
        if (empty($student_profile[$field])) {
            $incomplete = true;
            break;
        }
    }
}

if ($incomplete) {
    header('Location: ../index.php');
    exit();
}

$student_cases = getStudentCases($student_id);
// Cases with no status_id are considered pending review by staff
$active_cases = getStudentCasesByStatus($student_id, [1]);
$pending_cases = getPendingCases($student_id);
$upcoming_appointments = getStudentAppointments($student_id, 'upcoming', 3);
$pending_requests = getPendingAppointmentRequests($student_id);
$notifications = getStudentNotifications($student_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ADFC Guidance - Student Dashboard</title>
    <link rel="stylesheet" href="../../admin_side/admin_base.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="student_dashboard.css">
    <link rel="stylesheet" href="../student_mobile.css">
</head>
<body class="student-body">
    <div class="student-header">
        <div class="header-content">
            <div class="logo-section">
                <div class="logo-placeholder">
                    <img src="../../img/logo.png" alt="ADFC Logo">
                </div>
                <div class="logo-text">
                    <h3>ADFC Student Guidance Portal</h3>
                    <p class="role-text">Student Access</p>
                </div>
            </div>
            <nav class="student-nav">
                <a href="../dashboard/" class="nav-link active">
                    <i class="fas fa-home"></i> Dashboard
                </a>
                <a href="../appointments/" class="nav-link">
                    <i class="fas fa-calendar-alt"></i> Appointments
                </a>
                <a href="pending_reports.php" class="nav-link">
                    <i class="fas fa-hourglass-half"></i> Pending Reports
                </a>
                <a href="../" class="nav-link">
                    <i class="fas fa-user-circle"></i> My Profile
                </a>
                <a href="../../login/logout.php" class="action-btn logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </nav>
        </div>
    </div>

    <main class="student-main-content">
        <div class="welcome-section">
            <h1>Welcome back, <?= htmlspecialchars($student_profile['FName'] ?? 'Student') ?>!</h1>
            <p>Here's your guidance counseling overview and quick access to services.</p>
        </div>



        <div class="dashboard-grid">
            <!-- Quick Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon blue-bg">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-info">
                        <p>Upcoming Appointments</p>
                        <span class="stat-number" id="upcoming-count"><?= count($upcoming_appointments) ?></span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green-bg">
                        <i class="fas fa-folder-open"></i>
                    </div>
                    <div class="stat-info">
                            <p>Active Cases</p>
                            <span class="stat-number" id="active-cases"><?= count($active_cases) ?></span>
                        </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon purple-bg">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <div class="stat-info">
                        <p>Session Hours</p>
                        <span class="stat-number" id="session-hours">0</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon orange-bg">
                        <i class="fas fa-hourglass-half"></i>
                    </div>
                    <div class="stat-info">
                        <p>Pending Reports</p>
                        <span class="stat-number" id="pending-reports"><?= count($pending_cases) ?></span>
                    </div>
                </div>
                
            </div>

            <!-- Upcoming Appointments -->
            <div class="chart-section">
                <div class="chart-header">
                    <h3>Upcoming Appointments</h3>
                    <div class="chart-actions">
                        <a href="../appointments/" class="action-link">View All</a>
                    </div>
                </div>
                <div class="chart-content">
                    <?php if (empty($upcoming_appointments)): ?>
                        <div class="empty-state">
                            <i class="fas fa-calendar-times"></i>
                            <p>No upcoming appointments</p>
                            <a href="../appointments/" class="action-btn">Schedule Appointment</a>
                        </div>
                    <?php else: ?>
                        <div class="appointments-list">
                            <?php foreach ($upcoming_appointments as $appointment): ?>
                            <div class="appointment-item">
                                <div class="appointment-date">
                                    <span class="date"><?= date('M j', strtotime($appointment['appointment_date'])) ?></span>
                                    <span class="time"><?= date('g:i A', strtotime($appointment['appointment_date'])) ?></span>
                                </div>
                                <div class="appointment-details">
                                    <strong><?= htmlspecialchars($appointment['appointment_type']) ?></strong>
                                    <span class="location"><?= htmlspecialchars($appointment['location']) ?></span>
                                    <span class="status-badge status-<?= strtolower($appointment['status']) ?>">
                                        <?= htmlspecialchars($appointment['status']) ?>
                                    </span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Notifications -->
            <div class="chart-section">
                <div class="chart-header">
                    <h3>Recent Notifications</h3>
                </div>
                <div class="chart-content">
                    <?php if (empty($notifications)): ?>
                        <div class="empty-state">
                            <i class="fas fa-bell-slash"></i>
                            <p>No new notifications</p>
                        </div>
                    <?php else: ?>
                        <div class="notifications-list">
                            <?php foreach ($notifications as $notif): ?>
                                <div class="notification-item">
                                    <?php if (isset($notif['type']) && $notif['type'] === 'reminder'): ?>
                                        <div class="notif-icon warning-bg"><i class="fas fa-clock"></i></div>
                                        <div class="notif-content">
                                            <p><?= htmlspecialchars($notif['message']) ?></p>
                                            <span class="notif-time">Upcoming</span>
                                        </div>
                                    <?php else: ?>
                                        <div class="notif-icon success-bg"><i class="fas fa-check"></i></div>
                                        <div class="notif-content">
                                            <p>Your appointment on <strong><?= date('M d, Y', strtotime($notif['appointment_date'])) ?></strong> has been accepted by <?= htmlspecialchars($notif['actor_name']) ?>.</p>
                                            <span class="notif-time"><?= date('M d, g:i A', strtotime($notif['created_at'])) ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Active Cases -->
            <div class="chart-section">
                <div class="chart-header">
                    <h3>Active Cases</h3>
                    <div class="chart-actions">
                        <a href="../" class="action-link">View Profile</a>
                    </div>
                </div>
                <div class="chart-content">
                    <?php if (empty($active_cases)): ?>
                        <div class="empty-state">
                            <i class="fas fa-folder-open"></i>
                            <p>No active cases</p>
                        </div>
                    <?php else: ?>
                        <div class="cases-list">
                            <?php foreach ($active_cases as $case): ?>
                            <div class="case-item">
                                <div class="case-header">
                                    <strong><?= htmlspecialchars($case['case_number']) ?></strong>
                                    <span class="status-badge status-<?= strtolower($case['status_name']) ?>">
                                        <?= htmlspecialchars($case['status_name']) ?>
                                    </span>
                                </div>
                                <p class="case-title"><?= htmlspecialchars($case['type_name'] ?? 'Unknown Case Type') ?></p>
                                <?php if ($case['counselor_name']): ?>
                                <div class="counselor-info">
                                    <i class="fas fa-user"></i>
                                    <?= htmlspecialchars($case['counselor_name']) ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="chart-section">
                <div class="chart-header">
                    <h3>Quick Actions</h3>
                    <div class="chart-actions">
                        <i class="fas fa-bolt"></i>
                    </div>
                </div>
                <div class="chart-content">
                    <div class="quick-actions">
                        <a href="../appointments/?action=schedule" class="quick-action-btn">
                            <i class="fas fa-plus-circle"></i>
                            <span>Schedule Appointment</span>
                        </a>
                        <a href="../" class="quick-action-btn">
                            <i class="fas fa-edit"></i>
                            <span>Update Profile</span>
                        </a>
                        <a href="pending_reports.php#report-case-modal" class="quick-action-btn">
                            <i class="fas fa-exclamation-triangle"></i>
                            <span>Report Case</span>
                        </a>
                        <!-- Download Forms removed per request -->
                        <a href="#" class="quick-action-btn">
                            <i class="fas fa-question-circle"></i>
                            <span>Get Help</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="chart-section">
                <div class="chart-header">
                    <h3>Recent Activity</h3>
                    <div class="chart-actions">
                        <i class="fas fa-history"></i>
                    </div>
                </div>
                <div class="chart-content">
                    <div class="activity-list" id="recent-activity">
                        <!-- Activity will be loaded via AJAX -->
                    </div>
                </div>
            </div>
        </div>
    </main>


    <!-- View/Edit Report Modal -->
    <div id="view-edit-report-modal" class="modal-overlay">
        <div class="modal-container" style="max-width:480px;">
            <div class="modal-header">
                <h3 id="view-edit-modal-title">View Report</h3>
                <button class="close-modal" type="button">&times;</button>
            </div>
            <div class="modal-body">
                <form id="view-edit-report-form">
                    <input type="hidden" id="edit_case_id" name="case_id">
                    <div class="form-group">
                        <label for="edit_case_date_display">Filed On</label>
                        <input type="text" id="edit_case_date_display" class="form-control" readonly>
                        <input type="hidden" id="edit_case_date" name="case_date">
                    </div>
                    <div class="form-group">
                        <label for="edit_case_title">Case Category <span style="color:red">*</span></label>
                        <select id="edit_case_title" name="case_type_id" class="form-control" required>
                            <option value="">Select a category</option>
                            <option value="2">Bullying</option>
                            <option value="2">Harassment</option>
                            <option value="1">Academic</option>
                            <option value="3">Mental Health</option>
                            <option value="3">Substance Abuse</option>
                            <option value="6">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit_case_description">Description <span style="color:red">*</span></label>
                        <textarea id="edit_case_description" name="description" class="form-control" rows="6" required maxlength="1000" placeholder="Describe your concern in detail..."></textarea>
                    </div>
                    
                    <!-- Reported Student Section (View Mode) -->
                    <div class="form-group" id="reported-student-display-view" style="display: none;">
                        <label>Reported Student</label>
                        <div style="background: #f5f5f5; padding: 12px; border-radius: 6px; border-left: 4px solid #ff6b6b;">
                            <div style="font-weight: 600; color: #333; margin-bottom: 4px;" id="reported-student-name"></div>
                            <div style="font-size: 0.9em; color: #666;" id="reported-student-details"></div>
                        </div>
                    </div>
                    
                    <div id="view-edit-report-message" style="margin-bottom:10px;"></div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="action-btn secondary-btn close-modal">Close</button>
                <button type="submit" class="action-btn primary-btn" id="save-edit-report" style="display:none;">
                    <span class="btn-text">Save Changes</span>
                    <span class="btn-spinner" style="display:none;"><i class="fas fa-spinner fa-spin"></i></span>
                </button>
            </div>
        </div>
    </div>

    <script src="../../admin_side/admin_script.js"></script>
    <script src="student_dashboard.js"></script>
    <script src="../student_mobile.js"></script>
</body>
</html>