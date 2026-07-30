<?php
// Report Case Modal (for use in Pending Reports page)
?>
<div id="report-case-modal" class="modal-overlay">
    <div class="modal-container" style="max-width:480px; max-height: 90vh; overflow-y: auto;">
        <div class="modal-header">
            <h3>Report a Case</h3>
            <button class="close-modal" type="button">&times;</button>
        </div>
        <div class="modal-body" style="max-height: calc(90vh - 120px); overflow-y: auto;">
            <form id="report-case-form">
                <div class="form-group">
                    <label for="case_date">Filed On <span style="color:red">*</span></label>
                    <input type="date" id="case_date" name="case_date" class="form-control" required value="<?= date('Y-m-d') ?>">
                </div>
                <div class="form-group">
                    <label for="case_type_id">Case Type <span style="color:red">*</span></label>
                    <select id="case_type_id" name="case_type_id" class="form-control" required>
                        <option value="">Loading case types...</option>
                    </select>
                </div>
                
                <!-- Option to report another student for misconduct -->
                <div class="form-group" style="margin-bottom: 15px;">
                    <label style="display: flex; align-items: flex-start; cursor: pointer; font-weight: normal; gap: 8px;">
                        <input type="checkbox" id="involves_student" name="involves_student" style="width: auto; flex-shrink: 0; margin-top: 2px;">
                        <span>This involves reporting another student's behavior/misconduct</span>
                    </label>
                </div>
                
                <!-- Student ID input (shown when checkbox is checked) -->
                <div class="form-group" id="reported-student-group" style="display: none; position: relative;">
                    <label for="reported_student_id">Reported Student ID or Name <span style="color:red">*</span></label>
                    <input type="text" id="reported_student_id" name="reported_student_id" class="form-control" placeholder="Start typing student ID or name..." autocomplete="off">
                    <input type="hidden" id="reported_student_id_confirmed" name="reported_student_id_confirmed">
                    <div id="student-autosuggest-dropdown" style="display:none; position:absolute; z-index:1000; background:#fff; border:1px solid #ddd; border-radius:4px; max-height:200px; overflow-y:auto; width:100%; margin-top:2px; box-shadow:0 2px 8px rgba(0,0,0,0.1);">
                        <!-- Suggestions will be populated here -->
                    </div>
                    <small style="color: #666; font-size: 0.85em; display: block; margin-top: 4px;">
                        <i class="fas fa-info-circle"></i> Type student ID or name to search
                    </small>
                </div>
                
                <div class="form-group">
                    <label for="case_description">Description <span style="color:red">*</span></label>
                    <textarea id="case_description" name="case_description" class="form-control" rows="6" required maxlength="1000" placeholder="Describe your concern in detail..."></textarea>
                </div>
                
                <!-- Evidence Upload Section -->
                <div class="form-group">
                    <label for="case_evidence">Evidence (Optional)</label>
                    <input type="file" id="case_evidence" name="case_evidence" class="form-control" accept="image/*,.pdf,.doc,.docx" style="padding:6px;">
                    <small style="color: #666; font-size: 0.85em; display: block; margin-top: 4px;">
                        <i class="fas fa-paperclip"></i> Upload supporting documents (images, PDFs, or documents - max 5MB)
                    </small>
                </div>
                
                <div id="report-case-message" style="margin-bottom:10px;"></div>
                
                <div class="modal-footer" style="display: flex; justify-content: flex-end; gap: 10px; padding-top: 15px; border-top: 1px solid #eee;">
                    <button type="button" class="action-btn secondary-btn close-modal">Cancel</button>
                    <button type="submit" class="action-btn primary-btn" id="submit-report-case">
                        <span class="btn-text">Submit Report</span>
                        <span class="btn-spinner" style="display:none;"><i class="fas fa-spinner fa-spin"></i></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
