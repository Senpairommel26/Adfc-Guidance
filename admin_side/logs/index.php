<?php
require_once '../../config.php';

// Check if user is logged in and has admin role
$role = strtolower($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? ($_SESSION['role'] ?? '')));
if (!isLoggedIn() || $role !== 'admin') {
    header('Location: ../../login_section.php');
    exit();
}

$current_user = [
    'UserID' => $_SESSION['user_id'],
    'Username' => $_SESSION['username'],
    'Role' => $_SESSION['user_role']
];

$avatarUrl = 'https://ui-avatars.com/api/?name=' . urlencode($current_user['Username']) . '&background=004aad&color=fff';
try {
    $stmtAvatar = $pdo->prepare("SELECT profile_picture FROM guidance_users WHERE UserID = ?");
    $stmtAvatar->execute([$current_user['UserID']]);
    $staffProfile = $stmtAvatar->fetch();
    if ($staffProfile && !empty($staffProfile['profile_picture'])) {
        $avatarUrl = '../../' . $staffProfile['profile_picture'] . '?v=' . time();
    }
} catch (PDOException $e) {}

require_once __DIR__ . '/../appointments/includes/appointment_functions.php';

$todayAppointments = getTodaysAppointments($pdo);
$todayCount        = is_array($todayAppointments) ? count($todayAppointments) : 0;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ADFC Guidance - Activity Logs</title>
    <link rel="stylesheet" href="../admin_base.css">
    <link rel="stylesheet" href="../admin_dashboard/dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="activity_logs.css">
</head>
<body>
    <div class="dashboard-layout">
        <?php include '../sidebar.php'; ?>

        <main class="main-content">
            <header class="topbar">
                <div class="page-title">Activity Logs</div>
                <div class="topbar-actions">
                    <div class="notification-icon">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge"><?= (int)$todayCount ?></span>
                    </div>
                    <div class="user-profile" data-user-id="<?= (int)$current_user['UserID'] ?>">
                        <div class="user-avatar">
                            <img src="<?= htmlspecialchars($adminAvatarUrl) ?>" alt="<?= htmlspecialchars($current_user['Username']) ?>">
                        </div>
                        <span><?= htmlspecialchars($current_user['Username']) ?></span>
                    </div>
                    <a href="../../login/logout.php" class="action-btn logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </header>

            <section class="content-area">
                <div class="welcome-section">
                    <h1>Activity Logs & History</h1>
                    <p>Track all system activities and user actions</p>
                </div>
                
                <div class="stats-grid" id="stats-container">
                    <!-- Stats will be loaded via AJAX -->
                </div>

                <div class="logs-container">
                    <div class="logs-header">
                        <div class="logs-title">
                            <h2><i class="fas fa-history"></i> System Activity Logs</h2>
                            <p>Detailed record of all system activities and user actions</p>
                        </div>
                        <div class="logs-actions">
                            <button id="export-btn" class="action-btn secondary-btn">
                                <i class="fas fa-file-export"></i> Export Log
                            </button>
                            <button id="clear-logs-btn" class="action-btn">
                                <i class="fas fa-trash-alt"></i> Clear Old Logs
                            </button>
                        </div>
                    </div>

                    <div class="logs-controls">
                        <div class="search-group">
                            <div class="search-input">
                                <i class="fas fa-search"></i>
                                <input type="text" id="log-search" placeholder="Search by description, user, or IP address...">
                            </div>
                        </div>
                        
                        <div class="filter-group">
                            <span class="filter-label">Filter By:</span>
                            <div class="input-group">
                                <label for="filter-user">User</label>
                                <div class="select-wrapper">
                                    <select id="filter-user">
                                        <option value="all">All Users</option>
                                    </select>
                                    <i class="fas fa-chevron-down"></i>
                                </div>
                            </div>

                            <div class="input-group">
                                <label for="filter-action">Action Type</label>
                                <div class="select-wrapper">
                                    <select id="filter-action">
                                        <option value="all">All Actions</option>
                                        <option value="create">Created</option>
                                        <option value="update">Updated/Modified</option>
                                        <option value="delete">Deleted</option>
                                        <option value="login">Login</option>
                                        <option value="logout">Logout</option>
                                        <option value="system">System</option>
                                    </select>
                                    <i class="fas fa-chevron-down"></i>
                                </div>
                            </div>

                            <div class="input-group">
                                <label for="filter-date">Date Range</label>
                                <div class="select-wrapper">
                                    <select id="filter-date">
                                        <option value="all">All Time</option>
                                        <option value="today">Today</option>
                                        <option value="week">Last 7 Days</option>
                                        <option value="month">Last 30 Days</option>
                                    </select>
                                    <i class="fas fa-chevron-down"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="table-container">
                        <table id="activity-log-table">
                            <thead>
                                <tr>
                                    <th class="sortable" data-sort="created_at">
                                        <span>Date/Time</span>
                                        <i class="fas fa-sort"></i>
                                    </th>
                                    <th class="sortable" data-sort="UserID">
                                        <span>User</span>
                                        <i class="fas fa-sort"></i>
                                    </th>
                                    <th class="sortable" data-sort="action">
                                        <span>Action</span>
                                        <i class="fas fa-sort"></i>
                                    </th>
                                    <th data-sort="details">Details</th>
                                    <th class="sortable" data-sort="ip_address">
                                        <span>IP Address</span>
                                        <i class="fas fa-sort"></i>
                                    </th>
                                </tr>
                            </thead>
                            <tbody id="log-table-body">
                                <!-- Logs will be loaded via AJAX -->
                            </tbody>
                        </table>
                    </div>

                    <div class="pagination-controls">
                        <div class="pagination-info" id="pagination-info">
                            Loading...
                        </div>
                        <div class="pagination-buttons" id="pagination-buttons">
                            <!-- Pagination will be loaded via AJAX -->
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <div id="clear-logs-modal" class="modal-overlay">
        <div class="modal-container">
            <div class="modal-header">
                <h2><i class="fas fa-trash-alt"></i> Clear Old Logs</h2>
                <button class="close-modal">&times;</button>
            </div>
            
            <div class="modal-body">
                <div class="warning-message">
                    <i class="fas fa-exclamation-triangle"></i>
                    <div>
                        <h3>Warning: This action cannot be undone</h3>
                        <p id="clear-logs-message">You are about to permanently delete log entries older than 90 days.</p>
                    </div>
                </div>
                
                <div class="form-section">
                    <div class="input-group full-width">
                        <label for="confirm-text">Type "DELETE" to confirm:</label>
                        <input type="text" id="confirm-text" placeholder="Type DELETE here...">
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="action-btn secondary-btn" id="cancel-clear">Cancel</button>
                <button type="button" class="action-btn" id="confirm-clear" disabled>
                    <i class="fas fa-trash-alt"></i> Clear Logs
                </button>
            </div>
        </div>
    </div>

    <script src="../admin_script.js"></script>
    <script src="activity_logs.js"></script>
</body>
</html>