<?php
require_once '../../config.php';

$role = strtolower($_SESSION['role'] ?? $_SESSION['user_role'] ?? $_SESSION['Role'] ?? '');
if (!isset($_SESSION['UserID']) || $role !== 'admin') {
    header("Location: ../../login_section.php");
    exit();
}

// Get current user info

$userQuery = "SELECT u.Username, gu.profile_picture FROM users u LEFT JOIN guidance_users gu ON u.UserID = gu.UserID WHERE u.UserID = ?";
$stmt = $pdo->prepare($userQuery);
$stmt->execute([$_SESSION['UserID']]);
$currentUser = $stmt->fetch();

// Ensure currentUser has default values if query fails
if (!$currentUser || !is_array($currentUser)) {
    $currentUser = [
        'Username' => $_SESSION['Username'] ?? 'Admin',
        'profile_picture' => null
    ];
}

$avatarUrl = 'https://ui-avatars.com/api/?name=' . urlencode($currentUser['Username']) . '&background=004aad&color=fff';
if (!empty($currentUser['profile_picture'])) {
    $avatarUrl = '../../' . $currentUser['profile_picture'] . '?v=' . time();
}

require_once __DIR__ . '/../appointments/includes/appointment_functions.php';
require_once 'includes/report_functions.php';

$todayAppointments = getTodaysAppointments($pdo);
$todayCount        = is_array($todayAppointments) ? count($todayAppointments) : 0;

// Get current school year
$currentSchoolYear = getCurrentSchoolYear();
$totalCases = getTotalCasesCount($pdo);
$activeStudents = getActiveStudentsCount($pdo);
$monthlyAppointments = getMonthlyAppointmentsCount($pdo);
$resolutionRate = getResolutionRate($pdo);

// Get counselors for filter
$counselors = getCounselors($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ADFC Guidance - Statistics & Reports</title>
    <link rel="stylesheet" href="../admin_base.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="reports.css">
</head>
<body>
    <div class="dashboard-layout">
        
        <!-- Include Sidebar -->
        <?php include '../sidebar.php'; ?>

        <main class="main-content">
            <header class="topbar">
                <div class="page-title">Statistics & Reports</div>
                <div class="topbar-actions">
                    <div class="notification-icon">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge"><?= (int)$todayCount ?></span>
                    </div>
                    <div class="user-profile" data-user-id="<?= (int)($_SESSION['UserID'] ?? 0) ?>">
                        <div class="user-avatar">
                            <img src="<?= htmlspecialchars($adminAvatarUrl) ?>" alt="<?= htmlspecialchars($currentUser['Username']) ?>">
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
                    <h1>Statistics & Reports</h1>
                    <p>Analyze trends and generate comprehensive reports</p>
                </div>
                
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon blue-bg">
                            <i class="fas fa-folder-open"></i>
                        </div>
                        <div class="stat-info">
                            <p>Total Cases</p>
                            <span class="stat-number"><?= $totalCases ?></span>
                            <span class="stat-change positive"><i class="fas fa-arrow-up"></i> 12% from last period</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon green-bg">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-info">
                            <p>Active Students</p>
                            <span class="stat-number"><?= $activeStudents ?></span>
                            <span class="stat-change positive"><i class="fas fa-arrow-up"></i> 5% from last month</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon orange-bg">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <div class="stat-info">
                            <p>Appointments</p>
                            <span class="stat-number"><?= $monthlyAppointments ?></span>
                            <span class="stat-detail">This month</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon red-bg">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div class="stat-info">
                            <p>Resolution Rate</p>
                            <span class="stat-number"><?= $resolutionRate ?>%</span>
                            <span class="stat-change positive"><i class="fas fa-arrow-up"></i> 3% improvement</span>
                        </div>
                    </div>
                </div>
                
                <div class="charts-container">
                    <div class="chart-section">
                        <div class="chart-header">
                            <h3>Counselor Workload Analysis</h3>
                            <div class="chart-actions">
                                <span id="workload-period"><?= $currentSchoolYear ?></span>
                                <button class="filter-btn" id="export-workload"><i class="fas fa-download"></i> Export</button>
                            </div>
                        </div>
                        <div class="chart-content">
                            <div class="chart-legend">
                                <div class="legend-item">
                                    <span class="legend-color academic"></span>
                                    <span>Academic Cases</span>
                                </div>
                                <div class="legend-item">
                                    <span class="legend-color behavioral"></span>
                                    <span>Behavioral Cases</span>
                                </div>
                                <div class="legend-item">
                                    <span class="legend-color personal"></span>
                                    <span>Personal Cases</span>
                                </div>
                            </div>
                            <div class="chart-placeholder">
                                    <div class="bar-chart" id="counselor-workload-chart"></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="chart-section">
                        <div class="chart-header">
                            <h3>Case Type Distribution</h3>
                            <div class="chart-actions">
                                <span id="distribution-period"><?= $currentSchoolYear ?></span>
                                <button class="filter-btn" id="export-distribution"><i class="fas fa-filter"></i> Filter</button>
                            </div>
                        </div>
                        <div class="chart-content">
                            <div class="chart-legend" id="case-type-legend"></div>
                            <div class="chart-placeholder">
                                <div class="chart-visual">
                                    <div class="pie-chart" id="case-type-chart"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="metrics-grid">
                    <div class="trends-card">
                        <div class="chart-header">
                            <h3>Monthly Case Trends</h3>
                            <div class="chart-actions">
                                <span id="trends-period"><?= date('Y') ?></span>
                                <button class="filter-btn" id="export-trends"><i class="fas fa-filter"></i> Filter</button>
                            </div>
                        </div>
                        <div class="chart-content">
                            <div class="line-chart" id="monthly-trends-chart"></div>
                            <div class="line-legend" id="trends-legend"></div>
                        </div>
                    </div>

                    <div class="trends-card">
                        <div class="chart-header">
                            <h3>Student Demographics (Gender)</h3>
                            <div class="chart-actions">
                                <span id="student-demo-period"><?= $currentSchoolYear ?></span>
                                <button class="filter-btn" id="student-demo-filter"><i class="fas fa-filter"></i> Filter</button>
                            </div>
                        </div>
                        <div class="chart-content">
                            <div class="chart-legend" id="student-demographics-legend"></div>
                            <div class="chart-placeholder">
                                <div class="chart-visual">
                                    <div class="pie-chart" id="student-demographics-chart"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <div id="export-modal" class="modal-overlay">
        <div class="modal-container">
            <div class="modal-header">
                <h2><i class="fas fa-file-export"></i> Export Report Data</h2>
                <button class="close-modal">&times;</button>
            </div>
            
            <div class="modal-body">
                <div class="form-section">
                    <h3>Export Options</h3>
                    <div class="form-row">
                        <div class="input-group">
                            <label for="export-format">Format</label>
                            <div class="select-wrapper">
                                <select id="export-format">
                                    <option value="pdf">PDF Document</option>
                                    <option value="excel">Excel Spreadsheet</option>
                                    <option value="csv">CSV Data</option>
                                </select>
                                <i class="fas fa-chevron-down"></i>
                            </div>
                        </div>
                        <div class="input-group">
                            <label for="export-range">Data Range</label>
                            <div class="select-wrapper">
                                <select id="export-range">
                                    <option value="current">Current View</option>
                                    <option value="all">All Available Data</option>
                                    <option value="custom">Custom Range</option>
                                </select>
                                <i class="fas fa-chevron-down"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="checkbox-group">
                        <input type="checkbox" id="include-charts" name="include-charts" checked>
                        <label for="include-charts">Include charts and visualizations</label>
                    </div>
                    
                    <div class="checkbox-group">
                        <input type="checkbox" id="include-raw" name="include-raw">
                        <label for="include-raw">Include raw data tables</label>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="action-btn secondary-btn" id="cancel-export">Cancel</button>
                <button type="button" class="action-btn" id="confirm-export">
                    <i class="fas fa-download"></i> Export Report
                </button>
            </div>
        </div>
    </div>

    <script src="../admin_script.js"></script>
    <script src="reports.js"></script>
</body>
</html>