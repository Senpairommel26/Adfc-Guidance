</main>
<script>
// Fetch pending reports count for dashboard card
document.addEventListener('DOMContentLoaded', function() {
    fetch('get_pending_reports.php')
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                document.getElementById('pending-reports-count').textContent = data.pending_reports;
            } else {
                document.getElementById('pending-reports-count').textContent = '?';
            }
        })
        .catch(() => {
            document.getElementById('pending-reports-count').textContent = '?';
        });
});
</script>
<?php
// Use the root config file
require_once '../../config.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || $role !== 'admin') {
    header("Location: ../../login_section.php");
    exit();
}

require_once __DIR__ . '/../appointments/includes/appointment_functions.php';


// Fetch dashboard statistics
$stats = [
    'closed_cases' => 0,
    'active_cases' => 0,
    'new_referrals' => 0,
    'all_appointments' => 0,
    'overdue_followups' => 0
];

// Set default for todayCount to avoid undefined variable warning
$todayCount = 0;

try {
    // Total Closed Cases
    $closedCasesQuery = "SELECT COUNT(*) as total FROM cases WHERE status_id IN (SELECT status_id FROM case_statuses WHERE status_name = 'Closed')";
    $stmt = $pdo->query($closedCasesQuery);
    $stats['closed_cases'] = $stmt->fetch()['total'];
    
    // Total Active Cases (exclude pending evaluation cases with status_id IS NULL)
    // Only count cases that have been accepted/assigned (status_id IS NOT NULL)
    $activeCasesQuery = "SELECT COUNT(*) as total FROM cases WHERE status_id IS NOT NULL AND status_id NOT IN (SELECT status_id FROM case_statuses WHERE status_name = 'Closed')";
    $stmt = $pdo->query($activeCasesQuery);
    $row = $stmt->fetch();
    $stats['active_cases'] = (int)($row['total'] ?? 0);
    error_log("DEBUG Dashboard Active Cases: " . $stats['active_cases']);

    // New Referrals (cases created in last 7 days)
    $newReferralsQuery = "SELECT COUNT(*) as total FROM cases WHERE case_opened_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
    $stmt = $pdo->query($newReferralsQuery);
    $stats['new_referrals'] = $stmt->fetch()['total'];

    // All Appointments (uses same logic as reports page: getMonthlyAppointmentsCount)
    $allAppointmentsQuery = "SELECT COUNT(*) as total FROM appointments WHERE MONTH(appointment_date) = MONTH(CURRENT_DATE()) AND YEAR(appointment_date) = YEAR(CURRENT_DATE()) AND status != 'cancelled'";
    $stmt = $pdo->query($allAppointmentsQuery);
    $stats['all_appointments'] = $stmt->fetch()['total'];

    // Overdue Follow-ups (cases with no activity in 14 days)
    $overdueQuery = "SELECT COUNT(*) as total FROM cases WHERE last_session_date <= DATE_SUB(CURDATE(), INTERVAL 14 DAY) AND (status_id IS NULL OR status_id IN (SELECT status_id FROM case_statuses WHERE status_name = 'Active'))";
    $stmt = $pdo->query($overdueQuery);
    $stats['overdue_followups'] = $stmt->fetch()['total'];

    // Case Distribution by Type
    $caseDistributionQuery = "
        SELECT COALESCE(ct.type_name, 'Other') as type_name, COUNT(*) as count 
        FROM cases c 
        LEFT JOIN case_types ct ON c.case_type_id = ct.case_type_id 
        GROUP BY ct.type_name
        HAVING count > 0
    ";
    $stmt = $pdo->query($caseDistributionQuery);
    $case_distribution = [];
    while ($row = $stmt->fetch()) {
        $case_distribution[$row['type_name']] = $row['count'];
    }

    // Counselor Workload (include all counselor roles actually used in the system)
    $counselorWorkloadQuery = "
        SELECT u.UserID, u.Username, COUNT(c.case_id) as case_count 
        FROM users u
        LEFT JOIN cases c ON u.UserID = c.assigned_to AND c.case_id NOT IN (
            SELECT cc.case_id FROM cases cc 
            INNER JOIN case_statuses cs ON cc.status_id = cs.status_id 
            WHERE cs.status_name = 'Closed'
        )
        WHERE u.Role IN ('Senior Counselor', 'General Counselor') 
        GROUP BY u.UserID, u.Username 
        ORDER BY case_count DESC 
        LIMIT 4
    ";
    $stmt = $pdo->query($counselorWorkloadQuery);
    $counselor_workload = [];
    while ($row = $stmt->fetch()) {
        $counselor_workload[] = $row;
    }

    // Recent Activity
    $recentActivityQuery = "
        SELECT al.action, al.table_name, al.created_at, u.Username 
        FROM activity_logs al 
        LEFT JOIN users u ON al.UserID = u.UserID
        ORDER BY al.created_at DESC 
        LIMIT 5
    ";
    $stmt = $pdo->query($recentActivityQuery);
    $recent_activity = [];
    while ($row = $stmt->fetch()) {
        $recent_activity[] = $row;
    }

    // Get current user info
    $userQuery = "SELECT u.UserID, u.Username, gu.profile_picture 
                  FROM users u
                  LEFT JOIN guidance_users gu ON u.UserID = gu.UserID
                  WHERE u.UserID = ?";
    $stmt = $pdo->prepare($userQuery);
    $stmt->execute([$_SESSION['UserID']]);
    $currentUser = $stmt->fetch();
    
    // Ensure currentUser has default values if query fails
    if (!$currentUser || !is_array($currentUser)) {
        $currentUser = [
            'UserID' => $_SESSION['UserID'] ?? 0,
            'Username' => $_SESSION['Username'] ?? 'Admin',
            'profile_picture' => null
        ];
    }

    $todayAppointments = getTodaysAppointments($pdo);
    $todayCount        = is_array($todayAppointments) ? count($todayAppointments) : 0;

} catch (PDOException $e) {
    error_log("Dashboard query error: " . $e->getMessage());
    error_log("Dashboard error trace: " . $e->getTraceAsString());
    // Don't reset stats that were already successfully retrieved
    if (!isset($stats['active_cases'])) $stats['active_cases'] = 0;
    if (!isset($stats['new_referrals'])) $stats['new_referrals'] = 0;
    if (!isset($stats['all_appointments'])) $stats['all_appointments'] = 0;
    if (!isset($stats['overdue_followups'])) $stats['overdue_followups'] = 0;
    if (!isset($case_distribution)) $case_distribution = [];
    if (!isset($counselor_workload)) $counselor_workload = [];
    if (!isset($recent_activity)) $recent_activity = [];
    if (!isset($currentUser)) $currentUser = ['Username' => 'Admin'];
}

// Diagnostic: include small case counts to help debug missing active cases (visible in page source)
try {
    $diag = [];
    $row = $pdo->query("SELECT COUNT(*) as total FROM cases")->fetch();
    $diag['total_cases'] = (int)($row['total'] ?? 0);
    $row = $pdo->query("SELECT COUNT(*) as null_status_id FROM cases WHERE status_id IS NULL")->fetch();
    $diag['status_id_null'] = (int)($row['null_status_id'] ?? 0);
    $stmt = $pdo->query("SELECT COALESCE(cs.status_name, '') AS status_name, COUNT(*) as cnt FROM cases c LEFT JOIN case_statuses cs ON c.status_id = cs.status_id GROUP BY COALESCE(cs.status_name, '')");
    $diag['cases_by_status'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<!-- DIAG: " . htmlspecialchars(json_encode($diag)) . " -->\n";
} catch (Exception $e) {
    // no-op
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ADFC Guidance - Main Dashboard</title>
    <link rel="stylesheet" href="../admin_base.css">
    <link rel="stylesheet" href="dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <div class="dashboard-layout">
        <?php include '../sidebar.php'; ?>

        <main class="main-content">
            <header class="topbar">
                <div class="page-title">Main Dashboard</div>
                <div class="topbar-actions">
                    <div class="notification-icon">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge"><?= (int)$todayCount ?></span>
                    </div>
                    <div class="user-profile" data-user-id="<?= (int)($currentUser['UserID'] ?? 0) ?>">
                        <div class="user-avatar">
                            <img src="<?= htmlspecialchars($adminAvatarUrl) ?>" alt="<?= htmlspecialchars($currentUser['Username'] ?? 'Admin') ?>">
                        </div>
                        <span><?= htmlspecialchars($currentUser['Username']) ?></span>
                    </div>
                    <a href="../../login/logout.php" class="action-btn logout-btn">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </header>

            <section class="content-area">
                <div class="welcome-section">
                    <h1>Welcome back, <?= htmlspecialchars($currentUser['Username']) ?></h1>
                    <p>Here's an overview of your guidance system</p>
                </div>

                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon blue-bg">
                            <i class="fas fa-folder-open"></i>
                        </div>
                        <div class="stat-info">
                            <p>Total Active Cases</p>
                            <span class="stat-number"><?= $stats['active_cases'] ?></span>
                            <span class="stat-change positive"><i class="fas fa-arrow-up"></i> 12% from last month</span>
                        </div>
                    </div>
                    <div class="stat-card" id="pending-reports-card">
                        <div class="stat-icon orange-bg">
                            <i class="fas fa-inbox"></i>
                        </div>
                        <div class="stat-info">
                            <p>Pending Student Reports</p>
                            <span class="stat-number" id="pending-reports-count">...</span>
                            <span class="stat-detail">Awaiting review</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon red-bg">
                            <i class="fas fa-times-circle"></i>
                        </div>
                        <div class="stat-info">
                            <p>Closed Cases</p>
                            <span class="stat-number"><?= $stats['closed_cases'] ?? 0 ?></span>
                            <span class="stat-detail">Total closed</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon orange-bg">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <div class="stat-info">
                            <p>All Appointments</p>
                            <span class="stat-number"><?= $stats['all_appointments'] ?></span>
                            <span class="stat-detail">Total scheduled</span>
                        </div>
                    </div>

                </div>

                <div class="charts-container">
                    <div class="chart-section">
                        <div class="chart-header">
                            <h3>Case Distribution by Type</h3>
                            <div class="chart-actions">
                                <span>Current School Year</span>
                                <button class="filter-btn" id="dashboard-case-filter" type="button"><i class="fas fa-filter"></i> Filter</button>
                            </div>
                        </div>
                        <div class="chart-content">
                            <div class="chart-legend">
                                <?php
                                $total_cases = array_sum($case_distribution);
                                if ($total_cases > 0) {
                                    foreach ($case_distribution as $type => $count) {
                                        $percentage = round(($count / $total_cases) * 100);
                                        $color_class = strtolower($type);
                                        echo "
                                        <div class='legend-item'>
                                            <span class='legend-color $color_class'></span>
                                            <span>$type</span>
                                            <span class='legend-value'>$percentage%</span>
                                        </div>";
                                    }

                                    // Prepare percentages for dynamic pie chart (Academic, Behavioral, Personal)
                                    $academicCount   = $case_distribution['Academic']   ?? 0;
                                    $behavioralCount = $case_distribution['Behavioral'] ?? 0;
                                    $personalCount   = $case_distribution['Personal']   ?? 0;

                                    if ($total_cases > 0) {
                                        $academicPercent   = round(($academicCount / $total_cases) * 100);
                                        $behavioralPercent = $academicPercent + round(($behavioralCount / $total_cases) * 100);

                                        if ($behavioralPercent > 100) {
                                            $behavioralPercent = 100;
                                        }
                                    } else {
                                        $academicPercent = 0;
                                        $behavioralPercent = 0;
                                    }
                                } else {
                                    echo "<div class='no-data'>No case data available</div>";
                                    $academicPercent = 0;
                                    $behavioralPercent = 0;
                                }
                                ?>
                            </div>
                            <div class="chart-placeholder">
                                <div class="chart-visual">
                                    <?php if ($total_cases > 0): ?>
                                    <div class="pie-chart dynamic" style="--academic-percent: <?= (int)($academicPercent ?? 0) ?>%; --behavioral-percent: <?= (int)($behavioralPercent ?? 0) ?>%;">
                                        <!-- Dynamic pie chart generated via CSS variables based on percentages -->
                                    </div>
                                    <?php else: ?>
                                    <div class="no-data-message">No data to display</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="chart-section">
                        <div class="chart-header">
                            <h3>Counselor Workload Comparison</h3>
                            <div class="chart-actions">
                                <span>Current Month</span>
                                <button class="filter-btn" id="dashboard-workload-export" type="button"><i class="fas fa-download"></i> Export</button>
                            </div>
                        </div>
                        <div class="chart-content">
                            <div class="chart-placeholder">
                                <?php if (!empty($counselor_workload)): ?>
                                <div class="bar-chart">
                                    <?php
                                    $max_cases = 0;
                                    if (!empty($counselor_workload)) {
                                        $max_cases = max(array_column($counselor_workload, 'case_count'));
                                    }
                                    foreach ($counselor_workload as $counselor) {
                                        // Avoid division by zero: if max_cases is 0, show 0% for all bars
                                        $percentage = ($max_cases > 0) ? round(($counselor['case_count'] / $max_cases) * 100) : 0;
                                        echo "
                                        <div class='bar-container'>
                                            <div class='bar-label-row'>
                                                <span class='bar-label'>{$counselor['Username']}</span>
                                            </div>
                                            <div class='bar' style='--value: {$percentage}%;'></div>
                                            <span class='bar-value-inline'>{$counselor['case_count']}</span>
                                        </div>";
                                    }
                                    ?>
                                </div>
                                <?php else: ?>
                                <div class="no-data-message">No counselor data available</div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="recent-activity">
                    <div class="activity-header">
                        <h3>Recent Activity</h3>
                        <a href="../logs/index.php" class="view-all">View All <i class="fas fa-arrow-right"></i></a>
                    </div>
                    <div class="activity-list">
                        <?php
                        if (!empty($recent_activity)) {
                            foreach ($recent_activity as $activity) {
                                $time_ago = time_elapsed_string($activity['created_at']);
                                $icon = get_activity_icon($activity['action']);
                                echo "
                                <div class='activity-item'>
                                    <div class='activity-icon'>
                                        <i class='$icon'></i>
                                    </div>
                                    <div class='activity-details'>
                                        <p>{$activity['action']} - {$activity['table_name']}</p>
                                        <span class='activity-time'>$time_ago by {$activity['Username']}</span>
                                    </div>
                                </div>";
                            }
                        } else {
                            echo "<div class='no-data'>No recent activity</div>";
                        }
                        ?>
                    </div>
                    </div>

                
            </section>
        </main>
    </div>

    <script src="../admin_script.js"></script>
</body>
</html>

<?php
// Helper functions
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

function get_activity_icon($action) {
    switch (strtolower($action)) {
        case 'login': return 'fas fa-sign-in-alt';
        case 'logout': return 'fas fa-sign-out-alt';
        case 'create': return 'fas fa-plus';
        case 'update': return 'fas fa-edit';
        case 'delete': return 'fas fa-trash';
        default: return 'fas fa-history';
    }
}
?>