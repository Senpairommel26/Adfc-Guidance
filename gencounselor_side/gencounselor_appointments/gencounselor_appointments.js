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

    const calendarPanel = document.querySelector('.calendar-panel');
    const calendarGrid = calendarPanel ? calendarPanel.querySelector('.calendar-grid') : null;
    const calendarTitle = document.getElementById('calendar-title');
    const calendarApptCount = document.getElementById('calendar-appointments-count');
    const weekRangeLabel = document.getElementById('week-range-label');
    const weekPrevBtn = document.getElementById('week-prev-btn');
    const weekNextBtn = document.getElementById('week-next-btn');

    // Appointment Details Modal Logic
    const detailsModal = document.getElementById('appointment-details-modal');
    const detailsModalClose = detailsModal ? detailsModal.querySelector('.modal-close') : null;
    const detailsModalCloseBtn = detailsModal ? detailsModal.querySelector('.modal-close-btn') : null;
    const modalLoading = document.getElementById('modal-loading');
    const modalContent = document.getElementById('modal-details-content');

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

    window.gcViewAppointment = function(id) {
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

    window.gcToggleAvailability = function() {
        fetch('operators/toggle_availability.php', {
            method: 'POST'
        })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (!data || !data.success) {
                    alert((data && data.message) || 'Failed to toggle availability.');
                    return;
                }

                var available = !!data.available;
                var statusText = available
                    ? 'You are now marked as AVAILABLE for appointments.'
                    : 'You are now marked as UNAVAILABLE for appointments.';

                alert(statusText);

                if (toggleAvailabilityBtn) {
                    toggleAvailabilityBtn.innerHTML = available
                        ? '<i class="fas fa-toggle-on"></i> Toggle Availability'
                        : '<i class="fas fa-toggle-off"></i> Toggle Availability';
                }
            })
            .catch(function () {
                alert('An error occurred while toggling availability.');
            });
    }

    window.gcOpenNewAppointmentModal = function() {
        // For now, just focus the quick booking form
        const studentSelect = document.getElementById('student-select');
        if (studentSelect) {
            studentSelect.scrollIntoView({ behavior: 'smooth', block: 'center' });
            studentSelect.focus();
        }
    };

    window.gcUpdateAppointmentStatus = function(id, status) {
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
                    if (typeof gcLoadPendingRequests === 'function') {
                        gcLoadPendingRequests();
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

    function formatTimeLabel(slot) {
        if (!slot) return '';
        const parts = slot.split(':');
        let hour = parseInt(parts[0], 10);
        const minutes = parts.length > 1 ? parseInt(parts[1], 10) : 0;
        const ampm = hour >= 12 ? 'PM' : 'AM';
        if (hour === 0) {
            hour = 12;
        } else if (hour > 12) {
            hour -= 12;
        }
        const mm = String(isNaN(minutes) ? 0 : minutes).padStart(2, '0');
        return hour + ':' + mm + ' ' + ampm;
    }

    function gcRenderCalendar(data) {
        if (!calendarPanel || !calendarGrid) {
            return;
        }

        if (!data || !data.success) {
            alert((data && data.message) || 'Failed to load calendar data.');
            return;
        }

        calendarPanel.setAttribute('data-week-start', data.week_start || '');

        try {
            if (data.week_start && window.history && window.history.replaceState) {
                var url = new URL(window.location.href);
                url.searchParams.set('week_start', data.week_start);
                window.history.replaceState({}, '', url.toString());
            }
        } catch (e) {
            // Ignore URL/history errors in older browsers
        }

        if (calendarTitle && data.month_label) {
            calendarTitle.textContent = data.month_label + ' - Weekly View';
        }
        if (weekRangeLabel && data.range_label) {
            weekRangeLabel.textContent = data.range_label;
        }
        if (calendarApptCount) {
            const count = data.appointment_count || 0;
            calendarApptCount.textContent = count + ' appointments';
        }

        while (calendarGrid.firstChild) {
            calendarGrid.removeChild(calendarGrid.firstChild);
        }

        const makeCell = function (className, text) {
            const div = document.createElement('div');
            div.className = className;
            if (typeof text === 'string') {
                div.textContent = text;
            }
            return div;
        };

        calendarGrid.appendChild(makeCell('calendar-header-cell', 'Time'));

        (data.week_days || []).forEach(function (day) {
            const headerClass = day.is_today ? 'calendar-header-cell active-day' : 'calendar-header-cell';
            calendarGrid.appendChild(makeCell(headerClass, day.label || ''));
        });

        const calendarData = data.calendar || {};

        (data.time_slots || []).forEach(function (slot) {
            calendarGrid.appendChild(makeCell('time-cell', formatTimeLabel(slot)));

            (data.week_days || []).forEach(function (day) {
                const dayKey = day.date;
                const slotKey = slot;
                const cellAppointments =
                    (calendarData[dayKey] && calendarData[dayKey][slotKey]) || [];

                const dayCell = makeCell('day-cell');

                cellAppointments.forEach(function (appt) {
                    const apptType = (appt.appointment_type || '').toLowerCase();
                    let slotClass = 'academic-slot';

                    if (apptType.indexOf('behavior') !== -1) {
                        slotClass = 'behavioral-slot';
                    } else if (apptType.indexOf('emotion') !== -1) {
                        slotClass = 'emotional-slot';
                    } else if (apptType.indexOf('admin') !== -1) {
                        slotClass = 'administrative-slot';
                    }

                    const slotDiv = makeCell('appointment-slot ' + slotClass);
                    const name = ((appt.FName || '') + ' ' + (appt.LName || '')).trim() || 'Student';
                    const strongEl = document.createElement('strong');
                    strongEl.textContent = name;
                    slotDiv.appendChild(strongEl);

                    const typeSpan = document.createElement('span');
                    typeSpan.textContent = appt.appointment_type || 'Session';
                    slotDiv.appendChild(typeSpan);

                    const apptId = appt.appointment_id;
                    if (apptId) {
                        slotDiv.addEventListener('click', function () {
                            gcViewAppointment(apptId);
                        });
                    }

                    dayCell.appendChild(slotDiv);
                });

                calendarGrid.appendChild(dayCell);
            });
        });
    }

    function gcLoadWeek(direction) {
        if (!calendarPanel) return;

        const weekStart = calendarPanel.getAttribute('data-week-start') || '';
        const params = new URLSearchParams();
        if (weekStart) {
            params.append('week_start', weekStart);
        }
        if (direction) {
            params.append('direction', direction);
        }

        const url = 'operators/get_calendar_data.php' + (params.toString() ? ('?' + params.toString()) : '');

        fetch(url)
            .then(function (res) { return res.json(); })
            .then(function (data) {
                gcRenderCalendar(data);
            })
            .catch(function () {
                alert('Failed to load calendar data.');
            });
    }

    if (newAppointmentBtn) {
        newAppointmentBtn.addEventListener('click', gcOpenNewAppointmentModal);
    }

    if (toggleAvailabilityBtn) {
        toggleAvailabilityBtn.addEventListener('click', gcToggleAvailability);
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

    if (weekPrevBtn) {
        weekPrevBtn.addEventListener('click', function () {
            gcLoadWeek('prev');
        });
    }

    if (weekNextBtn) {
        weekNextBtn.addEventListener('click', function () {
            gcLoadWeek('next');
        });
    }

    // Pending Requests Functionality
    const gcPendingRefreshBtn = document.getElementById('gc-refresh-pending-btn');
    
    async function gcLoadPendingRequests() {
        try {
            const response = await fetch('operators/get_pending_requests.php');
            const data = await response.json();
            
            if (data.success) {
                gcDisplayPendingRequests(data.requests);
            } else {
                console.error('Failed to load pending requests:', data.message);
            }
        } catch (error) {
            console.error('Error loading pending requests:', error);
        }
    }
    
    function gcDisplayPendingRequests(requests) {
        const container = document.getElementById('gc-pending-requests-list');
        const countBadge = document.getElementById('gc-pending-count');
        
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
                    <button class="action-btn primary-btn small-btn" type="button" onclick="gcUpdateAppointmentStatus('${req.appointment_id}', 'Accepted')" style="width: 100%;">
                        <i class="fas fa-check"></i> Accept
                    </button>
                    <button class="action-btn secondary-btn small-btn" type="button" onclick="gcUpdateAppointmentStatus('${req.appointment_id}', 'Rejected')" style="width: 100%;">
                        <i class="fas fa-ban"></i> Decline
                    </button>
                    <button class="action-btn secondary-btn small-btn" type="button" onclick="gcViewAppointment('${req.appointment_id}')" style="width: 100%;">
                        <i class="fas fa-eye"></i> View Details
                    </button>
                </div>
            `;
            container.appendChild(item);
        });
    }
    
    if (gcPendingRefreshBtn) {
        gcPendingRefreshBtn.addEventListener('click', gcLoadPendingRequests);
    }
    
    // Load pending requests on page load
    gcLoadPendingRequests();
});
