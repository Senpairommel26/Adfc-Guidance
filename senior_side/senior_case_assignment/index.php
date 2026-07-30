<?php
require_once '../../config.php';

if (!isLoggedIn() || (($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? '')) !== 'Senior Counselor')) {
    header('Location: ../../login_section.php');
    exit();
}

$page_title  = 'Team Case Assignment';
$currentUser = $_SESSION['user_id'];
$userName    = $_SESSION['username'];

$stmt = $pdo->prepare('
            SELECT u.FirstName AS FName, u.LastName AS LName, sp.profile_picture 
    FROM staff_profiles sp 
            LEFT JOIN users u ON u.UserID = sp.UserID 
            WHERE sp.UserID = ?
');
$stmt->execute([$currentUser]);
$staffProfile = $stmt->fetch(PDO::FETCH_ASSOC);

$fullName = $staffProfile ? $staffProfile['FName'] . ' ' . $staffProfile['LName'] : $userName;
$profilePicPath = !empty($staffProfile['profile_picture'])
    ? '../../' . htmlspecialchars($staffProfile['profile_picture'])
    : 'https://ui-avatars.com/api/?name=' . urlencode($fullName) . '&background=004aad&color=fff';

require_once __DIR__ . '/../senior_appointments/includes/appointments_functions.php';
$appointmentsHelper = new SeniorAppointmentsFunctions($currentUser);
$todayAppointments  = $appointmentsHelper->getTodayAppointments();

require_once __DIR__ . '/includes/case_assignment_functions.php';
$caseHelper      = new SeniorCaseAssignmentFunctions($currentUser);
$summaryStats    = $caseHelper->getSummaryStats();
$teamWorkload    = $caseHelper->getTeamWorkload();
$unassignedCases = $caseHelper->getUnassignedCases();

function time_elapsed_string_case($datetime, $full = false) {
    if (!$datetime) {
        return '';
    }

    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    $w = floor($diff->d / 7);
    $d = $diff->d - ($w * 7);

    $string = [
        'y' => 'year',
        'm' => 'month',
        'w' => 'week',
        'd' => 'day',
        'h' => 'hour',
        'i' => 'minute',
        's' => 'second',
    ];

    $values = [
        'y' => $diff->y,
        'm' => $diff->m,
        'w' => $w,
        'd' => $d,
        'h' => $diff->h,
        'i' => $diff->i,
        's' => $diff->s,
    ];

    foreach ($string as $k => &$v) {
        if ($values[$k]) {
            $v = $values[$k] . ' ' . $v . ($values[$k] > 1 ? 's' : '');
        } else {
            unset($string[$k]);
        }
    }

    if (!$full) {
        $string = array_slice($string, 0, 1);
    }

    return $string ? implode(', ', $string) . ' ago' : 'just now';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - ADFC Guidance</title>
    <link rel="stylesheet" href="../../admin_side/admin_base.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="../sidebar.css">
    <link rel="stylesheet" href="../senior_dashboard/senior_counselor_dashboard.css">
    <link rel="stylesheet" href="senior_counselor_case_assignment.css">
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
                    <h1>Team Case Assignment &amp; Workload Management</h1>
                    <p>Manage case distribution and monitor counselor workload across your team</p>
                </div>

                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon blue-bg">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-info">
                            <p>Team Members</p>
                            <span class="stat-number"><?php echo (int)$summaryStats['team_members']; ?></span>
                            <span class="stat-detail"><i class="fas fa-user-check"></i> Active counselors</span>
                        </div>
                    </div>
                    <div class="stat-card clickable" onclick="scrollToUnassigned()">
                        <div class="stat-icon orange-bg">
                            <i class="fas fa-inbox"></i>
                        </div>
                        <div class="stat-info">
                            <p>Unassigned Cases</p>
                            <span class="stat-number"><?php echo (int)$summaryStats['unassigned_cases']; ?></span>
                            <span class="stat-change negative"><i class="fas fa-exclamation-circle"></i> Need immediate attention</span>
                        </div>
                        <div class="stat-action">
                            <i class="fas fa-arrow-down"></i>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon green-bg">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div class="stat-info">
                            <p>Team Capacity</p>
                            <span class="stat-number"><?php echo (int)$summaryStats['team_capacity_pct']; ?>%</span>
                            <span class="stat-change <?php echo $summaryStats['team_capacity_pct'] > 85 ? 'negative' : 'positive'; ?>">
                                <i class="fas fa-<?php echo $summaryStats['team_capacity_pct'] > 85 ? 'exclamation-triangle' : 'check'; ?>"></i> 
                                <?php echo $summaryStats['team_capacity_pct'] > 85 ? 'High utilization' : 'Healthy load'; ?>
                            </span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon red-bg">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <div class="stat-info">
                            <p>Overloaded Staff</p>
                            <span class="stat-number"><?php echo (int)$summaryStats['high_workload_count']; ?></span>
                            <span class="stat-change negative"><i class="fas fa-user-clock"></i> Counselors at 90%+ capacity</span>
                        </div>
                    </div>
                </div>

                <div class="dashboard-actions">
                    <button class="action-btn primary-btn" id="auto-assign-btn">
                        <i class="fas fa-magic"></i> Quick Assign All (Auto-Balance)
                    </button>
                    <button class="action-btn" id="performance-btn">
                        <i class="fas fa-chart-bar"></i> Team Performance Report
                    </button>
                    <div class="bulk-actions-group">
                        <select id="bulk-assign-counselor" class="filter-select">
                            <option value="">Select counselor for bulk assignment</option>
                            <?php foreach ($teamWorkload as $member): ?>
                                <?php
                                    $displayName = trim(($member['FName'] ?? '') . ' ' . ($member['LName'] ?? ''));
                                    if ($displayName === '') {
                                        $displayName = $member['Username'];
                                    }
                                    $loadPct = (int)$member['load_pct'];
                                    $loadIndicator = $loadPct >= 90 ? '🔴' : ($loadPct >= 70 ? '🟡' : '🟢');
                                    $optionLabel = $displayName . ' - ' . $loadPct . '% ' . $loadIndicator;
                                ?>
                                <option value="<?php echo (int)$member['UserID']; ?>"><?php echo htmlspecialchars($optionLabel); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="action-btn secondary-btn" id="reassign-btn" type="button">
                            <i class="fas fa-sync-alt"></i> Bulk Assign Selected
                        </button>
                    </div>
                </div>

                <div class="chart-section">
                    <div class="chart-header">
                        <h3>Counselor Workload Summary</h3>
                        <div class="chart-actions">
                            <span class="section-badge"><?php echo count($teamWorkload); ?> counselors</span>
                            <button class="filter-btn"><i class="fas fa-download"></i> Export</button>
                        </div>
                    </div>
                    <div class="chart-content">
                        <div class="workload-grid">
                            <?php foreach ($teamWorkload as $member): ?>
                                <?php
                                    $displayName = trim(($member['FName'] ?? '') . ' ' . ($member['LName'] ?? ''));
                                    if ($displayName === '') {
                                        $displayName = $member['Username'];
                                    }
                                    $isCurrent = ((int)$member['UserID'] === (int)$currentUser);
                                    $loadPct   = (int)($member['load_pct'] ?? 0);
                                    $cases     = (int)($member['active_cases'] ?? 0);
                                    $highCnt   = (int)($member['high_count'] ?? 0);
                                    $medCnt    = (int)($member['medium_count'] ?? 0);
                                    $lowCnt    = (int)($member['low_count'] ?? 0);

                                    if ($loadPct >= 90) {
                                        $loadClass = 'high-load';
                                        $fillClass = 'high-fill';
                                    } elseif ($loadPct >= 70) {
                                        $loadClass = 'moderate-load';
                                        $fillClass = 'moderate-fill';
                                    } else {
                                        $loadClass = 'low-load';
                                        $fillClass = 'low-fill';
                                    }

                                    $cardClasses = 'counselor-card ' . $loadClass;
                                    if ($isCurrent) {
                                        $cardClasses .= ' current-user';
                                    }
                                ?>
                                <div class="<?php echo $cardClasses; ?>">
                                    <div class="counselor-avatar">
                                        <?php
                                            $counselorName = $displayName;
                                            $avatarUrl = 'https://ui-avatars.com/api/?name=' . urlencode($counselorName) . '&background=004aad&color=fff&size=80';
                                        ?>
                                        <img src="<?php echo $avatarUrl; ?>" alt="<?php echo htmlspecialchars($counselorName); ?>">
                                        <?php if ($isCurrent): ?>
                                            <div class="current-user-badge"><i class="fas fa-star"></i></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="counselor-details">
                                        <h4>
                                            <?php echo htmlspecialchars($displayName); ?>
                                            <?php if ($isCurrent): ?><span class="you-badge">You</span><?php endif; ?>
                                        </h4>
                                        <div class="counselor-stats">
                                            <div class="stat-item">
                                                <i class="fas fa-briefcase"></i>
                                                <span><strong><?php echo $cases; ?></strong> Active Cases</span>
                                            </div>
                                        </div>
                                        <div class="case-breakdown">
                                            <?php if ($highCnt > 0): ?>
                                                <span class="priority-badge high"><i class="fas fa-circle"></i> <?php echo $highCnt; ?> High</span>
                                            <?php endif; ?>
                                            <?php if ($medCnt > 0): ?>
                                                <span class="priority-badge medium"><i class="fas fa-circle"></i> <?php echo $medCnt; ?> Medium</span>
                                            <?php endif; ?>
                                            <?php if ($lowCnt > 0): ?>
                                                <span class="priority-badge low"><i class="fas fa-circle"></i> <?php echo $lowCnt; ?> Low</span>
                                            <?php endif; ?>
                                            <?php if ($cases === 0): ?>
                                                <span class="priority-badge available"><i class="fas fa-check-circle"></i> Available</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="load-indicator">
                                        <div class="load-circle">
                                            <svg viewBox="0 0 36 36" class="circular-chart <?php echo $fillClass; ?>">
                                                <path class="circle-bg" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831"/>
                                                <path class="circle" stroke-dasharray="<?php echo $loadPct; ?>, 100" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831"/>
                                                <text x="18" y="20.35" class="percentage"><?php echo $loadPct; ?>%</text>
                                            </svg>
                                        </div>
                                        <span class="load-status"><?php echo $loadPct >= 90 ? 'Overloaded' : ($loadPct >= 70 ? 'Busy' : 'Available'); ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="chart-section">
                    <div class="chart-header">
                        <h3>New &amp; Unassigned Case Referrals</h3>
                        <div class="chart-actions">
                            <span class="section-badge"><?php echo count($unassignedCases); ?> cases</span>
                            <button class="filter-btn"><i class="fas fa-sync"></i> Refresh</button>
                        </div>
                    </div>

                    <div class="filter-bar">
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" id="unassigned-search" placeholder="Search by case ID, student name, or issue..." class="search-input">
                            <button class="clear-search" id="clear-search-btn" style="display: none;">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        <div class="filter-group">
                            <select id="filter-priority" class="filter-select">
                                <option value="all">All Priorities</option>
                                <option value="high">High Priority Only</option>
                                <option value="medium">Medium Priority Only</option>
                                <option value="low">Low Priority Only</option>
                            </select>
                            <select id="sort-priority" class="filter-select">
                                <option value="high">Sort: Priority (High First)</option>
                                <option value="newest">Sort: Date (Newest First)</option>
                                <option value="oldest">Sort: Date (Oldest First)</option>
                            </select>
                            <button class="action-btn small-btn" id="refresh-cases-btn" type="button">
                                <i class="fas fa-sync"></i> Refresh
                            </button>
                        </div>
                    </div>

                    <div class="chart-content">
                        <div class="table-container">
                            <table class="data-table unassigned-cases-table">
                                <thead>
                                    <tr>
                                        <th class="checkbox-col">
                                            <input type="checkbox" id="select-all-cases" title="Select all cases">
                                        </th>
                                        <th>Case ID</th>
                                        <th>Student Name</th>
                                        <th>Grade</th>
                                        <th>Referral Source</th>
                                        <th>Primary Issue</th>
                                        <th>Priority</th>
                                        <th>Referred Date</th>
                                        <th class="action-col">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="unassigned-case-data">
                                    <?php if (!empty($unassignedCases)): ?>
                                        <?php foreach ($unassignedCases as $case): ?>
                                            <?php
                                                $caseId     = (int)$case['case_id'];
                                                $caseNumber = $case['case_number'] ?: ('C-' . $caseId);
                                                $student    = trim(($case['FName'] ?? '') . ' ' . ($case['LName'] ?? ''));
                                                $issue      = $case['presenting_issue'] ?: ($case['title'] ?? '');
                                                $priority   = strtolower($case['priority_name'] ?? '');

                                                $priorityClass = 'priority-low';
                                                $priorityLabel = 'Low';
                                                if ($priority === 'high') {
                                                    $priorityClass = 'priority-high';
                                                    $priorityLabel = 'High';
                                                } elseif ($priority === 'medium') {
                                                    $priorityClass = 'priority-medium';
                                                    $priorityLabel = 'Medium';
                                                }

                                                $dateRef = $case['case_opened_date'] ?: $case['created_at'];
                                                $elapsed = $dateRef ? time_elapsed_string_case($dateRef) : '';

                                                $grade = $case['YearLevel'] ?? '';
                                                $refSource = $case['referral_source'] ?? '';
                                            ?>
                                            <tr data-case-id="<?php echo htmlspecialchars($caseNumber); ?>" data-priority="<?php echo strtolower($priorityLabel); ?>">
                                                <td class="checkbox-col">
                                                    <input type="checkbox" class="bulk-select-case" value="<?php echo $caseId; ?>">
                                                </td>
                                                <td><strong><?php echo htmlspecialchars($caseNumber); ?></strong></td>
                                                <td><strong><?php echo htmlspecialchars($student ?: 'Student'); ?></strong></td>
                                                <td><?php echo htmlspecialchars($grade ?: 'N/A'); ?></td>
                                                <td><?php echo htmlspecialchars($refSource ?: 'Not specified'); ?></td>
                                                <td class="issue-cell" title="<?php echo htmlspecialchars($issue ?: 'Not specified'); ?>">
                                                    <?php echo htmlspecialchars(strlen($issue) > 50 ? substr($issue, 0, 50) . '...' : ($issue ?: 'Not specified')); ?>
                                                </td>
                                                <td>
                                                    <span class="priority-badge <?php echo $priorityClass; ?>">
                                                        <i class="fas fa-circle"></i> <?php echo $priorityLabel; ?>
                                                    </span>
                                                </td>
                                                <td data-sort="<?php echo htmlspecialchars($dateRef ?: ''); ?>">
                                                    <span class="time-ago" title="<?php echo $dateRef ? date('F j, Y g:i A', strtotime($dateRef)) : ''; ?>">
                                                        <?php echo htmlspecialchars($elapsed ?: ($dateRef ? date('M j, Y', strtotime($dateRef)) : '')); ?>
                                                    </span>
                                                </td>
                                                <td class="action-col">
                                                    <div class="action-buttons">
                                                        <button class="quick-assign-btn" onclick="quickAssignCase(<?php echo $caseId; ?>)" title="Quick assign to least loaded counselor">
                                                            <i class="fas fa-bolt"></i>
                                                        </button>
                                                        <select class="assign-dropdown" onchange="assignCaseToCounselor(this, <?php echo $caseId; ?>)">
                                                            <option value="">Assign to...</option>
                                                            <?php foreach ($teamWorkload as $member): ?>
                                                                <?php
                                                                    $displayName = trim(($member['FName'] ?? '') . ' ' . ($member['LName'] ?? ''));
                                                                    if ($displayName === '') {
                                                                        $displayName = $member['Username'];
                                                                    }
                                                                    $loadPct = (int)$member['load_pct'];
                                                                    $loadIndicator = $loadPct >= 90 ? '⚠️' : ($loadPct >= 70 ? '⚡' : '✓');
                                                                    $optionLabel = $displayName . ' ' . $loadIndicator . ' (' . $loadPct . '%)';
                                                                ?>
                                                                <option value="<?php echo (int)$member['UserID']; ?>" <?php echo $loadPct >= 95 ? 'disabled' : ''; ?>>
                                                                    <?php echo htmlspecialchars($optionLabel); ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr class="empty-state">
                                            <td colspan="9">
                                                <div class="empty-state-content">
                                                    <i class="fas fa-check-circle"></i>
                                                    <h3>All Cases Assigned!</h3>
                                                    <p>There are no unassigned cases at the moment. Great work!</p>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="panel-footer">
                            <div class="pagination-info">
                                Showing all <?php echo count($unassignedCases); ?> unassigned cases
                            </div>
                            <a href="#" class="view-all-link">
                                <i class="fas fa-angle-right"></i> View Assignment History
                            </a>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <script src="../../admin_side/admin_script.js"></script>
    <script src="../senior_dashboard/senior_counselor_dashboard.js"></script>
    <script src="senior_counselor_case_assignment.js"></script>
</body>
</html>
