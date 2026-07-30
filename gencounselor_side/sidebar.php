<?php
require_once '../../config.php';

// Ensure user is logged in and is a Junior Counselor
if (!isLoggedIn() || (($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? '')) !== 'General Counselor')) {
    header('Location: ../../login_section.php');
    exit();
}

$currentUser   = $_SESSION['user_id'] ?? ($_SESSION['UserID'] ?? null);
$userName      = $_SESSION['username'] ?? 'Counselor';

// Get staff profile data
$staffProfile = null;
if ($currentUser) {
    $stmt = $pdo->prepare("SELECT u.FirstName, u.LastName, sp.profile_picture 
                           FROM staff_profiles sp 
                           LEFT JOIN users u ON sp.UserID = u.UserID 
                           WHERE sp.UserID = ?");
    $stmt->execute([$currentUser]);
    $staffProfile = $stmt->fetch(PDO::FETCH_ASSOC);
}

 $fullName = $staffProfile ? (($staffProfile['FirstName'] ?? '') . ' ' . ($staffProfile['LastName'] ?? '')) : $userName;
 $profilePicPath = !empty($staffProfile['profile_picture'] ?? '')
     ? '../../' . htmlspecialchars($staffProfile['profile_picture'])
     : 'https://ui-avatars.com/api/?name=' . urlencode($fullName) . '&background=004aad&color=fff';

// Determine base path back to gencounselor_side root so links work from any module
$scriptPath = $_SERVER['PHP_SELF'] ?? '';
$basePath   = '';
$gcPos      = strpos($scriptPath, 'gencounselor_side/');
if ($gcPos !== false) {
    $subPath = substr($scriptPath, $gcPos + strlen('gencounselor_side/'));
    $depth   = substr_count(trim($subPath, '/'), '/');
    $basePath = str_repeat('../', $depth);
}
?>

<!-- Junior Counselor Sidebar -->
<div id="sidebar-container">
    <aside class="sidebar">
        <div class="sidebar-header">
            <div class="logo-placeholder">
                <img src="../../img/logo.png" alt="ADFC Logo" class="sidebar-logo">
            </div>
            <h3>ADFC Guidance System</h3>
            <p class="role-text">Junior Counselor</p>
        </div>
        
        <nav class="nav-menu">
            <ul>
                <li class="nav-item <?php echo (strpos($_SERVER['PHP_SELF'], 'gencounselor_dashboard') !== false) ? 'active' : ''; ?>">
                    <a href="<?php echo $basePath; ?>gencounselor_dashboard/index.php" class="nav-link">
                        <i class="fas fa-th-large"></i> <span>Dashboard Analytics</span>
                    </a>
                </li>
                <li class="nav-item <?php echo (strpos($_SERVER['PHP_SELF'], 'gencounselor_my_caseload') !== false) ? 'active' : ''; ?>">
                    <a href="<?php echo $basePath; ?>gencounselor_my_caseload/index.php" class="nav-link">
                        <i class="fas fa-folder-open"></i> <span>My Active Caseload</span>
                    </a>
                </li>
                <li class="nav-item <?php echo (strpos($_SERVER['PHP_SELF'], 'gencounselor_appointments') !== false) ? 'active' : ''; ?>">
                    <a href="<?php echo $basePath; ?>gencounselor_appointments/index.php" class="nav-link">
                        <i class="fas fa-calendar-alt"></i> <span>Manage Appointments</span>
                    </a>
                </li>
                <!-- Create New Case removed for Junior Counselors -->
                <li class="nav-item <?php echo (strpos($_SERVER['PHP_SELF'], 'gencounselor_search') !== false) ? 'active' : ''; ?>">
                    <a href="<?php echo $basePath; ?>gencounselor_search/index.php" class="nav-link">
                        <i class="fas fa-search"></i> <span>Search Cases &amp; Students</span>
                    </a>
                </li>
            </ul>
        </nav>

        <div class="sidebar-footer">
            <div class="user-profile" data-user-id="<?php echo (int)$currentUser; ?>">
                <div class="user-avatar">
                    <img src="<?php echo $profilePicPath; ?>" alt="User Profile">
                    <div class="user-avatar-overlay">
                        <i class="fas fa-camera"></i>
                    </div>
                    <input type="file" class="user-avatar-input" accept="image/*">
                </div>
                <div class="user-info">
                    <span class="user-name"><?php echo htmlspecialchars($fullName); ?></span>
                    <span class="user-role">Junior Counselor</span>
                </div>
            </div>
            <a href="../../login/logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </aside>
</div>

<!-- Logout confirmation modal (shared across junior counselor pages via sidebar include) -->
<div id="logoutConfirmModal" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Confirm Logout</h3>
            <span class="modal-close">&times;</span>
        </div>
        <div class="modal-body">
            <p>Are you sure you want to log out of your counselor session?</p>
            <div class="modal-actions">
                <button type="button" id="logoutCancelBtn" class="btn btn-secondary">Cancel</button>
                <button type="button" id="logoutConfirmBtn" class="btn btn-primary">Logout</button>
            </div>
        </div>
    </div>
</div>
<script src="../../assets/js/logout-modal.js"></script>
