<?php
require_once '../../config.php';
require_once '../../admin_side/appointments/includes/appointment_functions.php';

if (!isLoggedIn() || (($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? '')) !== 'General Counselor')) {
    header('Location: ../../login_section.php');
    exit();
}

$currentUser = $_SESSION['user_id'] ?? ($_SESSION['UserID'] ?? null);
$username    = $_SESSION['username'] ?? 'Counselor';

$profilePicPath = 'https://ui-avatars.com/api/?name=' . urlencode($username) . '&background=004aad&color=fff';

if ($currentUser) {
    try {
        $stmt = $pdo->prepare('SELECT sp.FName, sp.LName, sp.profile_picture FROM staff_profiles sp WHERE sp.UserID = ?');
        $stmt->execute([$currentUser]);
        $staffProfile = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($staffProfile) {
            $fullName = trim(($staffProfile['FName'] ?? '') . ' ' . ($staffProfile['LName'] ?? ''));
            if ($fullName !== '') {
                $username = $fullName;
            }
            if (!empty($staffProfile['profile_picture'])) {
                $profilePicPath = '../../' . htmlspecialchars($staffProfile['profile_picture']);
            }
        }
    } catch (PDOException $e) {
        // Fallback to default avatar
    }
}

require_once __DIR__ . '/../gencounselor_appointments/includes/gc_appointments_functions.php';
$gcAppointmentsHelper = new GeneralCounselorAppointmentsFunctions($currentUser);
$todayAppointments    = $gcAppointmentsHelper->getTodayAppointments();

$appointmentId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$appointment   = null;
$errorMessage  = '';

if ($appointmentId <= 0) {
    $errorMessage = 'Invalid appointment identifier.';
} else {
    try {
        $appointment = getAppointmentById($pdo, $appointmentId);
        if (!$appointment) {
            $errorMessage = 'Appointment not found.';
        } elseif ((int)($appointment['UserID'] ?? 0) !== (int)$currentUser) {
            $errorMessage = 'You do not have permission to view this appointment.';
            $appointment  = null;
        }
    } catch (PDOException $e) {
        $errorMessage = 'Error loading appointment details.';
    }
}

$pageTitle = 'Appointment Details';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?> - ADFC Guidance</title>
    <link rel="stylesheet" href="../../admin_side/admin_base.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="../sidebar.css">
    <link rel="stylesheet" href="../gencounselor_dashboard/general_counselor_dashboard.css">
    <link rel="stylesheet" href="general_counselor_appointments.css">
</head>
<body>
    <div class="dashboard-layout">
        <?php require_once('../sidebar.php'); ?>

        <main class="main-content">
            <header class="topbar">
                <div class="page-title"><?php echo htmlspecialchars($pageTitle); ?></div>
                <div class="topbar-actions">
                    <div class="notification-icon">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge"><?php echo (int)(is_array($todayAppointments) ? count($todayAppointments) : 0); ?></span>
                    </div>
                    <div class="user-profile" data-user-id="<?php echo (int)$currentUser; ?>">
                        <div class="user-avatar">
                            <img src="<?php echo $profilePicPath; ?>" alt="<?php echo htmlspecialchars($username); ?>">
                            <div class="user-avatar-overlay">
                                <i class="fas fa-camera"></i>
                            </div>
                            <input type="file" class="user-avatar-input" accept="image/*">
                        </div>
                        <span><?php echo htmlspecialchars($username); ?></span>
                    </div>
                    <a href="../../login/logout.php" class="action-btn logout-btn">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </header>

            <section class="content-area">
                <div class="welcome-section">
                    <h1>Appointment Overview</h1>
                    <p>Review details for this counseling appointment</p>
                </div>

                <?php if ($errorMessage): ?>
                    <div class="chart-section">
                        <p><?php echo htmlspecialchars($errorMessage); ?></p>
                        <div style="margin-top: 15px;">
                            <a href="index.php" class="action-btn secondary-btn">
                                <i class="fas fa-arrow-left"></i> Back to Appointments
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <?php
                        $studentName = $appointment['student_name'] ?? '';
                        $schoolId    = $appointment['SchoolID'] ?? '';
                        $caseNumber  = $appointment['case_number'] ?? '';
                        $caseId      = $appointment['case_id'] ?? '';
                        $status      = $appointment['status'] ?? '';
                        $type        = $appointment['appointment_type'] ?? 'Session';
                        $location    = $appointment['location'] ?? '';
                        $notes       = $appointment['notes'] ?? '';

                        $start = new DateTime($appointment['appointment_date']);
                        $end   = clone $start;
                        $end->modify('+' . (int)($appointment['duration_minutes'] ?? 0) . ' minutes');
                        $dateLabel = $start->format('F j, Y');
                        $timeLabel = $start->format('g:i A') . ' - ' . $end->format('g:i A');
                    ?>
                    <div class="charts-container">
                        <div class="chart-section" style="width: 100%;">
                            <div class="chart-header">
                                <h3>Session Details</h3>
                                <div class="chart-actions">
                                    <a href="index.php" class="action-btn secondary-btn small-btn">
                                        <i class="fas fa-arrow-left"></i> Back
                                    </a>
                                </div>
                            </div>
                            <div class="chart-content">
                                <div class="appointment-details-grid">
                                    <div class="detail-item">
                                        <h4>Student</h4>
                                        <p><?php echo htmlspecialchars($studentName ?: 'N/A'); ?></p>
                                        <?php if ($schoolId): ?>
                                            <span class="case-id">School ID: <?php echo htmlspecialchars($schoolId); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="detail-item">
                                        <h4>Case</h4>
                                        <p><?php echo $caseNumber ? htmlspecialchars($caseNumber) : 'No case number'; ?></p>
                                        <?php if ($caseId): ?>
                                            <span class="case-id">Case ID: <?php echo htmlspecialchars($caseId); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="detail-item">
                                        <h4>Date &amp; Time</h4>
                                        <p><?php echo htmlspecialchars($dateLabel); ?></p>
                                        <span class="case-id"><?php echo htmlspecialchars($timeLabel); ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <h4>Type &amp; Location</h4>
                                        <p><?php echo htmlspecialchars($type); ?></p>
                                        <?php if ($location): ?>
                                            <span class="case-id"><?php echo htmlspecialchars($location); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="detail-item">
                                        <h4>Status</h4>
                                        <p><?php echo htmlspecialchars($status ?: 'N/A'); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </section>
        </main>
    </div>

    <script src="../../admin_side/admin_script.js"></script>
</body>
</html>
