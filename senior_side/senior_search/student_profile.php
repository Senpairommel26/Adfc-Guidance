<?php
require_once '../../config.php';

$role = strtolower($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? ''));
if (!isLoggedIn() || $role !== 'senior counselor') {
    header('Location: ../../login_section.php');
    exit();
}

$currentUser = $_SESSION['user_id'] ?? ($_SESSION['UserID'] ?? null);
$userName    = $_SESSION['username'] ?? 'Senior Counselor';

$fullName = $userName;
$profilePicPath = 'https://ui-avatars.com/api/?name=' . urlencode($fullName) . '&background=004aad&color=fff';

if ($currentUser) {
    try {
            $stmt = $pdo->prepare('
                SELECT u.FirstName AS FName, u.LastName AS LName, sp.profile_picture 
                FROM staff_profiles sp 
                LEFT JOIN users u ON u.UserID = sp.UserID 
                WHERE sp.UserID = ?
            ');
        $stmt->execute([$currentUser]);
        $staffProfile = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($staffProfile) {
            $fullName = trim(($staffProfile['FName'] ?? '') . ' ' . ($staffProfile['LName'] ?? '')) ?: $userName;
            if (!empty($staffProfile['profile_picture'])) {
                $profilePicPath = '../../' . htmlspecialchars($staffProfile['profile_picture']);
            }
        }
    } catch (PDOException $e) {
        // Silent fail
    }
}

require_once __DIR__ . '/../senior_appointments/includes/appointments_functions.php';
$appointmentsHelper = new SeniorAppointmentsFunctions($currentUser);
$todayAppointments  = $appointmentsHelper->getTodayAppointments();

$studentIdParam = $_GET['stud'] ?? null;
$studentId = ($studentIdParam !== null) ? (int)$studentIdParam : 0;
$student   = null;
$cases     = [];

if ($studentId > 0) {
    try {
        $stmtStud = $pdo->prepare('SELECT StudID, SchoolID, FName, LName, YearLevel FROM student_guidance WHERE StudID = ?');
        $stmtStud->execute([$studentId]);
        $student = $stmtStud->fetch(PDO::FETCH_ASSOC);

        if ($student) {
            $stmtCases = $pdo->prepare("SELECT
                    c.case_id,
                    c.case_number,
                    c.title,
                    c.presenting_issue,
                    c.case_opened_date,
                    c.case_closed_date,
                    cs.status_name,
                    pl.priority_name,
                    CONCAT(u.FirstName, ' ', u.LastName) AS counselor_name
                FROM cases c
                LEFT JOIN case_statuses cs ON c.status_id = cs.status_id
                LEFT JOIN priority_levels pl ON c.priority_id = pl.priority_id
                LEFT JOIN users u ON c.assigned_to = u.UserID
                WHERE c.StudID = ?
                ORDER BY c.case_opened_date DESC, c.case_id DESC");
            $stmtCases->execute([$studentId]);
            $cases = $stmtCases->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (PDOException $e) {
        // Optional: log error
    }
}

?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ADFC Guidance - Student Profile (Senior)</title>
    <link rel="stylesheet" href="../../admin_side/admin_base.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../sidebar.css">
    <link rel="stylesheet" href="../senior_dashboard/senior_counselor_dashboard.css">
    <link rel="stylesheet" href="../../gencounselor_side/gencounselor_search/general_counselor_search.css">
</head>
<body>
    <div class="dashboard-layout">
        <?php require_once('../sidebar.php'); ?>

        <main class="main-content">
            <header class="topbar">
                <div class="page-title">Student Profile</div>
                <div class="topbar-actions">
                    <div class="notification-icon">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge"><?php echo (int)(is_array($todayAppointments) ? count($todayAppointments) : 0); ?></span>
                    </div>
                    <div class="user-profile" data-user-id="<?php echo (int)$currentUser; ?>">
                        <div class="user-avatar">
                            <img src="<?php echo $profilePicPath; ?>" alt="<?php echo htmlspecialchars($fullName); ?>">
                            <div class="user-avatar-overlay">
                                <i class="fas fa-camera"></i>
                            </div>
                            <input type="file" class="user-avatar-input" accept="image/*">
                        </div>
                        <span><?php echo htmlspecialchars($fullName); ?></span>
                    </div>
                    <a href="index.php" class="action-btn secondary-btn">
                        <i class="fas fa-arrow-left"></i> Back to Search
                    </a>
                    <a href="../../login/logout.php" class="action-btn logout-btn">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </header>

            <section class="content-area">
                <?php if (!$student || $studentId <= 0): ?>
                    <div class="welcome-section">
                        <h1>Student Not Found</h1>
                        <p>The requested student record could not be located. Please return to the search page and try again.</p>
                    </div>
                <?php else: ?>
                    <div class="welcome-section">
                        <h1><?php echo htmlspecialchars(trim(($student['FName'] ?? '') . ' ' . ($student['LName'] ?? ''))); ?></h1>
                        <p>Student ID: <strong><?php echo htmlspecialchars($student['SchoolID'] ?? 'N/A'); ?></strong> &middot; Year Level: <strong><?php echo htmlspecialchars($student['YearLevel'] ?? 'N/A'); ?></strong></p>
                    </div>

                    <div class="chart-section">
                        <div class="chart-header">
                            <h3>Basic Information</h3>
                        </div>
                        <div class="chart-content">
                            <div class="stats-grid">
                                <div class="stat-card">
                                    <div class="stat-icon blue-bg">
                                        <i class="fas fa-id-card"></i>
                                    </div>
                                    <div class="stat-info">
                                        <p>Student Number</p>
                                        <span class="stat-number"><?php echo htmlspecialchars($student['SchoolID'] ?? 'N/A'); ?></span>
                                        <span class="stat-detail">Internal ID: <?php echo (int)($student['StudID'] ?? 0); ?></span>
                                    </div>
                                </div>
                                <div class="stat-card">
                                    <div class="stat-icon orange-bg">
                                        <i class="fas fa-graduation-cap"></i>
                                    </div>
                                    <div class="stat-info">
                                        <p>Year Level</p>
                                        <span class="stat-number"><?php echo htmlspecialchars($student['YearLevel'] ?? 'N/A'); ?></span>
                                        <span class="stat-detail">Current academic standing</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="chart-section">
                        <div class="chart-header">
                            <h3>Case History</h3>
                            <div class="chart-actions">
                                <span class="section-badge"><?php echo count($cases); ?> case(s)</span>
                            </div>
                        </div>
                        <div class="chart-content">
                            <div class="table-container">
                                <table class="data-table search-results-table">
                                    <thead>
                                        <tr>
                                            <th>Case ID</th>
                                            <th>Title / Issue</th>
                                            <th>Status / Priority</th>
                                            <th>Assigned Counselor</th>
                                            <th>Opened</th>
                                            <th>Closed</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($cases)): ?>
                                            <tr>
                                                <td colspan="7">
                                                    <div class="empty-state">
                                                        <i class="fas fa-folder-open"></i>
                                                        <h4>No cases found for this student</h4>
                                                        <p>You can create a new case from the My Cases or Case Management pages.</p>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($cases as $case): ?>
                                                <?php
                                                    $caseNumber = $case['case_number'] ?: ('C-' . (int)$case['case_id']);
                                                    $issue      = $case['presenting_issue'] ?: ($case['title'] ?? '');
                                                    $status     = $case['status_name'] ?? '';
                                                    $priority   = $case['priority_name'] ?? '';
                                                    $opened     = $case['case_opened_date'] ? date('M j, Y', strtotime($case['case_opened_date'])) : '';
                                                    $closed     = $case['case_closed_date'] ? date('M j, Y', strtotime($case['case_closed_date'])) : '';

                                                    $statusClass = 'open';
                                                    $statusLower = strtolower($status);
                                                    if ($statusLower === 'follow-up needed') {
                                                        $statusClass = 'followup';
                                                    } elseif ($statusLower === 'pending closure') {
                                                        $statusClass = 'pending';
                                                    } elseif ($statusLower === 'closed') {
                                                        $statusClass = 'closed';
                                                    }
                                                ?>
                                                <tr>
                                                    <td><strong><?php echo htmlspecialchars($caseNumber); ?></strong></td>
                                                    <td><?php echo htmlspecialchars($issue ?: 'Not specified'); ?></td>
                                                    <td>
                                                        <?php if ($status): ?>
                                                            <span class="status-badge <?php echo $statusClass; ?>"><?php echo htmlspecialchars($status); ?></span>
                                                            <?php if ($priority): ?>
                                                                / <?php echo htmlspecialchars($priority); ?>
                                                            <?php endif; ?>
                                                        <?php else: ?>
                                                            &mdash;
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($case['counselor_name'] ?? '—'); ?></td>
                                                    <td><?php echo htmlspecialchars($opened ?: '—'); ?></td>
                                                    <td><?php echo htmlspecialchars($closed ?: '—'); ?></td>
                                                    <td class="actions-cell">
                                                        <button class="action-btn small-btn" onclick="window.location.href='../senior_my_cases/case_details.php?case=<?php echo urlencode($caseNumber); ?>';">
                                                            <i class="fas fa-eye"></i> View
                                                        </button>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </section>
        </main>
    </div>

    <script src="../../admin_side/admin_script.js"></script>
    <script src="../senior_dashboard/senior_counselor_dashboard.js"></script>
</body>
</html>
