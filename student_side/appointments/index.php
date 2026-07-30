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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ADFC Guidance - My Appointments</title>
    <link rel="stylesheet" href="../../admin_side/admin_base.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <!-- Reuse student dashboard theme for consistent header/nav styling -->
    <link rel="stylesheet" href="../dashboard/student_dashboard.css">
    <link rel="stylesheet" href="student_appointments.css">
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
                <a href="../dashboard/" class="nav-link">
                    <i class="fas fa-home"></i> Dashboard
                </a>
                <a href="../appointments/" class="nav-link active">
                    <i class="fas fa-calendar-alt"></i> Appointments
                </a>
                <a href="../dashboard/pending_reports.php" class="nav-link">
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
            <h1>My Appointments</h1>
            <p>Schedule and manage your guidance counseling sessions</p>
            <!-- Debug: Student ID: <?= htmlspecialchars($student_id) ?> -->
            <script>
                console.log('Student ID from PHP: <?= htmlspecialchars($student_id) ?>');
            </script>
        </div>

        <div class="appointments-container">
            <div class="appointments-header">
                <div class="header-actions">
                    <button class="action-btn" onclick="showScheduleModal()">
                        <i class="fas fa-plus"></i> Schedule New Appointment
                    </button>
                </div>
                <div class="view-toggles">
                    <button class="view-toggle active" data-view="upcoming">Upcoming</button>
                    <button class="view-toggle" data-view="past">Past</button>
                    <button class="view-toggle" data-view="cancelled">Cancelled</button>
                </div>
            </div>

            <div class="appointments-list" id="appointments-container">
                <!-- Appointments will be loaded via AJAX -->
            </div>
        </div>
    </main>

    <!-- Schedule Appointment Modal -->
    <div id="schedule-modal" class="modal-overlay">
        <div class="modal-container large-modal">
            <div class="modal-header">
                <h2><i class="fas fa-calendar-plus"></i> Schedule New Appointment</h2>
                <button class="close-modal">&times;</button>
            </div>
            <div class="modal-body">
                <form id="schedule-form">
                    <div class="form-row">
                        <div class="input-group">
                            <label for="appointment-type">Appointment Type *</label>
                            <select id="appointment-type" name="appointment_type" required>
                                <option value="">Select Type</option>
                                <option value="Academic Counseling">Academic Counseling</option>
                                <option value="Career Guidance">Career Guidance</option>
                                <option value="Personal Counseling">Personal Counseling</option>
                                <option value="Crisis Intervention">Crisis Intervention</option>
                                <option value="Follow-up Session">Follow-up Session</option>
                            </select>
                        </div>
                        <div class="input-group">
                            <label for="preferred-date">Preferred Date *</label>
                            <input type="date" id="preferred-date" name="preferred_date" required min="<?= date('Y-m-d') ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="input-group">
                            <label for="preferred-time">Preferred Time *</label>
                            <select id="preferred-time" name="preferred_time" required>
                                <option value="">Select Time</option>
                                <option value="08:00">8:00 AM</option>
                                <option value="09:00">9:00 AM</option>
                                <option value="10:00">10:00 AM</option>
                                <option value="11:00">11:00 AM</option>
                                <option value="13:00">1:00 PM</option>
                                <option value="14:00">2:00 PM</option>
                                <option value="15:00">3:00 PM</option>
                                <option value="16:00">4:00 PM</option>
                            </select>
                        </div>
                        <div class="input-group">
                            <label for="duration">Duration *</label>
                            <select id="duration" name="duration" required>
                                <option value="30">30 minutes</option>
                                <option value="45" selected>45 minutes</option>
                                <option value="60">60 minutes</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="input-group">
                        <label for="location">Preferred Location</label>
                        <select id="location" name="location">
                            <option value="Guidance Office">Guidance Office</option>
                            <option value="Conference Room">Conference Room</option>
                            <option value="Online Meeting">Online Meeting</option>
                        </select>
                    </div>
                    
                    <div class="input-group">
                        <label for="concern">Concern/Reason *</label>
                        <textarea id="concern" name="concern" rows="4" placeholder="Please describe the reason for your appointment..." required></textarea>
                    </div>
                    
                    <div class="input-group">
                        <label for="urgency">Urgency Level</label>
                        <select id="urgency" name="urgency">
                            <option value="Low">Low</option>
                            <option value="Medium" selected>Medium</option>
                            <option value="High">High</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="action-btn secondary-btn" onclick="hideScheduleModal()">Cancel</button>
                <button type="button" class="action-btn" onclick="scheduleAppointment()">
                    <i class="fas fa-calendar-check"></i> Schedule Appointment
                </button>
            </div>
        </div>
    </div>

    <!-- Edit Appointment Modal -->
    <div id="edit-modal" class="modal-overlay">
        <div class="modal-container large-modal">
            <div class="modal-header">
                <h2><i class="fas fa-calendar-edit"></i> Edit Appointment</h2>
                <button class="close-modal" onclick="hideEditModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="edit-form">
                    <input type="hidden" id="edit-appointment-id" name="appointment_id">
                    
                    <div class="form-row">
                        <div class="input-group">
                            <label for="edit-appointment-type">Appointment Type *</label>
                            <select id="edit-appointment-type" name="appointment_type" required>
                                <option value="">Select Type</option>
                                <option value="Academic Counseling">Academic Counseling</option>
                                <option value="Career Guidance">Career Guidance</option>
                                <option value="Personal Counseling">Personal Counseling</option>
                                <option value="Crisis Intervention">Crisis Intervention</option>
                                <option value="Follow-up Session">Follow-up Session</option>
                            </select>
                        </div>
                        <div class="input-group">
                            <label for="edit-preferred-date">Preferred Date *</label>
                            <input type="date" id="edit-preferred-date" name="preferred_date" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="input-group">
                            <label for="edit-preferred-time">Preferred Time *</label>
                            <select id="edit-preferred-time" name="preferred_time" required>
                                <option value="">Select Time</option>
                                <option value="08:00">8:00 AM</option>
                                <option value="09:00">9:00 AM</option>
                                <option value="10:00">10:00 AM</option>
                                <option value="11:00">11:00 AM</option>
                                <option value="13:00">1:00 PM</option>
                                <option value="14:00">2:00 PM</option>
                                <option value="15:00">3:00 PM</option>
                                <option value="16:00">4:00 PM</option>
                            </select>
                        </div>
                        <div class="input-group">
                            <label for="edit-duration">Duration *</label>
                            <select id="edit-duration" name="duration" required>
                                <option value="30">30 minutes</option>
                                <option value="45">45 minutes</option>
                                <option value="60">60 minutes</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="input-group">
                        <label for="edit-location">Preferred Location</label>
                        <select id="edit-location" name="location">
                            <option value="Guidance Office">Guidance Office</option>
                            <option value="Conference Room">Conference Room</option>
                            <option value="Online Meeting">Online Meeting</option>
                        </select>
                    </div>
                    
                    <div class="input-group">
                        <label for="edit-concern">Concern/Reason *</label>
                        <textarea id="edit-concern" name="concern" rows="4" placeholder="Please describe the reason for your appointment..." required></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="action-btn secondary-btn" onclick="hideEditModal()">Cancel</button>
                <button type="button" class="action-btn" onclick="updateAppointment()">
                    <i class="fas fa-save"></i> Update Appointment
                </button>
            </div>
        </div>
    </div>

    <script src="../../admin_side/admin_script.js"></script>
    <script src="student_appointments.js"></script>
    <script src="../student_mobile.js"></script>
</body>
</html>