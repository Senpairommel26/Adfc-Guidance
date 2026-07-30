document.addEventListener('DOMContentLoaded', function () {
    // Modal Logic
    const confirmModal = document.getElementById('confirmation-modal');
    const confirmTitle = document.getElementById('confirmation-title');
    const confirmMessage = document.getElementById('confirmation-message');
    const confirmYesBtn = document.getElementById('confirm-yes-btn');
    const confirmCancelBtn = document.getElementById('confirm-cancel-btn');
    const confirmCloseBtn = confirmModal ? confirmModal.querySelector('.modal-close') : null;
    
    let onConfirmAction = null;

    function showConfirmationModal(title, message, onConfirm, isDanger = false) {
        if (!confirmModal) {
            if (window.confirm(message)) {
                onConfirm();
            }
            return;
        }
        
        confirmTitle.textContent = title || 'Confirm Action';
        confirmMessage.textContent = message || 'Are you sure?';
        onConfirmAction = onConfirm;
        
        if (confirmYesBtn) {
            confirmYesBtn.className = isDanger ? 'action-btn danger' : 'action-btn primary';
        }

        confirmModal.style.display = 'flex';
    }

    function closeConfirmationModal() {
        if (confirmModal) confirmModal.style.display = 'none';
        onConfirmAction = null;
    }

    if (confirmModal) {
        if (confirmYesBtn) {
            confirmYesBtn.addEventListener('click', function() {
                if (onConfirmAction) onConfirmAction();
                closeConfirmationModal();
            });
        }
        
        if (confirmCancelBtn) {
            confirmCancelBtn.addEventListener('click', closeConfirmationModal);
        }
        
        if (confirmCloseBtn) {
            confirmCloseBtn.addEventListener('click', closeConfirmationModal);
        }
        
        window.addEventListener('click', function(e) {
            if (e.target === confirmModal) {
                closeConfirmationModal();
            }
        });
    }

    const newAppointmentBtn = document.getElementById('new-appointment-btn');
    const toggleAvailabilityBtn = document.getElementById('toggle-availability-btn');
    const bookingForm = document.getElementById('book-appointment-form');

    // Appointment Details Modal Logic
    const detailsModal = document.getElementById('appointment-details-modal');
    const detailsModalClose = detailsModal ? detailsModal.querySelector('.modal-close') : null;
    const detailsModalCloseBtn = detailsModal ? detailsModal.querySelector('.modal-close-btn') : null;
    const modalLoading = document.getElementById('modal-loading');
    const modalContent = document.getElementById('modal-details-content');

                // Calendar navigation (prev/next week) and view change handlers
                (function setupCalendarControls() {
                    const prevBtn = document.getElementById('prev-week-btn');
                    const nextBtn = document.getElementById('next-week-btn');
                    const viewSelect = document.getElementById('view-select');

                    function getQueryParam(name) {
                        const params = new URLSearchParams(window.location.search);
                        return params.has(name) ? params.get(name) : null;
                    }

                    function updateQuery(params) {
                        const url = new URL(window.location.href);
                        Object.keys(params).forEach(k => url.searchParams.set(k, params[k]));
                        window.location.href = url.toString();
                    }

                    const currentOffset = parseInt(getQueryParam('week_offset') || '0', 10);

                    if (prevBtn) prevBtn.addEventListener('click', function () {
                        updateQuery({ week_offset: currentOffset - 1 });
                    });

                    if (nextBtn) nextBtn.addEventListener('click', function () {
                        updateQuery({ week_offset: currentOffset + 1 });
                    });

                    if (viewSelect) {
                        viewSelect.addEventListener('change', function () {
                            const val = this.value || 'Week View';
                            // map to simple values
                            const map = { 'Week View': 'week', 'Month View': 'month', 'Day View': 'day' };
                            updateQuery({ view: map[val] || 'week' });
                        });
                    }
                })();

    function closeDetailsModal() {
        if (detailsModal) detailsModal.style.display = 'none';
    }

    if (detailsModal) {
        if (detailsModalClose) detailsModalClose.addEventListener('click', closeDetailsModal);
        if (detailsModalCloseBtn) detailsModalCloseBtn.addEventListener('click', closeDetailsModal);
        window.addEventListener('click', function(e) {
            if (e.target === detailsModal) closeDetailsModal();
        });
    }

    window.viewAppointment = function(id) {
        if (!id) return;
        
        if (!detailsModal) {
            console.error('Details modal not found');
            return;
        }

        // Show modal and loading state
        detailsModal.style.display = 'flex';
        modalLoading.style.display = 'block';
        modalContent.style.display = 'none';

        // Fetch details
        fetch('operators/get_appointment_details.php?id=' + encodeURIComponent(id))
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const d = data.data;
                    document.getElementById('modal-student-name').textContent = d.student_name || 'N/A';
                    document.getElementById('modal-school-id').textContent = d.school_id ? 'School ID: ' + d.school_id : '';
                    document.getElementById('modal-case-number').textContent = d.case_number || 'No case number';
                    document.getElementById('modal-case-id').textContent = d.case_id ? 'Case ID: ' + d.case_id : '';
                    document.getElementById('modal-date').textContent = d.date_label;
                    document.getElementById('modal-time').textContent = d.time_label;
                    document.getElementById('modal-type').textContent = d.type;
                    document.getElementById('modal-location').textContent = d.location || '';
                    
                    // Display status with badge styling
                    const statusElement = document.getElementById('modal-status');
                    const status = (d.status || 'N/A').toLowerCase();
                    const createdByRole = (d.created_by_role || '').toLowerCase();
                    
                    let statusClass = '';
                    let statusText = d.status || 'N/A';
                    let statusIcon = '';
                    
                    if (status === 'confirmed') {
                        statusClass = 'status-confirmed';
                        statusText = 'Confirmed by Student';
                        statusIcon = 'fa-check-circle';
                    } else if (status === 'declined') {
                        statusClass = 'status-declined';
                        statusText = 'Declined by Student';
                        statusIcon = 'fa-times-circle';
                    } else if (status === 'accepted') {
                        statusClass = 'status-accepted';
                        statusText = 'Accepted';
                        statusIcon = 'fa-check';
                    } else if (status === 'rejected') {
                        statusClass = 'status-rejected';
                        statusText = 'Rejected';
                        statusIcon = 'fa-ban';
                    } else if (status === 'cancelled') {
                        statusClass = 'status-cancelled';
                        statusText = 'Cancelled';
                        statusIcon = 'fa-times';
                    } else if (status === 'completed') {
                        statusClass = 'status-completed';
                        statusText = 'Completed';
                        statusIcon = 'fa-check-double';
                    } else if (status === 'scheduled' && createdByRole === 'student') {
                        statusClass = 'status-pending-approval';
                        statusText = 'Pending Approval';
                        statusIcon = 'fa-clock';
                    } else if (status === 'scheduled') {
                        statusClass = 'status-pending-confirmation';
                        statusText = 'Pending Student Confirmation';
                        statusIcon = 'fa-hourglass-half';
                    }
                    
                    if (statusClass && statusIcon) {
                        statusElement.innerHTML = `<span class="appointment-status-badge ${statusClass}" style="display: inline-flex; align-items: center; gap: 5px; padding: 6px 12px; border-radius: 12px; font-size: 0.9em;">
                            <i class="fas ${statusIcon}"></i>
                            ${statusText}
                        </span>`;
                    } else {
                        statusElement.textContent = statusText;
                    }

                    modalLoading.style.display = 'none';
                    modalContent.style.display = 'block';
                } else {
                    alert('Failed to load details: ' + data.message);
                    closeDetailsModal();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while loading details.');
                closeDetailsModal();
            });
    };

    window.toggleAvailability = function() {
        alert('Toggling availability status...');
        // Implement actual toggle logic if needed
    };

    window.openNewAppointmentModal = function() {
        // For now, just focus the quick booking form
        const studentSelect = document.getElementById('student-select');
        if (studentSelect) {
            studentSelect.scrollIntoView({ behavior: 'smooth', block: 'center' });
            studentSelect.focus();
        }
    };

    window.updateAppointmentStatus = function(id, status) {
        if (!id || !status) return;

        let message;
        let title = 'Update Status';
        let isDanger = false;

        if (status === 'Cancelled') {
            title = 'Cancel Appointment';
            message = 'Are you sure you want to cancel this appointment?';
            isDanger = true;
        } else if (status === 'Reschedule Requested') {
            title = 'Request Reschedule';
            message = 'Mark this appointment as needing reschedule?';
        } else if (status === 'Rejected') {
            title = 'Reject Appointment';
            message = 'This appointment request will be rejected. Do you want to continue?';
            isDanger = true;
        } else if (status === 'Accepted') {
            title = 'Accept Appointment';
            message = 'This appointment was scheduled by the student. Do you accept and confirm this session?';
        } else {
            message = 'Are you sure you want to update the appointment status?';
        }

        showConfirmationModal(title, message, function() {
            const formData = new FormData();
            formData.append('appointment_id', id);
            formData.append('new_status', status);

            if (status === 'Rejected') {
                const reason = window.prompt('Please enter a short reason for rejecting this appointment:');
                if (!reason) {
                    alert('Rejection cancelled. A reason is required.');
                    return;
                }
                formData.append('reason', reason);
            }

            fetch('operators/update_appointment_status.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data && data.success) {
                    alert(data.message || 'Status updated successfully.');
                    // Refresh pending requests before full page reload
                    if (typeof scLoadPendingRequests === 'function') {
                        scLoadPendingRequests();
                    }
                    window.location.reload();
                } else {
                    alert((data && data.message) || 'Failed to update status.');
                }
            })
            .catch(() => {
                alert('An error occurred while updating status.');
            });
        });
    };

    if (newAppointmentBtn) {
        newAppointmentBtn.addEventListener('click', window.openNewAppointmentModal);
    }

    if (toggleAvailabilityBtn) {
        toggleAvailabilityBtn.addEventListener('click', window.toggleAvailability);
    }

    if (bookingForm) {
        bookingForm.addEventListener('submit', function (e) {
            e.preventDefault();

            const selectEl = document.getElementById('student-select');
            const caseId   = selectEl ? selectEl.value : '';
            const date     = document.getElementById('meeting-date').value;
            const time     = document.getElementById('meeting-time').value;
            const type     = document.getElementById('appointment-type').value;
            const location = document.getElementById('location').value;
            const duration = document.getElementById('duration').value;

            if (!caseId) {
                alert('Please select a student/client.');
                return;
            }

            if (!date || !time) {
                alert('Please select a valid date and time.');
                return;
            }

            const formData = new FormData();
            formData.append('case_id', caseId);
            formData.append('appointment_date', date);
            formData.append('appointment_time', time);
            formData.append('appointment_type', type);
            formData.append('location', location);
            formData.append('duration', duration);

            fetch('operators/create_appointment.php', {
                method: 'POST',
                body: formData
            })
                .then(res => res.json())
                .then(data => {
                    if (data && data.success) {
                        alert(data.message || 'Appointment booked successfully.');
                        window.location.reload();
                    } else {
                        alert((data && data.message) || 'Failed to book appointment.');
                    }
                })
                .catch(() => {
                    alert('An error occurred while booking the appointment.');
                });
        });
    }

    // Pending Requests Functionality
    const scPendingRefreshBtn = document.getElementById('sc-refresh-pending-btn');
    
    async function scLoadPendingRequests() {
        try {
            const response = await fetch('operators/get_pending_requests.php');
            const data = await response.json();
            
            if (data.success) {
                scDisplayPendingRequests(data.requests);
            } else {
                console.error('Failed to load pending requests:', data.message);
            }
        } catch (error) {
            console.error('Error loading pending requests:', error);
        }
    }
    
    function scDisplayPendingRequests(requests) {
        const container = document.getElementById('sc-pending-requests-list');
        const countBadge = document.getElementById('sc-pending-count');
        
        if (countBadge) countBadge.textContent = requests.length;
        
        if (!container) return;

        if (requests.length === 0) {
            container.innerHTML = `
                <div class="empty-state" style="grid-column: 1 / -1;">
                    <i class="fas fa-check-circle"></i>
                    <p>No pending student requests</p>
                </div>
            `;
            return;
        }
        
        container.innerHTML = '';
        requests.forEach(req => {
            const date = new Date(req.appointment_date);
            const timeStr = date.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
            const dateStr = date.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' });
            const fullDate = date.toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });
            
            const item = document.createElement('div');
            item.className = 'appointment-item pending emotional-slot';
            item.style.cssText = 'border-left: 4px solid var(--warning); background: #fff8e6;';
            item.innerHTML = `
                <div class="appointment-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="appointment-details">
                    <h4 style="margin:0 0 5px 0; font-size:1em; color: var(--primary-dark);">${req.student_name || 'Student'}</h4>
                    <p style="margin:2px 0; font-size:0.9em; color: var(--text-medium);">
                        <i class="fas fa-calendar"></i> ${dateStr}
                    </p>
                    <p style="margin:2px 0; font-size:0.9em; color: var(--text-medium);">
                        <i class="fas fa-clock"></i> ${timeStr} (${req.duration_minutes || 30} min)
                    </p>
                    <p style="margin:2px 0; font-size:0.85em;">
                        <span class="case-id">${req.appointment_type || 'Session'}</span>
                    </p>
                    ${req.notes ? `<p style="margin:5px 0 0 0; font-size:0.85em; color: var(--text-light); font-style: italic;">"${req.notes}"</p>` : ''}
                    <p style="margin:5px 0 0 0; font-size:0.8em; color: var(--text-light);">
                        <i class="fas fa-user"></i> Requested by ${req.created_by_name || 'Student'}
                    </p>
                </div>
                <div class="appointment-actions" style="display: flex; flex-direction: column; gap: 8px; margin-top: 10px;">
                    <button class="action-btn primary-btn small-btn" type="button" onclick="updateAppointmentStatus('${req.appointment_id}', 'Accepted')" style="width: 100%;">
                        <i class="fas fa-check"></i> Accept
                    </button>
                    <button class="action-btn secondary-btn small-btn" type="button" onclick="updateAppointmentStatus('${req.appointment_id}', 'Rejected')" style="width: 100%;">
                        <i class="fas fa-ban"></i> Decline
                    </button>
                    <button class="action-btn secondary-btn small-btn" type="button" onclick="viewAppointment('${req.appointment_id}')" style="width: 100%;">
                        <i class="fas fa-eye"></i> View Details
                    </button>
                </div>
            `;
            container.appendChild(item);
        });
    }
    
    if (scPendingRefreshBtn) {
        scPendingRefreshBtn.addEventListener('click', scLoadPendingRequests);
    }
    
    // Load pending requests on page load
    scLoadPendingRequests();
});
