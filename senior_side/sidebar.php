<?php
require_once '../../config.php';

if (!isLoggedIn() || (($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? '')) !== 'Senior Counselor')) {
    header('Location: ../../login_section.php');
    exit();
}

$currentUser = $_SESSION['user_id'];
$userName = $_SESSION['username'];

// Get staff profile data
$stmt = $pdo->prepare("
       SELECT u.FirstName AS FName, u.LastName AS LName, sp.profile_picture 
       FROM staff_profiles sp 
       LEFT JOIN users u ON u.UserID = sp.UserID 
       WHERE sp.UserID = ?
");
$stmt->execute([$currentUser]);
$staffProfile = $stmt->fetch(PDO::FETCH_ASSOC);

$fullName = $staffProfile ? $staffProfile['FName'] . ' ' . $staffProfile['LName'] : $userName;
$profilePicPath = !empty($staffProfile['profile_picture']) ? '../../' . htmlspecialchars($staffProfile['profile_picture']) : 'https://ui-avatars.com/api/?name=' . urlencode($fullName) . '&background=004aad&color=fff';

$current_page = basename($_SERVER['PHP_SELF']);

// Determine base path back to senior_side root so links work from any module
$scriptPath = $_SERVER['PHP_SELF'] ?? '';
$basePath = '';
$seniorSidePos = strpos($scriptPath, 'senior_side/');
if ($seniorSidePos !== false) {
    $subPath = substr($scriptPath, $seniorSidePos + strlen('senior_side/'));
    $depth = substr_count(trim($subPath, '/'), '/');
    $basePath = str_repeat('../', $depth);
}
?>

<!-- Senior Counselor Sidebar -->
<div id="sidebar-container">
    <aside class="sidebar">
        <div class="sidebar-header">
            <div class="logo-placeholder">
                <img src="../../img/logo.png" alt="ADFC Logo" class="sidebar-logo">
            </div>
            <h3>ADFC Guidance System</h3>
            <p class="role-text">Senior Counselor</p>
        </div>
        
        <nav class="nav-menu">
            <ul>
                <li class="nav-item <?php echo (strpos($_SERVER['PHP_SELF'], 'senior_dashboard') !== false) ? 'active' : ''; ?>">
                    <a href="<?php echo $basePath; ?>senior_dashboard/index.php" class="nav-link">
                        <i class="fas fa-th-large"></i> <span>Counselor Dashboard</span>
                    </a>
                </li>
                <li class="nav-item <?php echo (strpos($_SERVER['PHP_SELF'], 'my_cases') !== false) ? 'active' : ''; ?>">
                    <a href="<?php echo $basePath; ?>senior_my_cases/index.php" class="nav-link">
                        <i class="fas fa-folder-open"></i> <span>My Active Cases</span>
                    </a>
                </li>
                <li class="nav-item <?php echo (strpos($_SERVER['PHP_SELF'], 'senior_search') !== false) ? 'active' : ''; ?>">
                    <a href="<?php echo $basePath; ?>senior_search/index.php" class="nav-link">
                        <i class="fas fa-search"></i> <span>Search Cases &amp; Students</span>
                    </a>
                </li>
                <li class="nav-item <?php echo (strpos($_SERVER['PHP_SELF'], 'case_assignment') !== false) ? 'active' : ''; ?>">
                    <a href="<?php echo $basePath; ?>senior_case_assignment/index.php" class="nav-link">
                        <i class="fas fa-user-tag"></i> <span>Team Case Assignment</span>
                    </a>
                </li>
                <li class="nav-item <?php echo (strpos($_SERVER['PHP_SELF'], 'reports') !== false) ? 'active' : ''; ?>">
                    <a href="<?php echo $basePath; ?>senior_reports/index.php" class="nav-link">
                        <i class="fas fa-chart-line"></i> <span>Intervention Reports</span>
                    </a>
                </li>
                <li class="nav-item <?php echo (strpos($_SERVER['PHP_SELF'], 'senior_student_reports') !== false) ? 'active' : ''; ?>">
                    <a href="<?php echo $basePath; ?>senior_student_reports/index.php" class="nav-link">
                        <i class="fas fa-file-alt"></i> <span>Student Reports</span>
                    </a>
                </li>
                <li class="nav-item <?php echo (strpos($_SERVER['PHP_SELF'], 'misconducts') !== false) ? 'active' : ''; ?>">
                    <a href="<?php echo $basePath; ?>senior_misconducts/index.php" class="nav-link">
                        <i class="fas fa-exclamation-triangle"></i> <span>Student Misconducts</span>
                    </a>
                </li>
                <hr>
                <li class="nav-item <?php echo (strpos($_SERVER['PHP_SELF'], 'senior_appointments') !== false) ? 'active' : ''; ?>">
                    <a href="<?php echo $basePath; ?>senior_appointments/index.php" class="nav-link">
                        <i class="fas fa-calendar-alt"></i> <span>Manage Appointments</span>
                    </a>
                </li>
            </ul>
        </nav>

        <div class="sidebar-footer">
            <div class="user-profile" data-user-id="<?php echo $currentUser; ?>">
                <div class="user-avatar">
                    <img src="<?php echo $profilePicPath; ?>" alt="User Profile">
                    <div class="user-avatar-overlay">
                        <i class="fas fa-camera"></i>
                    </div>
                    <input type="file" class="user-avatar-input" accept="image/*">
                </div>
                <div class="user-info">
                    <span class="user-name"><?php echo htmlspecialchars($fullName); ?></span>
                    <span class="user-role">Senior Counselor</span>
                </div>
            </div>
            <a href="../../login/logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </aside>
</div>

<!-- Logout confirmation modal (shared across senior pages via sidebar include) -->
<div id="logoutConfirmModal" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Confirm Logout</h3>
            <span class="modal-close">&times;</span>
        </div>
        <div class="modal-body">
            <p>Are you sure you want to log out of your senior counselor session?</p>
            <div class="modal-actions">
                <button type="button" id="logoutCancelBtn" class="btn btn-secondary">Cancel</button>
                <button type="button" id="logoutConfirmBtn" class="btn btn-primary">Logout</button>
            </div>
        </div>
    </div>
</div>
<script src="../../assets/js/logout-modal.js"></script>