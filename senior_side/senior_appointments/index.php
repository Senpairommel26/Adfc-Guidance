<?php
require_once '../../config.php';

if (!isLoggedIn() || (($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? '')) !== 'Senior Counselor')) {
    header('Location: ../../login_section.php');
    exit();
}

$page_title = 'Manage Appointments';
$currentUser = $_SESSION['user_id'];
$userName = $_SESSION['username'];

$stmt = $pdo->prepare('
    SELECT u.FirstName AS FName, u.LastName AS LName, sp.profile_picture 
    FROM staff_profiles sp 
    LEFT JOIN users u ON u.UserID = sp.UserID 
    WHERE sp.UserID = ?
');
$stmt->execute([$currentUser]);
$staffProfile = $stmt->fetch(PDO::FETCH_ASSOC);

$fullName = $staffProfile ? $staffProfile['FName'] . ' ' . $staffProfile['LName'] : $userName;
$profilePicPath = !empty($staffProfile['profile_picture']) ? '../../' . htmlspecialchars($staffProfile['profile_picture']) : 'https://ui-avatars.com/api/?name=' . urlencode($fullName) . '&background=004aad&color=fff';

require_once __DIR__ . '/includes/appointments_functions.php';
$appointmentsHelper = new SeniorAppointmentsFunctions($currentUser);
$stats              = $appointmentsHelper->getDashboardStats();
$todayAppointments  = $appointmentsHelper->getTodayAppointments();
$activeCases        = $appointmentsHelper->getActiveCaseStudents();

$today = new DateTime();
$week_offset = isset($_GET['week_offset']) ? intval($_GET['week_offset']) : 0;
$weekStart = clone $today;
$weekStart->modify('Sunday this week');
if ($week_offset !== 0) {
    // shift the week by the provided offset (can be negative)
    $weekStart->modify(($week_offset > 0 ? '+' : '') . $week_offset . ' week');
}
$weekEnd = clone $weekStart;
$weekEnd->modify('+6 days');

$weekAppointments = $appointmentsHelper->getWeekAppointments($weekStart);

$weekDays = [];
for ($i = 0; $i < 7; $i++) {
    $day = clone $weekStart;
    $day->modify('+' . $i . ' days');
    $weekDays[] = $day;
}

$timeSlots = [];
for ($h = 8; $h <= 17; $h++) {
    $timeSlots[] = sprintf('%02d:00', $h);
}

$calendarAppointments = [];
foreach ($weekAppointments as $appt) {
    $startDt = new DateTime($appt['appointment_date']);
    $dayKey  = $startDt->format('Y-m-d');
    $slotKey = $startDt->format('H:00');

    if (!isset($calendarAppointments[$dayKey])) {
        $calendarAppointments[$dayKey] = [];
    }
    if (!isset($calendarAppointments[$dayKey][$slotKey])) {
        $calendarAppointments[$dayKey][$slotKey] = [];
    }
    $calendarAppointments[$dayKey][$slotKey][] = $appt;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - ADFC Guidance</title>
    <link rel="stylesheet" href="../../admin_side/admin_base.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="../sidebar.css">
    <link rel="stylesheet" href="../senior_dashboard/senior_counselor_dashboard.css">
    <link rel="stylesheet" href="senior_counselor_appointments.css">
</head>
<body>
    <div class="dashboard-layout">
        <?php require_once('../sidebar.php'); ?>

        <main class="main-content">
            <header class="topbar">
                <div class="page-title"><?php echo htmlspecialchars($page_title); ?></div>
                <div class="topbar-actions">
                    <div class="notification-icon">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge"><?php echo (int)(is_array($todayAppointments) ? count($todayAppointments) : 0); ?></span>
                    </div>
                    <div class="user-profile" data-user-id="<?php echo $currentUser; ?>">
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
                <div class="welcome-section">
                    <h1>Appointment Scheduling &amp; Calendar</h1>
                    <p>Manage your counseling sessions and team meetings</p>
                </div>

                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon blue-bg">
                            <i class="fas fa-calendar-day"></i>
                        </div>
                        <div class="stat-info">
                            <p>Today's Appointments</p>
                            <span class="stat-number"><?php echo (int)$stats['today_total']; ?></span>
                            <span class="stat-detail">Scheduled for today</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon orange-bg">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stat-info">
                            <p>This Week</p>
                            <span class="stat-number"><?php echo (int)$stats['week_total']; ?></span>
                            <span class="stat-change positive">
                                <i class="fas fa-arrow-up"></i>
                                <?php echo max(0, (int)$stats['week_total'] - (int)$stats['last_week_total']); ?> vs last week
                            </span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon green-bg">
                            <i class="fas fa-user-check"></i>
                        </div>
                        <div class="stat-info">
                            <p>Availability</p>
                            <span class="stat-number"><?php echo (int)$stats['availability_pct']; ?>%</span>
                            <span class="stat-change negative"><i class="fas fa-clock"></i> <?php echo (int)$stats['open_slots']; ?> slots open</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon red-bg">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <div class="stat-info">
                            <p>Rescheduling Needed</p>
                            <span class="stat-number"><?php echo (int)$stats['reschedule_count']; ?></span>
                            <span class="stat-change negative"><i class="fas fa-exclamation-circle"></i> Needs review</span>
                        </div>
                    </div>
                </div>

                <div class="dashboard-actions">
                    <button class="action-btn" id="new-appointment-btn">
                        <i class="fas fa-plus"></i> Book New Meeting
                    </button>
                    <button class="action-btn secondary-btn" id="toggle-availability-btn">
                        <i class="fas fa-toggle-on"></i> Toggle Availability
                    </button>
                </div>

                <div class="appointment-layout">
                    <!-- NEW: Pending Student Requests Section -->
                    <div class="chart-section" style="grid-column: 1 / -1; margin-bottom: 20px;">
                        <div class="chart-header">
                            <h3><i class="fas fa-clock"></i> Pending Student Appointment Requests</h3>
                            <div class="chart-actions">
                                <span class="section-badge" id="sc-pending-count">0</span>
                                <button class="action-btn secondary-btn small-btn" id="sc-refresh-pending-btn" type="button">
                                    <i class="fas fa-sync"></i> Refresh
                                </button>
                            </div>
                        </div>
                        <div class="chart-content">
                            <div id="sc-pending-requests-list" class="appointment-list" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 15px;">
                                <div class="empty-state" style="grid-column: 1 / -1;">
                                    <i class="fas fa-check-circle"></i>
                                    <p>No pending student requests</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="chart-section calendar-panel">
                        <div class="chart-header">
                            <h3><?php echo $weekStart->format('F Y'); ?> - Weekly View</h3>
                            <div class="chart-actions">
                                <span class="section-badge"><?php echo count($weekAppointments); ?> appointments</span>
                                <div class="calendar-controls">
                                    <button id="prev-week-btn" class="action-btn secondary-btn small-btn" type="button">
                                        <i class="fas fa-chevron-left"></i>
                                    </button>
                                        <span id="week-range-label"><?php echo $weekStart->format('M j') . ' - ' . $weekEnd->format('M j'); ?></span>
                                        <button id="next-week-btn" class="action-btn secondary-btn small-btn" type="button">
                                        <i class="fas fa-chevron-right"></i>
                                    </button>
                                        <select id="view-select" class="filter-select">
                                        <option>Week View</option>
                                        <option>Month View</option>
                                        <option>Day View</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="chart-content">
                            <div class="calendar-grid">
                                <div class="calendar-header-cell">Time</div>
                                <?php foreach ($weekDays as $day): ?>
                                    <?php
                                        $isToday     = $day->format('Y-m-d') === (new DateTime())->format('Y-m-d');
                                        $headerClass = $isToday ? 'calendar-header-cell active-day' : 'calendar-header-cell';
                                    ?>
                                    <div class="<?php echo $headerClass; ?>">
                                        <?php echo $day->format('D j'); ?>
                                    </div>
                                <?php endforeach; ?>

                                <?php foreach ($timeSlots as $slot): ?>
                                    <div class="time-cell"><?php echo date('g:i A', strtotime($slot)); ?></div>
                                    <?php foreach ($weekDays as $day): ?>
                                        <?php
                                            $dayKey  = $day->format('Y-m-d');
                                            $slotKey = $slot;
                                            $cellAppointments = $calendarAppointments[$dayKey][$slotKey] ?? [];
                                        ?>
                                        <div class="day-cell">
                                            <?php foreach ($cellAppointments as $appt): ?>
                                                <?php
                                                    $studentName = trim(($appt['FName'] ?? '') . ' ' . ($appt['LName'] ?? ''));
                                                    $apptType    = strtolower($appt['appointment_type'] ?? '');
                                                    $slotClass   = 'academic-slot';

                                                    if (strpos($apptType, 'behavior') !== false) {
                                                        $slotClass = 'behavioral-slot';
                                                    } elseif (strpos($apptType, 'emotion') !== false) {
                                                        $slotClass = 'emotional-slot';
                                                    } elseif (strpos($apptType, 'admin') !== false) {
                                                        $slotClass = 'administrative-slot';
                                                    }
                                                ?>
                                                <div class="appointment-slot <?php echo $slotClass; ?>" data-appointment-id="<?php echo (int)$appt['appointment_id']; ?>" onclick="viewAppointment('<?php echo (int)$appt['appointment_id']; ?>')">
                                                    <strong><?php echo htmlspecialchars($studentName ?: 'Student'); ?></strong>
                                                    <span><?php echo htmlspecialchars($appt['appointment_type'] ?: 'Session'); ?></span>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <div class="sidebar-panel">
                        <div class="chart-section">
                            <div class="chart-header">
                                <h3>Today's Meetings</h3>
                                <div class="chart-actions">
                                    <span class="section-badge"><?php echo date('M j'); ?></span>
                                </div>
                            </div>
                            <div class="chart-content">
                                <div class="appointment-list">
                                    <?php if (!empty($todayAppointments)): ?>
                                        <?php foreach ($todayAppointments as $appt): ?>
                                            <?php
                                                $start   = new DateTime($appt['appointment_date']);
                                                $end     = clone $start;
                                                $end->modify('+' . (int)$appt['duration_minutes'] . ' minutes');
                                                $timeStr = $start->format('g:i A') . ' - ' . $end->format('g:i A');
                                                $student = trim(($appt['FName'] ?? '') . ' ' . ($appt['LName'] ?? ''));
                                                $caseId  = $appt['case_id'];
                                                $badge   = $appt['case_number'] ? 'Case: ' . $appt['case_number'] : 'Case ID: ' . $caseId;
                                                $type    = $appt['appointment_type'] ?: 'Session';
                                            ?>
                                            <div class="appointment-item emotional-slot">
                                                <div class="appointment-icon">
                                                    <i class="fas fa-user-graduate"></i>
                                                </div>
                                                <div class="appointment-details">
                                                    <h4><?php echo htmlspecialchars($student ?: 'Student'); ?></h4>
                                                    <p><?php echo htmlspecialchars($timeStr); ?></p>
                                                    <span class="case-id"><?php echo htmlspecialchars($badge); ?></span>
                                                    <?php
                                                        // Display appointment status badge
                                                        $statusLowerDisplay = strtolower(trim((string)($appt['status'] ?? 'scheduled')));
                                                        $createdByRoleDisplay = strtolower(trim((string)($appt['created_by_role'] ?? '')));
                                                        $statusClass = '';
                                                        $statusText = '';
                                                        $statusIcon = '';
                                                        
                                                        if ($statusLowerDisplay === 'confirmed') {
                                                            $statusClass = 'status-confirmed';
                                                            $statusText = 'Confirmed by Student';
                                                            $statusIcon = 'fa-check-circle';
                                                        } elseif ($statusLowerDisplay === 'declined') {
                                                            $statusClass = 'status-declined';
                                                            $statusText = 'Declined by Student';
                                                            $statusIcon = 'fa-times-circle';
                                                        } elseif ($statusLowerDisplay === 'accepted') {
                                                            $statusClass = 'status-accepted';
                                                            $statusText = 'Accepted';
                                                            $statusIcon = 'fa-check';
                                                        } elseif ($statusLowerDisplay === 'rejected') {
                                                            $statusClass = 'status-rejected';
                                                            $statusText = 'Rejected';
                                                            $statusIcon = 'fa-ban';
                                                        } elseif ($statusLowerDisplay === 'cancelled') {
                                                            $statusClass = 'status-cancelled';
                                                            $statusText = 'Cancelled';
                                                            $statusIcon = 'fa-times';
                                                        } elseif ($statusLowerDisplay === 'completed') {
                                                            $statusClass = 'status-completed';
                                                            $statusText = 'Completed';
                                                            $statusIcon = 'fa-check-double';
                                                        } elseif ($statusLowerDisplay === 'scheduled' && $createdByRoleDisplay === 'student') {
                                                            $statusClass = 'status-pending-approval';
                                                            $statusText = 'Pending Approval';
                                                            $statusIcon = 'fa-clock';
                                                        } elseif ($statusLowerDisplay === 'scheduled') {
                                                            $statusClass = 'status-pending-confirmation';
                                                            $statusText = 'Pending Student Confirmation';
                                                            $statusIcon = 'fa-hourglass-half';
                                                        }
                                                        
                                                        if ($statusText): ?>
                                                    <span class="appointment-status-badge <?php echo $statusClass; ?>" style="display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 12px; font-size: 0.8em; margin-top: 6px;">
                                                        <i class="fas <?php echo $statusIcon; ?>"></i>
                                                        <?php echo $statusText; ?>
                                                    </span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="appointment-actions">
                                                    <button class="action-btn secondary-btn small-btn" type="button" onclick="viewAppointment('<?php echo (int)$appt['appointment_id']; ?>')">
                                                        <i class="fas fa-eye"></i> View
                                                    </button>
                                                    <?php
                                                        $createdByRole = strtolower(trim((string)($appt['created_by_role'] ?? '')));
                                                        $statusLower   = strtolower(trim((string)($appt['status'] ?? '')));
                                                    ?>
                                                    <?php if ($createdByRole === 'student' && ($statusLower === '' || $statusLower === 'scheduled')): ?>
                                                        <button class="action-btn primary-btn small-btn" type="button" onclick="updateAppointmentStatus('<?php echo (int)$appt['appointment_id']; ?>', 'Accepted')">
                                                            <i class="fas fa-check"></i> Accept
                                                        </button>
                                                        <button class="action-btn secondary-btn small-btn" type="button" onclick="updateAppointmentStatus('<?php echo (int)$appt['appointment_id']; ?>', 'Rejected')">
                                                            <i class="fas fa-ban"></i> Decline
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="appointment-item available-slot">
                                            <div class="appointment-icon">
                                                <i class="fas fa-calendar-check"></i>
                                            </div>
                                            <div class="appointment-details">
                                                <h4>No meetings scheduled</h4>
                                                <p>Use Quick Booking to add a new appointment.</p>
                                                <span class="case-id">Today</span>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="chart-section">
                            <div class="chart-header">
                                <h3>Quick Booking</h3>
                                <div class="chart-actions">
                                    <span>New Appointment</span>
                                </div>
                            </div>
                            <div class="chart-content">
                                <form id="book-appointment-form" class="booking-form">
                                    <div class="form-group">
                                        <label for="student-select">Student/Client</label>
                                        <select id="student-select" class="form-input" required>
                                            <option value="">Select Active Case Student</option>
                                            <?php foreach ($activeCases as $case): ?>
                                                <?php
                                                    $studentName = trim(($case['FName'] ?? '') . ' ' . ($case['LName'] ?? ''));
                                                    $label       = $studentName . ' (Case ' . htmlspecialchars($case['case_number']) . ')';
                                                ?>
                                                <option value="<?php echo (int)$case['case_id']; ?>" data-studid="<?php echo (int)$case['StudID']; ?>">
                                                    <?php echo htmlspecialchars($label); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label for="meeting-date">Date</label>
                                        <input type="date" id="meeting-date" class="form-input" value="<?php echo date('Y-m-d'); ?>" required>
                                    </div>

                                    <div class="form-group">
                                        <label for="meeting-time">Time</label>
                                        <input type="time" id="meeting-time" class="form-input" value="<?php echo date('H:i'); ?>" required>
                                    </div>

                                    <div class="form-group">
                                        <label for="appointment-type">Type</label>
                                        <select id="appointment-type" class="form-input" required>
                                            <option value="Counseling">Counseling Session</option>
                                            <option value="Follow-up">Follow-up Session</option>
                                            <option value="Admin">Admin Meeting</option>
                                            <option value="Emergency">Emergency Session</option>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label for="location">Location</label>
                                        <input type="text" id="location" class="form-input" placeholder="e.g. Guidance Office" value="Guidance Office">
                                    </div>

                                    <div class="form-group">
                                        <label for="duration">Duration</label>
                                        <select id="duration" class="form-input" required>
                                            <option value="30m">30 minutes</option>
                                            <option value="45m">45 minutes</option>
                                            <option value="1h">1 hour</option>
                                        </select>
                                    </div>

                                    <button type="submit" class="action-btn full-width-btn">
                                        <i class="fas fa-calendar-check"></i> Confirm Appointment
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <div id="profileUploadModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Update Profile Picture</h3>
                <span class="modal-close">&times;</span>
            </div>
            <div class="modal-body">
                <div class="upload-area">
                    <div class="current-profile">
                        <img id="modalProfilePreview" src="<?php echo $profilePicPath; ?>" alt="Current Profile">
                        <p>Current Profile Picture</p>
                    </div>
                    <div class="upload-section">
                        <div class="upload-dropzone" id="uploadDropzone">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <p>Drag &amp; drop an image here or click to browse</p>
                            <small>Supported formats: JPG, PNG, GIF (Max: 2MB)</small>
                        </div>
                        <input type="file" id="profileFileInput" accept="image/*" style="display: none;">
                    </div>
                </div>
                <div class="upload-preview" id="uploadPreview" style="display: none;">
                    <img id="previewImage" src="" alt="Preview">
                    <div class="preview-actions">
                        <button type="button" class="btn btn-secondary" id="cancelUpload">Cancel</button>
                        <button type="button" class="btn btn-primary" id="confirmUpload">Upload Picture</button>
                    </div>
                </div>
                <div class="upload-progress" id="uploadProgress" style="display: none;">
                    <div class="progress-bar">
                        <div class="progress-fill" id="progressFill"></div>
                    </div>
                    <p id="progressText">Uploading...</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Confirmation Modal -->
    <div id="confirmation-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="confirmation-title">Confirm Action</h3>
                <span class="modal-close">&times;</span>
            </div>
            <div class="modal-body">
                <p id="confirmation-message">Are you sure you want to proceed?</p>
            </div>
            <div class="modal-actions">
                <button id="confirm-cancel-btn" class="action-btn secondary">Cancel</button>
                <button id="confirm-yes-btn" class="action-btn primary">Yes, Proceed</button>
            </div>
        </div>
    </div>

    <!-- Appointment Details Modal -->
    <div id="appointment-details-modal" class="modal">
        <div class="modal-content" style="max-width: 600px;">
            <div class="modal-header">
                <h3>Session Details</h3>
                <span class="modal-close">&times;</span>
            </div>
            <div class="modal-body">
                <div id="modal-loading" style="text-align: center; padding: 20px;">
                    <i class="fas fa-spinner fa-spin fa-2x"></i>
                    <p>Loading details...</p>
                </div>
                <div id="modal-details-content" style="display: none;">
                    <div class="appointment-details-grid" style="grid-template-columns: 1fr 1fr; gap: 20px; display: grid;">
                        <div class="detail-item">
                            <h4>Student</h4>
                            <p id="modal-student-name"></p>
                            <span class="case-id" id="modal-school-id"></span>
                        </div>
                        <div class="detail-item">
                            <h4>Case</h4>
                            <p id="modal-case-number"></p>
                            <span class="case-id" id="modal-case-id"></span>
                        </div>
                        <div class="detail-item">
                            <h4>Date &amp; Time</h4>
                            <p id="modal-date"></p>
                            <span class="case-id" id="modal-time"></span>
                        </div>
                        <div class="detail-item">
                            <h4>Type &amp; Location</h4>
                            <p id="modal-type"></p>
                            <span class="case-id" id="modal-location"></span>
                        </div>
                        <div class="detail-item" style="grid-column: span 2;">
                            <h4>Status</h4>
                            <p id="modal-status"></p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-actions">
                <button class="action-btn secondary-btn modal-close-btn">Close</button>
            </div>
        </div>
    </div>

    <script src="../../admin_side/admin_script.js"></script>
    <script src="../senior_dashboard/senior_counselor_dashboard.js"></script>
    <script src="senior_counselor_appointments.js"></script>
</body>
</html>
