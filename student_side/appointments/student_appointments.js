let currentView = 'upcoming';

function showNotification(message, type = 'info') {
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
            .notification-info { border-left-color: #17a2b8; }
            .notification-content { display: flex; align-items: center; gap: 10px; flex: 1; }
            .notification-close { background: none; border: none; cursor: pointer; padding: 5px; color: #666; }
            .notification-close:hover { color: #000; }
            @keyframes slideIn { from { transform: translateX(100%); } to { transform: translateX(0); } }
        `;
        document.head.appendChild(styles);
    }
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.opacity = '0';
        notification.style.transition = 'opacity 0.3s ease';
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

document.addEventListener('DOMContentLoaded', function() {
    loadAppointments('upcoming');

    document.querySelectorAll('.view-toggle').forEach(toggle => {
        toggle.addEventListener('click', function() {
            const view = this.dataset.view;
            switchView(view);
        });
    });

    document.querySelectorAll('.close-modal').forEach(btn => {
        btn.addEventListener('click', function() {
            // Determine which modal to close based on parent
            const modal = btn.closest('.modal-overlay');
            if (modal.id === 'schedule-modal') {
                hideScheduleModal();
            } else if (modal.id === 'edit-modal') {
                hideEditModal();
            }
        });
    });
    
    document.getElementById('schedule-modal').addEventListener('click', function(e) {
        if (e.target === this) {
            hideScheduleModal();
        }
    });

    document.getElementById('edit-modal').addEventListener('click', function(e) {
        if (e.target === this) {
            hideEditModal();
        }
    });
    document.getElementById('preferred-date').min = new Date().toISOString().split('T')[0];
});

function switchView(view) {
    currentView = view;

    document.querySelectorAll('.view-toggle').forEach(toggle => {
        toggle.classList.toggle('active', toggle.dataset.view === view);
    });
    
    loadAppointments(view);
}

async function loadAppointments(view) {
    const container = document.getElementById('appointments-container');

    container.innerHTML = `
        <div class="empty-appointments">
            <i class="fas fa-spinner fa-spin"></i>
            <p>Loading appointments...</p>
        </div>
    `;
    
    try {
        const response = await fetch(`../operations/get_student_appointments.php?type=${view}`);
        const result = await response.json();
        
        console.log('Appointments response:', result);
        if (result.debug) {
            console.log('Debug info:', result.debug);
        }
        
        if (result.success) {
            displayAppointments(result.appointments, view);
        } else {
            throw new Error(result.message);
        }
    } catch (error) {
        console.error('Error loading appointments:', error);
        container.innerHTML = `
            <div class="empty-appointments">
                <i class="fas fa-exclamation-triangle"></i>
                <h3>Error Loading Appointments</h3>
                <p>${error.message}</p>
                <button class="action-btn" onclick="loadAppointments('${view}')">Try Again</button>
            </div>
        `;
    }
}

function displayAppointments(appointments, view) {
    const container = document.getElementById('appointments-container');
    
    if (appointments.length === 0) {
        let message, icon;
        switch (view) {
            case 'upcoming':
                message = 'No upcoming appointments scheduled';
                icon = 'calendar-plus';
                break;
            case 'past':
                message = 'No past appointments found';
                icon = 'history';
                break;
            case 'cancelled':
                message = 'No cancelled appointments';
                icon = 'calendar-times';
                break;
        }
        
        container.innerHTML = `
            <div class="empty-appointments">
                <i class="fas fa-${icon}"></i>
                <h3>${message}</h3>
                ${view === 'upcoming' ? '<button class="action-btn" onclick="showScheduleModal()">Schedule Your First Appointment</button>' : ''}
            </div>
        `;
        return;
    }
    
    container.innerHTML = appointments.map(appointment => {
        const isStudentCreated = appointment.created_by_role === 'Student';
        const rawStatus = (appointment.status || '').toString();
        const statusLower = rawStatus.toLowerCase();
        const isUpcoming = view === 'upcoming' && statusLower !== 'cancelled' && statusLower !== 'rejected';

        let statusLabel = rawStatus;
        let statusDescription = '';
        const needsStudentConfirmation = statusLower === 'scheduled' && !isStudentCreated;

        if (statusLower === 'scheduled' && isStudentCreated) {
            // Student-created appointment waiting for counselor approval
            statusLabel = 'Pending Approval';
            statusDescription = 'Waiting for counselor to accept.';
        } else if (statusLower === 'scheduled') {
            // Counselor-created appointment, needs student confirmation
            statusLabel = 'Pending Confirmation';
            statusDescription = 'Please confirm if you can attend this appointment.';
        } else if (statusLower === 'confirmed') {
            statusLabel = 'Confirmed';
            statusDescription = 'Both parties have confirmed this appointment.';
        } else if (statusLower === 'accepted') {
            statusLabel = 'Accepted';
            statusDescription = 'Your counselor has accepted this appointment.';
        } else if (statusLower === 'rejected') {
            statusLabel = 'Rejected';
            statusDescription = 'This request was rejected. See notes for the reason.';
        } else if (statusLower === 'declined') {
            statusLabel = 'Declined';
            statusDescription = 'You declined this appointment.';
        } else if (statusLower === 'cancelled') {
            statusLabel = 'Cancelled';
        }
        
        return `
        <div class="appointment-card" data-appointment-id="${appointment.appointment_id}" data-appointment-data='${JSON.stringify(appointment)}'>
            <div class="appointment-header">
                <div class="appointment-info">
                    <div class="appointment-type">${appointment.appointment_type}</div>
                    <div class="appointment-date">
                        <i class="fas fa-calendar"></i>
                        ${formatAppointmentDate(appointment.appointment_date)}
                    </div>
                </div>
                <div class="appointment-actions">
                    <span class="status-badge status-${statusLower}">
                        ${statusLabel}
                    </span>
                    ${statusDescription ? `
                    <span class="status-help-text">${statusDescription}</span>
                    ` : ''}
                    ${needsStudentConfirmation ? `
                    <button class="action-btn small-btn success confirm-btn" title="Confirm Appointment">
                        <i class="fas fa-check"></i> Confirm
                    </button>
                    <button class="action-btn small-btn danger decline-btn" title="Decline Appointment">
                        <i class="fas fa-times"></i> Decline
                    </button>
                    ` : ''}
                    ${isUpcoming && isStudentCreated && !needsStudentConfirmation ? `
                    <button class="action-btn small-btn primary edit-btn">
                        <i class="fas fa-edit"></i> Edit
                    </button>
                    ` : ''}
                    ${isUpcoming && statusLower !== 'declined' ? `
                    <button class="action-btn small-btn danger cancel-btn">
                        <i class="fas fa-ban"></i> Cancel
                    </button>
                    ` : ''}
                </div>
            </div>
            
            <div class="appointment-details">
                <div class="detail-item">
                    <span class="detail-label">Duration</span>
                    <span class="detail-value">${appointment.duration_minutes} minutes</span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Location</span>
                    <span class="detail-value">${appointment.location}</span>
                </div>
                ${appointment.counselor_name ? `
                <div class="detail-item">
                    <span class="detail-label">Counselor</span>
                    <span class="detail-value">${appointment.counselor_name} (${appointment.counselor_role})</span>
                </div>
                ` : ''}
                <div class="detail-item">
                    <span class="detail-label">Scheduled by</span>
                    <span class="detail-value appointment-creator">
                        <i class="fas fa-${appointment.created_by_role === 'Student' ? 'user' : 'user-tie'}"></i>
                        ${appointment.created_by_name} (${appointment.created_by_role})
                    </span>
                </div>
            </div>
            
            ${appointment.notes ? `
            <div class="appointment-notes">
                <div class="notes-label">Notes:</div>
                <div class="notes-content">${appointment.notes}</div>
            </div>
            ` : ''}
        </div>
    `;
    }).join('');

    container.querySelectorAll('.edit-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const card = this.closest('.appointment-card');
            const appointmentData = JSON.parse(card.dataset.appointmentData);
            showEditModal(appointmentData.appointment_id, appointmentData);
        });
    });
    
    container.querySelectorAll('.cancel-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const card = this.closest('.appointment-card');
            const appointmentId = card.dataset.appointmentId;
            cancelAppointment(appointmentId);
        });
    });

    container.querySelectorAll('.confirm-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const card = this.closest('.appointment-card');
            const appointmentId = card.dataset.appointmentId;
            confirmAppointment(appointmentId);
        });
    });

    container.querySelectorAll('.decline-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const card = this.closest('.appointment-card');
            const appointmentId = card.dataset.appointmentId;
            declineAppointment(appointmentId);
        });
    });
}

function formatAppointmentDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', { 
        weekday: 'long',
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: 'numeric',
        minute: '2-digit'
    });
}

function showScheduleModal() {
    document.getElementById('schedule-modal').classList.add('active');
    document.getElementById('schedule-form').reset();
}

function hideScheduleModal() {
    const modal = document.getElementById('schedule-modal');
    if (modal) {
        modal.classList.remove('active');
    }
}

function showEditModal(appointmentId, appointmentData) {
    document.getElementById('edit-appointment-id').value = appointmentId;
    document.getElementById('edit-appointment-type').value = appointmentData.appointment_type;
    document.getElementById('edit-preferred-date').value = appointmentData.appointment_date.split(' ')[0];
    document.getElementById('edit-preferred-time').value = appointmentData.appointment_date.split(' ')[1].substring(0, 5);
    document.getElementById('edit-duration').value = appointmentData.duration_minutes;
    document.getElementById('edit-location').value = appointmentData.location;
    document.getElementById('edit-concern').value = appointmentData.notes;
    
    document.getElementById('edit-modal').classList.add('active');
}

function hideEditModal() {
    const modal = document.getElementById('edit-modal');
    if (modal) {
        modal.classList.remove('active');
    }
}

async function scheduleAppointment() {
    const form = document.getElementById('schedule-form');
    if (!form) {
        showNotification('Form not found', 'error');
        return;
    }

    const formData = new FormData(form);

    const payload = {
        appointment_type: formData.get('appointment_type'),
        preferred_date: formData.get('preferred_date'),
        preferred_time: formData.get('preferred_time'),
        duration: formData.get('duration'),
        location: formData.get('location'),
        concern: formData.get('concern'),
        urgency: formData.get('urgency'),
    };

    if (!payload.appointment_type || !payload.preferred_date || !payload.preferred_time || !payload.duration || !payload.concern) {
        showNotification('Please fill in all required fields.', 'error');
        return;
    }

    try {
        console.log('Scheduling appointment with payload:', payload);
        
        const response = await fetch('../operations/create_appointment.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(payload),
        });

        const result = await response.json();
        
        console.log('Response from server:', result);

        if (result.success) {
            showNotification(result.message || 'Appointment scheduled successfully.', 'success');
            hideScheduleModal();
            loadAppointments('upcoming');
            switchView('upcoming');
        } else {
            showNotification(result.message || 'Failed to schedule appointment.', 'error');
        }
    } catch (error) {
        console.error('Error scheduling appointment:', error);
        showNotification('Failed to schedule appointment. Please try again: ' + error.message, 'error');
    }
}

async function updateAppointment() {
    const appointmentId = document.getElementById('edit-appointment-id').value;
    const form = document.getElementById('edit-form');
    
    if (!form || !appointmentId) {
        showNotification('Form not found', 'error');
        return;
    }

    const formData = new FormData(form);

    const payload = {
        appointment_id: appointmentId,
        appointment_type: formData.get('appointment_type'),
        preferred_date: formData.get('preferred_date'),
        preferred_time: formData.get('preferred_time'),
        duration: formData.get('duration'),
        location: formData.get('location'),
        concern: formData.get('concern'),
    };

    if (!payload.appointment_type || !payload.preferred_date || !payload.preferred_time || !payload.duration || !payload.concern) {
        showNotification('Please fill in all required fields.', 'error');
        return;
    }

    try {
        console.log('Updating appointment with payload:', payload);
        
        const response = await fetch('../operations/update_appointment.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(payload),
        });

        const result = await response.json();
        
        console.log('Response from server:', result);

        if (result.success) {
            showNotification(result.message || 'Appointment updated successfully.', 'success');
            hideEditModal();
            loadAppointments(currentView);
        } else {
            showNotification(result.message || 'Failed to update appointment.', 'error');
        }
    } catch (error) {
        console.error('Error updating appointment:', error);
        showNotification('Failed to update appointment. Please try again: ' + error.message, 'error');
    }
}

async function cancelAppointment(appointmentId) {
    if (!appointmentId) return;

    const confirmCancel = confirm('Are you sure you want to cancel this appointment?');
    if (!confirmCancel) return;

    try {
        const response = await fetch('../operations/cancel_appointment.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ appointment_id: appointmentId }),
        });

        const result = await response.json();

        if (result.success) {
            showNotification(result.message || 'Appointment cancelled successfully.', 'success');
            loadAppointments(currentView);
        } else {
            showNotification(result.message || 'Failed to cancel appointment.', 'error');
        }
    } catch (error) {
        console.error('Error cancelling appointment:', error);
        showNotification('Failed to cancel appointment. Please try again.', 'error');
    }
}

async function confirmAppointment(appointmentId) {
    if (!appointmentId) return;

    if (!confirm('Do you confirm you can attend this appointment?')) return;

    try {
        const response = await fetch('../operations/confirm_appointment.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ appointment_id: appointmentId }),
        });

        const result = await response.json();

        if (result.success) {
            showNotification(result.message || 'Appointment confirmed successfully.', 'success');
            loadAppointments(currentView);
        } else {
            showNotification(result.message || 'Failed to confirm appointment.', 'error');
        }
    } catch (error) {
        console.error('Error confirming appointment:', error);
        showNotification('Failed to confirm appointment. Please try again.', 'error');
    }
}

async function declineAppointment(appointmentId) {
    if (!appointmentId) return;

    const reason = prompt('Please provide a reason for declining (optional):');
    if (reason === null) return; // User clicked cancel

    try {
        const response = await fetch('../operations/decline_appointment.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ 
                appointment_id: appointmentId,
                reason: reason || ''
            }),
        });

        const result = await response.json();

        if (result.success) {
            showNotification(result.message || 'Appointment declined successfully.', 'success');
            loadAppointments(currentView);
        } else {
            showNotification(result.message || 'Failed to decline appointment.', 'error');
        }
    } catch (error) {
        console.error('Error declining appointment:', error);
        showNotification('Failed to decline appointment. Please try again.', 'error');
    }
}