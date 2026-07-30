<?php
// This file contains only the modal markup for view/edit report, to be included in both dashboard and pending reports page
?>
<div id="view-edit-report-modal" class="modal-overlay">
    <div class="modal-container" style="max-width:700px;">
        <div class="modal-header">
            <h3 id="view-edit-modal-title">View Report</h3>
            <button class="close-modal" type="button">&times;</button>
        </div>
        <div class="modal-body">
            <form id="view-edit-report-form">
                <input type="hidden" id="edit_case_id" name="case_id">
                <div class="form-group">
                    <label for="edit_case_date_display">Filed On</label>
                    <input type="text" id="edit_case_date_display" class="form-control" readonly>
                    <input type="hidden" id="edit_case_date" name="case_date">
                </div>
                    <div class="form-group">
                        <label for="edit_case_type_id">Case Type <span style="color:red">*</span></label>
                        <select id="edit_case_type_id" name="case_type_id" class="form-control" required>
                            <option value="">Loading case types...</option>
                        </select>
                    </div>
                <div class="form-group">
                    <label for="edit_case_description">Description <span style="color:red">*</span></label>
                    <textarea id="edit_case_description" name="description" class="form-control" rows="6" required maxlength="1000" placeholder="Describe your concern in detail..."></textarea>
                </div>
                
                <!-- Reported Student Section (View Mode) -->
                <div class="form-group" id="reported-student-display-view" style="display: none;">
                    <label>Reported Student</label>
                    <div style="background: #f5f5f5; padding: 12px; border-radius: 6px; border-left: 4px solid #ff6b6b;">
                        <div style="font-weight: 600; color: #333; margin-bottom: 4px;" id="reported-student-name"></div>
                        <div style="font-size: 0.9em; color: #666;" id="reported-student-details"></div>
                    </div>
                </div>
                
                <!-- Reported Student Section (Edit Mode) -->
                <div class="form-group" id="reported-student-display-edit" style="display: none;">
                    <label>
                        <input type="checkbox" id="edit_involves_student" style="margin-right: 6px;">
                        Involves Another Student
                    </label>
                    <div id="edit-reported-student-group" style="display: none; position: relative; margin-top: 8px;">
                        <input type="text" id="edit_reported_student_search" class="form-control" placeholder="Start typing student ID or name..." autocomplete="off">
                        <input type="hidden" id="edit_reported_student_id" name="reported_student_id">
                        <div id="edit-student-autosuggest-dropdown" style="display:none; position:absolute; z-index:1000; background:#fff; border:1px solid #ddd; border-radius:4px; max-height:200px; overflow-y:auto; width:100%; margin-top:2px; box-shadow:0 2px 8px rgba(0,0,0,0.1);"></div>
                    </div>
                </div>
                
                <!-- Evidence Section (View Mode) -->
                <div class="form-group" id="evidence-display-view" style="display: none;">
                    <label>Evidence Files</label>
                    <div id="evidence-list" style="background: #f5f5f5; padding: 12px; border-radius: 6px; border-left: 4px solid #4a90e2;">
                        <!-- Evidence files will be populated here -->
                    </div>
                </div>
                
                <!-- Evidence Section (Edit Mode) -->
                <div class="form-group" id="evidence-display-edit" style="display: none;">
                    <label>Evidence Files</label>
                    <div id="evidence-list-edit" style="background: #f5f5f5; padding: 12px; border-radius: 6px; border-left: 4px solid #4a90e2; margin-bottom: 8px;">
                        <!-- Existing evidence files will be shown here -->
                    </div>
                    <input type="file" id="edit_add_evidence" class="form-control" accept="image/*,.pdf,.doc,.docx" style="padding:6px;">
                    <small style="color: #666; font-size: 0.85em; display: block; margin-top: 4px;">
                        <i class="fas fa-paperclip"></i> Add additional evidence (images, PDFs, or documents - max 5MB)
                    </small>
                </div>
                
                <div id="view-edit-report-message" style="margin-bottom:10px;"></div>
            </form>
        </div>
        <div class="modal-footer">
            <button type="button" class="action-btn secondary-btn close-modal">Close</button>
            <button type="submit" class="action-btn primary-btn" id="save-edit-report" style="display:none;">
                <span class="btn-text">Save Changes</span>
                <span class="btn-spinner" style="display:none;"><i class="fas fa-spinner fa-spin"></i></span>
            </button>
        </div>
    </div>
</div>
