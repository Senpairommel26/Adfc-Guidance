<?php
require_once '../../config.php';

$role = strtolower($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? ''));
if (!isLoggedIn() || $role !== 'senior counselor') {
    header('Location: ../../login_section.php');
    exit();
}

$currentUser = $_SESSION['user_id'] ?? ($_SESSION['UserID'] ?? null);
$userName    = $_SESSION['username'] ?? 'Senior Counselor';

$fullName = $userName;
$profilePicPath = 'https://ui-avatars.com/api/?name=' . urlencode($fullName) . '&background=004aad&color=fff';

if ($currentUser) {
    try {
            // Count closed cases
            $stmt = $pdo->query('SELECT COUNT(*) FROM cases c LEFT JOIN case_statuses cs ON c.status_id = cs.status_id WHERE cs.status_name = "Closed"');
            $closedCases = (int)$stmt->fetchColumn();
                // Removed the old staff_profiles-only prepare block to avoid duplicate prepares
            $stmt = $pdo->prepare('
                SELECT u.FirstName AS FName, u.LastName AS LName, sp.profile_picture 
                FROM staff_profiles sp 
                LEFT JOIN users u ON u.UserID = sp.UserID 
                WHERE sp.UserID = ?
            ');
        $stmt->execute([$currentUser]);
        $staffProfile = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($staffProfile) {
            $fullName = trim(($staffProfile['FName'] ?? '') . ' ' . ($staffProfile['LName'] ?? '')) ?: $userName;
            if (!empty($staffProfile['profile_picture'])) {
                $profilePicPath = '../../' . htmlspecialchars($staffProfile['profile_picture']);
            }
        }
    } catch (PDOException $e) {
        // Silent fail, use fallback avatar
    }
}

require_once __DIR__ . '/../senior_appointments/includes/appointments_functions.php';
$appointmentsHelper = new SeniorAppointmentsFunctions($currentUser);
$todayAppointments  = $appointmentsHelper->getTodayAppointments();

$totalStudents        = 0;
$activeCases          = 0;
$recentSearchesToday  = 0;
$avgSearchSeconds     = null;

try {
    $stmt = $pdo->query('SELECT COUNT(*) FROM student_guidance');
    $totalStudents = (int)$stmt->fetchColumn();

    $stmt = $pdo->query(
        "SELECT COUNT(*)
        FROM cases c
        LEFT JOIN case_statuses cs ON c.status_id = cs.status_id
        WHERE c.status_id IS NOT NULL
        AND (cs.status_name IS NULL OR TRIM(cs.status_name) = '' OR cs.status_name IN ('Active', 'Follow-up Needed', 'Pending Closure'))"
    );
    $activeCases = (int)$stmt->fetchColumn();

    // Diagnostic: small case breakdown for debugging (visible in page source)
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

    $stmt = $pdo->prepare('
        SELECT COUNT(*)
        FROM activity_logs
        WHERE action = "global_search"
          AND DATE(created_at) = CURDATE()
    ');
    $stmt->execute();
    $recentSearchesToday = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare('
        SELECT new_values
        FROM activity_logs
        WHERE action = "global_search"
        ORDER BY created_at DESC
        LIMIT 50
    ');
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $sumMs    = 0.0;
    $countDur = 0;
    foreach ($rows as $row) {
        $payload = json_decode($row['new_values'] ?? '', true);
        if (is_array($payload) && isset($payload['duration_ms']) && is_numeric($payload['duration_ms'])) {
            $sumMs += (float)$payload['duration_ms'];
            $countDur++;
        }
    }

    if ($countDur > 0) {
        $avgSearchSeconds = $sumMs / $countDur / 1000.0;
    }
} catch (PDOException $e) {
    // Silent metrics failure
}

?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ADFC Guidance - Search Cases &amp; Students (Senior)</title>
    <link rel="stylesheet" href="../../admin_side/admin_base.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../sidebar.css">
    <link rel="stylesheet" href="../senior_dashboard/senior_counselor_dashboard.css">
    <link rel="stylesheet" href="senior_search.css">
    <link rel="stylesheet" href="../../gencounselor_side/gencounselor_search/general_counselor_search.css">
    <link rel="stylesheet" href="../../assets/css/autosuggest.css">
</head>
<body>
    <div class="dashboard-layout">
        <?php require_once('../sidebar.php'); ?>

        <main class="main-content">
            <header class="topbar">
                <div class="page-title">Search Cases &amp; Students</div>
                <div class="topbar-actions">
                    <div class="notification-icon">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge"><?php echo (int)(is_array($todayAppointments) ? count($todayAppointments) : 0); ?></span>
                    </div>
                    <div class="user-profile" data-user-id="<?php echo (int)$currentUser; ?>">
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
                    <h1>System-Wide Search</h1>
                    <p>Find students and cases across the entire guidance system</p>
                </div>

                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon blue-bg">
                            <i class="fas fa-database"></i>
                        </div>
                        <div class="stat-info">
                            <p>Total Students</p>
                            <span class="stat-number"><?php echo number_format($totalStudents); ?></span>
                            <span class="stat-detail">Total students in system</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon orange-bg">
                            <i class="fas fa-folder"></i>
                        </div>
                        <div class="stat-info">
                            <p>Active Cases</p>
                            <span class="stat-number"><?php echo number_format($activeCases); ?></span>
                            <span class="stat-change positive"><i class="fas fa-arrow-up"></i> Active cases</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon red-bg">
                            <i class="fas fa-times-circle"></i>
                        </div>
                        <div class="stat-info">
                            <p>Closed Cases</p>
                            <span class="stat-number"><?php echo number_format($closedCases); ?></span>
                            <span class="stat-detail">Total closed</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon green-bg">
                            <i class="fas fa-search"></i>
                        </div>
                        <div class="stat-info">
                            <p>Recent Searches</p>
                            <span class="stat-number"><?php echo number_format($recentSearchesToday); ?></span>
                            <span class="stat-detail">Searches today (all users)</span>
                        </div>
                    </div>
                </div>

                <div class="dashboard-actions">
                    <button class="action-btn" id="advanced-search-btn">
                        <i class="fas fa-search-plus"></i> Advanced Search
                    </button>
                    <button class="action-btn secondary-btn" id="recent-searches-btn">
                        <i class="fas fa-history"></i> Recent Searches
                    </button>
                    <button class="action-btn secondary-btn" id="export-results-btn">
                        <i class="fas fa-download"></i> Export Results
                    </button>
                    <button class="action-btn secondary-btn" id="misconducts-record-btn" onclick="window.open('../../admin_side/misconducts/record.php','_blank')">
                        <i class="fas fa-user-times"></i> Misconducts Record
                    </button>
                </div>

                <div class="chart-section">
                    <div class="chart-header">
                        <h3>Search Database</h3>
                        <div class="chart-actions">
                            <span>System-wide search</span>
                            <button class="filter-btn" id="clear-search-btn">
                                <i class="fas fa-times"></i> Clear
                            </button>
                        </div>
                    </div>
                    <div class="chart-content">
                        <div class="search-panel">
                            <div class="search-flex-row">
                                <div class="search-box autosuggest-wrapper">
                                    <i class="fas fa-search"></i>
                                    <input type="text" id="global-search-input" class="search-input-lg" placeholder="Enter Student Name, Student ID, Case ID, or Issue Keyword..." autocomplete="off">
                                    <div id="search-suggestions" class="search-suggestions-dropdown"></div>
                                </div>
                                <button class="action-btn search-btn" id="search-btn" type="button">
                                    <i class="fas fa-search"></i> Search
                                </button>
                            </div>

                            <div class="advanced-filters">
                                <div class="filter-group">
                                    <label for="filter-case-status">Case Status</label>
                                    <select id="filter-case-status" class="filter-select">
                                        <option value="everything" selected>All Records (Students &amp; Cases)</option>
                                        <option value="active">Active Cases Only</option>
                                        <option value="closed">Closed Cases Only</option>
                                        <option value="all">All Cases (Active &amp; Closed)</option>
                                        <option value="students">Students with No Active Case</option>
                                    </select>
                                </div>

                                <div class="filter-group">
                                    <label for="filter-counselor">Assigned Counselor</label>
                                    <select id="filter-counselor" class="filter-select">
                                        <option value="all">All Counselors</option>
                                        <option value="me">Assigned to Me</option>
                                    </select>
                                </div>

                                <div class="filter-group">
                                    <label for="filter-grade">Year Level</label>
                                    <select id="filter-grade" class="filter-select">
                                        <option value="all">All Years</option>
                                        <option>1st Year</option>
                                        <option>2nd Year</option>
                                        <option>3rd Year</option>
                                        <option>4th Year</option>
                                    </select>
                                </div>
                                <button class="action-btn" id="filter-btn">
                                    <i class="fas fa-filter"></i> Filter Results
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="chart-section">
                    <div class="chart-header">
                        <h3>Search Results</h3>
                        <div class="chart-actions">
                            <span class="section-badge" id="result-count">0 matches</span>
                            <button class="filter-btn" id="sort-results-btn">
                                <i class="fas fa-sort"></i> Sort
                            </button>
                        </div>
                    </div>
                    <div class="chart-content">
                        <div class="table-container">
                            <table class="data-table search-results-table">
                                <thead>
                                    <tr>
                                        <th>Match Type</th>
                                        <th>Case ID</th>
                                        <th>Student Name</th>
                                        <th>Year Level</th>
                                        <th>Primary Issue</th>
                                        <th>Status / Priority</th>
                                        <th>Assigned Counselor</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody id="results-data-body">
                                    <tr class="no-results-row">
                                        <td colspan="8">
                                            <div class="empty-state">
                                                <i class="fas fa-search"></i>
                                                <h4>No search performed</h4>
                                                <p>Enter a search term and click 'Search' to view results</p>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="panel-footer">
                            <div class="pagination-info">
                                Showing 0 of 0 results
                            </div>
                            <div class="pagination-controls"></div>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <script src="../../admin_side/admin_script.js"></script>
    <script src="../senior_dashboard/senior_counselor_dashboard.js"></script>
    <script src="senior_search.js"></script>
    <script src="../../admin_side/misconducts/misconducts_inline.js"></script>
</body>
</html>
