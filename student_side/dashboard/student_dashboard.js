// Set default date to today for report case modal
document.addEventListener('DOMContentLoaded', function() {
    var dateInput = document.getElementById('case_date');
    if (dateInput && !dateInput.value) {
        const today = new Date();
        const yyyy = today.getFullYear();
        const mm = String(today.getMonth() + 1).padStart(2, '0');
        const dd = String(today.getDate()).padStart(2, '0');
        dateInput.value = `${yyyy}-${mm}-${dd}`;
    }
});
// Fetch case types and populate select
function populateCaseTypes(selectId, selectedValue = null) {
    fetch('fetch_case_types.php')
        .then(res => res.json())
        .then(data => {
            const select = document.getElementById(selectId);
            if (!select) return;
            select.innerHTML = '<option value="">Select a case type</option>';
            if (data.success && Array.isArray(data.data)) {
                data.data.forEach(type => {
                    const opt = document.createElement('option');
                    opt.value = type.case_type_id;
                    opt.textContent = type.type_name;
                    if (selectedValue && selectedValue == type.case_type_id) opt.selected = true;
                    select.appendChild(opt);
                });
            } else {
                select.innerHTML = '<option value="">No case types found</option>';
            }
        })
        .catch(() => {
            const select = document.getElementById(selectId);
            if (select) select.innerHTML = '<option value="">Failed to load case types</option>';
        });
}

document.addEventListener('DOMContentLoaded', function() {
    if (document.getElementById('case_type_id')) populateCaseTypes('case_type_id');
    if (document.getElementById('edit_case_type_id')) populateCaseTypes('edit_case_type_id');
});
// Student Dashboard JavaScript
document.addEventListener('DOMContentLoaded', function() {
    loadRecentActivity();
    loadStudentStats();
});

async function loadRecentActivity() {
    try {
        const response = await fetch('../operations/get_student_logs.php?limit=5');
        const result = await response.json();
        
        if (result.success) {
            displayRecentActivity(result.logs);
        }
    } catch (error) {
        console.error('Error loading recent activity:', error);
    }
}

function displayRecentActivity(logs) {
    const container = document.getElementById('recent-activity');
    if (!container) return;
    if (logs.length === 0) {
        container.innerHTML = `
            <div class="empty-state">
                <i class="fas fa-history"></i>
                <p>No recent activity</p>
            </div>
        `;
        return;
    }
    container.innerHTML = logs.map(log => `
        <div class="activity-item">
            <div class="activity-icon">
                <i class="fas fa-${getActivityIcon(log.action)}"></i>
            </div>
            <div class="activity-details">
                <div class="activity-title">${formatActivityTitle(log)}</div>
                <div class="activity-time">${formatTimeAgo(log.created_at)}</div>
            </div>
        </div>
    `).join('');
}

function getActivityIcon(action) {
    const icons = {
        'login': 'sign-in-alt',
        'update_request': 'edit',
        'appointment_scheduled': 'calendar-plus',
        'appointment_cancelled': 'calendar-times',
        'case_created': 'folder-plus',
        'default': 'history'
    };
    return icons[action] || icons.default;
}

function formatActivityTitle(log) {
    const actions = {
        'login': 'Logged in to system',
        'update_request': 'Submitted update request',
        'appointment_scheduled': 'Scheduled appointment',
        'appointment_cancelled': 'Cancelled appointment',
        'case_created': 'New case opened'
    };
    
    let title = actions[log.action] || log.action.replace('_', ' ');
    
    if (log.new_values) {
        try {
            const data = JSON.parse(log.new_values);
            if (data.field) {
                title += ` - ${data.field}`;
            }
        } catch (e) {
            // Ignore JSON parse errors
        }
    }
    
    return title;
}

function formatTimeAgo(timestamp) {
    const now = new Date();
    const time = new Date(timestamp);
    const diff = Math.floor((now - time) / 1000); // difference in seconds
    
    if (diff < 60) return 'Just now';
    if (diff < 3600) return `${Math.floor(diff / 60)} minutes ago`;
    if (diff < 86400) return `${Math.floor(diff / 3600)} hours ago`;
    if (diff < 2592000) return `${Math.floor(diff / 86400)} days ago`;
    return time.toLocaleDateString();
}

async function loadStudentStats() {
    try {
        const response = await fetch('../operations/get_student_stats.php');
        const result = await response.json();
        
        if (result.success) {
            updateStatsDisplay(result.stats);
        }
    } catch (error) {
        console.error('Error loading student stats:', error);
    }
}

function updateStatsDisplay(stats) {
    // Update any dynamic stats if needed
    var el = document.getElementById('session-hours');
    if (el && stats.session_hours !== undefined) {
        el.textContent = stats.session_hours;
    }
}

// Notification function (reuse from profile)
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <div class="notification-content">
            <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
            <span>${message}</span>
        </div>
        <button class="notification-close" onclick="this.parentElement.remove()">
            <i class="fas fa-times"></i>
        </button>
    `;
    
    if (!document.querySelector('.notification-styles')) {
        const styles = document.createElement('style');
        styles.className = 'notification-styles';
        styles.textContent = `
            .notification {
                position: fixed;
                top: 20px;
                right: 20px;
                background: white;
                padding: 15px 20px;
                border-radius: 8px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                border-left: 4px solid #007bff;
                z-index: 10000;
                display: flex;
                align-items: center;
                gap: 10px;
                max-width: 400px;
                animation: slideIn 0.3s ease;
            }
            .notification-success { border-left-color: var(--success); }
            .notification-error { border-left-color: var(--danger); }
            .notification-content { display: flex; align-items: center; gap: 10px; flex: 1; }
            .notification-close { background: none; border: none; cursor: pointer; padding: 5px; }
            @keyframes slideIn { from { transform: translateX(100%); } to { transform: translateX(0); } }
        `;
        document.head.appendChild(styles);
    }
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        if (notification.parentElement) {
            notification.remove();
        }
    }, 5000);
}

// Modal logic for report case (centered via CSS .active class)
document.addEventListener('DOMContentLoaded', function() {
    var openBtns = document.querySelectorAll('.open-report-case-modal');
    var overlay = document.getElementById('report-case-modal');
    if (!overlay) return;

    function openModal() {
        // set filed date
        var now = new Date();
        var display = document.getElementById('case_date_display');
        var hidden = document.getElementById('case_date');
        if (display) display.value = now.toLocaleDateString();
        if (hidden) hidden.value = now.toISOString().slice(0,10);
        overlay.classList.add('active');
    }

    function closeModal() {
        overlay.classList.remove('active');
        var form = document.getElementById('report-case-form');
        if (form) form.reset();
        var msg = document.getElementById('report-case-message');
        if (msg) msg.innerHTML = '';
    }

    openBtns.forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            openModal();
        });
    });

    overlay.querySelectorAll('.close-modal').forEach(function(btn) {
        btn.addEventListener('click', function() {
            closeModal();
        });
    });

    // Close when clicking outside the container
    overlay.addEventListener('click', function(e) {
        if (e.target === overlay) closeModal();
    });

    // Handle "involves student" checkbox toggle
    var involvesStudentCheckbox = document.getElementById('involves_student');
    var reportedStudentGroup = document.getElementById('reported-student-group');
    var reportedStudentInput = document.getElementById('reported_student_id');
    var reportedStudentConfirmed = document.getElementById('reported_student_id_confirmed');
    
    if (involvesStudentCheckbox && reportedStudentGroup) {
        // Initially hide the reported student group
        reportedStudentGroup.style.display = 'none';
        if (reportedStudentInput) reportedStudentInput.required = false;
        
        involvesStudentCheckbox.addEventListener('change', function() {
            if (this.checked) {
                reportedStudentGroup.style.display = 'block';
                if (reportedStudentInput) reportedStudentInput.required = true;
            } else {
                reportedStudentGroup.style.display = 'none';
                if (reportedStudentInput) {
                    reportedStudentInput.required = false;
                    reportedStudentInput.value = '';
                }
                if (reportedStudentConfirmed) reportedStudentConfirmed.value = '';
            }
        });
    }

    // Student autosuggest functionality
    var autosuggestDropdown = document.getElementById('student-autosuggest-dropdown');
    var searchTimeout;
    
    if (reportedStudentInput && autosuggestDropdown) {
        reportedStudentInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            var query = this.value.trim();
            
            if (query.length < 2) {
                autosuggestDropdown.style.display = 'none';
                return;
            }
            
            searchTimeout = setTimeout(function() {
                fetch('../operations/search_student.php?q=' + encodeURIComponent(query))
                    .then(function(response) { return response.json(); })
                    .then(function(data) {
                        if (data.success && data.students && data.students.length > 0) {
                            var html = '';
                            data.students.forEach(function(student) {
                                html += '<div class="autosuggest-item" data-student-id="' + student.SchoolID + '" style="padding:10px; cursor:pointer; border-bottom:1px solid #eee;">';
                                html += '<div style="font-weight:600; color:#004aad;">' + student.full_name + '</div>';
                                html += '<div style="font-size:0.9em; color:#666;">' + student.SchoolID + ' - ' + student.Course + ' (' + student.YearLvl + ')</div>';
                                html += '</div>';
                            });
                            autosuggestDropdown.innerHTML = html;
                            autosuggestDropdown.style.display = 'block';
                            
                            // Add click handlers
                            document.querySelectorAll('.autosuggest-item').forEach(function(item) {
                                item.addEventListener('click', function() {
                                    var studentId = this.getAttribute('data-student-id');
                                    var studentName = this.querySelector('div').textContent;
                                    reportedStudentInput.value = studentName + ' (' + studentId + ')';
                                    if (reportedStudentConfirmed) reportedStudentConfirmed.value = studentId;
                                    autosuggestDropdown.style.display = 'none';
                                });
                            });
                        } else {
                            autosuggestDropdown.innerHTML = '<div style="padding:10px; color:#666;">No students found</div>';
                            autosuggestDropdown.style.display = 'block';
                        }
                    })
                    .catch(function(err) {
                        console.error('Student search error:', err);
                        autosuggestDropdown.style.display = 'none';
                    });
            }, 300);
        });
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (e.target !== reportedStudentInput && e.target !== autosuggestDropdown) {
                autosuggestDropdown.style.display = 'none';
            }
        });
    }

    // AJAX submit - Handle form submission
    var reportForm = document.getElementById('report-case-form');
    var submitBtn = document.getElementById('submit-report-case');
    
    if (reportForm) {
        reportForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            var caseType = (reportForm.case_type_id.value || '').trim();
            var desc = (reportForm.case_description.value || '').trim();
            var msg = document.getElementById('report-case-message');
            var dateVal = document.getElementById('case_date') ? document.getElementById('case_date').value : '';
            var involvesStudent = document.getElementById('involves_student') ? document.getElementById('involves_student').checked : false;
            var reportedStudentIdConfirmed = document.getElementById('reported_student_id_confirmed') ? document.getElementById('reported_student_id_confirmed').value.trim() : '';
            var reportedStudentId = document.getElementById('reported_student_id') ? document.getElementById('reported_student_id').value.trim() : '';
            
            if (!caseType || !desc || !dateVal) {
                if (msg) msg.innerHTML = '<span style="color:red;">All fields are required.</span>';
                return;
            }
            
            // Validate reported student ID if checkbox is checked
            if (involvesStudent && !reportedStudentIdConfirmed && !reportedStudentId) {
                if (msg) msg.innerHTML = '<span style="color:red;">Please select a student from the suggestions.</span>';
                return;
            }
            
            if (submitBtn) {
                submitBtn.disabled = true;
                var btnText = submitBtn.querySelector('.btn-text');
                var btnSpinner = submitBtn.querySelector('.btn-spinner');
                if (btnText) btnText.style.display = 'none';
                if (btnSpinner) btnSpinner.style.display = 'inline-block';
            }
            
            // Use FormData to handle file upload
            var formData = new FormData();
            formData.append('case_type_id', caseType);
            formData.append('case_description', desc);
            formData.append('case_date', dateVal);
            formData.append('involves_student', involvesStudent ? 'true' : 'false');
            
            if (involvesStudent) {
                formData.append('reported_student_id_confirmed', reportedStudentIdConfirmed || reportedStudentId);
            }
            
            // Add evidence file if present
            var evidenceFile = document.getElementById('case_evidence');
            if (evidenceFile && evidenceFile.files.length > 0) {
                formData.append('case_evidence', evidenceFile.files[0]);
            }
            
            fetch('../operations/report_case.php', {
                method: 'POST',
                body: formData
            })
            .then(r => r.text())
            .then(text => {
                // Log raw response to help debug invalid JSON or PHP warnings
                console.log('report_case response raw:', text);
                var data;
                try {
                    data = JSON.parse(text);
                } catch (e) {
                    console.error('Failed to parse JSON from report_case.php:', e);
                    if (msg) msg.innerHTML = '<span style="color:red;">Server error: invalid response. Check console for details.</span>';
                    return;
                }

                if (data.success) {
                    if (msg) msg.innerHTML = '<span style="color:green;">' + data.message + '</span>';
                    if (reportForm) reportForm.reset();
                    // Reset checkbox state
                    if (involvesStudentCheckbox) involvesStudentCheckbox.checked = false;
                    if (reportedStudentGroup) reportedStudentGroup.style.display = 'none';
                    setTimeout(() => {
                        closeModal();
                        location.reload(); // Reload page to show the new report
                    }, 1200);
                } else {
                    if (msg) msg.innerHTML = '<span style="color:red;">' + data.message + '</span>';
                }
            })
            .catch((err) => {
                console.error('Network or fetch error submitting report case:', err);
                if (msg) msg.innerHTML = '<span style="color:red;">Network error. Please try again.</span>';
            })
            .finally(() => {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    var btnText = submitBtn.querySelector('.btn-text');
                    var btnSpinner = submitBtn.querySelector('.btn-spinner');
                    if (btnText) btnText.style.display = 'inline';
                    if (btnSpinner) btnSpinner.style.display = 'none';
                }
            });
        });
    }

    // Delete pending report handler
    document.addEventListener('click', function(e) {
        var target = e.target;
        if (target && target.classList && target.classList.contains('delete-pending')) {
            e.preventDefault();
            var caseId = target.getAttribute('data-case-id');
            if (!caseId) return;
            if (!confirm('Delete this pending report?')) return;

            fetch('../operations/delete_report.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'case_id=' + encodeURIComponent(caseId)
            }).then(r => r.json()).then(data => {
                if (data.success) {
                    var el = document.getElementById('pending-case-' + caseId);
                    if (el) el.remove();
                    // If modal is open for this case, close it
                    if (document.getElementById('edit_case_id') && document.getElementById('edit_case_id').value == caseId) {
                        if (viewEditModal) {
                            viewEditModal.classList.remove('active');
                            viewEditForm.reset();
                            viewEditMsg.innerHTML = '';
                        }
                    }
                    showNotification('Pending report deleted', 'success');
                } else {
                    showNotification(data.message || 'Could not delete pending report', 'error');
                }
            }).catch(err => {
                console.error('Error deleting pending report:', err);
                showNotification('Network error while deleting', 'error');
            });
        }
    });
    // --- View/Edit Report Modal Logic ---
    var viewEditModal = document.getElementById('view-edit-report-modal');
    var viewEditForm = document.getElementById('view-edit-report-form');
    var saveEditBtn = document.getElementById('save-edit-report');
    var viewEditMsg = document.getElementById('view-edit-report-message');
    var viewEditTitle = document.getElementById('view-edit-modal-title');

    // Open modal for View or Edit
    document.addEventListener('click', function(e) {
        var target = e.target;
        if (target.classList.contains('view-report-btn') || target.classList.contains('edit-report-btn')) {
            e.preventDefault();
            var caseId = target.getAttribute('data-case-id');
            if (!caseId) return;
            // Fetch report data
            fetch('../operations/get_report.php?case_id=' + encodeURIComponent(caseId))
                .then(r => r.json())
                .then(data => {
                    console.log('Report data received:', data);
                    if (!data.success || !data.data) {
                        showNotification(data.message || 'Could not load report', 'error');
                        return;
                    }
                    // Fill modal fields
                    viewEditForm.reset();
                    viewEditMsg.innerHTML = '';
                    document.getElementById('edit_case_id').value = data.data.case_id;
                    document.getElementById('edit_case_date_display').value = new Date(data.data.case_opened_date).toLocaleDateString();
                    document.getElementById('edit_case_date').value = data.data.case_opened_date;
                    document.getElementById('edit_case_type_id').value = data.data.case_type_id;
                    document.getElementById('edit_case_description').value = data.data.description;
                    
                    // Store reported student data
                    var hasReportedStudent = data.data.reported_student ? true : false;
                    var reportedStudentData = data.data.reported_student;
                    
                    // Display reported student if exists (view mode)
                    var reportedStudentDisplayView = document.getElementById('reported-student-display-view');
                    if (hasReportedStudent && reportedStudentDisplayView) {
                        document.getElementById('reported-student-name').textContent = reportedStudentData.name;
                        document.getElementById('reported-student-details').textContent = 
                            reportedStudentData.student_id + ' - ' + 
                            reportedStudentData.course + ' (' + 
                            reportedStudentData.year_level + ')';
                        reportedStudentDisplayView.style.display = 'block';
                    } else if (reportedStudentDisplayView) {
                        reportedStudentDisplayView.style.display = 'none';
                    }
                    
                    // Display evidence files if exists (for view mode)
                    console.log('Evidence data:', data.data.evidence);
                    var evidenceDisplayView = document.getElementById('evidence-display-view');
                    var evidenceList = document.getElementById('evidence-list');
                    if (data.data.evidence && data.data.evidence.length > 0) {
                        var html = '';
                        data.data.evidence.forEach(function(doc, index) {
                            var icon = 'fa-file';
                            var isImage = doc.file_type && doc.file_type.match(/jpg|jpeg|png|gif/i);
                            var isPDF = doc.file_type && doc.file_type.match(/pdf/i);
                            var canPreview = isImage || isPDF;
                            
                            if (isImage) {
                                icon = 'fa-image';
                            } else if (isPDF) {
                                icon = 'fa-file-pdf';
                            } else if (doc.file_type && doc.file_type.match(/doc|docx/i)) {
                                icon = 'fa-file-word';
                            }
                            
                            html += '<div style="margin-bottom: 12px; padding: 8px; background: white; border-radius: 4px;">';
                            
                            // File info and actions at top
                            html += '<div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px;">';
                            html += '<div style="display: flex; align-items: center; gap: 8px;">';
                            html += '<i class="fas ' + icon + '" style="color: #4a90e2;"></i>';
                            html += '<div>';
                            html += '<div style="font-weight: 500; color: #333;">' + (doc.document_name || 'Evidence') + '</div>';
                            html += '<div style="font-size: 0.85em; color: #999;">' + new Date(doc.upload_date).toLocaleDateString() + ' • ' + doc.file_type.toUpperCase() + '</div>';
                            html += '</div>';
                            html += '</div>';
                            html += '<div style="display: flex; gap: 8px;">';
                            
                            // Show preview button only for images and PDFs
                            if (canPreview) {
                                html += '<button class="action-btn primary-btn preview-evidence-btn" data-file-path="../../' + doc.file_path + '" data-file-type="' + (isImage ? 'image' : 'pdf') + '" data-index="' + index + '" style="padding: 4px 12px; font-size: 0.9em;">';
                                html += '<i class="fas fa-eye"></i> Preview';
                                html += '</button>';
                            } else {
                                // For non-previewable files, show "Open" button
                                html += '<a href="../../' + doc.file_path + '" target="_blank" class="action-btn secondary-btn" style="padding: 4px 12px; font-size: 0.9em;">';
                                html += '<i class="fas fa-external-link-alt"></i> Open';
                                html += '</a>';
                            }
                            
                            html += '<a href="../../' + doc.file_path + '" download class="action-btn secondary-btn" style="padding: 4px 12px; font-size: 0.9em;">';
                            html += '<i class="fas fa-download"></i> Download';
                            html += '</a>';
                            html += '</div>';
                            html += '</div>';
                            
                            // Collapsed preview area (shown when preview button is clicked)
                            if (canPreview) {
                                html += '<div id="preview-area-' + index + '" style="display: none; margin-top: 8px; padding: 10px; background: #f9f9f9; border-radius: 4px; text-align: center;"></div>';
                            }
                            
                            html += '</div>';
                        });
                        evidenceList.innerHTML = html;
                        
                        // Add preview button click handlers
                        document.querySelectorAll('.preview-evidence-btn').forEach(function(btn) {
                            btn.addEventListener('click', function(e) {
                                e.preventDefault();
                                var filePath = this.getAttribute('data-file-path');
                                var fileType = this.getAttribute('data-file-type');
                                var index = this.getAttribute('data-index');
                                var previewArea = document.getElementById('preview-area-' + index);
                                
                                if (previewArea.style.display === 'none') {
                                    // Show preview
                                    if (fileType === 'image') {
                                        previewArea.innerHTML = '<img src="' + filePath + '" style="max-width: 100%; max-height: 400px; border-radius: 4px; box-shadow: 0 2px 8px rgba(0,0,0,0.15); cursor: pointer;" onclick="window.open(\'' + filePath + '\', \'_blank\')" title="Click to view full size">';
                                    } else if (fileType === 'pdf') {
                                        previewArea.innerHTML = '<iframe src="' + filePath + '" style="width: 100%; height: 500px; border: none; border-radius: 4px;"></iframe>';
                                    }
                                    previewArea.style.display = 'block';
                                    this.innerHTML = '<i class="fas fa-eye-slash"></i> Hide Preview';
                                } else {
                                    // Hide preview
                                    previewArea.style.display = 'none';
                                    previewArea.innerHTML = '';
                                    this.innerHTML = '<i class="fas fa-eye"></i> Preview';
                                }
                            });
                        });
                    }
                    
                    // Set modal mode (View or Edit)
                    if (target.classList.contains('edit-report-btn')) {
                        viewEditTitle.textContent = 'Edit Report';
                        saveEditBtn.style.display = '';
                        // Enable fields
                        document.getElementById('edit_case_type_id').disabled = false;
                        document.getElementById('edit_case_description').disabled = false;
                        
                        // Show edit sections
                        reportedStudentDisplayView.style.display = 'none';
                        document.getElementById('reported-student-display-edit').style.display = 'block';
                        document.getElementById('evidence-display-view').style.display = 'none';
                        document.getElementById('evidence-display-edit').style.display = 'block';
                        
                        // Setup reported student edit fields
                        var editInvolvesCheckbox = document.getElementById('edit_involves_student');
                        var editReportedGroup = document.getElementById('edit-reported-student-group');
                        var editReportedSearch = document.getElementById('edit_reported_student_search');
                        var editReportedId = document.getElementById('edit_reported_student_id');
                        
                        if (hasReportedStudent) {
                            editInvolvesCheckbox.checked = true;
                            editReportedGroup.style.display = 'block';
                            editReportedSearch.value = reportedStudentData.name + ' (' + reportedStudentData.student_id + ')';
                            editReportedId.value = reportedStudentData.student_id;
                        } else {
                            editInvolvesCheckbox.checked = false;
                            editReportedGroup.style.display = 'none';
                            editReportedSearch.value = '';
                            editReportedId.value = '';
                        }
                        
                        // Setup checkbox toggle
                        editInvolvesCheckbox.onchange = function() {
                            if (this.checked) {
                                editReportedGroup.style.display = 'block';
                            } else {
                                editReportedGroup.style.display = 'none';
                                editReportedSearch.value = '';
                                editReportedId.value = '';
                            }
                        };
                        
                        // Setup autosuggest for edit mode
                        setupEditStudentAutosuggest(editReportedSearch, editReportedId);
                        
                        // Show existing evidence in edit mode
                        var evidenceListEdit = document.getElementById('evidence-list-edit');
                        if (data.data.evidence && data.data.evidence.length > 0) {
                            var editHtml = '<div style="font-size: 0.9em; color: #666; margin-bottom: 8px;">Current Evidence:</div>';
                            data.data.evidence.forEach(function(doc) {
                                var icon = doc.file_type && doc.file_type.match(/jpg|jpeg|png|gif/i) ? 'fa-image' : 
                                          (doc.file_type && doc.file_type.match(/pdf/i) ? 'fa-file-pdf' : 'fa-file-word');
                                editHtml += '<div style="padding: 6px; background: white; border-radius: 4px; margin-bottom: 4px; display: flex; align-items: center; gap: 8px;">';
                                editHtml += '<i class="fas ' + icon + '" style="color: #4a90e2;"></i>';
                                editHtml += '<span style="flex: 1;">' + (doc.document_name || 'Evidence') + '</span>';
                                editHtml += '<a href="../../' + doc.file_path + '" target="_blank" style="font-size: 0.85em; color: #4a90e2;"><i class="fas fa-external-link-alt"></i></a>';
                                editHtml += '</div>';
                            });
                            evidenceListEdit.innerHTML = editHtml;
                        } else {
                            evidenceListEdit.innerHTML = '<div style="font-size: 0.9em; color: #999; padding: 8px;">No evidence files</div>';
                        }
                    } else {
                        viewEditTitle.textContent = 'View Report';
                        saveEditBtn.style.display = 'none';
                        // Disable fields
                        document.getElementById('edit_case_type_id').disabled = true;
                        document.getElementById('edit_case_description').disabled = true;
                        
                        // Show view sections
                        if (hasReportedStudent) {
                            reportedStudentDisplayView.style.display = 'block';
                        } else {
                            reportedStudentDisplayView.style.display = 'none';
                        }
                        document.getElementById('reported-student-display-edit').style.display = 'none';
                        
                        if (data.data.evidence && data.data.evidence.length > 0) {
                            document.getElementById('evidence-display-view').style.display = 'block';
                        } else {
                            document.getElementById('evidence-display-view').style.display = 'none';
                        }
                        document.getElementById('evidence-display-edit').style.display = 'none';
                    }
                    viewEditModal.classList.add('active');
                })
                .catch(err => {
                    showNotification('Network error loading report', 'error');
                    console.error('Error loading report:', err);
                });
        }
    });

    // Setup autosuggest for edit mode reported student
    function setupEditStudentAutosuggest(inputField, hiddenField) {
        var dropdown = document.getElementById('edit-student-autosuggest-dropdown');
        var searchTimeout;
        
        inputField.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            var query = this.value.trim();
            
            if (query.length < 2) {
                dropdown.style.display = 'none';
                return;
            }
            
            searchTimeout = setTimeout(function() {
                fetch('../operations/search_student.php?q=' + encodeURIComponent(query))
                    .then(function(response) { return response.json(); })
                    .then(function(data) {
                        if (data.success && data.students && data.students.length > 0) {
                            var html = '';
                            data.students.forEach(function(student) {
                                html += '<div class="edit-autosuggest-item" data-student-id="' + student.SchoolID + '" style="padding:10px; cursor:pointer; border-bottom:1px solid #eee;">';
                                html += '<div style="font-weight:600; color:#004aad;">' + student.full_name + '</div>';
                                html += '<div style="font-size:0.9em; color:#666;">' + student.SchoolID + ' - ' + student.Course + ' (' + student.YearLvl + ')</div>';
                                html += '</div>';
                            });
                            dropdown.innerHTML = html;
                            dropdown.style.display = 'block';
                            
                            // Add click handlers
                            document.querySelectorAll('.edit-autosuggest-item').forEach(function(item) {
                                item.addEventListener('click', function() {
                                    var studentId = this.getAttribute('data-student-id');
                                    var studentName = this.querySelector('div').textContent;
                                    inputField.value = studentName + ' (' + studentId + ')';
                                    hiddenField.value = studentId;
                                    dropdown.style.display = 'none';
                                });
                            });
                        } else {
                            dropdown.innerHTML = '<div style="padding:10px; color:#666;">No students found</div>';
                            dropdown.style.display = 'block';
                        }
                    })
                    .catch(function(err) {
                        console.error('Student search error:', err);
                        dropdown.style.display = 'none';
                    });
            }, 300);
        });
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (e.target !== inputField && e.target !== dropdown) {
                dropdown.style.display = 'none';
            }
        });
    }

    // Close modal logic for view/edit
    if (viewEditModal) {
        viewEditModal.querySelectorAll('.close-modal').forEach(function(btn) {
            btn.addEventListener('click', function() {
                viewEditModal.classList.remove('active');
                viewEditForm.reset();
                viewEditMsg.innerHTML = '';
            });
        });
        viewEditModal.addEventListener('click', function(e) {
            if (e.target === viewEditModal) {
                viewEditModal.classList.remove('active');
                viewEditForm.reset();
                viewEditMsg.innerHTML = '';
            }
        });
    }
    // --- Edit Report Submit Logic ---
    if (saveEditBtn && viewEditForm) {
        saveEditBtn.addEventListener('click', function(e) {
            e.preventDefault();
            var caseId = document.getElementById('edit_case_id').value;
            var caseTypeId = document.getElementById('edit_case_type_id').value;
            var desc = document.getElementById('edit_case_description').value.trim();
            var caseDate = document.getElementById('edit_case_date').value;
            var involvesStudent = document.getElementById('edit_involves_student') ? document.getElementById('edit_involves_student').checked : false;
            var reportedStudentId = document.getElementById('edit_reported_student_id') ? document.getElementById('edit_reported_student_id').value.trim() : '';
            
            viewEditMsg.innerHTML = '';
            if (!caseTypeId || !desc) {
                viewEditMsg.innerHTML = '<span style="color:red;">All fields are required.</span>';
                return;
            }
            
            if (involvesStudent && !reportedStudentId) {
                viewEditMsg.innerHTML = '<span style="color:red;">Please select a reported student.</span>';
                return;
            }
            
            saveEditBtn.disabled = true;
            saveEditBtn.querySelector('.btn-text').style.display = 'none';
            saveEditBtn.querySelector('.btn-spinner').style.display = 'inline-block';
            
            // Use FormData to handle file upload
            var formData = new FormData();
            formData.append('case_id', caseId);
            formData.append('case_type_id', caseTypeId);
            formData.append('description', desc);
            formData.append('case_date', caseDate);
            formData.append('involves_student', involvesStudent ? 'true' : 'false');
            
            if (involvesStudent && reportedStudentId) {
                formData.append('reported_student_id', reportedStudentId);
            }
            
            // Add evidence file if present
            var evidenceFile = document.getElementById('edit_add_evidence');
            if (evidenceFile && evidenceFile.files.length > 0) {
                formData.append('case_evidence', evidenceFile.files[0]);
            }
            
            fetch('../operations/edit_report.php', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    viewEditMsg.innerHTML = '<span style="color:green;">Report updated successfully.</span>';
                    showNotification('Report updated', 'success');
                    setTimeout(() => {
                        viewEditModal.classList.remove('active');
                        viewEditForm.reset();
                        viewEditMsg.innerHTML = '';
                        location.reload();
                    }, 1000);
                } else {
                    viewEditMsg.innerHTML = '<span style="color:red;">' + (data.message || 'Could not update report') + '</span>';
                }
            })
            .catch(err => {
                viewEditMsg.innerHTML = '<span style="color:red;">Network error. Please try again.</span>';
                console.error('Error editing report:', err);
            })
            .finally(() => {
                saveEditBtn.disabled = false;
                saveEditBtn.querySelector('.btn-text').style.display = 'inline';
                saveEditBtn.querySelector('.btn-spinner').style.display = 'none';
            });
        });
    }
});