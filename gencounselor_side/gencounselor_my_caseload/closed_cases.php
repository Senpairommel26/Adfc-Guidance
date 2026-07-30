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
        // Fallback avatar
    }
}

require_once __DIR__ . '/../gencounselor_appointments/includes/gc_appointments_functions.php';
$gcAppointmentsHelper = new GeneralCounselorAppointmentsFunctions($currentUser);
$todayAppointments    = $gcAppointmentsHelper->getTodayAppointments();

require_once __DIR__ . '/includes/gc_caseload_functions.php';
$caseloadHelper = new GeneralCounselorCaseloadFunctions($currentUser);

$page      = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage   = 25;
$totalCases = $caseloadHelper->getMyClosedCasesCount();
$totalPages = max(1, (int)ceil($totalCases / $perPage));
if ($page < 1) {
    $page = 1;
} elseif ($page > $totalPages) {
    $page = $totalPages;
}

$closedCases = $caseloadHelper->getMyClosedCases($page, $perPage);

function gc_time_elapsed_string_closedcase($datetime) {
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
    <title>ADFC Guidance - Closed Cases</title>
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
                <div class="page-title">Closed Cases</div>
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
                    <h1>Closed Cases</h1>
                    <p>Review cases that have been fully resolved and closed</p>
                </div>

                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon green-bg">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stat-info">
                            <p>Total Closed Cases</p>
                            <span class="stat-number"><?php echo (int)$totalCases; ?></span>
                            <span class="stat-change positive"><i class="fas fa-check"></i> Successfully resolved</span>
                        </div>
                    </div>
                </div>

                <div class="filter-bar">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="case-search" placeholder="Search by Student Name, ID, or Issue..." class="search-input">
                    </div>
                    <select id="filter-priority" class="filter-select">
                        <option value="all">All Priorities</option>
                        <option value="high">High Priority</option>
                        <option value="medium">Medium Priority</option>
                        <option value="low">Low Priority</option>
                    </select>
                    <select id="filter-status" class="filter-select">
                        <option value="all">All Closed Statuses</option>
                        <option value="closed">Closed</option>
                    </select>
                    <button class="action-btn secondary-btn small-btn" type="button">
                        <i class="fas fa-filter"></i> Apply Filters
                    </button>
                </div>

                <div class="chart-section">
                    <div class="chart-header">
                        <h3>Closed Cases Overview</h3>
                        <div class="chart-actions">
                            <span class="section-badge"><?php echo count($closedCases); ?> cases</span>
                        </div>
                    </div>
                    <div class="chart-content">
                        <div class="table-container">
                            <table class="data-table cases-list-table">
                                <thead>
                                    <tr>
                                        <th>Case ID</th>
                                        <th>Student Name</th>
                                        <th>Grade/Year</th>
                                        <th>Primary Issue</th>
                                        <th>Priority</th>
                                        <th>Closed Date</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="case-data-body">
                                    <?php if (!empty($closedCases)): ?>
                                        <?php foreach ($closedCases as $case): ?>
                                            <?php
                                                $caseId     = (int)$case['case_id'];
                                                $caseNumber = $case['case_number'] ?: ('C-' . $caseId);
                                                $student    = trim(($case['FName'] ?? '') . ' ' . ($case['LName'] ?? ''));
                                                $grade      = $case['YearLevel'] ?? '';
                                                $issue      = $case['presenting_issue'] ?: ($case['title'] ?? '');
                                                $priority   = strtolower($case['priority_name'] ?? '');
                                                $closedAt   = $case['case_closed_date'] ?: $case['updated_at'];
                                                $elapsed    = $closedAt ? gc_time_elapsed_string_closedcase($closedAt) : '';

                                                $priorityClass = 'priority-low';
                                                $priorityLabel = 'Low';
                                                if ($priority === 'high') {
                                                    $priorityClass = 'priority-high';
                                                    $priorityLabel = 'High';
                                                } elseif ($priority === 'medium') {
                                                    $priorityClass = 'priority-medium';
                                                    $priorityLabel = 'Medium';
                                                }

                                                $statusClass = 'closed';
                                                $statusLabel = 'Closed';
                                            ?>
                                            <tr data-case-id="<?php echo htmlspecialchars($caseNumber); ?>">
                                                <td><strong><?php echo htmlspecialchars($caseNumber); ?></strong></td>
                                                <td><strong><?php echo htmlspecialchars($student ?: 'Student'); ?></strong></td>
                                                <td><?php echo htmlspecialchars($grade ?: 'N/A'); ?></td>
                                                <td><?php echo htmlspecialchars($issue ?: 'Not specified'); ?></td>
                                                <td class="<?php echo $priorityClass; ?>">
                                                    <i class="fas fa-circle"></i> <?php echo $priorityLabel; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($elapsed ?: ($closedAt ? date('M j, Y', strtotime($closedAt)) : '')); ?></td>
                                                <td><span class="status-badge <?php echo $statusClass; ?>"><?php echo $statusLabel; ?></span></td>
                                                <td class="actions-cell">
                                                    <button class="action-btn secondary-btn small-btn" onclick="gcViewCase('<?php echo htmlspecialchars($caseNumber); ?>')"><i class="fas fa-eye"></i> View</button>
                                                    <button class="action-btn primary-btn small-btn reopen-case-btn" data-case-id="<?php echo $caseId; ?>" data-case-number="<?php echo htmlspecialchars($caseNumber); ?>" title="Reopen this case"><i class="fas fa-redo"></i> Reopen</button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="8">You have no closed cases yet.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="panel-footer">
                            <div class="pagination-info">
                                Showing <?php echo count($closedCases); ?> of <?php echo (int)$totalCases; ?> case(s)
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

    <!-- Reopen Case Modal -->
    <div id="reopen-case-modal" class="modal-overlay" style="display:none;">
        <div class="modal-container" style="max-width:500px;">
            <div class="modal-header">
                <h3><i class="fas fa-redo"></i> Reopen Case</h3>
                <button class="close-modal" type="button">&times;</button>
            </div>
            <div class="modal-body">
                <form id="reopen-case-form">
                    <input type="hidden" id="reopen-case-id" name="case_id">
                    <div class="form-group">
                        <label for="reopen-reason">Reason for Reopening (Optional)</label>
                        <textarea id="reopen-reason" name="reopen_reason" rows="4" placeholder="Provide a reason for reopening this case (e.g., new issues emerged, follow-up needed)..."></textarea>
                    </div>
                    <p style="color: #666; font-size: 0.9em; margin-top: 10px;">
                        <i class="fas fa-info-circle"></i> This will restore the case to active status and allow you to continue working on it.
                    </p>
                    <div id="reopen-message" style="margin-top:10px;"></div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="action-btn secondary-btn close-modal">Cancel</button>
                <button type="submit" class="action-btn primary-btn" id="submit-reopen">
                    <span class="btn-text"><i class="fas fa-redo"></i> Reopen Case</span>
                    <span class="btn-spinner" style="display:none;"><i class="fas fa-spinner fa-spin"></i></span>
                </button>
            </div>
        </div>
    </div>

    <script src="../../admin_side/admin_script.js"></script>
    <script src="gencounselor_closed_cases.js"></script>
</body>
</html>
