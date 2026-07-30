document.addEventListener('DOMContentLoaded', function() {
    // Student Reports functionality
    const reportSearch = document.getElementById('report-search');
    const viewReportBtns = document.querySelectorAll('.view-report-btn');
    const evaluateReportBtns = document.querySelectorAll('.evaluate-report-btn');
    const evaluateReportModal = document.getElementById('evaluate-report-modal');
    const viewReportModal = document.getElementById('view-report-modal');
    const submitReportEvaluationBtn = document.getElementById('submit-report-evaluation');
    const rejectReportBtn = document.getElementById('reject-report');
    const evaluateFromViewBtn = document.getElementById('evaluate-from-view');

    // Search functionality for student reports
    if (reportSearch) {
        reportSearch.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const reportItems = document.querySelectorAll('#student-reports-list .case-item');

            reportItems.forEach(item => {
                const studentName = item.querySelector('.student-info strong').textContent.toLowerCase();
                const studentId = item.querySelector('.student-id') ? item.querySelector('.student-id').textContent.toLowerCase() : '';

                if (studentName.includes(searchTerm) || studentId.includes(searchTerm)) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        });
    }

    // View report button functionality
    viewReportBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const caseId = this.getAttribute('data-id');
            viewStudentReport(caseId);
        });
    });

    // Evaluate report button functionality
    evaluateReportBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const caseId = this.getAttribute('data-id');
            openEvaluateReportModal(caseId);
        });
    });

    // Evaluate from view modal
    if (evaluateFromViewBtn) {
        evaluateFromViewBtn.addEventListener('click', function() {
            const caseId = this.getAttribute('data-id');
            viewReportModal.style.display = 'none';
            openEvaluateReportModal(caseId);
        });
    }

    // Submit report evaluation
    if (submitReportEvaluationBtn) {
        submitReportEvaluationBtn.addEventListener('click', function(e) {
            e.preventDefault();
            submitReportEvaluation();
        });
    }

    // Reject report
    if (rejectReportBtn) {
        rejectReportBtn.addEventListener('click', function() {
            rejectStudentReport();
        });
    }

    // Close evaluate report modal
    if (evaluateReportModal) {
        evaluateReportModal.addEventListener('click', function(e) {
            if (e.target === evaluateReportModal || e.target.classList.contains('close-modal')) {
                evaluateReportModal.style.display = 'none';
                document.getElementById('evaluate-report-form').reset();
                document.getElementById('eval-report-details').innerHTML = '';
            }
        });
    }

    // Close view report modal
    if (viewReportModal) {
        viewReportModal.addEventListener('click', function(e) {
            if (e.target === viewReportModal || e.target.classList.contains('close-modal')) {
                viewReportModal.style.display = 'none';
                document.getElementById('report-details').innerHTML = '';
                evaluateFromViewBtn.style.display = 'none';
            }
        });
    }
});

// Student Reports functions
async function viewStudentReport(caseId) {
    try {
        const response = await fetch(`operations/get_case_details.php?id=${caseId}`);
        const data = await response.json();

        if (!data.success) {
            showNotification('Error loading report details: ' + data.message, 'error');
            return;
        }

        const report = data.data;
        const detailsDiv = document.getElementById('report-details');
        
        let reportedStudentHtml = '';
        if (report.reported_student) {
            reportedStudentHtml = `
                <div class="detail-row" style="background: #fff3cd; padding: 10px; border-radius: 4px; margin-top: 10px;">
                    <strong style="color: #856404;">⚠️ Involves Another Student:</strong>
                    <div style="margin-top: 5px; padding-left: 10px;">
                        <div><strong>Name:</strong> ${report.reported_student.name}</div>
                        <div><strong>Student ID:</strong> ${report.reported_student.student_id}</div>
                        <div><strong>Course:</strong> ${report.reported_student.course}</div>
                        <div><strong>Year Level:</strong> ${report.reported_student.year_level}</div>
                    </div>
                </div>
            `;
        }
        
        detailsDiv.innerHTML = `
            <div class="detail-row">
                <strong>Student:</strong> ${report.student_name || 'N/A'}
            </div>
            <div class="detail-row">
                <strong>Student ID:</strong> ${report.SchoolID || 'N/A'}
            </div>
            <div class="detail-row">
                <strong>Year/Program:</strong> ${report.YearLevel || 'N/A'} / ${report.Program || 'N/A'}
            </div>
            <div class="detail-row">
                <strong>Contact:</strong> ${report.StudentPhone || 'N/A'}
            </div>
            <div class="detail-row">
                <strong>Report Date:</strong> ${report.case_opened_date ? new Date(report.case_opened_date).toLocaleDateString() : 'N/A'}
            </div>
            <div class="detail-row">
                <strong>Type:</strong> ${report.type_name || 'Not specified'}
            </div>
            <div class="detail-row">
                <strong>Description:</strong>
                <div class="report-description">${report.description || 'No description provided'}</div>
            </div>
            ${report.presenting_issue ? `
            <div class="detail-row">
                <strong>Additional Notes:</strong>
                <div class="report-description">${report.presenting_issue}</div>
            </div>
            ` : ''}
            ${reportedStudentHtml}
        `;

        // Set up evaluate button
        const evaluateBtn = document.getElementById('evaluate-from-view');
        evaluateBtn.setAttribute('data-id', caseId);
        evaluateBtn.style.display = 'inline-block';

        document.getElementById('view-report-modal').style.display = 'block';

    } catch (error) {
        console.error('Error viewing report:', error);
        showNotification('Error loading report details', 'error');
    }
}

async function openEvaluateReportModal(caseId) {
    try {
        // Load report details
        const response = await fetch(`operations/get_case_details.php?id=${caseId}`);
        const data = await response.json();

        if (!data.success) {
            showNotification('Error loading report: ' + data.message, 'error');
            return;
        }

        const report = data.data;
        const detailsDiv = document.getElementById('eval-report-details');
        
        let reportedStudentHtml = '';
        if (report.reported_student) {
            reportedStudentHtml = `
                <div class="detail-row" style="background: #fff3cd; padding: 10px; border-radius: 4px; margin-top: 10px;">
                    <strong style="color: #856404;">⚠️ Involves Another Student:</strong>
                    <div style="margin-top: 5px; padding-left: 10px;">
                        <div><strong>Name:</strong> ${report.reported_student.name}</div>
                        <div><strong>Student ID:</strong> ${report.reported_student.student_id}</div>
                        <div><strong>Course:</strong> ${report.reported_student.course}</div>
                        <div><strong>Year Level:</strong> ${report.reported_student.year_level}</div>
                    </div>
                </div>
            `;
        }
        
        detailsDiv.innerHTML = `
            <div class="detail-row">
                <strong>Student:</strong> ${report.student_name || 'N/A'}
            </div>
            <div class="detail-row">
                <strong>Student ID:</strong> ${report.SchoolID || 'N/A'}
            </div>
            <div class="detail-row">
                <strong>Year/Program:</strong> ${report.YearLevel || 'N/A'} / ${report.Program || 'N/A'}
            </div>
            <div class="detail-row">
                <strong>Contact:</strong> ${report.StudentPhone || ''}
            </div>
            <div class="detail-row">
                <strong>Report Date:</strong> ${report.case_opened_date ? new Date(report.case_opened_date).toLocaleDateString() : 'N/A'}
            </div>
            <div class="detail-row">
                <strong>Description:</strong>
                <div class="report-description">${report.description || 'No description provided'}</div>
            </div>
            ${reportedStudentHtml}
        `;

        // Populate form selects and inputs so admin doesn't need to re-enter values
        document.getElementById('report-case-id').value = caseId;
        try {
            const prioritySelect = document.getElementById('report-priority');
            if (prioritySelect && report.priority_id) prioritySelect.value = report.priority_id;

            const typeSelect = document.getElementById('report-type');
            if (typeSelect && report.case_type_id) typeSelect.value = report.case_type_id;

            const assignSelect = document.getElementById('report-assign-counselor');
            if (assignSelect && report.assigned_to) assignSelect.value = report.assigned_to;

            // evaluation field removed; nothing to clear

            // Student info
            const sid = document.getElementById('report-student-id'); if (sid) sid.value = report.SchoolID || '';
            const sname = document.getElementById('report-student-name'); if (sname) sname.value = report.student_name || '';
            const sYear = document.getElementById('report-year-level'); if (sYear) sYear.value = report.YearLevel || '';
            const sProgram = document.getElementById('report-program'); if (sProgram) sProgram.value = report.Program || '';
            const sContact = document.getElementById('report-contact-number'); if (sContact) sContact.value = report.StudentPhone || '';
            const gName = document.getElementById('report-guardian-name'); if (gName) gName.value = report.GuardianName || '';
            const gPhone = document.getElementById('report-guardian-phone'); if (gPhone) gPhone.value = report.GuardianPhone || '';

            // Case details
            const desc = document.getElementById('report-initial-complaint'); if (desc) desc.value = report.description || '';
            const notes = document.getElementById('report-additional-notes'); if (notes) notes.value = report.presenting_issue || '';
            const cdate = document.getElementById('report-case-date'); if (cdate && report.case_opened_date) cdate.value = report.case_opened_date;
        } catch (err) {
            console.warn('Could not prefill evaluate form selects:', err);
        }

        document.getElementById('evaluate-report-modal').style.display = 'block';

    } catch (error) {
        console.error('Error opening evaluate modal:', error);
        showNotification('Error loading report for evaluation', 'error');
    }
}

async function submitReportEvaluation() {
    const form = document.getElementById('evaluate-report-form');
    const formData = new FormData(form);
    const submitBtn = document.getElementById('submit-report-evaluation');
    const messageDiv = document.getElementById('report-message');

    // Clear previous messages
    messageDiv.innerHTML = '';

    // Validate form
    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }

    // Show loading state
    submitBtn.disabled = true;
    submitBtn.querySelector('.btn-text').style.display = 'none';
    submitBtn.querySelector('.btn-spinner').style.display = 'inline';

    try {
        const response = await fetch('operations/accept_case.php', {
            method: 'POST',
            body: formData
        });

        const raw = await response.text();
        console.log('accept_case raw response:', response.status, raw);

        let data = null;
        try { data = JSON.parse(raw); } catch (e) { /* not JSON */ }

        if (!response.ok) {
            // Non-200 from server
            messageDiv.innerHTML = `<div class="error-message">Server error: ${response.status}</div>`;
            if (raw) {
                const esc = raw.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                messageDiv.innerHTML += `<pre style="white-space:pre-wrap;margin-top:8px;max-height:200px;overflow:auto;background:#111;color:#fff;padding:8px;border-radius:4px;">${esc}</pre>`;
            }
        } else if (data && data.success) {
            showNotification('Case created successfully!', 'success');
            document.getElementById('evaluate-report-modal').style.display = 'none';
            form.reset();
            setTimeout(() => window.location.reload(), 1200);
        } else if (data) {
            // JSON returned but indicated failure
            let msg = data.message || 'An error occurred.';
            if (data.error) msg += ' — ' + data.error;
            messageDiv.innerHTML = `<div class="error-message">${msg}</div>`;
            console.warn('accept_case returned JSON error:', data);
        } else {
            // Not JSON and 200 OK
            messageDiv.innerHTML = '<div class="error-message">Unexpected server response.</div>';
            if (raw) {
                const esc = raw.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                messageDiv.innerHTML += `<pre style="white-space:pre-wrap;margin-top:8px;max-height:200px;overflow:auto;">${esc}</pre>`;
            }
        }

    } catch (error) {
        console.error('Error submitting evaluation:', error);
        messageDiv.innerHTML = '<div class="error-message">An error occurred while processing the evaluation.</div>';
    } finally {
        // Reset loading state
        submitBtn.disabled = false;
        submitBtn.querySelector('.btn-text').style.display = 'inline';
        submitBtn.querySelector('.btn-spinner').style.display = 'none';
    }
}

async function rejectStudentReport() {
    const caseId = document.getElementById('report-case-id').value;
    const messageDiv = document.getElementById('report-message');

    if (!confirm('Are you sure you want to reject this student report? This action cannot be undone.')) {
        return;
    }

    try {
        const form = new FormData();
        form.append('case_id', caseId);

        const response = await fetch('operations/delete_case.php', {
            method: 'POST',
            body: form
        });

        const data = await response.json();

        if (data.success) {
            showNotification('Report rejected successfully', 'success');
            document.getElementById('evaluate-report-modal').style.display = 'none';

            // Refresh the page to update the lists
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            messageDiv.innerHTML = `<div class="error-message">${data.message}</div>`;
        }

    } catch (error) {
        console.error('Error rejecting report:', error);
        messageDiv.innerHTML = '<div class="error-message">An error occurred while rejecting the report.</div>';
    }
}

// Notification function
function showNotification(message, type = 'info') {
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <div class="notification-content">
            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
            <span>${message}</span>
        </div>
        <button class="notification-close" onclick="this.parentElement.remove()">
            <i class="fas fa-times"></i>
        </button>
    `;

    // Add styles if not exists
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
            .notification-success { border-left-color: #28a745; }
            .notification-error { border-left-color: #dc3545; }
            .notification-info { border-left-color: #007bff; }
            .notification-warning { border-left-color: #ffc107; }
            .notification-content { display: flex; align-items: center; gap: 10px; flex: 1; }
            .notification-close { background: none; border: none; cursor: pointer; padding: 5px; }
            @keyframes slideIn { from { transform: translateX(100%); } to { transform: translateX(0); } }
        `;
        document.head.appendChild(styles);
    }

    document.body.appendChild(notification);

    // Auto remove after 5 seconds
    setTimeout(() => {
        if (notification.parentElement) {
            notification.remove();
        }
    }, 5000);
}