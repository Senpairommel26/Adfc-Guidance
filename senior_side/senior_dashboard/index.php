<?php
require_once '../../config.php';

// This will redirect if the user is not a Senior Counselor.
// The sidebar already has this check, but it's good practice to have it on the page itself.
if (!isLoggedIn() || ($_SESSION['user_role'] ?? '') !== 'Senior Counselor') {
    header('Location: ../../login_section.php');
    exit();
}

$page_title = "Senior Counselor Dashboard";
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

require_once __DIR__ . '/../senior_appointments/includes/appointments_functions.php';
$appointmentsHelper = new SeniorAppointmentsFunctions($currentUser);
$todayAppointments  = $appointmentsHelper->getTodayAppointments();

// Fetch dashboard statistics (initialize defaults to avoid undefined index warnings)
$stats = [
    'my_active_cases' => 0,
    'high_priority_cases' => 0,
    'resolution_rate' => 0,
    'avg_time_to_session' => 0,
];

try {
    // My Active Case Load (cases assigned to current senior counselor)
    // Exclude cases with status_id IS NULL (pending evaluation/not yet accepted)
    error_log("Senior Dashboard - Current User ID: " . $currentUser);
    $myCasesQuery = "SELECT COUNT(*) as total FROM cases c LEFT JOIN case_statuses cs ON c.status_id = cs.status_id WHERE c.assigned_to = ? AND c.status_id IS NOT NULL AND (cs.status_name IS NULL OR cs.status_name != 'Closed')";
    $stmt = $pdo->prepare($myCasesQuery);
    $stmt->execute([$currentUser]);
    $result = $stmt->fetch();
    $stats['my_active_cases'] = (int)($result['total'] ?? 0);
    error_log("Senior Dashboard - My Active Cases Count: " . $stats['my_active_cases']);

    // High-Priority Cases assigned to me
    // Exclude cases with status_id IS NULL (pending evaluation)
    $highPriorityQuery = "SELECT COUNT(*) as total FROM cases c LEFT JOIN case_statuses cs ON c.status_id = cs.status_id LEFT JOIN priority_levels pl ON c.priority_id = pl.priority_id WHERE c.assigned_to = ? AND c.status_id IS NOT NULL AND pl.priority_name = 'High' AND (cs.status_name IS NULL OR cs.status_name != 'Closed')";
    $stmt = $pdo->prepare($highPriorityQuery);
    $stmt->execute([$currentUser]);
    $stats['high_priority_cases'] = (int)($stmt->fetch()['total'] ?? 0);

    // Team Resolution Rate (all counselors under senior counselor)
    $teamResolutionQuery = "
        SELECT 
            COUNT(CASE WHEN cs.status_name = 'Closed' THEN 1 END) as closed_cases,
            COUNT(*) as total_cases
        FROM cases c 
        JOIN case_statuses cs ON c.status_id = cs.status_id 
        WHERE c.case_opened_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    ";
    $stmt = $pdo->query($teamResolutionQuery);
    $resolutionData = $stmt->fetch();

    // Average Time to First Session
    $avgTimeQuery = "
        SELECT AVG(days_to_first) as avg_days FROM (
            SELECT DATEDIFF(MIN(s.session_date), c.case_opened_date) as days_to_first
            FROM cases c
            INNER JOIN sessions s ON c.case_id = s.case_id
            WHERE c.case_opened_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            GROUP BY c.case_id
        ) AS subquery
    ";
    $stmt = $pdo->query($avgTimeQuery);
    $avgTimeResult = $stmt->fetch();
    $stats['avg_time_to_session'] = $avgTimeResult && $avgTimeResult['avg_days'] ? round($avgTimeResult['avg_days'], 1) : 0;

    // Counselor Workload (all counselors)
    $counselorWorkloadQuery = "
        SELECT u.UserID, u.Username, u.FirstName AS FName, u.LastName AS LName,
               COUNT(c.case_id) as case_count,
               COUNT(CASE WHEN pl.priority_name = 'High' THEN 1 END) as high_priority_count,
               MAX(c.updated_at) as last_case_update
        FROM users u 
        LEFT JOIN staff_profiles sp ON u.UserID = sp.UserID
        LEFT JOIN cases c ON u.UserID = c.assigned_to AND c.status_id IS NOT NULL
        LEFT JOIN priority_levels pl ON c.priority_id = pl.priority_id
        LEFT JOIN case_statuses cs ON c.status_id = cs.status_id
        WHERE u.Role IN ('General Counselor', 'Senior Counselor') AND (c.case_id IS NULL OR cs.status_name IS NULL OR cs.status_name != 'Closed')
        GROUP BY u.UserID, u.Username, u.FirstName, u.LastName
        ORDER BY case_count DESC 
        LIMIT 10
    ";
    $stmt = $pdo->query($counselorWorkloadQuery);
    $counselor_workload = [];
    while ($row = $stmt->fetch()) {
        $counselor_workload[] = $row;
    }

    // Critical Action Items (unassigned cases, overdue follow-ups, etc.)
    $criticalItemsQuery = "
        SELECT 
            c.case_id,
            c.case_number,
            CONCAT(st.FName, ' ', st.LName) as student_name,
            c.case_opened_date,
            pl.priority_name,
            cs.status_name,
            c.assigned_to,
            'case' as item_type
        FROM cases c
        LEFT JOIN student_guidance sg ON c.StudGuidance_ID = sg.StudGuidance_ID
        LEFT JOIN student st ON sg.StudID = st.StudID
        LEFT JOIN priority_levels pl ON c.priority_id = pl.priority_id
        LEFT JOIN case_statuses cs ON c.status_id = cs.status_id
        WHERE (
            c.assigned_to IS NULL OR 
            (c.assigned_to = :uid AND pl.priority_name = 'High')
        )
        AND (cs.status_name IS NULL OR cs.status_name != 'Closed')
        ORDER BY 
            CASE WHEN c.assigned_to IS NULL THEN 1 ELSE 2 END,
            CASE pl.priority_name WHEN 'High' THEN 1 WHEN 'Medium' THEN 2 ELSE 3 END,
            c.case_opened_date DESC
        LIMIT 10
    ";
    $stmt = $pdo->prepare($criticalItemsQuery);
    $stmt->execute([':uid' => $currentUser]);
    $critical_items = [];
    while ($row = $stmt->fetch()) {
        $critical_items[] = $row;
    }

    // Recent Activity (only for current senior counselor's cases or their actions)
    $recentActivityQuery = "
        SELECT al.action, al.table_name, al.created_at, u.Username, al.record_id,
               CONCAT(st.FName, ' ', st.LName) as student_name, c.case_id, c.case_number
        FROM activity_logs al 
        LEFT JOIN users u ON al.UserID = u.UserID 
        LEFT JOIN cases c ON al.record_id = c.case_id AND al.table_name = 'cases'
        LEFT JOIN student_guidance sg ON c.StudGuidance_ID = sg.StudGuidance_ID
        LEFT JOIN student st ON sg.StudID = st.StudID
        WHERE al.UserID = :uid OR c.assigned_to = :uid2
        ORDER BY al.created_at DESC 
        LIMIT 10
    ";
    $stmt = $pdo->prepare($recentActivityQuery);
    $stmt->execute([':uid' => $currentUser, ':uid2' => $currentUser]);
    $recent_activity = [];
    while ($row = $stmt->fetch()) {
        $recent_activity[] = $row;
    }

} catch (PDOException $e) {
    error_log("Senior Dashboard query error: " . $e->getMessage());
    error_log("Error trace: " . $e->getTraceAsString());
    // Set default values if queries fail
    $stats = [
        'my_active_cases' => 0,
        'high_priority_cases' => 0,
        'resolution_rate' => 0,
        'avg_time_to_session' => 0
    ];
    $counselor_workload = [];
    $critical_items = [];
    $recent_activity = [];
}

// Debug: Log the stats values
error_log("Dashboard Stats - My Cases: " . $stats['my_active_cases'] . ", High Priority: " . $stats['high_priority_cases'] . ", Critical Items: " . count($critical_items) . ", Workload entries: " . count($counselor_workload));

// Helper function for time elapsed
function time_elapsed_string($datetime, $full = false) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    $w = floor($diff->d / 7);
    $d = $diff->d - ($w * 7);

    $string = array(
        'y' => 'year',
        'm' => 'month',
        'w' => 'week',
        'd' => 'day',
        'h' => 'hour',
        'i' => 'minute',
        's' => 'second',
    );
    
    $values = array(
        'y' => $diff->y,
        'm' => $diff->m,
        'w' => $w,
        'd' => $d,
        'h' => $diff->h,
        'i' => $diff->i,
        's' => $diff->s,
    );
    
    foreach ($string as $k => &$v) {
        if ($values[$k]) {
            $v = $values[$k] . ' ' . $v . ($values[$k] > 1 ? 's' : '');
        } else {
            unset($string[$k]);
        }
    }

    if (!$full) $string = array_slice($string, 0, 1);
    return $string ? implode(', ', $string) . ' ago' : 'just now';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - ADFC Guidance</title>
    <!-- Shared admin/base styles and Font Awesome -->
    <link rel="stylesheet" href="../../admin_side/admin_base.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <!-- Shared senior sidebar + layout (aligned with admin sidebar) -->
    <link rel="stylesheet" href="../sidebar.css">
    <!-- Senior counselor dashboard-specific cards/charts -->
    <link rel="stylesheet" href="senior_counselor_dashboard.css">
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
                    <h1>Welcome, Senior Counselor <?php echo htmlspecialchars($fullName); ?></h1>
                    <p>Overview of your counseling team and active cases</p>
                </div>
                
                <!-- Stats Grid -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon blue-bg">
                            <i class="fas fa-folder-open"></i>
                        </div>
                        <div class="stat-info">
                            <p>My Active Case Load</p>
                            <span class="stat-number"><?php echo $stats['my_active_cases']; ?></span>
                            <span class="stat-change positive"><i class="fas fa-arrow-up"></i> Active cases</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon red-bg">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <div class="stat-info">
                            <p>High-Priority Cases</p>
                            <span class="stat-number"><?php echo $stats['high_priority_cases']; ?></span>
                            <span class="stat-change negative"><i class="fas fa-exclamation-circle"></i> Requires attention</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon green-bg">
                            <i class="fas fa-user-check"></i>
                        </div>
                        <div class="stat-info">
                            <p>Team Resolution Rate</p>
                            <span class="stat-number"><?php echo $stats['resolution_rate']; ?>%</span>
                            <span class="stat-change positive"><i class="fas fa-arrow-up"></i> This month</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon orange-bg">
                            <i class="fas fa-stopwatch"></i>
                        </div>
                        <div class="stat-info">
                            <p>Avg. Time to First Session</p>
                            <span class="stat-number"><?php echo $stats['avg_time_to_session']; ?> Days</span>
                            <span class="stat-detail">Target: 5 days</span>
                        </div>
                    </div>
                </div>

                <!-- Dashboard Actions -->
                <div class="dashboard-actions">
                    <button class="action-btn" id="new-case-btn">
                        <i class="fas fa-plus"></i> Create New Case
                    </button>
                    <button class="action-btn secondary-btn" id="search-btn">
                        <i class="fas fa-search"></i> Search All Records
                    </button>
                </div>

                <!-- Dashboard Panels -->
                <div class="charts-container">
                    <!-- Critical Action Items Panel -->
                    <div class="chart-section">
                        <div class="chart-header">
                            <h3>Critical Action Items</h3>
                            <div class="chart-actions">
                                <span class="section-badge"><?php echo count($critical_items); ?> items</span>
                                <button class="filter-btn"><i class="fas fa-filter"></i> Filter</button>
                            </div>
                        </div>
                        <div class="chart-content">
                            <div class="task-list">
                                <?php if (!empty($critical_items)): ?>
                                    <?php foreach ($critical_items as $item): ?>
                                        <?php 
                                            $priority_class = strtolower($item['priority_name'] ?? 'low') . '-priority';
                                            if ($item['assigned_to'] === null) {
                                                $priority_class = 'high-priority';
                                                $task_desc = 'Awaiting case assignment (New Referral)';
                                                $action_btn = '<button class="action-btn small-btn" onclick="assignCase(' . $item['case_id'] . ')"><i class="fas fa-user-tag"></i> Assign</button>';
                                            } elseif (($item['priority_name'] ?? '') === 'High') {
                                                $task_desc = 'High priority case requiring attention';
                                                $action_btn = '<button class="action-btn small-btn" onclick="viewCase(\'' . $item['case_number'] . '\')"><i class="fas fa-eye"></i> Review</button>';
                                            } else {
                                                $task_desc = 'Case needs follow-up';
                                                $action_btn = '<button class="action-btn secondary-btn small-btn" onclick="viewCase(\'' . $item['case_number'] . '\')"><i class="fas fa-eye"></i> View</button>';
                                            }
                                        ?>
                                        <div class="task-item <?php echo $priority_class; ?>">
                                            <div class="task-icon">
                                                <i class="fas fa-user-tag"></i>
                                            </div>
                                            <div class="task-details">
                                                <h4><?php echo htmlspecialchars($item['student_name']); ?> (ID: <?php echo $item['case_id']; ?>)</h4>
                                                <p><?php echo $task_desc; ?></p>
                                            </div>
                                            <div class="task-actions">
                                                <?php echo $action_btn; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="task-item">
                                        <div class="task-icon">
                                            <i class="fas fa-check"></i>
                                        </div>
                                        <div class="task-details">
                                            <h4>No Critical Items</h4>
                                            <p>All cases are up to date</p>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Counselor Workload Panel -->
                    <div class="chart-section">
                        <div class="chart-header">
                            <h3>Counselor Workload Overview</h3>
                            <div class="chart-actions">
                                <span>Current Week</span>
                                <button class="filter-btn" data-export-table="counselor-workload-table" data-export-filename="counselor_workload"><i class="fas fa-download"></i> Export</button>
                            </div>
                        </div>
                        <div class="chart-content">
                            <div class="table-container">
                                <table class="data-table" id="counselor-workload-table">
                                    <thead>
                                        <tr>
                                            <th>Counselor</th>
                                            <th>Active Cases</th>
                                            <th>Priority Load</th>
                                            <th>Last Case Update</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($counselor_workload)): ?>
                                            <?php foreach ($counselor_workload as $counselor): ?>
                                                <?php 
                                                    $display_name = !empty($counselor['FName']) ? $counselor['FName'] . ' ' . $counselor['LName'] : $counselor['Username'];
                                                    $is_current_user = $counselor['UserID'] == $currentUser;
                                                    $priority_class = $counselor['high_priority_count'] > 5 ? 'status-high' : ($counselor['high_priority_count'] > 2 ? 'status-medium' : 'status-low');
                                                    $last_update = $counselor['last_case_update'] ? time_elapsed_string($counselor['last_case_update']) : 'No recent activity';
                                                ?>
                                                <tr<?php echo $is_current_user ? ' class="current-user"' : ''; ?>>
                                                    <td><?php echo $is_current_user ? '<strong>' . htmlspecialchars($display_name) . ' (You)</strong>' : htmlspecialchars($display_name); ?></td>
                                                    <td><?php echo $is_current_user ? '<strong>' . $counselor['case_count'] . '</strong>' : $counselor['case_count']; ?></td>
                                                    <td class="<?php echo $priority_class; ?>"><?php echo $is_current_user ? '<strong>' . $counselor['high_priority_count'] . '</strong>' : $counselor['high_priority_count']; ?></td>
                                                    <td><?php echo $is_current_user ? '<strong>' . $last_update . '</strong>' : $last_update; ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="4">No counselor data available</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                            <div class="panel-footer">
                                <a href="../senior_case_assignment/index.php" class="view-all-link">
                                    <i class="fas fa-angle-right"></i> Full Team Assignment View
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity Section -->
                <div class="recent-activity">
                    <div class="activity-header">
                        <h3>Recent Case Activity</h3>
                        <a href="#" class="view-all">View All <i class="fas fa-arrow-right"></i></a>
                    </div>
                    <div class="activity-list">
                        <?php if (!empty($recent_activity)): ?>
                            <?php foreach (array_slice($recent_activity, 0, 4) as $activity): ?>
                                <?php 
                                    $activity_icon = 'fas fa-history';
                                    $activity_text = $activity['action'] . ' - ' . $activity['table_name'];
                                    $action_btn = '';
                                    
                                    if ($activity['table_name'] === 'cases' && $activity['student_name']) {
                                        $activity_text = '<strong>Case #' . $activity['case_id'] . '</strong> - ' . htmlspecialchars($activity['student_name']) . ': ' . ucfirst($activity['action']);
                                        if ($activity['action'] === 'create') {
                                            $activity_icon = 'fas fa-user-tag';
                                            $activity_text .= ' (New referral)';
                                            $action_btn = '<button class="action-btn small-btn" onclick="assignCase(' . $activity['case_id'] . ')"><i class="fas fa-user-tag"></i> Assign</button>';
                                        } elseif ($activity['action'] === 'update') {
                                            $activity_icon = 'fas fa-edit';
                                            $activity_text .= ' by ' . htmlspecialchars($activity['Username']);
                                        }
                                    }
                                ?>
                                <div class="activity-item">
                                    <div class="activity-icon">
                                        <i class="<?php echo $activity_icon; ?>"></i>
                                    </div>
                                    <div class="activity-details">
                                        <p><?php echo $activity_text; ?></p>
                                        <span class="activity-time"><?php echo time_elapsed_string($activity['created_at']); ?></span>
                                    </div>
                                    <div class="activity-actions">
                                        <?php echo $action_btn; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas fa-info-circle"></i>
                                </div>
                                <div class="activity-details">
                                    <p>No recent activity</p>
                                    <span class="activity-time">Check back later</span>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <!-- Profile Picture Upload Modal -->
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
                            <p>Drag & drop an image here or click to browse</p>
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

    <!-- Shared admin/senior dashboard behavior -->
    <script src="../../admin_side/admin_script.js"></script>
    <!-- Senior counselor dashboard-specific JS -->
    <script src="senior_counselor_dashboard.js"></script>

</body>
</html>