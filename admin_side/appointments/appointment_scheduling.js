document.addEventListener('DOMContentLoaded', function() {
    let currentDate = new Date();
    let currentMonth = currentDate.getMonth();
    let currentYear = currentDate.getFullYear();
    let selectedCounselor = 'all';
    let editingAppointmentId = null;
    
    // DOM Elements
    const calendarGrid = document.getElementById('calendar-grid');
    const currentMonthYear = document.getElementById('current-month-year');
    const prevMonthBtn = document.getElementById('prev-month-btn');
    const nextMonthBtn = document.getElementById('next-month-btn');
    const addApptBtn = document.getElementById('add-appt-btn');
    const newAppointmentModal = document.getElementById('new-appointment-modal');
    const cancelAppointmentBtn = document.getElementById('cancel-appointment');
    const clearAppointmentBtn = document.getElementById('clear-appointment');
    const submitAppointmentBtn = document.getElementById('submit-appointment');
    const closeModalBtns = document.querySelectorAll('.close-modal');
    const counselorAvailability = document.getElementById('counselor-availability');
    const saveSettingsBtn = document.getElementById('save-settings');
    const studentSelect = document.getElementById('student-select');
    const caseSelect = document.getElementById('case-select');
    const deleteConfirmationModal = document.getElementById('delete-confirmation-modal');
    const cancelDeleteBtn = document.getElementById('cancel-delete');
    const confirmDeleteBtn = document.getElementById('confirm-delete');
    const studentSearchInput = document.getElementById('student-id-search');
    const studentSearchDropdown = document.getElementById('student-search-dropdown');
    const counselorFilter = document.getElementById('counselor-filter');
    const statusGroup = document.getElementById('appointment-status-group');
    let studentSearchTimer = null;
    
    // Initialize
    loadCalendar(currentMonth, currentYear);
    loadTodaysAppointments();
    loadPendingRequests();
    
    // Event Listeners
    prevMonthBtn.addEventListener('click', () => changeMonth(-1));
    nextMonthBtn.addEventListener('click', () => changeMonth(1));
    addApptBtn.addEventListener('click', showNewAppointmentModal);
    cancelAppointmentBtn.addEventListener('click', () => hideModal(newAppointmentModal));
    
    if (clearAppointmentBtn) {
        clearAppointmentBtn.addEventListener('click', () => {
            const form = document.getElementById('new-appointment-form');
            if (form) {
                form.reset();
                editingAppointmentId = null;
                resetModalToCreateMode();
            }
        });
    }
    
    submitAppointmentBtn.addEventListener('click', createOrUpdateAppointment);
    
    const deleteAppointmentBtn = document.getElementById('delete-appointment');
    if (deleteAppointmentBtn) {
        deleteAppointmentBtn.addEventListener('click', function() {
            if (editingAppointmentId) {
                showDeleteConfirmation(editingAppointmentId);
            }
        });
    }
    
    if (cancelDeleteBtn) {
        cancelDeleteBtn.addEventListener('click', () => hideModal(deleteConfirmationModal));
    }
    
    if (confirmDeleteBtn) {
        confirmDeleteBtn.addEventListener('click', function() {
            const appointmentIdToDelete = editingAppointmentId;
            hideModal(deleteConfirmationModal);
            performDeleteAppointment(appointmentIdToDelete);
        });
    }
    
    studentSelect.addEventListener('change', loadStudentCases);
    if (studentSearchInput) {
        studentSearchInput.addEventListener('input', function(e) {
            const q = (e.target.value || '').trim();
            if (studentSearchTimer) clearTimeout(studentSearchTimer);
            if (q.length < 2) {
                studentSearchDropdown.style.display = 'none';
                return;
            }
            studentSearchTimer = setTimeout(() => {
                performStudentSearch(q);
            }, 250);
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', function(ev) {
            if (!studentSearchDropdown) return;
            if (ev.target === studentSearchInput || studentSearchDropdown.contains(ev.target)) return;
            studentSearchDropdown.style.display = 'none';
        });
    }

    if (counselorFilter) {
        counselorFilter.addEventListener('change', filterCalendarByCounselor);
    }
    
    closeModalBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            hideModal(this.closest('.modal-overlay'));
        });
    });
    
    // Close modals when clicking outside
    window.addEventListener('click', function(event) {
        if (event.target.classList.contains('modal-overlay')) {
            hideModal(event.target);
        }
    });
    
    // Calendar Functions
    function loadCalendar(month, year) {
        currentMonth = month;
        currentYear = year;
        
        // Update month/year display
        currentMonthYear.textContent = new Date(year, month).toLocaleDateString('en-US', {
            month: 'long',
            year: 'numeric'
        });
        
        // Clear calendar
        calendarGrid.innerHTML = '';
        
        // Add day labels
        const days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        days.forEach(day => {
            const dayLabel = document.createElement('div');
            dayLabel.className = 'day-label';
            dayLabel.textContent = day;
            calendarGrid.appendChild(dayLabel);
        });
        
        // Get first day of month and number of days
        const firstDay = new Date(year, month, 1).getDay();
        const daysInMonth = new Date(year, month + 1, 0).getDate();
        
        // Add empty cells for days before the first day of the month
        for (let i = 0; i < firstDay; i++) {
            const emptyCell = document.createElement('div');
            emptyCell.className = 'calendar-cell inactive';
            calendarGrid.appendChild(emptyCell);
        }
        
        // Add cells for each day of the month
        const today = new Date();
        for (let day = 1; day <= daysInMonth; day++) {
            const cell = document.createElement('div');
            cell.className = 'calendar-cell';
            
            const date = new Date(year, month, day);
            if (date.toDateString() === today.toDateString()) {
                cell.classList.add('today');
            }
            
            const dateNumber = document.createElement('div');
            dateNumber.className = 'date-number';
            dateNumber.textContent = day;
            cell.appendChild(dateNumber);
            
            const eventsContainer = document.createElement('div');
            eventsContainer.className = 'calendar-events';
            cell.appendChild(eventsContainer);
            
            cell.addEventListener('click', () => selectDate(day, month, year));
            calendarGrid.appendChild(cell);
        }
        
        // Load appointments for this month
        loadCalendarData(month, year);
    }
    
    async function loadCalendarData(month, year) {
        try {
            const response = await fetch(`operations/get_calendar_data.php?year=${year}&month=${month + 1}&counselor_id=${selectedCounselor}`);
            const data = await response.json();
            
            if (data.success) {
                displayCalendarEvents(data.calendar_data);
            } else {
                throw new Error(data.message);
            }
        } catch (error) {
            console.error('Error loading calendar data:', error);
            showNotification('Error loading calendar data', 'error');
        }
    }
    
    function displayCalendarEvents(calendarData) {
        const cells = document.querySelectorAll('.calendar-cell:not(.inactive)');
        
        cells.forEach(cell => {
            const dateNumber = cell.querySelector('.date-number');
            if (!dateNumber) return;
            
            const day = parseInt(dateNumber.textContent);
            const dateKey = `${currentYear}-${String(currentMonth + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
            const eventsContainer = cell.querySelector('.calendar-events');
            // Always clear previous events so counselor filter applies correctly
            eventsContainer.innerHTML = '';

            const events = calendarData[dateKey] || [];
            if (events.length) {
                // Show up to 3 events, then "more" indicator
                const eventsToShow = events.slice(0, 3);
                const remainingEvents = events.length - 3;

                eventsToShow.forEach(event => {
                    const eventElement = document.createElement('div');
                    eventElement.className = `calendar-event ${event.type}`;
                    if (event.status === 'Accepted') {
                        eventElement.classList.add('accepted');
                    }
                    const counselorLabel = event.counselor ? ` • ${event.counselor}` : '';
                    eventElement.textContent = `${event.time} - ${event.title}${counselorLabel}`;
                    eventElement.title = `${event.time} - ${event.title} (${event.duration}min with ${event.counselor || 'N/A'})`;
                    eventElement.setAttribute('data-id', event.id);
                    eventElement.addEventListener('click', (e) => {
                        e.stopPropagation();
                        viewAppointment(event.id);
                    });
                    eventsContainer.appendChild(eventElement);
                });

                if (remainingEvents > 0) {
                    const moreElement = document.createElement('div');
                    moreElement.className = 'calendar-event more';
                    moreElement.textContent = `+${remainingEvents} more`;
                    eventsContainer.appendChild(moreElement);
                }
            }
        });
    }
    
    function changeMonth(direction) {
        currentMonth += direction;
        
        if (currentMonth < 0) {
            currentMonth = 11;
            currentYear--;
        } else if (currentMonth > 11) {
            currentMonth = 0;
            currentYear++;
        }
        
        loadCalendar(currentMonth, currentYear);
    }
    
    function goToToday() {
        currentDate = new Date();
        currentMonth = currentDate.getMonth();
        currentYear = currentDate.getFullYear();
        loadCalendar(currentMonth, currentYear);
    }
    
    function selectDate(day, month, year) {
        const selectedDate = new Date(year, month, day);
        document.getElementById('appointment-date').value = selectedDate.toISOString().split('T')[0];
        showNewAppointmentModal();
    }
    
    function filterCalendarByCounselor() {
        selectedCounselor = this.value || 'all';
        loadCalendarData(currentMonth, currentYear);
        loadTodaysAppointments();
        loadPendingRequests();
    }
    
    // Appointment Functions
    async function loadTodaysAppointments() {
        try {
            const baseDate = new Date().toISOString().split('T')[0];
            const counselorParam = selectedCounselor && selectedCounselor !== 'all'
                ? `&counselor_id=${encodeURIComponent(selectedCounselor)}`
                : '';
            const response = await fetch('operations/read_appointments.php?start_date=' + baseDate + counselorParam);
            const data = await response.json();
            
            if (data.success) {
                // The server already loads today's appointments in PHP
                // This function is for dynamic updates
                updateAppointmentBadge(data.count);
            }
        } catch (error) {
            console.error('Error loading today\'s appointments:', error);
        }
    }
    
    function updateAppointmentBadge(count) {
        const badge = document.querySelector('.notification-badge');
        if (badge) {
            badge.textContent = count;
        }
        
        const sectionBadge = document.querySelector('.section-badge');
        if (sectionBadge) {
            sectionBadge.textContent = count;
        }
    }
    
    async function loadStudentCases() {
        const studentId = studentSelect.value;
        
        if (!studentId) {
            caseSelect.innerHTML = '<option value="">Select a case (optional)</option>';
            return;
        }
        
        try {
            const response = await fetch(`../case_management/operations/get_student_cases.php?student_id=${studentId}`);
            const data = await response.json();
            
            caseSelect.innerHTML = '<option value="">Select a case (optional)</option>';
            
            if (data.success && data.cases) {
                data.cases.forEach(caseItem => {
                    const option = document.createElement('option');
                    option.value = caseItem.case_id;
                    option.textContent = `${caseItem.case_number} - ${caseItem.title}`;
                    caseSelect.appendChild(option);
                });
            }

            // Also fetch the student's assigned counselor (if any) and auto-populate
            try {
                const cResp = await fetch(`../case_management/operations/get_student_counselor.php?studid=${encodeURIComponent(studentId)}`);
                if (cResp.ok) {
                    const cData = await cResp.json();
                    console.log('get_student_counselor response:', cData);
                    if (cData.success && cData.counselor) {
                        const counselor = cData.counselor;
                        const counselorIdInput = document.getElementById('assigned-counselor');
                        const counselorNameInput = document.getElementById('assigned-counselor-name');
                        if (counselorIdInput) counselorIdInput.value = counselor.counselor_id || counselor.counselor_id || '';
                        if (counselorNameInput) counselorNameInput.value = counselor.counselor_name ? (counselor.counselor_name + (counselor.counselor_role ? ` (${counselor.counselor_role})` : '')) : '';
                    } else {
                        // clear if none
                        const counselorIdInput = document.getElementById('assigned-counselor');
                        const counselorNameInput = document.getElementById('assigned-counselor-name');
                        if (counselorIdInput) counselorIdInput.value = '';
                        if (counselorNameInput) counselorNameInput.value = '';
                    }
                } else {
                    console.warn('get_student_counselor HTTP error', cResp.status);
                }
            } catch (err) {
                console.warn('Error fetching student counselor:', err);
            }
        } catch (error) {
            console.error('Error loading student cases:', error);
        }
    }

    // --- Student search helpers (AJAX predictive search) ---
    async function performStudentSearch(query) {
        try {
            const endpoint = `../case_management/operations/search_student.php?q=${encodeURIComponent(query)}`;
            const resp = await fetch(endpoint);
            const text = await resp.text();

            // Defensive parse: log raw when non-json
            let data;
            try {
                data = JSON.parse(text);
            } catch (err) {
                console.error('Student search: invalid JSON response', text.substring(0, 500));
                studentSearchDropdown.style.display = 'none';
                return;
            }

            const results = data.data || data.results || (Array.isArray(data) ? data : null);
            if (!results || !Array.isArray(results)) {
                studentSearchDropdown.style.display = 'none';
                return;
            }

            renderStudentSearchResults(results);
        } catch (error) {
            console.error('Error searching students:', error);
            if (studentSearchDropdown) studentSearchDropdown.style.display = 'none';
        }
    }

    function renderStudentSearchResults(results) {
        if (!studentSearchDropdown) return;
        studentSearchDropdown.innerHTML = '';

        if (!results.length) {
            studentSearchDropdown.style.display = 'none';
            return;
        }

        results.forEach(item => {
            const row = document.createElement('div');
            row.className = 'search-row';
            row.style.padding = '8px 12px';
            row.style.borderBottom = '1px solid rgba(0,0,0,0.05)';
            row.style.cursor = 'pointer';

            const title = document.createElement('div');
            title.style.fontWeight = '600';
            title.textContent = item.full_name || (item.FName ? `${item.FName} ${item.LName}` : 'Unnamed');

            const meta = document.createElement('div');
            meta.className = 'meta';
            meta.style.fontSize = '12px';
            meta.style.color = '#666';
            meta.textContent = `ID: ${item.SchoolID || item.School_ID || ''}` + (item.YearLevel ? ` • ${item.YearLevel}` : '') + (item.Program ? ` • ${item.Program}` : '');

            // Show assigned counselor name and role if available
            if (item.counselor_name || item.counselor_role) {
                const counselorLine = document.createElement('div');
                counselorLine.style.fontSize = '12px';
                counselorLine.style.color = '#666';
                counselorLine.style.marginTop = '4px';
                const roleSuffix = item.counselor_role ? ` (${item.counselor_role})` : '';
                counselorLine.textContent = `Counselor: ${item.counselor_name || 'Unknown'}${roleSuffix}`;
                row.appendChild(counselorLine);
            }

            row.appendChild(title);
            row.appendChild(meta);

            row.addEventListener('click', function() {
                populateStudentFromSearch(item);
            });

            studentSearchDropdown.appendChild(row);
        });

        // Position dropdown below input (use viewport coords for fixed positioning)
        try {
            const rect = studentSearchInput.getBoundingClientRect();
            studentSearchDropdown.style.position = 'fixed';
            studentSearchDropdown.style.left = rect.left + 'px';
            studentSearchDropdown.style.top = rect.bottom + 'px';
            studentSearchDropdown.style.width = rect.width + 'px';
            studentSearchDropdown.classList.add('autosuggest-fixed');
        } catch (e) {
            // ignore
        }

        studentSearchDropdown.style.display = 'block';
    }

    function clearStudentSearchDropdown() {
        if (!studentSearchDropdown) return;
        studentSearchDropdown.style.display = 'none';
        studentSearchDropdown.style.left = '';
        studentSearchDropdown.style.top = '';
        studentSearchDropdown.style.width = '';
        studentSearchDropdown.style.position = '';
        studentSearchDropdown.classList.remove('autosuggest-fixed');
        studentSearchDropdown.innerHTML = '';
    }

    function populateStudentFromSearch(item) {
        if (!item) return;
        if (studentSelect) {
            studentSelect.value = item.StudID || item.Stud_Id || '';
        }
        if (studentSearchInput) {
            studentSearchInput.value = item.SchoolID || item.School_ID || item.full_name || '';
        }

        // Auto-populate assigned counselor id and name if search result includes it
        const counselorIdInput = document.getElementById('assigned-counselor');
        const counselorNameInput = document.getElementById('assigned-counselor-name');
        if (counselorIdInput && (item.counselor_id || item.counselor)) {
            const cid = String(item.counselor_id || item.counselor);
            counselorIdInput.value = cid;
            if (counselorNameInput) {
                const roleSuffix = item.counselor_role ? ` (${item.counselor_role})` : '';
                counselorNameInput.value = (item.counselor_name || ('Counselor ' + cid)) + roleSuffix;
            }
        }

        // Close dropdown
        if (studentSearchDropdown) studentSearchDropdown.style.display = 'none';

        // Load cases for selected student
        setTimeout(() => {
            try { loadStudentCases(); } catch (e) { console.warn(e); }
        }, 100);
    }
    
    function showNewAppointmentModal() {
        // New appointment mode
        editingAppointmentId = null;
        
        const form = document.getElementById('new-appointment-form');
        if (form) {
            form.reset();
        }
        
        // Set default time to next available hour
        const now = new Date();
        const nextHour = new Date(now.getTime() + 60 * 60 * 1000);
        nextHour.setMinutes(0, 0, 0);
        
        const timeInput = document.getElementById('appointment-time');
        if (timeInput) {
            timeInput.value = nextHour.toTimeString().slice(0, 5);
        }
        
        const dateInput = document.getElementById('appointment-date');
        if (dateInput && !dateInput.value) {
            dateInput.value = new Date().toISOString().split('T')[0];
        }
        
        // Check send reminder checkbox by default
        const sendReminderCheckbox = document.getElementById('send-reminder');
        if (sendReminderCheckbox) {
            sendReminderCheckbox.checked = true;
        }
        
        resetModalToCreateMode();
        showModal(newAppointmentModal);
    }
    
    function resetModalToCreateMode() {
        // Reset modal title/button for creation
        const modalTitle = newAppointmentModal.querySelector('.modal-header h2');
        if (modalTitle) {
            modalTitle.innerHTML = '<i class="fas fa-calendar-plus"></i> Schedule New Appointment';
        }
        const submitBtn = document.getElementById('submit-appointment');
        if (submitBtn) {
            submitBtn.textContent = 'Schedule Appointment';
        }
        const deleteBtn = document.getElementById('delete-appointment');
        if (deleteBtn) {
            deleteBtn.style.display = 'none';
        }
        if (statusGroup) {
            statusGroup.style.display = 'none';
        }
        editingAppointmentId = null;
    }
    
    function setModalToEditMode() {
        const modalTitle = newAppointmentModal.querySelector('.modal-header h2');
        if (modalTitle) {
            modalTitle.innerHTML = '<i class="fas fa-edit"></i> Edit Appointment';
        }
        const submitBtn = document.getElementById('submit-appointment');
        if (submitBtn) {
            submitBtn.textContent = 'Update Appointment';
        }
        const deleteBtn = document.getElementById('delete-appointment');
        if (deleteBtn) {
            deleteBtn.style.display = 'block';
        }
        if (statusGroup) {
            statusGroup.style.display = 'block';
        }
    }
    
    async function createOrUpdateAppointment() {
        const form = document.getElementById('new-appointment-form');
        const formData = new FormData(form);

        const isEditing = !!editingAppointmentId;
        const endpoint = isEditing ? 'operations/update_appointment.php' : 'operations/create_appointment.php';
        if (isEditing) {
            formData.append('appointment_id', editingAppointmentId);
        } else {
            // For new appointments, let the server apply its default status
            formData.delete('appointment_status');
        }
        
        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                showNotification(isEditing ? 'Appointment updated successfully!' : 'Appointment scheduled successfully!', 'success');
                hideModal(newAppointmentModal);
                form.reset();
                
                // Reload calendar and today's appointments
                loadCalendarData(currentMonth, currentYear);
                loadTodaysAppointments();
            } else {
                throw new Error(data.message);
            }
        } catch (error) {
            showNotification('Error saving appointment: ' + error.message, 'error');
        }
    }
    
    async function viewAppointment(appointmentId) {
        await updateAppointment(appointmentId);
    }
    
    async function updateAppointment(appointmentId) {
    try {
        console.log('Fetching appointment ID:', appointmentId);
        
        // Clear any previous errors
        const form = document.getElementById('new-appointment-form');
        if (form) {
            form.reset();
        }
        
        // Show loading state
        const submitBtn = document.getElementById('submit-appointment');
        const originalText = submitBtn.textContent;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
        submitBtn.disabled = true;
        
        const response = await fetch(`operations/get_appointment.php?id=${appointmentId}`);
        console.log('Response status:', response.status);
        
        const responseText = await response.text();
        console.log('Raw response:', responseText.substring(0, 500)); // First 500 chars
        
        // Reset button
        submitBtn.textContent = originalText;
        submitBtn.disabled = false;
        
        let data;
        try {
            data = JSON.parse(responseText);
        } catch (parseError) {
            console.error('Failed to parse JSON:', parseError);
            
            // Check if it's an HTML error page
            if (responseText.includes('<br />') || responseText.includes('<b>')) {
                // Extract error message from HTML if possible
                const errorMatch = responseText.match(/<b>(.*?)<\/b>/);
                const errorMsg = errorMatch ? errorMatch[1] : 'HTML error page returned';
                
                // Try to open error in new window for debugging
                const errorWindow = window.open();
                errorWindow.document.write(responseText);
                errorWindow.document.close();
                
                throw new Error(`Server returned HTML instead of JSON. ${errorMsg}`);
            }
            
            throw new Error('Invalid JSON response from server. Raw response: ' + responseText.substring(0, 200));
        }
        
        if (data.success && data.appointment) {
            const appointment = data.appointment;
            editingAppointmentId = appointmentId;
            
            console.log('Appointment data loaded:', appointment);
            
            // Populate form fields
            const dateInput = document.getElementById('appointment-date');
            if (dateInput) {
                dateInput.value = appointment.date || '';
            }
            
            const timeInput = document.getElementById('appointment-time');
            if (timeInput) {
                // Format time to HH:MM
                const time = appointment.time || '';
                const formattedTime = time.substring(0, 5); // Get HH:MM part
                timeInput.value = formattedTime;
            }
            
            const durationSelect = document.getElementById('appointment-duration');
            if (durationSelect) {
                durationSelect.value = appointment.duration_minutes || appointment.duration || '45';
            }
            
            const typeSelect = document.getElementById('appointment-type');
            if (typeSelect) {
                typeSelect.value = appointment.appointment_type || appointment.type || 'counseling';
            }
            
            const studentSelect = document.getElementById('student-select');
            if (studentSelect) {
                studentSelect.value = appointment.student_id || appointment.StudID || '';
            }
                // Also populate the visible student search input if available
                const studentSearchInput = document.getElementById('student-id-search');
                if (studentSearchInput) {
                    studentSearchInput.value = appointment.student_school_id || appointment.student_full_name || '';
                }
            
            const counselorIdInput = document.getElementById('assigned-counselor');
            const counselorNameInput = document.getElementById('assigned-counselor-name');
            if (counselorIdInput) {
                counselorIdInput.value = appointment.counselor_id || appointment.UserID || '';
            }
            if (counselorNameInput) {
                 // prefer name from response, include role if present
                 const cname = appointment.counselor_name || (appointment.counselor_first_name ? (appointment.counselor_first_name + ' ' + (appointment.counselor_last_name || '')) : '');
                 const roleSuffix = appointment.counselor_role ? ` (${appointment.counselor_role})` : '';
                 counselorNameInput.value = cname ? (cname + roleSuffix) : '';
            }
            
            // Load cases for this student if needed
            const caseSelect = document.getElementById('case-select');
            if (studentSelect.value && caseSelect) {
                try {
                    await loadStudentCases();
                    setTimeout(() => {
                        if (caseSelect) {
                            caseSelect.value = appointment.case_id || '';
                        }
                    }, 100);
                } catch (caseError) {
                    console.warn('Could not load cases:', caseError);
                    caseSelect.innerHTML = '<option value="">Select a case (optional)</option>';
                    if (appointment.case_id) {
                        const option = document.createElement('option');
                        option.value = appointment.case_id;
                        option.textContent = 'Case ' + appointment.case_id;
                        option.selected = true;
                        caseSelect.appendChild(option);
                    }
                }
            }
            
            const notesInput = document.getElementById('appointment-notes');
            if (notesInput) {
                notesInput.value = appointment.notes || '';
            }

                const locationInput = document.getElementById('appointment-location');
                if (locationInput) {
                    locationInput.value = appointment.location || 'Guidance Office';
                }

                const statusInput = document.getElementById('appointment-status');
                if (statusInput) {
                    statusInput.value = appointment.status || '';
                }
            
            const reminderCheckbox = document.getElementById('send-reminder');
            if (reminderCheckbox) {
                reminderCheckbox.checked = appointment.reminder_sent == 1 || false;
            }
            
            // Set modal to edit mode
            setModalToEditMode();
            
            // Show the modal
            showModal(newAppointmentModal);
        } else {
            throw new Error(data.message || 'Failed to load appointment. Data: ' + JSON.stringify(data));
        }
    } catch (error) {
        console.error('Error loading appointment:', error);
        
        // Create a more user-friendly error message
        let userMessage = 'Error loading appointment details. ';
        
        if (error.message.includes('HTML')) {
            userMessage += 'Server error detected. Please check PHP error logs.';
        } else if (error.message.includes('JSON')) {
            userMessage += 'Invalid server response. Please contact administrator.';
        } else {
            userMessage += error.message;
        }
        
        showNotification(userMessage, 'error');
        
        // Still show the modal in empty state so user can try again
        showNewAppointmentModal();
        showNotification('Could not load appointment details. Please fill the form manually.', 'warning');
    }
}
    
    function showDeleteConfirmation(appointmentId) {
        showModal(deleteConfirmationModal);
    }
    
    async function performDeleteAppointment(appointmentId) {
        try {
            const formData = new FormData();
            formData.append('appointment_id', appointmentId);
            
            const response = await fetch('operations/delete_appointment.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                showNotification('Appointment deleted successfully!', 'success');
                hideModal(newAppointmentModal);
                
                // Reload page after 1 second to fetch updated data
                setTimeout(() => {
                    window.location.reload();
                }, 1000);
            } else {
                throw new Error(data.message);
            }
        } catch (error) {
            showNotification('Error deleting appointment: ' + error.message, 'error');
        }
    }
    
    async function saveReminderSettings() {
        const reminderSchedule = document.getElementById('reminder-schedule').value;
        
        try {
            const formData = new FormData();
            formData.append('reminder_schedule', reminderSchedule);
            
            const response = await fetch('operations/update_reminder_settings.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                showNotification('Reminder settings saved successfully!', 'success');
            } else {
                throw new Error(data.message);
            }
        } catch (error) {
            console.error('Error saving settings:', error);
            showNotification('Error saving settings: ' + error.message, 'error');
        }
    }
    
    // Utility Functions
    function showModal(modal) {
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
    }
    
    function hideModal(modal) {
        modal.classList.remove('active');
        document.body.style.overflow = '';
        resetModalToCreateMode();
    }
    
    function showNotification(message, type = 'success') {
        const notification = document.getElementById('success-notification');
        const notificationText = notification.querySelector('.notification-text h4');
        
        notificationText.textContent = message;
        notification.className = `notification ${type} active`;
        
        // Add close button functionality
        const closeBtn = notification.querySelector('.notification-close');
        closeBtn.onclick = () => notification.classList.remove('active');
        
        setTimeout(() => {
            notification.classList.remove('active');
        }, 5000);
    }
    
    // Event delegation for dynamic appointment actions
    document.addEventListener('click', function(e) {
        if (e.target.closest('.edit-appt')) {
            const appointmentId = e.target.closest('.edit-appt').getAttribute('data-id');
            e.stopPropagation(); // Prevent event bubbling
            updateAppointment(appointmentId);
        }
        
        if (e.target.closest('.delete-appt')) {
            const appointmentId = e.target.closest('.delete-appt').getAttribute('data-id');
            e.stopPropagation(); // Prevent event bubbling
            deleteAppointment(appointmentId);
        }
        
        if (e.target.closest('.accept-appt')) {
            const appointmentId = e.target.closest('.accept-appt').getAttribute('data-id');
            e.stopPropagation(); // Prevent event bubbling
            acceptAppointment(appointmentId);
        }
        
        if (e.target.closest('.reject-appt')) {
            const appointmentId = e.target.closest('.reject-appt').getAttribute('data-id');
            e.stopPropagation(); // Prevent event bubbling
            rejectAppointment(appointmentId);
        }
    });
    
    // Initialize today's date in the form
    document.getElementById('appointment-date').value = new Date().toISOString().split('T')[0];

    // Pending Requests Functions
    async function loadPendingRequests() {
        try {
            const counselorParam = selectedCounselor && selectedCounselor !== 'all'
                ? `?counselor_id=${encodeURIComponent(selectedCounselor)}`
                : '';
            const response = await fetch('operations/get_pending_requests.php' + counselorParam);
            const data = await response.json();
            
            if (data.success) {
                displayPendingRequests(data.requests);
            }
        } catch (error) {
            console.error('Error loading pending requests:', error);
        }
    }
    
    function displayPendingRequests(requests) {
        const container = document.getElementById('pending-requests-list');
        const countBadge = document.getElementById('pending-count');
        
        if (countBadge) countBadge.textContent = requests.length;
        
        if (!container) return;

        if (requests.length === 0) {
            container.innerHTML = `
                <div class="empty-state">
                    <i class="fas fa-check-circle"></i>
                    <p>No pending requests</p>
                </div>
            `;
            return;
        }
        
        container.innerHTML = '';
        requests.forEach(req => {
            const date = new Date(req.appointment_date);
            const timeStr = date.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
            const dateStr = date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
            
            const item = document.createElement('div');
            item.className = 'appointment-item pending';
            item.innerHTML = `
                <div class="appointment-time">
                    <span class="date" style="display:block; font-size:0.8em; color:var(--text-light)">${dateStr}</span>
                    <span class="time" style="font-weight:bold; color:var(--primary-blue)">${timeStr}</span>
                </div>
                <div class="appointment-details">
                    <h4 style="margin:0; font-size:0.95em">${req.student_name}</h4>
                    <p class="appointment-type" style="margin:2px 0; font-size:0.85em">${req.appointment_type}</p>
                    <p class="counselor-name" style="margin:0; font-size:0.8em; color:var(--text-light)">
                        <i class="fas fa-user-md"></i> ${req.counselor_name}
                    </p>
                </div>
                <div class="appointment-actions">
                    <button class="icon-btn accept-appt" title="Accept" data-id="${req.appointment_id}" style="color:var(--success)">
                        <i class="fas fa-check"></i>
                    </button>
                    <button class="icon-btn reject-appt" title="Decline" data-id="${req.appointment_id}" style="color:var(--danger)">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;
            container.appendChild(item);
        });
        
        // Add event listeners for accept buttons
        container.querySelectorAll('.accept-appt').forEach(btn => {
            btn.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                acceptAppointment(id);
            });
        });
        
        // Add event listeners for reject buttons
        container.querySelectorAll('.reject-appt').forEach(btn => {
            btn.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                rejectAppointment(id);
            });
        });
    }
    
    async function acceptAppointment(id) {
        if (!confirm('Are you sure you want to accept this appointment?')) return;
        
        try {
            const formData = new FormData();
            formData.append('appointment_id', id);
            formData.append('new_status', 'Accepted');
            
            const response = await fetch('operations/update_appointment_status.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                showNotification('Appointment accepted successfully', 'success');
                loadPendingRequests();
                loadCalendar(currentMonth, currentYear);
                loadTodaysAppointments();
            } else {
                showNotification(data.message, 'error');
            }
        } catch (error) {
            console.error('Error accepting appointment:', error);
            showNotification('Failed to accept appointment', 'error');
        }
    }
    
    async function rejectAppointment(id) {
        if (!confirm('Are you sure you want to decline this appointment request?')) return;
        
        try {
            const formData = new FormData();
            formData.append('appointment_id', id);
            formData.append('new_status', 'Rejected');
            
            const response = await fetch('operations/update_appointment_status.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                showNotification('Appointment declined successfully', 'success');
                loadPendingRequests();
                loadCalendar(currentMonth, currentYear);
                loadTodaysAppointments();
            } else {
                showNotification(data.message, 'error');
            }
        } catch (error) {
            console.error('Error declining appointment:', error);
            showNotification('Failed to decline appointment', 'error');
        }
    }
});