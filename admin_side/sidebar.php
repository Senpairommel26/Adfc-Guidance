<?php
/**
 * Admin Sidebar Component
 * Reusable sidebar for admin pages
 */

require_once '../../config.php';


$currentUserId   = $_SESSION['UserID'] ?? ($_SESSION['user_id'] ?? null);
$currentUsername = $_SESSION['username'] ?? 'Administrator';
$currentUserRole = strtolower($_SESSION['role'] ?? '');

$adminAvatarUrl = 'https://ui-avatars.com/api/?name=' . urlencode($currentUsername) . '&background=004aad&color=fff';
try {
    if ($currentUserId) {
        $stmtAvatar = $pdo->prepare("SELECT profile_picture FROM staff_profiles WHERE UserID = ?");
        $stmtAvatar->execute([$currentUserId]);
        $staffProfile = $stmtAvatar->fetch(PDO::FETCH_ASSOC);
        if ($staffProfile && !empty($staffProfile['profile_picture'])) {
            $adminAvatarUrl = '../../' . $staffProfile['profile_picture'] . '?v=' . time();
        }
    }
} catch (PDOException $e) {
    // Fallback to default avatar on error
}
?>
<div id="sidebar-container">
    <aside class="sidebar">
        <div class="sidebar-header">
            <div class="logo-placeholder">
                <img src="../../img/logo.png" alt="ADFC Logo" class="sidebar-logo">
            </div>
            <h3>ADFC Guidance System</h3>
            <p class="role-text"><?php echo ($currentUserRole === 'admin') ? 'Administrator' : ucfirst($currentUserRole); ?></p>
        </div>
        
        <nav class="nav-menu">
            <ul>
                <li class="nav-item <?php echo (basename($_SERVER['PHP_SELF']) === 'index.php' && strpos($_SERVER['PHP_SELF'], 'admin_dashboard') !== false) ? 'active' : ''; ?>">
                    <a href="../admin_dashboard/index.php" class="nav-link">
                        <i class="fas fa-th-large"></i> <span>Main Dashboard</span>
                    </a>
                </li>
                <li class="nav-item <?php echo (strpos($_SERVER['PHP_SELF'], 'user_management') !== false) ? 'active' : ''; ?>">
                    <a href="../user_management/index.php" class="nav-link">
                        <i class="fas fa-users-cog"></i> <span>User Management</span>
                    </a>
                </li>
                <li class="nav-item <?php echo (strpos($_SERVER['PHP_SELF'], 'case_management') !== false) ? 'active' : ''; ?>">
                    <a href="../case_management/index.php" class="nav-link">
                        <i class="fas fa-folder-open"></i> <span>Case Management</span>
                    </a>
                </li>
                <li class="nav-item <?php echo (strpos($_SERVER['PHP_SELF'], 'admin_search') !== false) ? 'active' : ''; ?>">
                    <a href="../admin_search/index.php" class="nav-link">
                        <i class="fas fa-search"></i> <span>Search Cases &amp; Students</span>
                    </a>
                </li>
                <li class="nav-item <?php echo (strpos($_SERVER['PHP_SELF'], 'appointments') !== false) ? 'active' : ''; ?>">
                    <a href="../appointments/index.php" class="nav-link">
                        <i class="fas fa-calendar-alt"></i> <span>Appointment Scheduling</span>
                    </a>
                </li>
                <li class="nav-item <?php echo (strpos($_SERVER['PHP_SELF'], 'reports') !== false) ? 'active' : ''; ?>">
                    <a href="../reports/index.php" class="nav-link">
                        <i class="fas fa-chart-bar"></i> <span>Statistics & Reports</span>
                    </a>
                </li>
                <li class="nav-item <?php echo (strpos($_SERVER['PHP_SELF'], 'logs') !== false) ? 'active' : ''; ?>">
                    <a href="../logs/index.php" class="nav-link">
                        <i class="fas fa-history"></i> <span>Activity Logs</span>
                    </a>
                </li>
                <hr>
                <li class="nav-item <?php echo (strpos($_SERVER['PHP_SELF'], 'guidance_settings') !== false) ? 'active' : ''; ?>">
                    <a href="../guidance_settings/index.php" class="nav-link">
                        <i class="fas fa-cogs"></i> <span>Guidance Settings</span>
                    </a>
                </li>
            </ul>
        </nav>

        <div class="sidebar-footer">
            <div class="user-profile" data-user-id="<?= (int)($currentUserId ?? 0) ?>">
                <div class="user-avatar">
                    <img src="<?= htmlspecialchars($adminAvatarUrl) ?>" alt="<?= htmlspecialchars($currentUsername) ?>">
                </div>
                <div class="user-info">
                    <span class="user-name"><?= htmlspecialchars($currentUsername) ?></span>
                    <span class="user-role"><?php echo ($currentUserRole === 'admin') ? 'Administrator' : ucfirst($currentUserRole); ?></span>
                </div>
            </div>
            <a href="../../login/logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </aside>
</div>
