<?php
// admin_side/misconducts/record.php
require_once '../../config.php';
if (!isAdmin()) {
    header('Location: ../../login_section.php');
    exit();
}

// Handle add/edit/view logic here (to be implemented)
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Misconducts Record</title>
    <link rel="stylesheet" href="../admin_base.css">
    <link rel="stylesheet" href="misconducts.css">
</head>
<body>
    <div class="misconducts-container">
        <h2>Student Misconducts Record</h2>
        
        <div class="filters-section" style="display:flex;gap:12px;margin-bottom:16px;flex-wrap:wrap;">
            <div style="flex:1;min-width:250px;">
                <input type="text" id="search-bar" placeholder="Search by Student ID or Name..." style="width:100%;padding:8px 12px;border:1px solid #ddd;border-radius:4px;font-size:0.95em;">
            </div>
            <div style="min-width:200px;">
                <select id="course-filter" style="width:100%;padding:8px 12px;border:1px solid #ddd;border-radius:4px;font-size:0.95em;">
                    <option value="">All Courses</option>
                    <option value="Bachelor of Science in Information Technology">Bachelor of Science in Information Technology</option>
                    <option value="Bachelor of Science in Computer Science">Bachelor of Science in Computer Science</option>
                    <option value="Bachelor of Secondary Education">Bachelor of Secondary Education</option>
                    <option value="Bachelor of Elementary Education">Bachelor of Elementary Education</option>
                    <option value="Bachelor of Science in Business Administration">Bachelor of Science in Business Administration</option>
                    <option value="Bachelor of Science in Accountancy">Bachelor of Science in Accountancy</option>
                    <option value="Bachelor of Science in Nursing">Bachelor of Science in Nursing</option>
                    <option value="Bachelor of Science in Criminology">Bachelor of Science in Criminology</option>
                </select>
            </div>
            <div style="min-width:120px;">
                <select id="year-filter" style="width:100%;padding:8px 12px;border:1px solid #ddd;border-radius:4px;font-size:0.95em;">
                    <option value="">All Years</option>
                    <option value="1st Year">1st Year</option>
                    <option value="2nd Year">2nd Year</option>
                    <option value="3rd Year">3rd Year</option>
                    <option value="4th Year">4th Year</option>
                    <option value="5th Year">5th Year</option>
                </select>
            </div>
        </div>

        <div class="misconduct-legend" aria-hidden="false">
            <div class="badge detention">2 strikes — Detention</div>
            <div class="badge warning">3 strikes — Last Warning</div>
            <div class="badge expelled">4 strikes — Expelled</div>
        </div>

        <div style="background: #fff; border-radius: 8px; padding: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
            <div id="misconducts-table-container" style="overflow-x: auto; overflow-y: auto; max-height: 600px;">
                <!-- Table will be loaded here by JS -->
            </div>
        </div>
    </div>
    <div id="misconduct-modal" class="modal" style="display:none;">
        <div class="modal-content" style="max-width:900px;">
            <span class="close-modal">&times;</span>
            <div style="display:flex; align-items:center; gap:10px; margin-bottom:15px; padding-bottom:12px; border-bottom:1px solid #ddd;">
                <div style="background:#004aad; width:36px; height:36px; border-radius:8px; display:flex; align-items:center; justify-content:center;">
                    <i class="fas fa-exclamation-triangle" style="color:#fff; font-size:18px;"></i>
                </div>
                <h3 style="margin:0; color:#2d3a4a; font-size:1.2em;">Add Misconduct Strike</h3>
            </div>
            
            <!-- Active Cases Alert -->
            <div id="active-cases-alert" style="display:none; background:#fff3cd; border:1px solid #ffc107; border-radius:6px; padding:12px; margin-bottom:15px;">
                <div style="display:flex; align-items:start; gap:10px;">
                    <i class="fas fa-exclamation-triangle" style="color:#856404; font-size:1.2em; margin-top:2px;"></i>
                    <div style="flex:1;">
                        <strong style="color:#856404; display:block; margin-bottom:5px;">⚠️ Student Has Active Cases</strong>
                        <div id="active-cases-list" style="font-size:0.9em; color:#856404;"></div>
                        <div id="previous-strikes-info" style="font-size:0.9em; color:#856404; margin-top:5px;"></div>
                    </div>
                </div>
            </div>
            
            <form id="misconduct-form">
                <input type="hidden" name="student_id" id="misconduct-student-id">
                <input type="hidden" name="link_to_case" id="link-to-case">
                
                <!-- Student Info Card -->
                <div style="background:#f8f9fa; border:1px solid #dee2e6; padding:15px; border-radius:6px; margin-bottom:15px;">
                    <div style="display:flex; align-items:center; gap:12px;">
                        <div style="background:#e9ecef; width:45px; height:45px; border-radius:50%; display:flex; align-items:center; justify-content:center;">
                            <i class="fas fa-user-graduate" style="font-size:20px; color:#495057;"></i>
                        </div>
                        <div style="flex:1;">
                            <input type="text" id="display-student-id" disabled style="display:none;">
                            <input type="text" id="display-course" disabled style="display:none;">
                            <input type="text" id="display-year" disabled style="display:none;">
                            <div id="display-name" style="font-size:1.1em; font-weight:600; margin-bottom:3px; color:#2d3a4a;"></div>
                            <div style="display:flex; gap:12px; font-size:0.85em; color:#6c757d;">
                                <span><i class="fas fa-id-card"></i> <span id="display-student-id-text"></span></span>
                                <span><i class="fas fa-book"></i> <span id="display-course-text"></span></span>
                                <span><i class="fas fa-layer-group"></i> <span id="display-year-text"></span></span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px; margin-bottom:15px;">
                    <div>
                        <label for="misconduct-category" style="display:block; margin-bottom:6px; font-weight:600; color:#2d3a4a; font-size:0.9em;">
                            Misconduct Category <span style="color:#dc3545;">*</span>
                        </label>
                        <select name="category" id="misconduct-category" required style="width:100%; padding:8px 10px; border:1px solid #ced4da; border-radius:4px; font-size:0.95em;">
                    <option value="">Select Category</option>
                    <option value="Fighting/Physical Altercation">Fighting/Physical Altercation</option>
                    <option value="Academic Dishonesty">Academic Dishonesty</option>
                    <option value="Disrespectful Behavior">Disrespectful Behavior</option>
                    <option value="Attendance Issues">Attendance Issues</option>
                    <option value="Substance-related">Substance-related</option>
                    <option value="Violation of School Rules">Violation of School Rules</option>
                    <option value="Bullying/Harassment">Bullying/Harassment</option>
                    <option value="Property Damage">Property Damage</option>
                    <option value="Other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label for="strikes-input" style="display:block; margin-bottom:6px; font-weight:600; color:#2d3a4a; font-size:0.9em;">
                            Strikes to Add <span style="color:#dc3545;">*</span>
                        </label>
                        <input type="number" name="strikes" min="1" max="4" value="1" required id="strikes-input" style="width:100%; padding:8px 10px; border:1px solid #ced4da; border-radius:4px; font-size:0.95em;">
                        <div id="strike-consequence" style="margin-top:4px; font-size:0.85em; color:#004aad; font-weight:500;"></div>
                        <div id="total-strikes-preview" style="margin-top:2px; font-size:0.8em; color:#6c757d;"></div>
                    </div>
                </div>
                
                <div style="margin-bottom:15px;">
                    <label for="case-select" style="display:block; margin-bottom:6px; font-weight:600; color:#2d3a4a; font-size:0.9em;">
                        Link to Existing Case <span style="color:#6c757d; font-weight:400; font-size:0.9em;">(Optional)</span>
                    </label>
                    <select name="case_id" id="case-select" style="width:100%; padding:8px 10px; border:1px solid #ced4da; border-radius:4px; font-size:0.95em;">
                        <option value="">-- Not linked to any case --</option>
                    </select>
                    <small style="color:#6c757d; font-size:0.8em; display:block; margin-top:4px;">Link this misconduct to a behavioral/emotional case</small>
                </div>
                
                <div style="margin-bottom:15px;">
                    <label for="misconduct-reason" style="display:block; margin-bottom:6px; font-weight:600; color:#2d3a4a; font-size:0.9em;">
                        Reason/Description <span style="color:#dc3545;">*</span>
                    </label>
                    <textarea name="reason" id="misconduct-reason" required placeholder="Describe the misconduct in detail..." style="width:100%; min-height:80px; padding:8px 10px; border:1px solid #ced4da; border-radius:4px; font-size:0.95em; font-family:inherit; resize:vertical;"></textarea>
                </div>
                
                <div style="display:flex; gap:10px; margin-top:15px; padding-top:15px; border-top:1px solid #dee2e6;">
                    <button type="submit" class="action-btn primary-btn" style="flex:1; padding:10px; font-size:0.95em;">
                        <i class="fas fa-save"></i> Save Record
                    </button>
                    <button type="button" id="view-history-btn" class="action-btn secondary-btn" style="padding:10px 18px; font-size:0.95em;">
                        <i class="fas fa-history"></i> History
                    </button>
                </div>
            </form>
        </div>
    </div>
    <!-- View Modal -->
    <div id="misconduct-view-modal" class="modal" style="display:none;">
        <div class="modal-content">
            <span class="close-view-modal">&times;</span>
            <div id="misconduct-view-content">
                <!-- Filled dynamically -->
            </div>
        </div>
    </div>
    
    <!-- History Modal -->
    <div id="history-modal" class="modal" style="display:none;">
        <div class="modal-content" style="max-width:700px;">
            <span class="close-history-modal">&times;</span>
            <h3 style="margin-top:0;"><i class="fas fa-history"></i> Misconduct History</h3>
            <div id="history-content" style="max-height:500px; overflow-y:auto;">
                <div style="text-align:center; padding:30px;">
                    <i class="fas fa-spinner fa-spin fa-2x"></i>
                    <p>Loading history...</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Strike Reduction Modal -->
    <div id="reduction-modal" class="modal" style="display:none;">
        <div class="modal-content" style="max-width:650px;">
            <span class="close-reduction-modal">&times;</span>
            <div style="display:flex; align-items:center; gap:10px; margin-bottom:15px; padding-bottom:12px; border-bottom:1px solid #ddd;">
                <div style="background:#dc3545; width:36px; height:36px; border-radius:8px; display:flex; align-items:center; justify-content:center;">
                    <i class="fas fa-minus-circle" style="color:#fff; font-size:18px;"></i>
                </div>
                <h3 style="margin:0; color:#2d3a4a; font-size:1.2em;">Reduce Strikes</h3>
            </div>
            
            <form id="reduction-form">
                <input type="hidden" name="student_id" id="reduction-student-id">
                <input type="hidden" name="current_strikes" id="reduction-current-strikes">
                
                <div style="background:#f8f9fa; border:1px solid #dee2e6; padding:12px; border-radius:6px; margin-bottom:15px;">
                    <div style="display:flex; align-items:center; gap:10px;">
                        <div style="background:#e9ecef; width:40px; height:40px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:1.2em; font-weight:700; color:#495057;">
                            <span id="reduction-current-display"></span>
                        </div>
                        <div>
                            <div style="font-size:0.8em; color:#6c757d; margin-bottom:2px;">Current Strikes</div>
                            <div id="reduction-student-name" style="font-size:1em; font-weight:600; color:#2d3a4a;"></div>
                        </div>
                    </div>
                </div>
                
                <div style="margin-bottom:15px;">
                    <label for="reduction-new-strikes" style="display:block; margin-bottom:6px; font-weight:600; color:#2d3a4a; font-size:0.9em;">
                        New Strike Count <span style="color:#dc3545;">*</span>
                    </label>
                    <input type="number" name="new_strikes" id="reduction-new-strikes" min="0" max="4" required style="width:100px; padding:8px 10px; border:1px solid #ced4da; border-radius:4px; font-size:1em; font-weight:600; text-align:center;">
                    <small style="color:#6c757d; font-size:0.8em; display:block; margin-top:4px;">Must be less than current strikes</small>
                </div>
                
                <div style="margin-bottom:15px;">
                    <label for="reduction-justification" style="display:block; margin-bottom:6px; font-weight:600; color:#2d3a4a; font-size:0.9em;">
                        Justification/Reason <span style="color:#dc3545;">*</span>
                    </label>
                    <textarea name="justification" id="reduction-justification" required placeholder="Explain why strikes are being reduced..." style="width:100%; min-height:70px; padding:8px 10px; border:1px solid #ced4da; border-radius:4px; font-size:0.95em; font-family:inherit; resize:vertical;"></textarea>
                </div>
                
                <div style="background:#fff3cd; border:1px solid #ffc107; padding:10px; border-radius:4px; margin-bottom:15px;">
                    <small style="color:#856404; font-size:0.85em;"><i class="fas fa-exclamation-triangle"></i> This action will be logged and cannot be undone.</small>
                </div>
                
                <button type="submit" class="action-btn" style="width:100%; padding:10px; font-size:0.95em; background:#28a745; color:#fff; border:none; border-radius:4px;">
                    <i class="fas fa-check-circle"></i> Confirm Reduction
                </button>
            </form>
        </div>
    </div>
    
    <script src="misconducts.js"></script>
    <script>
    // Show consequence for strikes
    const strikesInput = document.getElementById('strikes-input');
    const consequenceDiv = document.getElementById('strike-consequence');
    const totalStrikesPreview = document.getElementById('total-strikes-preview');
    let currentStrikes = 0; // Will be updated when modal opens
    
    function updateConsequence() {
        const strikesToAdd = parseInt(strikesInput.value, 10) || 1;
        const totalAfter = currentStrikes + strikesToAdd;
        
        // Show preview of total strikes
        if (currentStrikes > 0) {
            totalStrikesPreview.textContent = `Current: ${currentStrikes} + Adding: ${strikesToAdd} = Total: ${totalAfter} strikes`;
        } else {
            totalStrikesPreview.textContent = `Total after: ${totalAfter} strike(s)`;
        }
        
        // Show consequence based on TOTAL strikes after adding
        let msg = '';
        if (totalAfter === 2) msg = '⚠️ Consequence: Detention';
        else if (totalAfter === 3) msg = '⚠️ Consequence: Last Warning';
        else if (totalAfter >= 4) msg = '🚨 Consequence: EXPELLED';
        else msg = '';
        consequenceDiv.textContent = msg;
    }
    
    strikesInput.addEventListener('input', updateConsequence);
    
    // Listen for current strikes update from modal open
    document.addEventListener('currentStrikesUpdated', function(e) {
        currentStrikes = e.detail.strikes || 0;
        updateConsequence();
    });
    
    updateConsequence();
    
    // No local back button; parent page contains the back control when this is loaded inline.
    </script>
</body>
</html>
