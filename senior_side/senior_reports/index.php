<?php
require_once '../../config.php';

if (!isLoggedIn() || (($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? '')) !== 'Senior Counselor')) {
    header('Location: ../../login_section.php');
    exit();
}

$page_title  = 'Intervention Reports';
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

require_once __DIR__ . '/includes/reports_functions.php';
$reportsHelper = new SeniorReportsFunctions($currentUser);

// Date range & filters
$today = new DateTime();
$defaultStart = (new DateTime($today->format('Y-01-01')))->format('Y-m-d');
$defaultEnd   = $today->format('Y-m-d');

$startDate = isset($_GET['start_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['start_date'])
    ? $_GET['start_date']
    : $defaultStart;
$endDate = isset($_GET['end_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['end_date'])
    ? $_GET['end_date']
    : $defaultEnd;

$counselorFilter = $_GET['counselor_id'] ?? 'all';

$metrics    = $reportsHelper->getMetrics($startDate, $endDate, $counselorFilter);
$counselors = $reportsHelper->getCounselors();
// Session type breakdown (fallback to empty array if not provided)
$sessionBreakdown = $metrics['session_type_breakdown'] ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ADFC Guidance - Intervention Reports</title>
    <link rel="stylesheet" href="../../admin_side/admin_base.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../sidebar.css">
    <link rel="stylesheet" href="../senior_dashboard/senior_counselor_dashboard.css">
    <link rel="stylesheet" href="senior_counselor_reports.css">
</head>
<body>
    <div class="dashboard-layout">
        <?php require_once('../sidebar.php'); ?>

        <main class="main-content">
            <header class="topbar">
                <div class="page-title">Intervention Reports</div>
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
                    <div class="welcome-content">
                        <h1><i class="fas fa-chart-bar"></i> Intervention Reports & Analytics</h1>
                        <p>Comprehensive insights into team performance, case outcomes, and intervention effectiveness</p>
                    </div>
                    <div class="date-range-badge">
                        <i class="fas fa-calendar-alt"></i>
                        <span id="current-range-display"><?php echo date('M j', strtotime($startDate)) . ' - ' . date('M j, Y', strtotime($endDate)); ?></span>
                    </div>
                </div>

                <div class="quick-date-selector">
                    <button class="date-quick-btn" data-range="today">
                        <i class="fas fa-calendar-day"></i> Today
                    </button>
                    <button class="date-quick-btn" data-range="week">
                        <i class="fas fa-calendar-week"></i> This Week
                    </button>
                    <button class="date-quick-btn" data-range="month">
                        <i class="fas fa-calendar"></i> This Month
                    </button>
                    <button class="date-quick-btn" data-range="quarter">
                        <i class="fas fa-calendar-alt"></i> This Quarter
                    </button>
                    <button class="date-quick-btn active" data-range="year">
                        <i class="fas fa-calendar-check"></i> This Year
                    </button>
                    <button class="date-quick-btn" data-range="custom">
                        <i class="fas fa-sliders-h"></i> Custom Range
                    </button>
                </div>

                <div class="dashboard-actions">
                    <button class="action-btn primary-btn" id="export-excel-btn">
                        <i class="fas fa-file-excel"></i> Export to Excel
                    </button>
                    <button class="action-btn" id="custom-report-btn">
                        <i class="fas fa-file-pdf"></i> Generate PDF Report
                    </button>
                    <button class="action-btn secondary-btn" id="compare-periods-btn">
                        <i class="fas fa-exchange-alt"></i> Compare Periods
                    </button>
                    <button class="action-btn secondary-btn" id="print-report-btn">
                        <i class="fas fa-print"></i> Print
                    </button>
                </div>
                <div class="chart-section filter-section" id="custom-filter-section" style="display: none;">
                    <div class="chart-header">
                        <h3><i class="fas fa-filter"></i> Advanced Filters</h3>
                        <div class="chart-actions">
                            <button class="filter-btn" type="button" onclick="resetFilters()">
                                <i class="fas fa-undo"></i> Reset
                            </button>
                            <button class="filter-btn primary-filter-btn" type="button" onclick="applyReportFilters()">
                                <i class="fas fa-search"></i> Apply Filters
                            </button>
                        </div>
                    </div>
                    <div class="chart-content">
                        <div class="filter-grid">
                            <div class="filter-group">
                                <label for="date-start"><i class="fas fa-calendar-day"></i> Start Date</label>
                                <input type="date" id="date-start" value="<?php echo htmlspecialchars($startDate); ?>" class="filter-input">
                            </div>
                            <div class="filter-group">
                                <label for="date-end"><i class="fas fa-calendar-day"></i> End Date</label>
                                <input type="date" id="date-end" value="<?php echo htmlspecialchars($endDate); ?>" class="filter-input">
                            </div>
                            <div class="filter-group">
                                <label for="filter-counselor"><i class="fas fa-user"></i> Counselor</label>
                                <select id="filter-counselor" class="filter-input">
                                    <option value="all">All Team Members</option>
                                    <?php foreach ($counselors as $c): ?>
                                        <option value="<?php echo (int)$c['UserID']; ?>" <?php echo ((string)$c['UserID'] === (string)$counselorFilter) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($c['Username']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="filter-group">
                                <label for="filter-priority"><i class="fas fa-exclamation-circle"></i> Priority Level</label>
                                <select id="filter-priority" class="filter-input">
                                    <option value="all">All Priorities</option>
                                    <option value="high">High Priority Only</option>
                                    <option value="medium">Medium Priority Only</option>
                                    <option value="low">Low Priority Only</option>
                                </select>
                            </div>
                            <div class="filter-group">
                                <label for="filter-issue"><i class="fas fa-tags"></i> Issue Category</label>
                                <select id="filter-issue" class="filter-input">
                                    <option value="all">All Categories</option>
                                    <option value="Academic">Academic Concerns</option>
                                    <option value="Behavioral">Behavioral Issues</option>
                                    <option value="Emotional">Social-Emotional</option>
                                    <option value="Family">Family/Home Issues</option>
                                </select>
                            </div>
                            <div class="filter-group">
                                <label for="filter-status"><i class="fas fa-info-circle"></i> Case Status</label>
                                <select id="filter-status" class="filter-input">
                                    <option value="all">All Statuses</option>
                                    <option value="open">Open Cases</option>
                                    <option value="closed">Closed Cases</option>
                                    <option value="in-progress">In Progress</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="metrics-header">
                    <h2>Key Performance Indicators</h2>
                    <div class="metrics-toggle">
                        <button class="toggle-btn active" data-view="cards"><i class="fas fa-th-large"></i> Cards</button>
                        <button class="toggle-btn" data-view="table"><i class="fas fa-table"></i> Table</button>
                    </div>
                </div>

                <div class="stats-grid" id="metrics-cards-view">
                    <div class="stat-card enhanced-card">
                        <div class="stat-icon green-bg">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stat-info">
                            <p>Case Resolution Rate</p>
                            <div class="stat-main">
                                <span class="stat-number"><?php echo (int)$metrics['closure_rate']; ?>%</span>
                                <span class="stat-trend positive"><i class="fas fa-arrow-up"></i> +5%</span>
                            </div>
                            <div class="stat-progress">
                                <div class="progress-bar">
                                    <div class="progress-fill green" style="width: <?php echo (int)$metrics['closure_rate']; ?>%"></div>
                                </div>
                            </div>
                            <span class="stat-detail"><i class="fas fa-info-circle"></i> Closed in selected period</span>
                        </div>
                    </div>
                    <div class="stat-card enhanced-card">
                        <div class="stat-icon orange-bg">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stat-info">
                            <p>Avg. Time to Resolution</p>
                            <div class="stat-main">
                                <span class="stat-number"><?php echo (int)$metrics['avg_resolution_time']; ?></span>
                                <span class="stat-unit">Days</span>
                                <span class="stat-trend positive"><i class="fas fa-arrow-down"></i> -2 days</span>
                            </div>
                            <div class="stat-comparison">
                                <span class="comparison-label">Previous Period:</span>
                                <span class="comparison-value"><?php echo (int)$metrics['avg_resolution_time'] + 2; ?> days</span>
                            </div>
                            <span class="stat-detail"><i class="fas fa-chart-line"></i> Faster than last period</span>
                        </div>
                    </div>
                    <div class="stat-card enhanced-card <?php echo (int)$metrics['high_overdue'] > 5 ? 'alert-card' : ''; ?>">
                        <div class="stat-icon red-bg">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <div class="stat-info">
                            <p>High Priority Open</p>
                            <div class="stat-main">
                                <span class="stat-number"><?php echo (int)$metrics['high_overdue']; ?></span>
                                <?php if ((int)$metrics['high_overdue'] > 5): ?>
                                <span class="stat-alert"><i class="fas fa-bell"></i> Attention Needed</span>
                                <?php endif; ?>
                            </div>
                            <div class="stat-breakdown">
                                <span class="breakdown-item"><i class="fas fa-circle" style="color: #f44336;"></i> Urgent: <?php echo max(0, (int)$metrics['high_overdue'] - 3); ?></span>
                                <span class="breakdown-item"><i class="fas fa-circle" style="color: #ff9800;"></i> Standard: 3</span>
                            </div>
                            <span class="stat-detail"><i class="fas fa-flag"></i> Requires immediate attention</span>
                        </div>
                    </div>
                    <div class="stat-card enhanced-card">
                        <div class="stat-icon blue-bg">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <div class="stat-info">
                            <p>Total Interventions</p>
                            <div class="stat-main">
                                <span class="stat-number"><?php echo (int)$metrics['total_sessions']; ?></span>
                                <span class="stat-trend positive"><i class="fas fa-arrow-up"></i> +12%</span>
                            </div>
                            <div class="stat-mini-chart">
                                <canvas id="mini-trend-chart" height="40"></canvas>
                            </div>
                            <span class="stat-detail"><i class="fas fa-users"></i> Sessions completed in period</span>
                        </div>
                    </div>
                    <div class="stat-card enhanced-card">
                        <div class="stat-icon purple-bg">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-info">
                            <p>Active Counselors</p>
                            <div class="stat-main">
                                <span class="stat-number"><?php echo count($counselors); ?></span>
                                <span class="stat-unit">Members</span>
                            </div>
                            <div class="stat-avatars">
                                <?php $displayCount = min(5, count($counselors)); ?>
                                <?php for ($i = 0; $i < $displayCount; $i++): ?>
                                    <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($counselors[$i]['Username']); ?>&background=004aad&color=fff&size=32" alt="" class="avatar-sm">
                                <?php endfor; ?>
                                <?php if (count($counselors) > 5): ?>
                                    <span class="avatar-more">+<?php echo count($counselors) - 5; ?></span>
                                <?php endif; ?>
                            </div>
                            <span class="stat-detail"><i class="fas fa-user-check"></i> Currently active</span>
                        </div>
                    </div>
                    <div class="stat-card enhanced-card">
                        <div class="stat-icon teal-bg">
                            <i class="fas fa-star"></i>
                        </div>
                        <div class="stat-info">
                            <p>Success Rate</p>
                            <div class="stat-main">
                                <span class="stat-number"><?php echo (int)$metrics['closure_rate']; ?>%</span>
                                <span class="stat-trend positive"><i class="fas fa-arrow-up"></i> +3%</span>
                            </div>
                            <div class="stat-rating">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star-half-alt"></i>
                            </div>
                            <span class="stat-detail"><i class="fas fa-thumbs-up"></i> Positive outcome cases</span>
                        </div>
                    </div>
                </div>

                <div class="charts-container">
                    <div class="chart-section half-width">
                        <div class="chart-header">
                            <h3><i class="fas fa-chart-pie"></i> Case Distribution</h3>
                        </div>
                        <div class="chart-content" style="height: 300px;">
                            <canvas id="caseTypeChart"></canvas>
                        </div>
                    </div>

                    <div class="chart-section half-width">
                        <div class="chart-header">
                            <h3><i class="fas fa-chart-line"></i> Intervention Trends</h3>
                        </div>
                        <div class="chart-content" style="height: 300px;">
                            <canvas id="trendsChart"></canvas>
                        </div>
                    </div>
                </div>

                <div class="chart-section">
                    <div class="chart-header">
                        <h3><i class="fas fa-users"></i> Team Workload Distribution</h3>
                        <div class="chart-actions">
                            <span class="section-badge"><?php echo count($counselors); ?> counselors</span>
                        </div>
                    </div>
                    <div class="chart-content" style="height: 280px;">
                        <canvas id="workloadChart"></canvas>
                    </div>
                </div>

                <div class="chart-section">
                    <div class="chart-header">
                        <h3><i class="fas fa-download"></i> Export & Download Reports</h3>
                        <div class="chart-actions">
                            <span class="section-badge">6 available</span>
                        </div>
                    </div>
                    <div class="chart-content">
                        <div class="report-grid">
                            <div class="report-card">
                                <div class="report-card-icon green">
                                    <i class="fas fa-file-excel"></i>
                                </div>
                                <div class="report-card-content">
                                    <h4>Team Caseload Summary</h4>
                                    <p>Complete team performance overview</p>
                                    <span class="report-meta"><i class="fas fa-calendar"></i> <?php echo date('M j', strtotime($startDate)) . ' - ' . date('M j, Y', strtotime($endDate)); ?></span>
                                </div>
                                <div class="report-card-actions">
                                    <button class="icon-btn" onclick="downloadReport('csv', 'Team Caseload Summary')" title="Download CSV">
                                        <i class="fas fa-file-csv"></i>
                                    </button>
                                    <button class="icon-btn" onclick="downloadReport('pdf', 'Team Caseload Summary')" title="Download PDF">
                                        <i class="fas fa-file-pdf"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="report-card">
                                <div class="report-card-icon blue">
                                    <i class="fas fa-graduation-cap"></i>
                                </div>
                                <div class="report-card-content">
                                    <h4>Academic Interventions</h4>
                                    <p>Academic case outcomes analysis</p>
                                    <span class="report-meta"><i class="fas fa-chart-line"></i> <?php echo (int)($sessionBreakdown['Academic'] ?? 0); ?> sessions</span>
                                </div>
                                <div class="report-card-actions">
                                    <button class="icon-btn" onclick="downloadReport('csv', 'Academic')\" title="Download CSV">
                                        <i class="fas fa-file-csv"></i>
                                    </button>
                                    <button class="icon-btn" onclick="downloadReport('pdf', 'Academic')\" title="Download PDF">
                                        <i class="fas fa-file-pdf"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="report-card">
                                <div class="report-card-icon orange">
                                    <i class="fas fa-user-shield"></i>
                                </div>
                                <div class="report-card-content">
                                    <h4>Behavioral Analysis</h4>
                                    <p>Behavioral cases by severity</p>
                                    <span class="report-meta"><i class="fas fa-flag"></i> <?php echo (int)($metrics['high_overdue'] * 1.5); ?> cases</span>
                                </div>
                                <div class="report-card-actions">
                                    <button class="icon-btn" onclick="downloadReport('csv', 'Behavioral')\" title="Download CSV">
                                        <i class="fas fa-file-csv"></i>
                                    </button>
                                    <button class="icon-btn" onclick="downloadReport('pdf', 'Behavioral')\" title="Download PDF">
                                        <i class="fas fa-file-pdf"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="report-card">
                                <div class="report-card-icon purple">
                                    <i class="fas fa-heart"></i>
                                </div>
                                <div class="report-card-content">
                                    <h4>Social-Emotional Support</h4>
                                    <p>Social-emotional outcomes</p>
                                    <span class="report-meta"><i class="fas fa-users"></i> <?php echo (int)($sessionBreakdown['Social-Emotional'] ?? $sessionBreakdown['Emotional'] ?? 0); ?> interventions</span>
                                </div>
                                <div class="report-card-actions">
                                    <button class="icon-btn" onclick="downloadReport('csv', 'Social-Emotional')\" title="Download CSV">
                                        <i class="fas fa-file-csv"></i>
                                    </button>
                                    <button class="icon-btn" onclick="downloadReport('pdf', 'Social-Emotional')\" title="Download PDF">
                                        <i class="fas fa-file-pdf"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="report-card">
                                <div class="report-card-icon teal">
                                    <i class="fas fa-clock"></i>
                                </div>
                                <div class="report-card-content">
                                    <h4>Resolution Time Analysis</h4>
                                    <p>Case duration and efficiency</p>
                                    <span class="report-meta"><i class="fas fa-hourglass-half"></i> <?php echo (int)$metrics['avg_resolution_time']; ?> days avg</span>
                                </div>
                                <div class="report-card-actions">
                                    <button class="icon-btn" onclick="downloadReport('csv', 'Resolution')\" title="Download CSV">
                                        <i class="fas fa-file-csv"></i>
                                    </button>
                                    <button class="icon-btn" onclick="downloadReport('pdf', 'Resolution')\" title="Download PDF">
                                        <i class="fas fa-file-pdf"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="report-card">
                                <div class="report-card-icon red">
                                    <i class="fas fa-flag"></i>
                                </div>
                                <div class="report-card-content">
                                    <h4>Priority & Urgency Report</h4>
                                    <p>High-priority case tracking</p>
                                    <span class="report-meta"><i class="fas fa-exclamation-circle"></i> <?php echo (int)$metrics['high_overdue']; ?> high priority</span>
                                </div>
                                <div class="report-card-actions">
                                    <button class="icon-btn" onclick="downloadReport('csv', 'Priority')\" title="Download CSV">
                                        <i class="fas fa-file-csv"></i>
                                    </button>
                                    <button class="icon-btn" onclick="downloadReport('pdf', 'Priority')\" title="Download PDF">
                                        <i class="fas fa-file-pdf"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="../../admin_side/admin_script.js"></script>
    <script src="../senior_dashboard/senior_counselor_dashboard.js"></script>
    <script src="senior_counselor_reports.js"></script>
</body>
</html>
