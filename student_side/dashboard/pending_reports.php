<?php
require_once '../../config.php';

// Check if user is logged in and is a student
if (!isLoggedIn() || ($_SESSION['user_role'] ?? '') !== 'Student') {
    header('Location: ../../login_section.php');
    exit();
}

$student_id = $_SESSION['user_id'];
require_once '../include/student_functions.php';

// Get only pending cases (status_id IS NULL)
$pending_cases = getPendingCases($student_id);
$student_profile = getStudentProfile($student_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pending Reports - ADFC Guidance</title>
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
                <a href="../dashboard/" class="nav-link">
                    <i class="fas fa-home"></i> Dashboard
                </a>
                <a href="../appointments/" class="nav-link">
                    <i class="fas fa-calendar-alt"></i> Appointments
                </a>
                <a href="pending_reports.php" class="nav-link active">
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
            <h1>Pending Reports</h1>
            <p>Below are your reports that are still pending review by staff.</p>
        </div>
        <!-- Report a Case button -->
        <div style="text-align:right; margin-bottom:18px;">
            <button class="action-btn primary-btn open-report-case-modal" title="Report a Case">
                <i class="fas fa-exclamation-circle"></i> Report a Case
            </button>
        </div>
        <!-- Report Case Modal -->
        <?php include 'report_case_modal.php'; ?>
        <div class="chart-section">
            <div class="chart-header">
                <h3>Pending Reports</h3>
            </div>
            <div class="chart-content">
                <?php if (empty($pending_cases)): ?>
                    <div class="empty-state">
                        <i class="fas fa-hourglass-half"></i>
                        <p>No pending reports</p>
                    </div>
                <?php else: ?>
                    <div class="pending-list">
                        <?php foreach ($pending_cases as $case): ?>
                            <div class="pending-item" id="pending-case-<?= $case['case_id'] ?>">
                                <div class="pending-info">
                                    <strong><?= htmlspecialchars($case['case_number'] ?? '—') ?></strong>
                                    <div class="pending-meta">
                                        <?= htmlspecialchars($case['type_name'] ?? 'Uncategorized') ?> · <?= htmlspecialchars($case['case_opened_date'] ?? '') ?>
                                    </div>
                                </div>
                                <div class="pending-status"><span class="status-badge status-pending">Pending Review</span></div>
                                <div class="pending-actions" style="margin-top:8px; display:flex; gap:8px;">
                                    <button class="action-btn secondary-btn view-report-btn" data-case-id="<?= $case['case_id'] ?>"><i class="fas fa-eye"></i> View</button>
                                    <button class="action-btn primary-btn edit-report-btn" data-case-id="<?= $case['case_id'] ?>"><i class="fas fa-edit"></i> Edit</button>
                                    <button class="action-btn danger-btn delete-pending" data-case-id="<?= $case['case_id'] ?>"><i class="fas fa-trash"></i> Delete</button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
    <?php include 'view_edit_report_modal.php'; ?>
    <script src="../../admin_side/admin_script.js"></script>
    <script src="student_dashboard.js"></script>
    <script src="../student_mobile.js"></script>
</body>
</html>
