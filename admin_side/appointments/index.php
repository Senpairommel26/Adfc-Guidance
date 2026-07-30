<?php
require_once '../../config.php';

// Check if user is logged in and is admin (case-insensitive, accepts any session key)
$role = strtolower($_SESSION['role'] ?? $_SESSION['user_role'] ?? $_SESSION['Role'] ?? '');
if (!isLoggedIn() || $role !== 'admin') {
    header("Location: ../../login_section.php");
    exit();
}

// Get current user info (support both lowercase and legacy uppercase session keys)
$currentUserId = $_SESSION['user_id'] ?? $_SESSION['UserID'] ?? 0;


$userQuery = "SELECT u.Username, gu.profile_picture FROM users u LEFT JOIN guidance_users gu ON u.UserID = gu.UserID WHERE u.UserID = ?";
$stmt = $pdo->prepare($userQuery);
$stmt->execute([$currentUserId]);
$currentUser = $stmt->fetch();

// Ensure currentUser has default values if query fails
if (!$currentUser || !is_array($currentUser)) {
    $currentUser = [
        'Username' => $_SESSION['Username'] ?? 'Admin',
        'profile_picture' => null
    ];
}

$avatarUrl = 'https://ui-avatars.com/api/?name=' . urlencode($currentUser['Username']) . '&background=004aad&color=fff';
if (!empty($currentUser['profile_picture'])) {
    $avatarUrl = '../../' . $currentUser['profile_picture'] . '?v=' . time();
}

// Include appointment functions
require_once 'includes/appointment_functions.php';

// Get today's appointments
$todayAppointments = getTodaysAppointments($pdo);
$todayCount = count($todayAppointments);

// Get students and counselors for dropdowns
$students = getActiveStudents($pdo);
$counselors = getCounselors($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ADFC Guidance - Appointment Scheduling</title>
    <link rel="stylesheet" href="../admin_base.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="appointment_scheduling.css">
</head>
<body>
    <div class="dashboard-layout">
        
        <!-- Include Sidebar -->
        <?php include '../sidebar.php'; ?>

        <main class="main-content">
            <header class="topbar">
                <div class="page-title">Appointment Scheduling</div>
                <div class="topbar-actions">
                    <div class="notification-icon">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge"><?= $todayCount ?></span>
                    </div>
                    <div class="user-profile" data-user-id="<?= (int)($_SESSION['UserID'] ?? 0) ?>">
                        <div class="user-avatar">
                            <img src="<?= htmlspecialchars($adminAvatarUrl) ?>" alt="<?= htmlspecialchars($currentUser['Username']) ?>">
                        </div>
                        <span><?= htmlspecialchars($currentUser['Username']) ?></span>
                    </div>
                    <a href="../../login/logout.php" class="action-btn logout-btn">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </header>

            <section class="content-area">
                <div class="settings-container">
                    <div class="settings-header">
                        <h1>Appointment Scheduling</h1>
                        <p>Manage counseling sessions and automated reminders</p>
                    </div>
                    
                    <div class="appointment-layout">
                        <!-- Calendar Section -->
                        <div class="calendar-section">
                            <div class="calendar-header">
                                <div class="calendar-nav">
                                    <button id="prev-month-btn" class="nav-btn">
                                        <i class="fas fa-chevron-left"></i>
                                    </button>
                                    <h2 id="current-month-year"><?= date('F Y') ?></h2>
                                    <button id="next-month-btn" class="nav-btn">
                                        <i class="fas fa-chevron-right"></i>
                                    </button>
                                </div>
                                <div class="calendar-actions">
                                    <div class="counselor-filter-group">
                                        <label for="counselor-filter">Show appointments for</label>
                                        <div class="select-wrapper small-select">
                                            <select id="counselor-filter" name="counselor_filter">
                                                <option value="all">All counselors/admin</option>
                                                <?php foreach ($counselors as $counselor): ?>
                                                    <option value="<?= (int)$counselor['UserID'] ?>"><?= htmlspecialchars($counselor['Username']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <i class="fas fa-chevron-down"></i>
                                        </div>
                                    </div>
                                    <button id="add-appt-btn" class="action-btn">
                                        <i class="fas fa-plus-circle"></i> New Appointment
                                    </button>
                                </div>
                            </div>
                            
                            <div class="calendar-grid-container">
                                <div id="calendar-grid" class="calendar-grid">
                                    <!-- Day labels -->
                                    <div class="day-label">Sunday</div>
                                    <div class="day-label">Monday</div>
                                    <div class="day-label">Tuesday</div>
                                    <div class="day-label">Wednesday</div>
                                    <div class="day-label">Thursday</div>
                                    <div class="day-label">Friday</div>
                                    <div class="day-label">Saturday</div>
                                    
                                    <!-- Calendar cells will be populated by JavaScript -->
                                </div>
                            </div>
                        </div>
                        
                        <!-- Sidebar Section -->
                        <div class="appointment-sidebar">
                            <!-- Pending Requests -->
                            <div class="settings-card">
                                <div class="settings-card-header">
                                    <div class="settings-card-icon orange-bg">
                                        <i class="fas fa-clock"></i>
                                    </div>
                                    <h3>Pending Requests</h3>
                                    <span class="section-badge" id="pending-count">0</span>
                                </div>
                                <div class="settings-card-body">
                                    <div class="appointment-list" id="pending-requests-list">
                                        <div class="empty-state">
                                            <i class="fas fa-check-circle"></i>
                                            <p>No pending requests</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Upcoming Appointments -->
                            <div class="settings-card">
                                <div class="settings-card-header">
                                    <div class="settings-card-icon">
                                        <i class="fas fa-calendar-day"></i>
                                    </div>
                                    <h3>Today's Appointments</h3>
                                    <span class="section-badge"><?= $todayCount ?></span>
                                </div>
                                <div class="settings-card-body">
                                    <div class="appointment-list" id="today-appointments">
                                        <?php if (empty($todayAppointments)): ?>
                                            <div class="empty-state">
                                                <i class="fas fa-calendar-times"></i>
                                                <p>No appointments scheduled for today</p>
                                            </div>
                                        <?php else: ?>
                                            <?php foreach ($todayAppointments as $appointment): ?>
                                            <div class="appointment-item" data-id="<?= $appointment['appointment_id'] ?>">
                                                <div class="appointment-time">
                                                    <span class="time"><?= date('g:i A', strtotime($appointment['appointment_date'])) ?></span>
                                                    <span class="duration"><?= $appointment['duration_minutes'] ?> min</span>
                                                </div>
                                                <div class="appointment-details">
                                                    <h4><?= htmlspecialchars($appointment['student_name']) ?></h4>
                                                    <p class="appointment-type <?= $appointment['appointment_type'] ?>">
                                                        <?= ucfirst($appointment['appointment_type']) ?>
                                                    </p>
                                                    <?php
                                                        // Display appointment status badge
                                                        $status = strtolower(trim($appointment['status'] ?? 'scheduled'));
                                                        $createdByRole = strtolower(trim($appointment['created_by_role'] ?? ''));
                                                        $statusClass = '';
                                                        $statusText = '';
                                                        $statusIcon = '';
                                                        
                                                        if ($status === 'confirmed') {
                                                            $statusClass = 'status-confirmed';
                                                            $statusText = 'Confirmed by Student';
                                                            $statusIcon = 'fa-check-circle';
                                                        } elseif ($status === 'declined') {
                                                            $statusClass = 'status-declined';
                                                            $statusText = 'Declined by Student';
                                                            $statusIcon = 'fa-times-circle';
                                                        } elseif ($status === 'accepted') {
                                                            $statusClass = 'status-accepted';
                                                            $statusText = 'Accepted';
                                                            $statusIcon = 'fa-check';
                                                        } elseif ($status === 'rejected') {
                                                            $statusClass = 'status-rejected';
                                                            $statusText = 'Rejected';
                                                            $statusIcon = 'fa-ban';
                                                        } elseif ($status === 'cancelled') {
                                                            $statusClass = 'status-cancelled';
                                                            $statusText = 'Cancelled';
                                                            $statusIcon = 'fa-times';
                                                        } elseif ($status === 'completed') {
                                                            $statusClass = 'status-completed';
                                                            $statusText = 'Completed';
                                                            $statusIcon = 'fa-check-double';
                                                        } elseif ($status === 'scheduled' && $createdByRole === 'student') {
                                                            $statusClass = 'status-pending-approval';
                                                            $statusText = 'Pending Approval';
                                                            $statusIcon = 'fa-clock';
                                                        } elseif ($status === 'scheduled') {
                                                            $statusClass = 'status-pending-confirmation';
                                                            $statusText = 'Pending Student Confirmation';
                                                            $statusIcon = 'fa-hourglass-half';
                                                        }
                                                        
                                                        if ($statusText): ?>
                                                    <span class="appointment-status-badge <?= $statusClass ?>" style="display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 12px; font-size: 0.85em; margin-top: 6px;">
                                                        <i class="fas <?= $statusIcon ?>"></i>
                                                        <?= $statusText ?>
                                                    </span>
                                                    <?php endif; ?>
                                                    <p class="appointment-notes"><?= htmlspecialchars($appointment['notes'] ?? 'No notes') ?></p>
                                                    <?php if (!empty($appointment['created_by_name'])): ?>
                                                    <p class="scheduled-by" style="font-size:0.9em; color:var(--text-medium); margin-top:6px;">
                                                        <i class="fas <?= ($appointment['created_by_role'] === 'Student') ? 'fa-user' : 'fa-user-tie' ?>" style="margin-right:6px"></i>
                                                        <?= htmlspecialchars($appointment['created_by_name']) ?>
                                                        <?php if (!empty($appointment['created_by_role'])): ?>
                                                            (<?= htmlspecialchars($appointment['created_by_role']) ?>)
                                                        <?php endif; ?>
                                                    </p>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="appointment-actions">
                                                    <?php
                                                        $createdByRole = strtolower(trim($appointment['created_by_role'] ?? ''));
                                                        $statusLower = strtolower(trim($appointment['status'] ?? ''));
                                                    ?>
                                                    <?php if ($createdByRole === 'student' && ($statusLower === '' || $statusLower === 'scheduled')): ?>
                                                        <button class="icon-btn accept-appt" title="Accept" data-id="<?= $appointment['appointment_id'] ?>" style="color:var(--success)">
                                                            <i class="fas fa-check"></i>
                                                        </button>
                                                        <button class="icon-btn reject-appt" title="Decline" data-id="<?= $appointment['appointment_id'] ?>" style="color:var(--danger)">
                                                            <i class="fas fa-ban"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                    <button class="icon-btn edit-appt" title="Edit" data-id="<?= $appointment['appointment_id'] ?>">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="icon-btn delete-appt" title="Cancel" data-id="<?= $appointment['appointment_id'] ?>">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                </div>
                                            </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Reminder Settings -->
                            <div class="settings-card">
                                <div class="settings-card-header">
                                    <div class="settings-card-icon">
                                        <i class="fas fa-bell"></i>
                                    </div>
                                    <h3>Reminder Settings</h3>
                                </div>
                                <div class="settings-card-body">
                                    <div class="setting-item">
                                        <p style="font-size:0.9em; color:var(--text-medium); margin-bottom:10px;">
                                            <i class="fas fa-info-circle"></i> Default Schedule:
                                        </p>
                                        <ul style="font-size:0.9em; color:var(--text-dark); padding-left:20px; margin:0;">
                                            <li>Initial Notification (Upon Scheduling)</li>
                                            <li>24 Hours Before Appointment</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Legend -->
                            <div class="settings-card">
                                <div class="settings-card-header">
                                    <div class="settings-card-icon">
                                        <i class="fas fa-palette"></i>
                                    </div>
                                    <h3>Appointment Types</h3>
                                </div>
                                <div class="settings-card-body">
                                    <div class="legend-container">
                                        <div class="legend-item">
                                            <span class="color-indicator counseling"></span>
                                            <span class="legend-label">Counseling Session</span>
                                        </div>
                                        <div class="legend-item">
                                            <span class="color-indicator followup"></span>
                                            <span class="legend-label">Follow-up Session</span>
                                        </div>
                                        <div class="legend-item">
                                            <span class="color-indicator admin"></span>
                                            <span class="legend-label">Admin Meeting</span>
                                        </div>
                                        <div class="legend-item">
                                            <span class="color-indicator emergency"></span>
                                            <span class="legend-label">Emergency Session</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <!-- New Appointment Modal -->
    <div id="new-appointment-modal" class="modal-overlay">
        <div class="modal-container">
            <div class="modal-header">
                <h2><i class="fas fa-calendar-plus"></i> Schedule New Appointment</h2>
                <button class="close-modal">&times;</button>
            </div>
            
            <div class="modal-body">
                <form id="new-appointment-form">
                    <div class="form-section">
                        <h3>Appointment Details</h3>
                        <div class="form-row">
                            <div class="input-group">
                                <label for="appointment-date">Date <span class="required">*</span></label>
                                <input type="date" id="appointment-date" name="appointment_date" required>
                            </div>
                            <div class="input-group">
                                <label for="appointment-time">Time <span class="required">*</span></label>
                                <input type="time" id="appointment-time" name="appointment_time" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="input-group">
                                <label for="appointment-duration">Duration <span class="required">*</span></label>
                                <div class="select-wrapper">
                                    <select id="appointment-duration" name="appointment_duration" required>
                                        <option value="30">30 minutes</option>
                                        <option value="45" selected>45 minutes</option>
                                        <option value="60">60 minutes</option>
                                        <option value="90">90 minutes</option>
                                    </select>
                                    <i class="fas fa-chevron-down"></i>
                                </div>
                            </div>
                            <div class="input-group">
                                <label for="appointment-type">Type <span class="required">*</span></label>
                                <div class="select-wrapper">
                                    <select id="appointment-type" name="appointment_type" required>
                                        <option value="counseling">Counseling Session</option>
                                        <option value="followup">Follow-up Session</option>
                                        <option value="admin">Admin Meeting</option>
                                        <option value="emergency">Emergency Session</option>
                                    </select>
                                    <i class="fas fa-chevron-down"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3>Student Information</h3>
                        <div class="input-group full-width">
                            <label for="student-id-search">Search Student by ID or Name <span class="required">*</span></label>
                            <input type="text" id="student-id-search" placeholder="Type School ID or name..." autocomplete="off" />
                            <input type="hidden" id="student-select" name="student_id" required />
                            <div id="student-search-dropdown" class="search-dropdown" style="display:none; position:fixed; z-index:9999;"></div>
                            <small class="hint">Start typing a School ID (numeric) or student name and select a suggestion.</small>
                        </div>
                        
                        <div class="input-group full-width">
                            <label for="assigned-counselor-name">Assigned Counselor <span class="required">*</span></label>
                            <input type="hidden" id="assigned-counselor" name="assigned_counselor" />
                            <input type="text" id="assigned-counselor-name" readonly placeholder="Auto-populated when a student is selected" />
                            <small class="hint">Counselor is assigned automatically from the student's active case assignment.</small>
                        </div>

                        <div class="input-group full-width">
                            <label for="case-select">Related Case (Optional)</label>
                            <div class="select-wrapper">
                                <select id="case-select" name="case_id">
                                    <option value="">Select a case (optional)</option>
                                    <!-- Cases will be populated dynamically based on student selection -->
                                </select>
                                <i class="fas fa-chevron-down"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3>Additional Details</h3>
                        <div class="input-group full-width">
                            <label for="appointment-notes">Notes</label>
                            <textarea id="appointment-notes" name="appointment_notes" rows="3" placeholder="Add any additional notes about this appointment..."></textarea>
                        </div>
                        
                        <div class="input-group full-width">
                            <label for="appointment-location">Location</label>
                            <input type="text" id="appointment-location" name="appointment_location" placeholder="e.g. Guidance Office" />
                        </div>

                        <div class="input-group full-width" id="appointment-status-group" style="display:none;">
                            <label for="appointment-status">Status</label>
                            <div class="select-wrapper">
                                <select id="appointment-status" name="appointment_status">
                                    <option value="Accepted">Accepted</option>
                                    <option value="completed">Completed</option>
                                    <option value="cancelled">Cancelled</option>
                                </select>
                                <i class="fas fa-chevron-down"></i>
                            </div>
                        </div>

                        <div class="checkbox-group">
                            <input type="checkbox" id="send-reminder" name="send_reminder" checked>
                            <label for="send-reminder">Send automated reminder to student</label>
                        </div>
                    </div>
                </form>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="action-btn secondary-btn" id="cancel-appointment">Cancel</button>
                <button type="button" class="action-btn secondary-btn" id="clear-appointment">Clear All</button>
                <button type="button" class="action-btn danger-btn" id="delete-appointment" style="display: none;">
                    <i class="fas fa-trash"></i> Delete
                </button>
                <button type="button" class="action-btn" id="submit-appointment">Schedule Appointment</button>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="delete-confirmation-modal" class="modal-overlay">
        <div class="modal-container">
            <div class="modal-header">
                <h2><i class="fas fa-exclamation-triangle"></i> Confirm Deletion</h2>
                <button class="close-modal">&times;</button>
            </div>
            
            <div class="modal-body">
                <p style="font-size: 1em; color: var(--text-medium); margin-bottom: 20px;">
                    Are you sure you want to delete this appointment? This action cannot be undone.
                </p>
                <div style="padding: 15px; background-color: #fef5f5; border-left: 4px solid var(--danger); border-radius: 4px;">
                    <p style="margin: 0; color: var(--danger); font-weight: 500;">
                        <i class="fas fa-info-circle"></i> Once deleted, this appointment will be marked as cancelled and removed from the calendar.
                    </p>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="action-btn secondary-btn" id="cancel-delete">Cancel</button>
                <button type="button" class="action-btn danger-btn" id="confirm-delete">
                    <i class="fas fa-trash"></i> Delete Appointment
                </button>
            </div>
        </div>
    </div>

    <!-- Success Notification -->
    <div id="success-notification" class="notification success">
        <div class="notification-content">
            <i class="fas fa-check-circle"></i>
            <div class="notification-text">
                <h4>Appointment Scheduled Successfully!</h4>
                <p>New appointment has been added to the calendar.</p>
            </div>
            <button class="notification-close">&times;</button>
        </div>
    </div>

    <script src="../admin_script.js"></script>
    <script src="appointment_scheduling.js"></script>
</body>
</html>