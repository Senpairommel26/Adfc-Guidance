<?php
require_once __DIR__ . '/../../config.php';

// Check if user is logged in and is admin or senior counselor or min (case-insensitive, accepts any session key)
$role = strtolower($_SESSION['role'] ?? $_SESSION['user_role'] ?? $_SESSION['Role'] ?? '');
if (!isLoggedIn() || ($role !== 'admin' && $role !== 'senior counselor' && $role !== 'min')) {
    header("Location: ../../login_section.php");
    exit();
}

require_once __DIR__ . '/../appointments/includes/appointment_functions.php';
require_once 'includes/case_functions.php';


$userQuery = "SELECT Username FROM users WHERE UserID = ?";
$stmt = $pdo->prepare($userQuery);
$stmt->execute([$_SESSION['UserID']]);
$currentUser = $stmt->fetch();

// Get counselors for dropdowns
$counselors = getCounselors($pdo);

// Get active cases count
$activeCasesCount = getActiveCasesCount($pdo);

// Get cases for display
$cases = getAllCases($pdo); // Use getAllCases instead of getCases

// Get today's new cases count
$todayCount = 0;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM cases WHERE DATE(case_opened_date) = CURDATE()");
    $stmt->execute();
    $todayCount = (int)$stmt->fetchColumn();
} catch (Exception $e) {
    $todayCount = 0;
}
?>
<?php if ($role === 'admin' || $role === 'senior counselor'): ?>
    <!-- Assign Counselor Modal -->
    <div id="assign-counselor-modal" class="modal-overlay" style="display:none;">
        <div class="modal-container" style="max-width:480px;">
            <div class="modal-header">
                <h3>Assign Counselor</h3>
                <button class="close-modal" type="button">&times;</button>
            </div>
            <div class="modal-body">
                <form id="assign-counselor-form">
                    <input type="hidden" id="assign-case-id" name="case_id">
                    <div class="form-group">
                        <label for="assign-counselor">Select Counselor <span style="color:red">*</span></label>
                        <select id="assign-counselor" name="assigned_to" required>
                            <?php foreach ($counselors as $counselor): ?>
                            <option value="<?= $counselor['UserID'] ?>"><?= $counselor['Username'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div id="assign-message" style="margin-bottom:10px;"></div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="action-btn secondary-btn close-modal">Cancel</button>
                <button type="submit" class="action-btn primary-btn" id="submit-assign">
                    <span class="btn-text">Assign Counselor</span>
                    <span class="btn-spinner" style="display:none;"><i class="fas fa-spinner fa-spin"></i></span>
                </button>
            </div>
        </div>
    </div>
    <script>
    // Modal logic for assign counselor
    function openAssignCounselorModal() {
        var modal = document.getElementById('assign-counselor-modal');
        if (!modal) return;
        modal.style.display = 'block';
        var assignCaseEl = document.getElementById('assign-case-id');
        var currentCaseEl = document.getElementById('current-case-id');
        if (assignCaseEl && currentCaseEl) assignCaseEl.value = currentCaseEl.value;
    }
    document.querySelectorAll('#assign-counselor-modal .close-modal').forEach(function(btn){
        btn.onclick = function() {
            var modal = document.getElementById('assign-counselor-modal');
            if (modal) modal.style.display = 'none';
            var form = document.getElementById('assign-counselor-form'); if (form) form.reset();
            var msg = document.getElementById('assign-message'); if (msg) msg.innerHTML = '';
        };
    });
    var submitAssignBtn = document.getElementById('submit-assign');
    if (submitAssignBtn) {
        submitAssignBtn.onclick = function(e) {
            e.preventDefault();
            var form = document.getElementById('assign-counselor-form');
            if (!form) return;
            var case_id = form.case_id.value;
            var assigned_to = form.assigned_to.value;
            var msg = document.getElementById('assign-message');
            if (!case_id || !assigned_to) {
                if (msg) msg.innerHTML = '<span style="color:red;">All fields are required.</span>';
                return;
            }
            this.disabled = true;
            this.querySelector('.btn-text').style.display = 'none';
            this.querySelector('.btn-spinner').style.display = 'inline-block';
            fetch('operations/assign_counselor.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'case_id=' + encodeURIComponent(case_id) + '&assigned_to=' + encodeURIComponent(assigned_to)
            })
            .then(function(r){ return r.json(); })
            .then(function(data){
                if (data.success) {
                    if (msg) msg.innerHTML = '<span style="color:green;">' + data.message + '</span>';
                    setTimeout(function(){
                        var modal = document.getElementById('assign-counselor-modal'); if (modal) modal.style.display = 'none';
                        if (msg) msg.innerHTML = '';
                        location.reload();
                    }, 1200);
                } else {
                    if (msg) msg.innerHTML = '<span style="color:red;">' + data.message + '</span>';
                }
            })
            .catch(function(){ if (msg) msg.innerHTML = '<span style="color:red;">An error occurred. Please try again.</span>'; })
            .finally(function(){
                var btn = document.getElementById('submit-assign'); if (btn) { btn.disabled = false; var text = btn.querySelector('.btn-text'); if (text) text.style.display = 'inline'; var spinner = btn.querySelector('.btn-spinner'); if (spinner) spinner.style.display = 'none'; }
            });
        };
    }
    </script>
<?php endif; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ADFC Guidance - Case Management</title>
    <link rel="stylesheet" href="../admin_base.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="case_management.css"> 
    <link rel="stylesheet" href="../../assets/css/autosuggest.css">
</head>
<body>
    <div class="dashboard-layout">
        
        <?php include '../sidebar.php'; ?>

        <main class="main-content">
            <header class="topbar">
                <div class="topbar-left">
                    <div class="page-title">Case Management Hub</div>
                    <div class="page-subtitle">Manage and track student cases</div>
                </div>
                <div class="topbar-actions">
                    <div class="notification-icon">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge"><?= (int)$todayCount ?></span>
                    </div>
                    <?php if ($role === 'admin' || $role === 'senior counselor'): ?>
                    <button id="new-case-btn" class="action-btn primary-btn">
                        <i class="fas fa-plus-circle"></i> Create New Case
                    </button>
                    <?php endif; ?>
                    <button id="view-student-reports" class="action-btn secondary-btn" style="margin-left:8px;" onclick="window.location.href='student_reports.php'">
                        <i class="fas fa-check-circle"></i> View Reports from Students
                    </button>
                </div>
            </header>

            <!-- Modal Overlay -->
            <?php if ($role === 'admin' || $role === 'senior counselor'): ?>
            <div id="new-case-modal" class="modal-overlay">
                <div class="modal-container">
                    <div class="modal-header">
                        <h2><i class="fas fa-plus-circle"></i> Create New Case</h2>
                        <button class="close-modal">&times;</button>
                    </div>
                    
                    <div class="modal-body">
                        <form id="new-case-form" action="operations/create_case.php" method="POST">
                            <div class="form-section">
                                <h3>Student Information</h3>
                                <div class="form-row">
                                    <div class="input-group">
                                        <label for="student-id">Student ID <span class="required">*</span></label>
                                        <input type="text" id="student-id" name="student_id" placeholder="e.g., 2023-00123" required autocomplete="off">
                                        <div class="input-hint">Type student ID to search</div>
                                    </div>
                                    
                                    <div class="input-group">
                                        <label for="student-name">Student Name <span class="required">*</span></label>
                                        <input type="text" id="student-name" name="student_name" placeholder="Last Name, First Name Middle Initial" required disabled>
                                    </div>
                                </div>
                                
                                    <!-- New Case Reports section removed -->

                                <div id="student-search-dropdown" class="student-search-dropdown" style="display: none;">
                                    <div id="student-search-results"></div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="input-group">
                                        <label for="year-level">Year Level <span class="required">*</span></label>
                                        <div class="select-wrapper">
                                            <select id="year-level" name="year_level" required>
                                                <option value="">Select Year Level</option>
                                                <option value="1st Year">1st Year</option>
                                                <option value="2nd Year">2nd Year</option>
                                                <option value="3rd Year">3rd Year</option>
                                                <option value="4th Year">4th Year</option>
                                                <option value="5th Year">5th Year</option>
                                                <option value="Graduate Student">Graduate Student</option>
                                            </select>
                                            <i class="fas fa-chevron-down"></i>
                                        </div>
                                    </div>
                                    
                                    <div class="input-group">
                                        <label for="program">Course/Program <span class="required">*</span></label>
                                        <input type="text" id="program" name="program" placeholder="e.g., BS Computer Science" required disabled>
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="input-group">
                                        <label for="contact-number">Contact Number</label>
                                        <input type="tel" id="contact-number" name="contact_number" placeholder="e.g., 0912-345-6789">
                                    </div>
                                </div>
                            </div>

                            <div class="form-section">
                                <h3>Case Details</h3>
                                <div class="form-row">
                                    <div class="input-group">
                                        <label for="case-type">Case Type <span class="required">*</span></label>
                                        <div class="select-wrapper">
                                            <select id="case-type" name="case_type" required>
                                                <option value="">Select Case Type</option>
                                                <?php
                                                $caseTypes = getCaseTypes($pdo);
                                                foreach ($caseTypes as $type) {
                                                    echo "<option value=\"{$type['case_type_id']}\">{$type['type_name']}</option>";
                                                }
                                                ?>
                                            </select>
                                            <i class="fas fa-chevron-down"></i>
                                        </div>
                                    </div>
                                    
                                    <div class="input-group">
                                        <label for="priority-level">Priority Level <span class="required">*</span></label>
                                        <div class="select-wrapper">
                                            <select id="priority-level" name="priority_level" required>
                                                <option value="">Select Priority</option>
                                                <?php
                                                $priorities = getPriorityLevels($pdo);
                                                foreach ($priorities as $priority) {
                                                    echo "<option value=\"{$priority['priority_id']}\">{$priority['priority_name']}</option>";
                                                }
                                                ?>
                                            </select>
                                            <i class="fas fa-chevron-down"></i>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="input-group">
                                        <label for="assigned-counselor">Assigned Counselor <span class="required">*</span></label>
                                        <div class="select-wrapper">
                                            <select id="assigned-counselor" name="assigned_counselor" required>
                                                <option value="">Select Counselor</option>
                                                <?php foreach ($counselors as $counselor) {
                                                    echo "<option value=\"{$counselor['UserID']}\">{$counselor['Username']}</option>";
                                                } ?>
                                            </select>
                                            <i class="fas fa-chevron-down"></i>
                                        </div>
                                    </div>
                                    
                                    <div class="input-group">
                                        <label for="referral-source">Referral Source</label>
                                        <div class="select-wrapper">
                                            <select id="referral-source" name="referral_source">
                                                <option value="">Select Source</option>
                                                <option value="Self">Self</option>
                                                <option value="Faculty">Faculty</option>
                                                <option value="Administration">Administration</option>
                                                <option value="Parent/Guardian">Parent/Guardian</option>
                                                <option value="Peer">Peer</option>
                                                <option value="Other">Other</option>
                                            </select>
                                            <i class="fas fa-chevron-down"></i>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="input-group full-width">
                                    <label for="initial-complaint">Initial Complaint/Reason for Referral <span class="required">*</span></label>
                                    <textarea id="initial-complaint" name="initial_complaint" rows="4" placeholder="Please provide details about the reason for this case..." required></textarea>
                                    <div class="input-hint">Be specific and include relevant details, dates, and context</div>
                                </div>
                                
                                <div class="input-group full-width">
                                    <label for="additional-notes">Additional Notes</label>
                                    <textarea id="additional-notes" name="additional_notes" rows="3" placeholder="Any additional information that might be helpful..."></textarea>
                                </div>
                            </div>
                            
                            <div class="form-section">
                                <h3>Guardian Information</h3>
                                <div class="form-row">
                                    <div class="input-group">
                                        <label for="guardian-name">Guardian Name</label>
                                        <input type="text" id="guardian-name" name="guardian_name" placeholder="Guardian name (auto-populated)" disabled>
                                    </div>
                                    
                                    <div class="input-group">
                                        <label for="guardian-phone">Guardian Phone</label>
                                        <input type="tel" id="guardian-phone" name="guardian_phone" placeholder="Guardian phone (auto-populated)" disabled>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn-secondary" id="cancel-case">Cancel</button>
                        <button type="button" class="btn-secondary" id="clear-case">Clear All</button>
                        <button type="button" class="btn-primary" id="submit-case">
                            <span class="btn-text">Create Case</span>
                            <span class="btn-spinner"><i class="fas fa-spinner fa-spin"></i></span>
                        </button>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Success Notification -->
            <div id="success-notification" class="notification success">
                <div class="notification-content">
                    <i class="fas fa-check-circle"></i>
                    <div class="notification-text">
                        <h4>Case Created Successfully!</h4>
                        <p>New case has been added to the system.</p>
                    </div>
                    <button class="notification-close">&times;</button>
                </div>
            </div>

            <section class="content-area case-manager-container">
                
                <div class="case-list-panel" style="<?= isset($hideDetail) && $hideDetail ? 'width:100%;' : '' ?>">
                    <div class="panel-header">
                        <h3>Active Cases</h3>
                        <div class="case-count-badge"><?= $activeCasesCount ?></div>
                    </div>
                    
                    <div class="search-bar-container">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" id="case-search" placeholder="Search by ID or Student Name...">
                        <button class="search-btn"><i class="fas fa-filter"></i></button>
                    </div>

                    <div class="filter-options">
                        <div class="filter-group">
                            <label>Filter by Status:</label>
                            <div class="status-filters">
                                <button class="status-filter-btn active" data-status="all">All</button>
                                <button class="status-filter-btn" data-status="high">High</button>
                                <button class="status-filter-btn" data-status="medium">Medium</button>
                                <button class="status-filter-btn" data-status="low">Low</button>
                                <button class="status-filter-btn" data-status="closed">Closed</button>
                            </div>
                        </div>
                    </div>

                    <div id="case-list" class="case-list">
                        <?php foreach ($cases as $case): ?>
                            <?php
                                $isClosed = (isset($case['status_name']) && strtolower($case['status_name']) === 'closed');
                                $showCase = true;
                                // Only show closed cases if 'Closed' filter is selected (JS will also handle this, but for initial render)
                                if ($isClosed && (!isset($_GET['status']) || strtolower($_GET['status']) !== 'closed')) {
                                    $showCase = false;
                                }
                                if (!$isClosed && isset($_GET['status']) && strtolower($_GET['status']) === 'closed') {
                                    $showCase = false;
                                }
                            ?>
                            <?php if ($showCase): ?>
                            <div class="case-item" data-id="<?= $case['case_id'] ?>" data-priority="<?= strtolower($isClosed ? 'closed' : $case['priority_name']) ?>" data-status="<?= strtolower($case['status_name']) ?>">
                                <div class="case-item-header">
                                    <span class="case-id">#ADFC-<?= $case['case_id'] ?></span>
                                    <span class="case-status status-<?= $isClosed ? 'closed' : strtolower($case['priority_name']) ?>">
                                        <?= $isClosed ? 'Closed' : ($case['priority_name'] . ' Priority') ?>
                                    </span>
                                </div>
                                <div class="case-name"><?= htmlspecialchars($case['student_name']) ?></div>
                                <div class="case-meta">
                                    <span class="case-type"><i class="fas fa-tag"></i> <?= $case['type_name'] ?></span>
                                    <span class="case-date"><i class="fas fa-calendar"></i> <?= date('M j, Y', strtotime($case['case_opened_date'])) ?></span>
                                </div>
                            </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                    <div id="pagination-container" class="pagination-container">
                        <!-- Pagination controls will be inserted here by JS -->
                    </div>
                </div>

                <div class="case-detail-panel">
                    <div class="detail-header">
                        <div class="case-title-section">
                            <h2 id="detail-case-title">Select a case to view details</h2>
                            <div class="student-name" id="detail-student-name">-</div>
                            <div class="student-info">
                                <div class="student-meta-row">
                                    <span class="student-id" id="detail-student-id">-</span>
                                    <span class="student-grade" id="detail-student-grade">-</span>
                                </div>
                                <div class="counselor-row">
                                    <span class="counselor-name" id="detail-counselor-name">Counselor: -</span>
                                </div>
                            </div>
                        </div>
                        <div class="detail-actions">
                            <button class="action-btn secondary-btn" id="edit-case-btn" style="display: none;"><i class="fas fa-edit"></i> Edit Case</button>
                            <button class="action-btn primary-btn" id="save-changes" style="display: none;">
                                <span class="btn-text"><i class="fas fa-save"></i> Save Changes</span>
                                <span class="btn-spinner"><i class="fas fa-spinner fa-spin"></i></span>
                            </button>
                            <button class="action-btn warning-btn" id="close-case-btn" title="Close Case" style="display:none; margin-left:8px;">
                                <i class="fas fa-lock"></i> Close Case
                            </button>
                            <button class="action-btn primary-btn" id="reopen-case-btn" title="Reopen Case" style="display:none; margin-left:8px; background-color:#28a745; border-color:#28a745;">
                                <i class="fas fa-redo"></i> Reopen Case
                            </button>
                            <button class="action-btn danger-btn" id="delete-case-btn" title="Delete Case" style="display:none; margin-left:8px;">
                                <i class="fas fa-trash"></i> Delete Case
                            </button>
                        </div>
                    </div>

                    <div class="detail-tabs">
                        <button class="tab-btn active" data-tab="info">
                            <i class="fas fa-info-circle"></i> 
                            <span>Basic Information</span>
                        </button>
                        <button class="tab-btn" data-tab="notes">
                            <i class="fas fa-clipboard-list"></i> 
                            <span>Counseling Notes</span>
                            <span class="tab-badge" id="notes-count">0</span>
                        </button>
                        <button class="tab-btn" data-tab="docs">
                            <i class="fas fa-paperclip"></i> 
                            <span>Documents</span>
                            <span class="tab-badge" id="docs-count">0</span>
                        </button>
                        <button class="tab-btn" data-tab="history">
                            <i class="fas fa-history"></i> 
                            <span>Activity History</span>
                        </button>
                    </div>


                    

                    <div class="tab-content-area">
                        <!-- Basic Information Tab -->
                        <div id="info" class="tab-pane active">
                            <div class="tab-header-actions">
                                <h3>Case Information</h3>
                            </div>
                            <form id="case-info-form">
                                <div class="form-section">
                                    <div class="form-grid">
                                        <div class="input-group">
                                            <label for="detail-case-type">Case Type</label>
                                            <div class="select-wrapper">
                                                <select id="detail-case-type" name="case_type_id">
                                                    <?php foreach ($caseTypes as $type): ?>
                                                    <option value="<?= $type['case_type_id'] ?>"><?= $type['type_name'] ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <i class="fas fa-chevron-down"></i>
                                            </div>
                                        </div>
                                        <div class="input-group">
                                            <label for="detail-case-status">Case Status</label>
                                            <div class="select-wrapper">
                                                <select id="detail-case-status" name="status_id">
                                                    <?php
                                                    $statuses = getCaseStatuses($pdo);
                                                    foreach ($statuses as $status): ?>
                                                    <option value="<?= $status['status_id'] ?>"><?= $status['status_name'] ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <i class="fas fa-chevron-down"></i>
                                            </div>
                                        </div>
                                        <div class="input-group">
                                            <label for="detail-priority">Priority Level</label>
                                            <div class="select-wrapper">
                                                <select id="detail-priority" name="priority_id">
                                                    <?php foreach ($priorities as $priority): ?>
                                                    <option value="<?= $priority['priority_id'] ?>"><?= $priority['priority_name'] ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <i class="fas fa-chevron-down"></i>
                                            </div>
                                        </div>
                                        <div class="input-group">
                                            <label for="detail-assigned-counselor">Assigned Counselor</label>
                                            <div class="select-wrapper">
                                                <select id="detail-assigned-counselor" name="assigned_to">
                                                    <?php foreach ($counselors as $counselor): ?>
                                                    <option value="<?= $counselor['UserID'] ?>"><?= $counselor['Username'] ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <i class="fas fa-chevron-down"></i>
                                            </div>
                                        </div>
                                        </div>
                                    <div class="input-group full-width">
                                        <label for="detail-referral-reason">Notes</label>
                                        <textarea id="detail-referral-reason" name="description" rows="4" placeholder="Initial complaint or reason for referral..."></textarea>
                                    </div>
                                    <div class="input-group full-width">
                                        <label for="detail-case-notes">Additional Notes</label>
                                        <textarea id="detail-case-notes" name="presenting_issue" rows="3" placeholder="Add any additional context or observations..."></textarea>
                                    </div>
                                </div>
                                <input type="hidden" id="current-case-id" name="case_id">
                            </form>
                        </div>
                        
                        <!-- Counseling Notes Tab -->
                        <div id="notes" class="tab-pane">
                                <div class="tab-header-actions">
                                    <h3>Counseling Session Notes</h3>
                                    <div class="tab-actions">
                                        <button class="action-btn primary-btn" id="add-note-btn"><i class="fas fa-edit"></i> Add New Note</button>
                                        <button class="action-btn secondary-btn" id="view-full-notes-btn" type="button">
                                            <i class="fas fa-list"></i> View Full Notes
                                        </button>
                                    </div>
                                </div>
                                <div class="notes-container" id="notes-container">
                                <!-- Notes will be loaded dynamically -->
                            </div>
                        </div>
                        
                        <!-- Documents Tab -->
                        <div id="docs" class="tab-pane">
                            <div class="tab-header-actions">
                                <h3>Case Documents</h3>
                                <div class="tab-actions">
                                    <button class="action-btn primary-btn" id="upload-doc-btn"><i class="fas fa-upload"></i> Upload Document</button>
                                </div>
                            </div>
                            <div class="documents-container" id="documents-container">
                                <!-- Documents will be loaded dynamically -->
                            </div>
                        </div>

                        <!-- Activity History Tab -->
                        <div id="history" class="tab-pane">
                            <div class="tab-header-actions">
                                <h3>Case Activity History</h3>
                            </div>
                            <div class="timeline" id="activity-timeline">
                                <!-- Activity history will be loaded dynamically -->
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <!-- Add Note Modal -->
    <div id="add-note-modal" class="modal-overlay">
        <div class="modal-container">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Add Counseling Note</h2>
                <button class="close-modal">&times;</button>
            </div>
            <div class="modal-body">
                <form id="add-note-form">
                    <div class="form-row">
                        <div class="input-group">
                            <label for="note-date">Session Date <span class="required">*</span></label>
                            <input type="datetime-local" id="note-date" name="session_date" required>
                        </div>
                        <div class="input-group">
                            <label for="note-duration">Duration (minutes)</label>
                            <input type="number" id="note-duration" name="duration_minutes" min="0" placeholder="e.g. 45">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="input-group">
                            <label for="note-type">Session Type</label>
                            <div class="select-wrapper">
                                <select id="note-type" name="session_type">
                                    <option value="">Select type...</option>
                                    <option value="counseling">Counseling Session</option>
                                    <option value="followup">Follow-up Session</option>
                                    <option value="admin">Admin Meeting</option>
                                    <option value="emergency">Emergency Session</option>
                                </select>
                                <i class="fas fa-chevron-down"></i>
                            </div>
                        </div>
                        <div class="input-group">
                            <label for="note-location">Location</label>
                            <input type="text" id="note-location" name="location" placeholder="e.g. Guidance Office">
                        </div>
                    </div>

                    <div class="input-group full-width">
                        <label for="note-content">Session Notes <span class="required">*</span></label>
                        <textarea id="note-content" name="session_notes" rows="5" placeholder="Enter detailed session notes..." required></textarea>
                    </div>

                    <div class="input-group full-width">
                        <label for="note-interventions">Interventions Used</label>
                        <textarea id="note-interventions" name="interventions_used" rows="3" placeholder="Describe interventions or techniques used..."></textarea>
                    </div>

                    <div class="input-group full-width">
                        <label for="note-response">Student Response</label>
                        <textarea id="note-response" name="student_response" rows="3" placeholder="How did the student respond to the session..."></textarea>
                    </div>

                    <div class="input-group full-width">
                        <label for="note-homework">Homework Assigned</label>
                        <textarea id="note-homework" name="homework_assigned" rows="2" placeholder="Any tasks or homework assigned to the student..."></textarea>
                    </div>

                    <div class="input-group full-width">
                        <label for="note-next-session">Next Session Plan</label>
                        <textarea id="note-next-session" name="next_session_plan" rows="2" placeholder="Plan for next counseling session..."></textarea>
                    </div>

                    <div class="input-group full-width">
                        <label for="note-outcome">Session Outcome</label>
                        <div class="select-wrapper">
                            <select id="note-outcome" name="session_outcome">
                                <option value="">Select outcome...</option>
                                <option value="Positive">Positive</option>
                                <option value="Neutral">Neutral</option>
                                <option value="Negative">Negative</option>
                                <option value="Needs Follow-up">Needs Follow-up</option>
                                <option value="Referred">Referred</option>
                            </select>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                    </div>

                    <input type="hidden" id="note-case-id" name="case_id">
                    <input type="hidden" id="edit-note-id" name="note_id">
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary close-note-modal">Cancel</button>
                <button type="button" class="btn-secondary" id="clear-note">Clear All</button>
                <button type="button" class="btn-primary" id="submit-note">
                    <span class="btn-text">Save Note</span>
                    <span class="btn-spinner"><i class="fas fa-spinner fa-spin"></i></span>
                </button>
            </div>
        </div>
    </div>

    <!-- Upload Document Modal -->
    <div id="upload-doc-modal" class="modal-overlay">
        <div class="modal-container">
            <div class="modal-header">
                <h2><i class="fas fa-upload"></i> Upload Document</h2>
                <button class="close-modal">&times;</button>
            </div>
            <div class="modal-body">
                <form id="upload-doc-form" enctype="multipart/form-data">
                    <div class="input-group full-width">
                        <label for="doc-name">Document Name <span class="required">*</span></label>
                        <input type="text" id="doc-name" name="document_name" required>
                    </div>
                    <div class="input-group full-width">
                        <label for="doc-category">Document Category</label>
                        <select id="doc-category" name="document_category">
                            <option value="Referral">Referral</option>
                            <option value="Assessment">Assessment</option>
                            <option value="Consent">Consent Form</option>
                            <option value="Report">Report</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="input-group full-width">
                        <label for="doc-file">Select File <span class="required">*</span></label>
                        <input type="file" id="doc-file" name="document_file" required accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                    </div>
                    <input type="hidden" id="doc-case-id" name="case_id">
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary close-doc-modal">Cancel</button>
                <button type="button" class="btn-secondary" id="clear-doc">Clear All</button>
                <button type="button" class="btn-primary" id="submit-doc">Upload Document</button>
            </div>
        </div>
    </div>

        <!-- View Full Notes Modal -->
        <div id="view-notes-modal" class="modal-overlay">
            <div class="modal-container">
                <div class="modal-header">
                    <h2><i class="fas fa-clipboard-list"></i> All Counseling Notes</h2>
                    <button class="close-modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div id="full-notes-container" style="max-height: 500px; overflow-y: auto;">
                        <!-- Notes will be loaded dynamically -->
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" id="close-notes-modal">Close</button>
                </div>
            </div>
        </div>

        <!-- Close Case Confirmation Modal -->
        <div id="close-case-modal" class="modal-overlay">
            <div class="modal-container">
                <div class="modal-header">
                    <h2><i class="fas fa-lock"></i> Close Case</h2>
                    <button class="close-modal">&times;</button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to close this case? Once closed, the case will be marked as inactive but records will be preserved.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" id="cancel-close-case">Cancel</button>
                    <button type="button" class="btn-primary warning" id="confirm-close-case">Yes, Close Case</button>
                </div>
            </div>
        </div>

        <!-- Close Case with Outcome Modal -->
        <div id="close-case-form-modal" class="modal-overlay">
            <div class="modal-container">
                <div class="modal-header">
                    <h2><i class="fas fa-flag-checkered"></i> Close Case & Record Outcome</h2>
                    <button class="close-modal">&times;</button>
                </div>
                <div class="modal-body">
                    <p>Please provide a summary of the case outcome before closing.</p>
                    <form id="close-case-form">
                        <div class="input-group full-width">
                            <label for="close-outcome-summary">Case Outcome Summary <span class="required">*</span></label>
                            <textarea id="close-outcome-summary" name="outcome_summary" rows="5" placeholder="Summarize the case outcome, interventions effectiveness, student progress, recommendations for follow-up, etc." required></textarea>
                        </div>
                        <input type="hidden" id="close-case-id-hidden" name="case_id">
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" id="cancel-close-form">Cancel</button>
                    <button type="button" class="btn-primary warning" id="submit-close-case">Close Case</button>
                </div>
            </div>
        </div>

        <!-- Delete Case Confirmation Modal -->
        <div id="delete-case-modal" class="modal-overlay">
            <div class="modal-container">
                <div class="modal-header">
                    <h2><i class="fas fa-trash"></i> Confirm Delete Case</h2>
                    <button class="close-modal">&times;</button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete this case? If the case has session notes or documents it will be closed instead. This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" id="cancel-delete-case">Cancel</button>
                    <button type="button" class="btn-primary danger" id="confirm-delete-case">Yes, Delete</button>
                </div>
            </div>
        </div>

        <!-- Reopen Case Modal -->
        <div id="reopen-case-modal" class="modal-overlay">
            <div class="modal-container" style="max-width:500px;">
                <div class="modal-header">
                    <h2><i class="fas fa-redo"></i> Reopen Case</h2>
                    <button class="close-modal">&times;</button>
                </div>
                <div class="modal-body">
                    <p>This will restore the case to active status and allow you to continue working on it.</p>
                    <form id="reopen-case-form">
                        <div class="input-group full-width">
                            <label for="reopen-reason">Reason for Reopening (Optional)</label>
                            <textarea id="reopen-reason" name="reopen_reason" rows="4" placeholder="Provide a reason for reopening this case (e.g., new issues emerged, follow-up needed)..."></textarea>
                        </div>
                        <input type="hidden" id="reopen-case-id-hidden" name="case_id">
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" id="cancel-reopen-form">Cancel</button>
                    <button type="button" class="btn-primary" id="submit-reopen-case" style="background-color:#28a745; border-color:#28a745;">
                        <i class="fas fa-redo"></i> Reopen Case
                    </button>
                </div>
            </div>
        </div>

        <!-- Evaluate Student Report Modal -->
        <div id="evaluate-report-modal" class="modal-overlay" style="display:none;">
            <div class="modal-container" style="max-width:600px;">
                <div class="modal-header">
                    <h3>Evaluate Student Report & Create Case</h3>
                    <button class="close-modal" type="button">&times;</button>
                </div>
                <div class="modal-body">
                    <div id="report-details" style="margin-bottom:20px; padding:15px; background:#f8f9fa; border-radius:5px;">
                        <!-- Report details will be loaded here -->
                    </div>
                    <form id="evaluate-report-form">
                        <input type="hidden" id="report-case-id" name="case_id">
                        <div class="form-group">
                            <label for="report-priority">Priority Level <span style="color:red">*</span></label>
                            <select id="report-priority" name="priority_id" required>
                                <?php foreach ($priorities as $priority): ?>
                                <option value="<?= $priority['priority_id'] ?>"><?= $priority['priority_name'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="report-type">Case Type <span style="color:red">*</span></label>
                            <select id="report-type" name="case_type_id" required>
                                <?php foreach ($caseTypes as $type): ?>
                                <option value="<?= $type['case_type_id'] ?>"><?= $type['type_name'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php if ($role === 'admin' || $role === 'senior counselor'): ?>
                        <div class="form-group">
                            <label for="report-assign-counselor">Assign Counselor <span style="color:red">*</span></label>
                            <select id="report-assign-counselor" name="assigned_to" required>
                                <option value="">Select Counselor...</option>
                                <?php foreach ($counselors as $counselor): ?>
                                <option value="<?= $counselor['UserID'] ?>"><?= $counselor['Username'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php else: ?>
                        <div class="form-group">
                            <p style="color:var(--text-medium); margin:0;">You do not have permission to assign a counselor or create cases. Please contact an administrator.</p>
                        </div>
                        <?php endif; ?>
                        <!-- Evaluation/Remarks removed to match DB schema -->
                        <div id="report-message" style="margin-bottom:10px;"></div>
                    </form>
                </div>
                    <div class="modal-footer">
                    <button type="button" class="action-btn secondary-btn close-modal">Cancel</button>
                    <button type="button" class="action-btn danger-btn" id="reject-report">Reject Report</button>
                    <?php if ($role === 'admin' || $role === 'senior counselor'): ?>
                    <button type="submit" class="action-btn primary-btn" id="submit-report-evaluation">
                        <span class="btn-text">Create Case</span>
                        <span class="btn-spinner" style="display:none;"><i class="fas fa-spinner fa-spin"></i></span>
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    <script>
    (function(){
        // Autosuggest for Case Management student lookup
        var input = document.getElementById('student-id');
        var dropdown = document.getElementById('student-search-dropdown');
        var resultsEl = document.getElementById('student-search-results');
        var nameInput = document.getElementById('student-name');
        var programInput = document.getElementById('program');
        var yearSelect = document.getElementById('year-level');

        if (!input || !dropdown || !resultsEl) return;

        var debounceTimer = null;

        function clearResults(){
            resultsEl.innerHTML = '';
            dropdown.style.display = 'none';
            dropdown.style.position = '';
            dropdown.style.left = '';
            dropdown.style.top = '';
            dropdown.style.width = '';
            dropdown.classList.remove('autosuggest-fixed');
        }

        function positionDropdown(){
            try{
                var rect = input.getBoundingClientRect();
                dropdown.style.position = 'fixed';
                dropdown.style.left = rect.left + 'px';
                dropdown.style.top = (rect.bottom + 6) + 'px';
                dropdown.style.width = rect.width + 'px';
                dropdown.classList.add('autosuggest-fixed');
            }catch(e){ /* ignore if input not in DOM */ }
        }

        function renderItems(items){
            resultsEl.innerHTML = '';
            if (!items || !items.length) { clearResults(); return; }
            items.forEach(function(it){
                var row = document.createElement('div');
                row.className = 'suggestion-item';
                row.innerHTML = '<div class="s-main">' + (it.full_name || '') + '</div><div class="s-sub">' + (it.StudID || it.SchoolID || '') + '</div>';
                row.addEventListener('click', function(){
                    input.value = it.StudID || it.SchoolID || '';
                    if (nameInput) nameInput.value = it.full_name || '';
                    if (programInput) programInput.value = it.Program || '';
                    if (yearSelect && it.YearLevel) {
                        for (var i=0;i<yearSelect.options.length;i++){
                            if (yearSelect.options[i].value === it.YearLevel || yearSelect.options[i].text === it.YearLevel){ yearSelect.selectedIndex = i; break; }
                        }
                    }
                    clearResults();
                });
                resultsEl.appendChild(row);
            });
            positionDropdown();
            dropdown.style.display = 'block';
        }

        input.addEventListener('input', function(){
            clearTimeout(debounceTimer);
            var q = this.value.trim();
            if (q.length < 2) { clearResults(); return; }
            debounceTimer = setTimeout(function(){
                fetch('operations/search_student.php?q=' + encodeURIComponent(q), { credentials: 'same-origin' })
                    .then(function(res){ if (!res.ok) throw new Error('HTTP ' + res.status); return res.json(); })
                    .then(function(data){ if (data && data.status === 'success' && Array.isArray(data.data)) { renderItems(data.data); } else { clearResults(); } })
                    .catch(function(err){ console.error('student search error', err); clearResults(); });
            }, 220);
        });

        // Reposition dropdown on scroll/resize so fixed placement follows input
        window.addEventListener('scroll', function(){ if (dropdown.style.display === 'block') positionDropdown(); }, true);
        window.addEventListener('resize', function(){ if (dropdown.style.display === 'block') positionDropdown(); });

        document.addEventListener('click', function(e){ if (!dropdown.contains(e.target) && e.target !== input) clearResults(); });

    })();
    </script>
    <script src="../admin_script.js"></script>
    <script src="case_management.js"></script>
</body>
</html>