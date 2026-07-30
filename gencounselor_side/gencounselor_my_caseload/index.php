<?php
require_once '../../config.php';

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
$appointmentsHelper = new GeneralCounselorAppointmentsFunctions($currentUser);
$todayAppointments  = $appointmentsHelper->getTodayAppointments();

require_once __DIR__ . '/includes/gc_caseload_functions.php';
$caseloadHelper = new GeneralCounselorCaseloadFunctions($currentUser);
$stats          = $caseloadHelper->getStats();

$page      = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage   = 25;
$totalCases = $caseloadHelper->getMyActiveCasesCount();
$totalPages = max(1, (int)ceil($totalCases / $perPage));
if ($page < 1) {
    $page = 1;
} elseif ($page > $totalPages) {
    $page = $totalPages;
}

$myCases = $caseloadHelper->getMyActiveCases($page, $perPage);

function gc_time_elapsed_string_mycase($datetime) {
    if (!$datetime) {
        return '';
    }
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    $units = [
        'y' => 'year',
        'm' => 'month',
        'd' => 'day',
        'h' => 'hour',
        'i' => 'minute',
    ];

    foreach ($units as $k => $v) {
        if ($diff->$k) {
            $val = $diff->$k;
            return $val . ' ' . $v . ($val > 1 ? 's' : '') . ' ago';
        }
    }

    return 'just now';
}
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ADFC Guidance - My Active Caseload</title>
    <link rel="stylesheet" href="../../admin_side/admin_base.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../sidebar.css">
    <link rel="stylesheet" href="../gencounselor_dashboard/general_counselor_dashboard.css">
    <link rel="stylesheet" href="general_counselor_my_caseload.css">
</head>
<body>
    <div class="dashboard-layout">
        <?php require_once('../sidebar.php'); ?>

        <main class="main-content">
            <header class="topbar">
                <div class="page-title">My Active Caseload</div>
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
                    <h1>My Active Caseload</h1>
                    <p>Manage and monitor your current student counseling cases</p>
                </div>

                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon blue-bg">
                            <i class="fas fa-folder-open"></i>
                        </div>
                        <div class="stat-info">
                            <p>Total Active Cases</p>
                            <span class="stat-number"><?php echo (int)$stats['total_active']; ?></span>
                            <span class="stat-change positive"><i class="fas fa-arrow-up"></i> Assigned to you</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon red-bg">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <div class="stat-info">
                            <p>High Priority Cases</p>
                            <span class="stat-number"><?php echo (int)$stats['high_priority']; ?></span>
                            <span class="stat-change negative"><i class="fas fa-exclamation-circle"></i> Requires attention</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon orange-bg">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stat-info">
                            <p>Follow-up Needed</p>
                            <span class="stat-number"><?php echo (int)$stats['followup_needed']; ?></span>
                            <span class="stat-change negative"><i class="fas fa-clock"></i> Overdue actions</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon green-bg">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stat-info">
                            <p>Ready for Closure</p>
                            <span class="stat-number"><?php echo (int)$stats['ready_for_closure']; ?></span>
                            <span class="stat-change positive"><i class="fas fa-check"></i> Pending approval</span>
                        </div>
                    </div>
                </div>

                <div class="dashboard-actions">
                    <!-- Create Case intentionally removed for Junior Counselors -->
                    <button type="button" class="action-btn secondary-btn" id="closed-cases-btn">
                        <i class="fas fa-history"></i> View Closed Cases
                    </button>
                </div>

                <div class="filter-bar">
                    <select id="filter-priority" class="filter-select">
                        <option value="all">All Priorities</option>
                        <option value="high">High Priority</option>
                        <option value="medium">Medium Priority</option>
                        <option value="low">Low Priority</option>
                    </select>
                    <select id="filter-status" class="filter-select">
                        <option value="all">All Status</option>
                        <option value="open">Open</option>
                        <option value="closed">Closed</option>
                    </select>
                    <button class="action-btn secondary-btn small-btn" type="button" id="apply-filters-btn">
                        <i class="fas fa-filter"></i> Apply Filters
                    </button>
                    <button class="action-btn secondary-btn small-btn" type="button" id="clear-filters-btn">
                        <i class="fas fa-times"></i> Clear
                    </button>
                </div>

                <div class="chart-section">
                    <div class="chart-header">
                        <h3>Active Cases Overview</h3>
                        <div class="chart-actions">
                            <span class="section-badge"><?php echo count($myCases); ?> cases</span>
                        </div>
                    </div>
                    <div class="chart-content">
                        <div class="table-container">
                            <table class="data-table cases-list-table">
                                <thead>
                                    <tr>
                                        <th>CASE ID</th>
                                        <th>STUDENT NAME</th>
                                        <th>GRADE/YEAR</th>
                                        <th>PRIMARY ISSUE</th>
                                        <th>PRIORITY</th>
                                        <th>LAST UPDATE</th>
                                        <th>STATUS</th>
                                        <th>ACTIONS</th>
                                    </tr>
                                </thead>
                                <tbody id="case-data-body">
                                    <?php if (!empty($myCases)): ?>
                                        <?php foreach ($myCases as $case): ?>
                                            <?php
                                                $caseId     = (int)$case['case_id'];
                                                $caseNumber = $case['case_number'] ?: ('C-' . $caseId);
                                                $student    = trim(($case['FName'] ?? '') . ' ' . ($case['LName'] ?? ''));
                                                $grade      = $case['YearLevel'] ?? '';
                                                $issue      = $case['presenting_issue'] ?: ($case['title'] ?? '');
                                                $priority   = strtolower($case['priority_name'] ?? '');
                                                $statusName = strtolower($case['status_name'] ?? '');
                                                $updated    = $case['updated_at'] ?: $case['case_opened_date'];
                                                $elapsed    = $updated ? gc_time_elapsed_string_mycase($updated) : '';

                                                $priorityClass = 'priority-low';
                                                $priorityLabel = 'Low';
                                                if ($priority === 'high') {
                                                    $priorityClass = 'priority-high';
                                                    $priorityLabel = 'High';
                                                } elseif ($priority === 'medium') {
                                                    $priorityClass = 'priority-medium';
                                                    $priorityLabel = 'Medium';
                                                }

                                                $statusClass = 'open';
                                                $statusLabel = 'Open';
                                                if ($statusName === 'follow-up needed') {
                                                    $statusClass = 'followup';
                                                    $statusLabel = 'Follow-up Needed';
                                                } elseif ($statusName === 'pending closure') {
                                                    $statusClass = 'pending';
                                                    $statusLabel = 'Pending Closure';
                                                }
                                            ?>
                                            <tr data-case-id="<?php echo htmlspecialchars($caseNumber); ?>">
                                                <td><strong><?php echo htmlspecialchars($caseNumber); ?></strong></td>
                                                <td><strong><?php echo htmlspecialchars($student ?: 'Student'); ?></strong></td>
                                                <td><?php echo htmlspecialchars($grade ?: 'N/A'); ?></td>
                                                <td><?php echo htmlspecialchars($issue ?: 'Not specified'); ?></td>
                                                <td class="<?php echo $priorityClass; ?>">
                                                    <i class="fas fa-circle"></i> <?php echo $priorityLabel; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($elapsed ?: ($updated ? date('M j, Y', strtotime($updated)) : '')); ?></td>
                                                <td><span class="status-badge <?php echo $statusClass; ?>"><?php echo $statusLabel; ?></span></td>
                                                <td class="actions-cell">
                                                    <button class="action-btn secondary-btn small-btn" onclick="gcViewCase('<?php echo htmlspecialchars($caseNumber); ?>')"><i class="fas fa-eye"></i> View</button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="8">You have no active cases at the moment.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="panel-footer">
                            <div class="pagination-info">
                                Showing <?php echo count($myCases); ?> of <?php echo (int)$totalCases; ?> case(s)
                            </div>
                            <div class="pagination-controls">
                                <?php $prevDisabled = $page <= 1 ? 'disabled' : ''; ?>
                                <?php $nextDisabled = $page >= $totalPages ? 'disabled' : ''; ?>
                                <a href="?page=<?php echo max(1, $page - 1); ?>" class="pagination-btn <?php echo $prevDisabled; ?>" <?php echo $prevDisabled ? 'aria-disabled="true"' : ''; ?>><i class="fas fa-chevron-left"></i></a>
                                <span class="page-number"><?php echo $page; ?> / <?php echo $totalPages; ?></span>
                                <a href="?page=<?php echo min($totalPages, $page + 1); ?>" class="pagination-btn <?php echo $nextDisabled; ?>" <?php echo $nextDisabled ? 'aria-disabled="true"' : ''; ?>><i class="fas fa-chevron-right"></i></a>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <!-- Confirmation Modal -->
    <div id="confirmation-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="confirmation-title">Confirm Action</h3>
                <span class="modal-close">&times;</span>
            </div>
            <div class="modal-body">
                <p id="confirmation-message">Are you sure you want to proceed?</p>
            </div>
            <div class="modal-actions">
                <button id="confirm-cancel-btn" class="action-btn secondary">Cancel</button>
                <button id="confirm-yes-btn" class="action-btn primary">Yes, Proceed</button>
            </div>
        </div>
    </div>

    <script src="../../admin_side/admin_script.js"></script>
    <script src="gencounselor_my_caseload.js"></script>
</body>
</html>
