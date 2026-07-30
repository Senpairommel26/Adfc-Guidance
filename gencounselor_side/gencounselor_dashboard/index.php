<?php
require_once '../../config.php';

if (!isLoggedIn() || (($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? '')) !== 'General Counselor')) {
    header('Location: ../../login_section.php');
    exit();
}

$currentUserId = $_SESSION['user_id'] ?? ($_SESSION['UserID'] ?? null);

// Fetch basic user info for topbar avatar (re-use staff_profiles like senior/admin)
$topbarUser = [
    'Username' => $_SESSION['username'] ?? 'Counselor',
    'profile_picture' => null,
];

if ($currentUserId) {
    try {
        $stmt = $pdo->prepare("SELECT sp.profile_picture FROM staff_profiles sp WHERE sp.UserID = ?");
        $stmt->execute([$currentUserId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row && !empty($row['profile_picture'])) {
            $topbarUser['profile_picture'] = $row['profile_picture'];
        }
    } catch (PDOException $e) {
        // Fail silently for avatar; use initials avatar
    }
}

$avatarUrl = 'https://ui-avatars.com/api/?name=' . urlencode($topbarUser['Username']) . '&background=004aad&color=fff';
if (!empty($topbarUser['profile_picture'])) {
    $avatarUrl = '/' . $topbarUser['profile_picture'] . '?v=' . time();
}

require_once __DIR__ . '/includes/gc_functions.php';

$gcFunctions    = new GeneralCounselorFunctions($currentUserId);
$activeCaseload = $gcFunctions->getActiveCaseloadCount();
$highPriority   = $gcFunctions->getHighPriorityCount();
$dueThisWeek    = $gcFunctions->getDueThisWeekCount();
$resolutionRate = $gcFunctions->getResolutionRate();
$overdueActions = $gcFunctions->getOverdueActionsCount();
$todaysSchedule = $gcFunctions->getTodaysSchedule();
$urgentFeed     = $gcFunctions->getUrgentActionFeed(10);

// Preload the "Closed" status ID for use by Mark Resolved buttons
$closedStatusId = 0;
try {
    $stmtClosed = $pdo->prepare("SELECT status_id FROM case_statuses WHERE status_name = 'Closed' LIMIT 1");
    $stmtClosed->execute();
    $closedStatusId = (int)($stmtClosed->fetchColumn() ?: 0);
} catch (PDOException $e) {
    $closedStatusId = 0;
}

function gc_time_elapsed_string($datetime, $full = false) {
    if (!$datetime) {
        return '';
    }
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
    <title>ADFC Guidance - Counselor Dashboard</title>
    <link rel="stylesheet" href="../../admin_side/admin_base.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../sidebar.css">
    <link rel="stylesheet" href="general_counselor_dashboard.css">
</head>
<body>
    <div class="dashboard-layout">
        <?php include '../sidebar.php'; ?>

        <main class="main-content">
            <header class="topbar">
                <div class="page-title">Counselor Dashboard</div>
                <div class="topbar-actions">
                    <div class="notification-icon">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge"><?= (int)(is_array($todaysSchedule) ? count($todaysSchedule) : 0) ?></span>
                    </div>
                    <div class="user-profile" data-user-id="<?= (int)($currentUserId ?? 0) ?>">
                        <div class="user-avatar">
                            <img src="<?= htmlspecialchars($avatarUrl) ?>" alt="<?= htmlspecialchars($topbarUser['Username']) ?>">
                        </div>
                        <span><?= htmlspecialchars($topbarUser['Username']) ?></span>
                    </div>
                    <a href="../../login/logout.php" class="action-btn logout-btn">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </header>

            <section class="content-area">
                <div class="welcome-section">
                    <h1>Welcome, <?= htmlspecialchars($topbarUser['Username']) ?>!</h1>
                    <p>Overview of your counseling caseload and daily schedule</p>
                </div>

                <!-- Quick Actions (Create Case is not available for Junior Counselors) -->
                <div class="dashboard-actions">
                    <button class="action-btn secondary-btn" id="review-caseload-btn">
                        <i class="fas fa-inbox"></i> Review Caseload
                    </button>
                    <button class="action-btn secondary-btn" id="manage-schedule-btn">
                        <i class="fas fa-calendar-check"></i> Manage Schedule
                    </button>
                </div>

                <!-- Stats Grid (static placeholders for now; can be wired to DB later) -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon blue-bg">
                            <i class="fas fa-folder-open"></i>
                        </div>
                        <div class="stat-info">
                            <p>Active Caseload</p>
                            <span class="stat-number" id="stat-active-caseload"><?= (int)$activeCaseload ?></span>
                            <span class="stat-change negative">
                                <i class="fas fa-exclamation-circle"></i>
                                <span id="stat-high-priority"><?= (int)$highPriority ?></span> High Priority
                            </span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon orange-bg">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stat-info">
                            <p>Due This Week</p>
                            <span class="stat-number" id="stat-due-this-week"><?= (int)$dueThisWeek ?></span>
                            <span class="stat-change negative">
                                <i class="fas fa-clock"></i> Cases started this week
                            </span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon green-bg">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div class="stat-info">
                            <p>Team Resolution Rate</p>
                            <span class="stat-number" id="stat-resolution-rate"><?= htmlspecialchars($resolutionRate) ?>%</span>
                            <span class="stat-change positive">
                                <i class="fas fa-check"></i> Closed vs total assigned
                            </span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon red-bg">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <div class="stat-info">
                            <p>Overdue Actions</p>
                            <span class="stat-number" id="stat-overdue-actions"><?= (int)$overdueActions ?></span>
                            <span class="stat-change negative">
                                <i class="fas fa-exclamation-circle"></i>
                                Cases with no session in 14+ days
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Dashboard Panels -->
                <div class="charts-container">
                    <!-- Today's Schedule Panel -->
                    <div class="chart-section">
                        <div class="chart-header">
                            <h3>Today's Schedule</h3>
                            <div class="chart-actions">
                                <span class="section-badge">Today</span>
                                <button class="filter-btn" id="add-schedule-btn"><i class="fas fa-calendar-plus"></i> Add</button>
                            </div>
                        </div>
                        <div class="chart-content">
                            <div class="schedule-list">
                                <?php if (!empty($todaysSchedule)): ?>
                                    <?php foreach ($todaysSchedule as $appt): ?>
                                        <?php
                                            $startTime = date('g:i A', strtotime($appt['appointment_date']));
                                            $minutes   = (int)($appt['duration_minutes'] ?? 0);
                                            if ($minutes >= 60 && $minutes % 60 === 0) {
                                                $hours         = $minutes / 60;
                                                $durationLabel = $hours . ' hour' . ($hours > 1 ? 's' : '');
                                            } elseif ($minutes > 0) {
                                                $durationLabel = $minutes . ' min';
                                            } else {
                                                $durationLabel = 'N/A';
                                            }

                                            $type      = strtolower($appt['appointment_type'] ?? '');
                                            $slotClass = 'available-slot';
                                            $tagClass  = 'available';
                                            if ($type === 'academic') {
                                                $slotClass = 'academic-slot';
                                                $tagClass  = 'academic';
                                            } elseif (in_array($type, ['group', 'group session'])) {
                                                $slotClass = 'group-slot';
                                                $tagClass  = 'group';
                                            } elseif (in_array($type, ['personal', 'emotional', 'counseling'])) {
                                                $slotClass = 'emotional-slot';
                                                $tagClass  = 'emotional';
                                            } elseif ($type === 'admin') {
                                                $slotClass = 'admin-slot';
                                                $tagClass  = 'admin';
                                            }

                                            $studentName = $appt['student_name'] ?? 'Student';
                                            $caseLabel   = !empty($appt['case_number']) ? ' (Case ' . $appt['case_number'] . ')' : '';
                                        ?>
                                        <div class="schedule-item <?= htmlspecialchars($slotClass) ?>">
                                            <div class="schedule-time">
                                                <strong><?= htmlspecialchars($startTime) ?></strong>
                                                <span><?= htmlspecialchars($durationLabel) ?></span>
                                            </div>
                                            <div class="schedule-details">
                                                <h4><?= htmlspecialchars($studentName . $caseLabel) ?></h4>
                                                <p><?= htmlspecialchars($appt['appointment_type'] ?? 'Appointment') ?></p>
                                                <span class="case-tag <?= htmlspecialchars($tagClass) ?>">
                                                    <?= htmlspecialchars(ucfirst($type ?: 'Available')) ?>
                                                </span>
                                            </div>
                                            <div class="schedule-actions">
                                                <button class="action-btn secondary-btn small-btn">
                                                    <i class="fas fa-eye"></i> View
                                                </button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="schedule-item available-slot">
                                        <div class="schedule-time">
                                            <strong>No Appointments</strong>
                                            <span>Today</span>
                                        </div>
                                        <div class="schedule-details">
                                            <h4>Available Slots</h4>
                                            <p>No appointments scheduled for today.</p>
                                            <span class="case-tag available">Available</span>
                                        </div>
                                        <div class="schedule-actions">
                                            <button class="action-btn small-btn" id="schedule-first-appointment-btn">
                                                <i class="fas fa-plus"></i> Book
                                            </button>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Urgent Action Feed Panel -->
                    <div class="chart-section">
                        <div class="chart-header">
                            <h3>Urgent Action Feed</h3>
                            <div class="chart-actions">
                                <span class="section-badge" id="urgent-count-badge"><?= count($urgentFeed) ?> items</span>
                                <button class="filter-btn" id="refresh-feed-btn" type="button"><i class="fas fa-sync"></i> Refresh</button>
                            </div>
                        </div>
                        <div class="chart-content">
                            <div class="action-feed">
                                <?php if (!empty($urgentFeed)): ?>
                                    <?php foreach ($urgentFeed as $item): ?>
                                        <?php
                                            $priority = strtolower($item['priority_name'] ?? '');
                                            $class    = 'info';
                                            if ($priority === 'high') {
                                                $class = 'urgent';
                                            } elseif ($priority === 'medium') {
                                                $class = 'warning';
                                            }

                                            $iconClass = 'fas fa-calendar-plus';
                                            if ($class === 'urgent') {
                                                $iconClass = 'fas fa-exclamation-triangle';
                                            } elseif ($class === 'warning') {
                                                $iconClass = 'fas fa-hourglass-half';
                                            }

                                            $studentName = $item['student_name'] ?? 'Student';
                                            $caseNumber  = $item['case_number'] ?? '';
                                            $title       = trim(($caseNumber ? 'Case ' . $caseNumber . ' - ' : '') . $studentName);

                                            $descParts = [];
                                            if (!empty($item['priority_name'])) {
                                                $descParts[] = $item['priority_name'] . ' priority';
                                            }
                                            if (!empty($item['status_name'])) {
                                                $descParts[] = $item['status_name'];
                                            }
                                            $description = implode(' • ', $descParts);

                                            $timeRef   = $item['last_session_date'] ?? $item['case_opened_date'] ?? null;
                                            $timeLabel = $timeRef ? gc_time_elapsed_string($timeRef) : 'Recently';
                                        ?>
                                        <div class="feed-item <?= htmlspecialchars($class) ?>">
                                            <div class="feed-icon">
                                                <i class="<?= htmlspecialchars($iconClass) ?>"></i>
                                            </div>
                                            <div class="feed-details">
                                                <h4><?= htmlspecialchars($title) ?></h4>
                                                <p><?= htmlspecialchars($description ?: 'Action needed') ?></p>
                                                <span class="feed-time"><?= htmlspecialchars($timeLabel) ?></span>
                                            </div>
                                            <div class="feed-actions">
                                                <button class="action-btn small-btn view-case-btn" data-case-number="<?= htmlspecialchars($item['case_number']) ?>">
                                                    <i class="fas fa-eye"></i> View
                                                </button>
                                                <?php if ($closedStatusId > 0): ?>
                                                    <button class="action-btn secondary-btn small-btn mark-resolved-btn" data-case-id="<?= (int)$item['case_id'] ?>" data-status-id="<?= (int)$closedStatusId ?>">
                                                        <i class="fas fa-check"></i> Mark Resolved
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="feed-item info">
                                        <div class="feed-icon">
                                            <i class="fas fa-check-circle"></i>
                                        </div>
                                        <div class="feed-details">
                                            <h4>No urgent items</h4>
                                            <p>All cases are up to date.</p>
                                            <span class="feed-time">Just now</span>
                                        </div>
                                        <div class="feed-actions">
                                            <button class="action-btn secondary-btn small-btn">
                                                <i class="fas fa-eye"></i> View
                                            </button>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="panel-footer">
                                <a href="#" class="view-all-link">
                                    <i class="fas fa-angle-right"></i> View All Notifications
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <script src="../../admin_side/admin_script.js"></script>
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

    <script>
        // Modal Logic
        const confirmModal = document.getElementById('confirmation-modal');
        const confirmTitle = document.getElementById('confirmation-title');
        const confirmMessage = document.getElementById('confirmation-message');
        const confirmYesBtn = document.getElementById('confirm-yes-btn');
        const confirmCancelBtn = document.getElementById('confirm-cancel-btn');
        const confirmCloseBtn = confirmModal ? confirmModal.querySelector('.modal-close') : null;
        
        let onConfirmAction = null;

        function showConfirmationModal(title, message, onConfirm, isDanger = false) {
            if (!confirmModal) {
                if (window.confirm(message)) {
                    onConfirm();
                }
                return;
            }
            
            confirmTitle.textContent = title || 'Confirm Action';
            confirmMessage.textContent = message || 'Are you sure?';
            onConfirmAction = onConfirm;
            
            if (confirmYesBtn) {
                confirmYesBtn.className = isDanger ? 'action-btn danger' : 'action-btn primary';
            }

            confirmModal.style.display = 'flex';
        }

        function closeConfirmationModal() {
            if (confirmModal) confirmModal.style.display = 'none';
            onConfirmAction = null;
        }

        if (confirmModal) {
            if (confirmYesBtn) {
                confirmYesBtn.addEventListener('click', function() {
                    if (onConfirmAction) onConfirmAction();
                    closeConfirmationModal();
                });
            }
            
            if (confirmCancelBtn) {
                confirmCancelBtn.addEventListener('click', closeConfirmationModal);
            }
            
            if (confirmCloseBtn) {
                confirmCloseBtn.addEventListener('click', closeConfirmationModal);
            }
            
            window.addEventListener('click', function(e) {
                if (e.target === confirmModal) {
                    closeConfirmationModal();
                }
            });
        }
        // Placeholder JS functions for actions; can be replaced with real navigation later
        document.getElementById('new-case-btn').addEventListener('click', () => {
            window.location.href = '../gencounselor_my_caseload/create_case.php';
        });

        document.getElementById('review-caseload-btn').addEventListener('click', () => {
            window.location.href = '../gencounselor_my_caseload/index.php';
        });

        document.getElementById('manage-schedule-btn').addEventListener('click', () => {
            window.location.href = '../gencounselor_appointments/index.php';
        });

        const scheduleFirstBtn = document.getElementById('schedule-first-appointment-btn');
        if (scheduleFirstBtn) {
            scheduleFirstBtn.addEventListener('click', () => {
                window.location.href = '../gencounselor_appointments/index.php';
            });
        }

        // Helper: refresh dashboard stats (and urgent count) via AJAX
        function refreshDashboardData() {
            fetch('operators/get_dashboard_data.php')
                .then(res => res.json())
                .then(payload => {
                    if (!payload || !payload.success) {
                        alert((payload && payload.message) || 'Failed to refresh dashboard data.');
                        return;
                    }

                    const data = payload.data || {};

                    const setText = (id, value, suffix = '') => {
                        const el = document.getElementById(id);
                        if (el != null && value !== undefined && value !== null) {
                            el.textContent = suffix ? `${value}${suffix}` : value;
                        }
                    };

                    setText('stat-active-caseload', data.activeCaseload ?? 0);
                    setText('stat-high-priority', data.highPriority ?? 0);
                    setText('stat-due-this-week', data.dueThisWeek ?? 0);
                    setText('stat-resolution-rate', data.resolutionRate ?? 0, '%');
                    setText('stat-overdue-actions', data.overdueActions ?? 0);

                    const urgentBadge = document.getElementById('urgent-count-badge');
                    if (urgentBadge && Array.isArray(data.urgentFeed)) {
                        urgentBadge.textContent = `${data.urgentFeed.length} items`;
                    }
                })
                .catch(() => {
                    alert('An error occurred while refreshing dashboard data.');
                });
        }

        const refreshFeedBtn = document.getElementById('refresh-feed-btn');
        if (refreshFeedBtn) {
            refreshFeedBtn.addEventListener('click', () => {
                refreshDashboardData();
            });
        }

        // Schedule item actions
        document.querySelectorAll('.schedule-actions .small-btn').forEach(button => {
            button.addEventListener('click', function() {
                const scheduleItem = this.closest('.schedule-item');
                const title = scheduleItem.querySelector('h4').textContent;
                alert(`Viewing details for: ${title}`);
            });
        });

        // Feed item actions (view only)
        document.querySelectorAll('.feed-actions .view-case-btn').forEach(button => {
            button.addEventListener('click', function() {
                const caseNumber = this.getAttribute('data-case-number');
                if (caseNumber) {
                    window.location.href = '../gencounselor_my_caseload/case_details.php?case=' + encodeURIComponent(caseNumber);
                } else {
                    alert('Case number not found.');
                }
            });
        });

        // Mark Resolved actions
        document.querySelectorAll('.feed-actions .mark-resolved-btn').forEach(button => {
            button.addEventListener('click', function() {
                const caseId = this.getAttribute('data-case-id');
                const statusId = this.getAttribute('data-status-id');

                if (!caseId || !statusId) {
                    alert('Missing case or status information.');
                    return;
                }

                showConfirmationModal('Mark Resolved', 'Mark this case as resolved?', function() {
                    const params = new URLSearchParams();
                    params.append('case_id', caseId);
                    params.append('status_id', statusId);

                    fetch('operators/update_case_status.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: params.toString(),
                    })
                        .then(res => res.json())
                        .then(payload => {
                            if (!payload || !payload.success) {
                                alert((payload && payload.message) || 'Failed to update case status.');
                                return;
                            }

                            // Optimistically remove the item from the feed
                            const feedItem = button.closest('.feed-item');
                            if (feedItem && feedItem.parentNode) {
                                feedItem.parentNode.removeChild(feedItem);
                            }

                            // Refresh stats and urgent count
                            refreshDashboardData();
                        })
                        .catch(() => {
                            alert('An error occurred while updating case status.');
                        });
                });
            });
        });
    </script>
</body>
</html>
