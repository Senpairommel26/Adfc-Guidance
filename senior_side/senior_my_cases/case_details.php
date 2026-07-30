<?php
require_once '../../config.php';

if (!isLoggedIn() || (($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? '')) !== 'Senior Counselor')) {
    header('Location: ../../login_section.php');
    exit();
}

$currentUser = $_SESSION['user_id'];
$caseNumber = isset($_GET['case']) ? trim($_GET['case']) : '';
$case = null;
$sessions = [];
$documents = [];
$history = [];

// Include case functions for dropdowns
require_once '../../admin_side/case_management/includes/case_functions.php';
$caseTypes   = getCaseTypes($pdo);
$priorities  = getPriorityLevels($pdo);
$statuses    = getCaseStatuses($pdo);
$counselors  = getCounselors($pdo);

if ($caseNumber !== '') {
    try {
        $sql = "
            SELECT 
                c.*, 
                st.FName, st.LName, st.YearLvl as YearLevel, st.SchoolID, st.Course as Program,
                ct.type_name,
                pl.priority_name,
                cs.status_name,
                u.Username AS counselor_name
            FROM cases c
            LEFT JOIN student_guidance sg ON c.StudGuidance_ID = sg.StudGuidance_ID
            LEFT JOIN student st ON sg.StudID = st.StudID
            LEFT JOIN case_types ct ON c.case_type_id = ct.case_type_id
            LEFT JOIN priority_levels pl ON c.priority_id = pl.priority_id
            LEFT JOIN case_statuses cs ON c.status_id = cs.status_id
            LEFT JOIN users u ON c.assigned_to = u.UserID
            WHERE c.case_number = ? AND c.assigned_to = ?
            LIMIT 1
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$caseNumber, $currentUser]);
        $case = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($case) {
            $caseId = (int)$case['case_id'];

            // Load recent sessions (counseling notes)
            $notesSql = "
                SELECT s.*, u.Username AS counselor_name
                FROM sessions s
                LEFT JOIN users u ON s.UserID = u.UserID
                WHERE s.case_id = :cid
                ORDER BY s.session_date DESC
            ";
            $stmtNotes = $pdo->prepare($notesSql);
            $stmtNotes->execute([':cid' => $caseId]);
            $sessions = $stmtNotes->fetchAll(PDO::FETCH_ASSOC);

            // Load documents
            $docsSql = "
                SELECT document_id, document_name, file_path, file_type, file_size, document_category, upload_date
                FROM case_documents
                WHERE case_id = :cid
                ORDER BY upload_date DESC
            ";
            $stmtDocs = $pdo->prepare($docsSql);
            $stmtDocs->execute([':cid' => $caseId]);
            $documents = $stmtDocs->fetchAll(PDO::FETCH_ASSOC);

            // Load activity history
            $histSql = "
                SELECT al.*, u.Username
                FROM activity_logs al
                LEFT JOIN users u ON al.UserID = u.UserID
                WHERE al.table_name = 'cases' AND al.record_id = :cid
                ORDER BY al.created_at DESC
                LIMIT 50
            ";
            $stmtHist = $pdo->prepare($histSql);
            $stmtHist->execute([':cid' => $caseId]);
            $history = $stmtHist->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (PDOException $e) {
        error_log('senior case_details error: ' . $e->getMessage());
    }
}

$page_title = 'Case Details';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - ADFC Guidance</title>
    <link rel="stylesheet" href="../../admin_side/admin_base.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../sidebar.css">
    <link rel="stylesheet" href="../senior_dashboard/senior_counselor_dashboard.css">
    <link rel="stylesheet" href="../../admin_side/case_management/case_management.css">
    <link rel="stylesheet" href="senior_counselor_my_cases.css">
</head>
<body>
    <div class="dashboard-layout">
        <?php require_once('../sidebar.php'); ?>

        <main class="main-content">
            <header class="topbar">
                <div class="page-title">Case Details</div>
                <div class="topbar-actions">
                    <a href="index.php" class="action-btn secondary-btn"><i class="fas fa-arrow-left"></i> Back to My Cases</a>
                </div>
            </header>

            <section class="content-area">
                <?php if (!$case): ?>
                    <div class="empty-state">
                        <i class="fas fa-folder-open"></i>
                        <h3>Case Not Found</h3>
                        <p>The requested case does not exist or you do not have permission to view it.</p>
                        <a href="index.php" class="action-btn primary-btn">Return to My Cases</a>
                    </div>
                <?php else: ?>
                    <div class="case-detail-panel">
                        <!-- Header -->
                        <div class="detail-header">
                            <div class="detail-title-group">
                                <h2 id="detail-case-title">Case for</h2>
                                <div class="detail-subtitle">
                                    <span class="student-name" id="detail-student-name"><?php echo htmlspecialchars(trim(($case['FName'] ?? '') . ' ' . ($case['LName'] ?? ''))); ?></span>
                                    <span class="separator">•</span>
                                    <span class="student-id" id="detail-student-id">ID: <?php echo htmlspecialchars($case['SchoolID'] ?? ''); ?></span>
                                    <span class="separator">•</span>
                                    <span class="student-grade" id="detail-student-grade"><?php echo htmlspecialchars(($case['YearLevel'] ?? '') . ' ' . ($case['Program'] ?? '')); ?></span>
                                </div>
                            </div>
                            <div class="detail-actions" style="display: flex; gap: 10px; align-items: center;">
                                <?php if (stripos($case['status_name'], 'closed') === false): ?>
                                    <button class="action-btn danger-btn" id="delete-case-btn" title="Delete Case">
                                        <i class="fas fa-trash"></i> Delete Case
                                    </button>
                                    <button class="action-btn" id="close-case-btn" title="Close Case" style="background-color: #28a745; border-color: #28a745;">
                                        <i class="fas fa-check-circle"></i> Close Case
                                    </button>

                                    <!-- Close Case Modal -->
                                    <div id="close-case-modal" class="modal-overlay" style="display:none;">
                                        <div class="modal-container" style="max-width: 450px;">
                                            <div class="modal-header">
                                                <h2><i class="fas fa-flag-checkered"></i> Close Case & Record Outcome</h2>
                                                <button class="close-modal" onclick="document.getElementById('close-case-modal').style.display='none';">&times;</button>
                                            </div>
                                            <form id="close-case-form">
                                                <div class="modal-body">
                                                    <div class="input-group" style="margin-bottom: 0;">
                                                        <label for="close-outcome-summary">Case Outcome Summary <span class="required">*</span></label>
                                                        <textarea id="close-outcome-summary" name="outcome_summary" rows="7" minlength="20" maxlength="1000" aria-describedby="outcome-desc" placeholder="Summarize the case outcome, interventions, effectiveness, student progress, recommendations, etc." required style="resize: vertical; min-height: 120px;"></textarea>
                                                        <div id="outcome-desc" class="field-hint" style="font-size:0.92em;color:#6c757d;margin-top:2px;">1000 characters max. Please provide a clear, concise summary.</div>
                                                        <div id="outcome-char-count" style="font-size:0.85em;color:#888;text-align:right;margin-top:2px;">0 / 1000</div>
                                                    </div>
                                                    <script>
                                                    // Live character counter for outcome summary
                                                    (function() {
                                                        var textarea = document.getElementById('close-outcome-summary');
                                                        var counter = document.getElementById('outcome-char-count');
                                                        if (textarea && counter) {
                                                            textarea.addEventListener('input', function() {
                                                                counter.textContent = textarea.value.length + ' / 1000';
                                                            });
                                                            // Initialize counter on load
                                                            counter.textContent = textarea.value.length + ' / 1000';
                                                        }
                                                    })();
                                                    </script>
                                                </div>
                                                <div class="form-actions">
                                                    <button type="button" class="action-btn secondary-btn" onclick="document.getElementById('close-case-modal').style.display='none';">Cancel</button>
                                                    <button type="submit" class="action-btn primary-btn">Close Case</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                    <button class="action-btn secondary-btn" id="edit-case-btn"><i class="fas fa-edit"></i> Edit Case</button>
                                    <button class="action-btn primary-btn" id="save-changes-btn" style="display: none;">
                                        <span class="btn-text"><i class="fas fa-save"></i> Save Changes</span>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Tabs -->
                        <div class="detail-tabs">
                            <button class="tab-btn active" data-tab="info">
                                <i class="fas fa-info-circle"></i> 
                                <span>Basic Information</span>
                            </button>
                            <button class="tab-btn" data-tab="notes">
                                <i class="fas fa-clipboard-list"></i> 
                                <span>Counseling Notes</span>
                                <span class="tab-badge" id="notes-count"><?php echo count($sessions); ?></span>
                            </button>
                            <button class="tab-btn" data-tab="docs">
                                <i class="fas fa-paperclip"></i> 
                                <span>Documents</span>
                                <span class="tab-badge" id="docs-count"><?php echo count($documents); ?></span>
                            </button>
                            <button class="tab-btn" data-tab="history">
                                <i class="fas fa-history"></i> 
                                <span>Activity History</span>
                            </button>
                        </div>

                        <!-- Content -->
                        <div class="tab-content-area">
                            <!-- Basic Information Tab -->
                            <div id="info" class="tab-pane active">
                                <form id="case-info-form">
                                    <input type="hidden" name="case_id" id="current-case-id" value="<?php echo $case['case_id']; ?>">
                                    <div class="form-section">
                                        <h3>Case Information</h3>
                                        <div class="form-grid">
                                            <div class="input-group">
                                                <label for="detail-case-type">Case Type</label>
                                                <div class="select-wrapper">
                                                    <select id="detail-case-type" name="case_type_id" disabled>
                                                        <?php foreach ($caseTypes as $type): ?>
                                                            <option value="<?php echo $type['case_type_id']; ?>" <?php echo ($case['case_type_id'] == $type['case_type_id']) ? 'selected' : ''; ?>>
                                                                <?php echo htmlspecialchars($type['type_name']); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="input-group">
                                                <label for="detail-case-status">Case Status</label>
                                                <div class="select-wrapper">
                                                    <select id="detail-case-status" name="status_id" disabled>
                                                        <?php foreach ($statuses as $status): ?>
                                                            <option value="<?php echo $status['status_id']; ?>" <?php echo ($case['status_id'] == $status['status_id']) ? 'selected' : ''; ?>>
                                                                <?php echo htmlspecialchars($status['status_name']); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="input-group">
                                                <label for="detail-priority">Priority Level</label>
                                                <div class="select-wrapper">
                                                    <select id="detail-priority" name="priority_id" disabled>
                                                        <?php foreach ($priorities as $priority): ?>
                                                            <option value="<?php echo $priority['priority_id']; ?>" <?php echo ($case['priority_id'] == $priority['priority_id']) ? 'selected' : ''; ?>>
                                                                <?php echo htmlspecialchars($priority['priority_name']); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="input-group">
                                                <label for="detail-assigned-counselor">Assigned Counselor</label>
                                                <div class="select-wrapper">
                                                    <select id="detail-assigned-counselor" name="assigned_to" disabled>
                                                        <?php foreach ($counselors as $counselor): ?>
                                                            <option value="<?php echo $counselor['UserID']; ?>" <?php echo ($case['assigned_to'] == $counselor['UserID']) ? 'selected' : ''; ?>>
                                                                <?php echo htmlspecialchars($counselor['Username']); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="form-section">
                                        <h3>Case Details</h3>
                                        <div class="input-group full-width">
                                            <label for="detail-referral-reason">Initial Complaint / Referral Reason</label>
                                            <textarea id="detail-referral-reason" name="description" rows="4" disabled><?php echo htmlspecialchars($case['description'] ?? ''); ?></textarea>
                                        </div>
                                        <div class="input-group full-width">
                                            <label for="detail-case-notes">Presenting Issue / Notes</label>
                                            <textarea id="detail-case-notes" name="presenting_issue" rows="6" disabled><?php echo htmlspecialchars($case['presenting_issue'] ?? ''); ?></textarea>
                                        </div>
                                    </div>
                                </form>
                            </div>

                            <!-- Counseling Notes Tab -->
                            <div id="notes" class="tab-pane">
                                <div class="tab-header-actions">
                                    <h3>Counseling Session Notes</h3>
                                    <div class="tab-actions">
                                        <button class="action-btn primary-btn" id="add-note-btn"><i class="fas fa-edit"></i> Add New Note</button>
                                    </div>
                                </div>
                                <div class="notes-container" id="notes-container">
                                    <?php if (empty($sessions)): ?>
                                        <div class="empty-state-small">No counseling notes recorded yet.</div>
                                    <?php else: ?>
                                        <?php foreach ($sessions as $s): ?>
                                            <div class="note-entry">
                                                <div class="note-header">
                                                    <div>
                                                        <h4>Session Note</h4>
                                                        <div class="note-meta">
                                                            <span class="note-date"><?php echo htmlspecialchars(date('F j, Y g:i A', strtotime($s['session_date']))); ?></span>
                                                            <span class="note-counselor">Counselor: <?php echo htmlspecialchars($s['counselor_name'] ?? 'Unknown'); ?></span>
                                                        </div>
                                                    </div>
                                                    <div class="note-actions">
                                                        <button class="action-btn small-btn primary-btn view-note-btn" data-note-id="<?php echo (int)$s['note_id']; ?>">
                                                            <i class="fas fa-eye"></i> View
                                                        </button>
                                                        <button class="action-btn small-btn secondary-btn edit-note-btn" data-note-id="<?php echo (int)$s['note_id']; ?>" data-note='<?php echo htmlspecialchars(json_encode($s), ENT_QUOTES); ?>'>
                                                            <i class="fas fa-edit"></i> Edit
                                                        </button>
                                                        <button class="action-btn small-btn danger delete-note-btn" data-note-id="<?php echo (int)$s['note_id']; ?>">
                                                            <i class="fas fa-trash"></i> Delete
                                                        </button>
                                                    </div>
                                                </div>
                                                <div class="note-content" style="display: none;">
                                                    <p><?php echo nl2br(htmlspecialchars($s['session_notes'] ?? '')); ?></p>
                                                    <?php if (!empty($s['interventions_used'])): ?>
                                                        <p><strong>Interventions:</strong> <?php echo nl2br(htmlspecialchars($s['interventions_used'])); ?></p>
                                                    <?php endif; ?>
                                                    <?php if (!empty($s['student_response'])): ?>
                                                        <p><strong>Student Response:</strong> <?php echo nl2br(htmlspecialchars($s['student_response'])); ?></p>
                                                    <?php endif; ?>
                                                    <?php if (!empty($s['homework_assigned'])): ?>
                                                        <p><strong>Homework:</strong> <?php echo nl2br(htmlspecialchars($s['homework_assigned'])); ?></p>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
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
                                    <?php if (empty($documents)): ?>
                                        <div class="empty-state-small">No documents uploaded yet.</div>
                                    <?php else: ?>
                                        <table class="data-table">
                                            <thead>
                                                <tr>
                                                    <th>Name</th>
                                                    <th>Category</th>
                                                    <th>Type</th>
                                                    <th>Size</th>
                                                    <th>Uploaded</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($documents as $d): ?>
                                                    <tr>
                                                        <td>
                                                            <div class="doc-name">
                                                                <i class="fas fa-file-alt"></i>
                                                                <a href="../../admin_side/case_management/operations/preview_document.php?doc_id=<?php echo (int)$d['document_id']; ?>" target="_blank">
                                                                    <?php echo htmlspecialchars($d['document_name'] ?? ''); ?>
                                                                </a>
                                                            </div>
                                                        </td>
                                                        <td><?php echo htmlspecialchars($d['document_category'] ?? ''); ?></td>
                                                        <td><?php echo htmlspecialchars($d['file_type'] ?? ''); ?></td>
                                                        <td><?php echo htmlspecialchars(number_format(($d['file_size'] ?? 0) / 1024, 1)); ?> KB</td>
                                                        <td><?php echo htmlspecialchars(date('M j, Y', strtotime($d['upload_date']))); ?></td>
                                                        <td>
                                                            <a href="../../admin_side/case_management/operations/download_document.php?doc_id=<?php echo (int)$d['document_id']; ?>" class="icon-btn" title="Download">
                                                                <i class="fas fa-download"></i>
                                                            </a>
                                                            <button class="icon-btn delete-doc-btn" data-id="<?php echo (int)$d['document_id']; ?>" title="Delete">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- History Tab -->
                            <div id="history" class="tab-pane">
                                <div class="history-list">
                                    <?php if (empty($history)): ?>
                                        <div class="empty-state-small">No activity history available.</div>
                                    <?php else: ?>
                                        <ul>
                                            <?php foreach ($history as $h): ?>
                                                <li>
                                                    <strong><?php echo htmlspecialchars(date('M j, Y g:i A', strtotime($h['created_at']))); ?></strong>
                                                    &ndash; <?php echo htmlspecialchars($h['Username'] ?? 'System'); ?>
                                                    (<?php echo htmlspecialchars($h['action'] ?? ''); ?>)
                                                    <?php if (!empty($h['details'])): ?>
                                                        <br><small><?php echo htmlspecialchars($h['details']); ?></small>
                                                    <?php endif; ?>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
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

                    <input type="hidden" id="note-case-id" name="case_id" value="<?php echo $case['case_id'] ?? ''; ?>">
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
                    <input type="hidden" id="doc-case-id" name="case_id" value="<?php echo $case['case_id'] ?? ''; ?>">
                    <div class="input-group full-width">
                        <label for="doc-file">Select File <span class="required">*</span></label>
                        <input type="file" id="doc-file" name="document_file" required accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                        <div class="input-hint">Max size: 10MB. Allowed: PDF, DOC, DOCX, JPG, PNG</div>
                    </div>
                    <div class="input-group full-width">
                        <label for="doc-name">Document Name</label>
                        <input type="text" id="doc-name" name="document_name" placeholder="e.g., Intake Form, Referral Letter">
                    </div>
                    <div class="input-group full-width">
                        <label for="doc-category">Category <span class="required">*</span></label>
                        <div class="select-wrapper">
                            <select id="doc-category" name="document_category" required>
                                <option value="">Select Category</option>
                                <option value="Intake Form">Intake Form</option>
                                <option value="Referral">Referral</option>
                                <option value="Assessment">Assessment</option>
                                <option value="Consent Form">Consent Form</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="button" class="action-btn secondary-btn close-modal-btn">Cancel</button>
                        <button type="submit" class="action-btn primary-btn">Upload</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="../../admin_side/admin_script.js"></script>
    <!-- Confirmation Modal -->
    <div id="confirmation-modal" class="modal-overlay">
        <div class="modal-container" style="max-width: 450px;">
            <div class="modal-header">
                <h2 id="confirm-title"><i class="fas fa-exclamation-triangle"></i> Confirm Action</h2>
                <button class="close-modal">&times;</button>
            </div>
            <div class="modal-body">
                <p id="confirm-message" style="font-size: 1.05em; line-height: 1.6; color: var(--text-dark);">Are you sure you want to proceed with this action?</p>
            </div>
            <div class="form-actions">
                <button type="button" class="action-btn secondary-btn close-modal-btn">Cancel</button>
                <button type="button" class="action-btn" id="confirm-action-btn" style="background-color: var(--primary-blue);">Confirm</button>
            </div>
        </div>
    </div>

    <script src="case_details.js"></script>
</body>
</html>
