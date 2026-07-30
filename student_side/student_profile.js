document.addEventListener('DOMContentLoaded', function() {
    const editModal = document.getElementById('edit-modal');
    const editFieldInput = document.getElementById('edit-field');
    const editFieldLabel = document.getElementById('edit-field-label');
    const inputContainer = document.getElementById('edit-input-container');
    const closeModalBtn = editModal.querySelector('.close-modal');

    document.querySelectorAll('.info-item.editable').forEach(item => {
        item.addEventListener('click', () => {
            const field = item.dataset.field;
            const label = item.querySelector('strong').innerText.replace(':', '');
            const currentValue = item.querySelector('span').innerText;

            showEditModal(field, label, currentValue);
        });
    });

    closeModalBtn.addEventListener('click', hideEditModal);
    editModal.addEventListener('click', (e) => {
        if (e.target === editModal) {
            hideEditModal();
        }
    });

    const uploadPicModal = document.getElementById('upload-pic-modal');
    const openUploadPicBtn = document.getElementById('open-upload-pic-modal');
    const cancelUploadPicBtn = document.getElementById('cancel-upload-pic');
    const uploadModalCloseBtn = uploadPicModal.querySelector('.close-modal');

    if (openUploadPicBtn && uploadPicModal) {
        openUploadPicBtn.addEventListener('click', () => {
            uploadPicModal.classList.add('active');
        });
    }

    // Handle upload confirm button: submit the upload form via AJAX
    const confirmUploadBtn = document.getElementById('confirm-upload-pic');
    const uploadForm = document.getElementById('upload-profile-pic-form');
    if (confirmUploadBtn && uploadForm) {
        // Preview selected image
        const previewImg = document.getElementById('upload-preview-image');
        const fileInputPreview = document.getElementById('profile-picture');
        if (fileInputPreview && previewImg) {
            fileInputPreview.addEventListener('change', function() {
                if (this.files && this.files[0]) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        previewImg.src = e.target.result;
                    };
                    reader.readAsDataURL(this.files[0]);
                }
            });
        }

        confirmUploadBtn.addEventListener('click', async function () {
            const fileInput = uploadForm.querySelector('input[type="file"][name="profile_picture"]');
            if (!fileInput || !fileInput.files || !fileInput.files.length) {
                showToast('Please choose an image to upload.', 'warning');
                return;
            }

            const fd = new FormData(uploadForm);
            confirmUploadBtn.disabled = true;
            confirmUploadBtn.classList.add('loading');

            try {
                const resp = await fetch('operations/upload_profile_picture.php', { method: 'POST', body: fd });
                const rawText = await resp.text();
                let result;
                try {
                    result = JSON.parse(rawText);
                } catch (parseError) {
                    console.error('Upload failed: Not valid JSON. Raw response:', rawText);
                    showToast('Upload failed: unexpected response. Please refresh and try again.', 'error');
                    return;
                }
                if (result.success) {
                    // Update avatar image on the page
                    const avatar = document.querySelector('.profile-avatar');
                    if (avatar) {
                        let img = avatar.querySelector('img');
                        if (!img) {
                            img = document.createElement('img');
                            avatar.innerHTML = '';
                            avatar.appendChild(img);
                        }
                        // server returns path saved in DB; prepend ../ to navigate from student_side to adfc_guidance
                        if (result.file_path) {
                            img.src = '../' + result.file_path + '?v=' + Date.now();
                        } else {
                            img.src = img.src ? img.src.split('?')[0] + '?v=' + Date.now() : '';
                        }
                    }

                    // Close modal and re-evaluate required fields
                    hideUploadPicModal();
                    showToast(result.message || 'Profile picture uploaded.', 'success');

                    // Refresh recent activity
                    if (typeof window.refreshRecentActivity === 'function') {
                        window.refreshRecentActivity();
                    }

                    // Re-run highlight/completion logic
                    const reminderBanner = document.querySelector('.profile-reminder-banner');
                    
                    // Re-check required fields
                    const requiredFields = [
                        'year_level','program','date_of_birth','sex','place_of_birth','province','civil_status','religion','email','student_phone','guardian_phone','complete_address','guardian_name'
                    ];
                    let allFieldsFilled = true;
                    requiredFields.forEach(fieldName => {
                        const wrapper = document.querySelector(`.info-item.editable[data-field="${fieldName}"]`);
                        const span = wrapper ? wrapper.querySelector('span') : null;
                        const isEmpty = !span || span.innerText === 'Not set' || span.innerText.trim() === '';
                        if (wrapper) {
                            if (isEmpty) { wrapper.classList.add('required-highlight'); allFieldsFilled = false; } else { wrapper.classList.remove('required-highlight'); }
                        }
                    });

                    // NOW check avatar after it was updated above
                    const uploadBtn = document.getElementById('open-upload-pic-modal');
                    const avatarImg = document.querySelector('.profile-avatar img');
                    const hasPhoto = !!(avatarImg && avatarImg.getAttribute('src') && avatarImg.getAttribute('src').trim() !== '');
                    if (uploadBtn) {
                        if (!hasPhoto) { 
                            uploadBtn.classList.add('required-highlight'); 
                            allFieldsFilled = false; 
                        } else { 
                            uploadBtn.classList.remove('required-highlight'); 
                        }
                    }

                    if (reminderBanner) {
                        if (allFieldsFilled) {
                            reminderBanner.style.display = 'none';
                            showToast('Profile complete! You can now navigate freely.', 'success');
                        }
                    }
                } else {
                    showToast(result.message || 'Upload failed.', 'error');
                }
            } catch (err) {
                console.error('Upload error:', err);
                showToast('An unexpected error occurred during upload.', 'error');
            } finally {
                confirmUploadBtn.disabled = false;
                confirmUploadBtn.classList.remove('loading');
            }
        });
    }

    async function refreshRecentActivity() {
        const logList = document.querySelector('.log-list');
        if (!logList) return;

        try {
            const resp = await fetch('operations/get_student_logs.php?limit=5');
            const data = await resp.json();
            if (!data || !data.success) return;

            const logs = Array.isArray(data.logs) ? data.logs : [];
            if (!logs.length) {
                logList.innerHTML = `
                    <div class="log-entry">
                        <div class="log-details">No recent activity</div>
                    </div>
                `;
                return;
            }

            const colorClass = (action) => {
                const a = String(action || '').toLowerCase();
                if (a.includes('update') || a.includes('edit')) return 'log-action-warning';
                if (a.includes('login')) return 'log-action-info';
                if (a.includes('appointment')) return 'log-action-success';
                if (a.includes('logout')) return 'log-action-danger';
                return 'log-action-default';
            };

            const formatDate = (ts) => {
                const d = new Date(ts);
                if (Number.isNaN(d.getTime())) return '';
                return d.toLocaleDateString(undefined, { month: 'short', day: '2-digit', year: 'numeric' });
            };

            logList.innerHTML = logs.map(log => {
                let label = String(log.action || '').replace(/_/g, ' ');
                label = label ? label.charAt(0).toUpperCase() + label.slice(1) : 'Activity';
                try {
                    const details = log.new_values ? JSON.parse(log.new_values) : null;
                    if (log.action === 'update_profile' && details && details.field) {
                        label = `Updated ${details.field}`;
                    }
                } catch (_) {
                    // ignore JSON parse errors
                }

                return `
                    <div class="log-entry">
                        <div class="log-date">${formatDate(log.created_at)}</div>
                        <div class="log-details ${colorClass(log.action)}">${label}</div>
                    </div>
                `;
            }).join('');
        } catch (e) {
            // ignore
        }
    }

    // Expose for other functions defined outside this scope
    window.refreshRecentActivity = refreshRecentActivity;

    function hideUploadPicModal() {
        uploadPicModal.classList.remove('active');
    }

    if (cancelUploadPicBtn) {
        cancelUploadPicBtn.addEventListener('click', hideUploadPicModal);
    }
    if (uploadModalCloseBtn) {
        uploadModalCloseBtn.addEventListener('click', hideUploadPicModal);
    }
    if (uploadPicModal) {
        uploadPicModal.addEventListener('click', (e) => {
            if (e.target === uploadPicModal) {
                hideUploadPicModal();
            }
        });
    }
    
    // Highlight required fields and block navigation when profile is incomplete
    const reminderBanner = document.querySelector('.profile-reminder-banner');
    if (reminderBanner) {
        const style = document.createElement('style');
        style.innerHTML = `
            .required-highlight {
                position: relative;
                border-radius: 6px;
                animation: pulse-highlight 1.6s infinite;
                border: 1px solid rgba(220, 53, 69, 0.9);
            }
            @keyframes pulse-highlight {
                0% { box-shadow: 0 0 0 0 rgba(220,53,69,0.0); }
                50% { box-shadow: 0 0 0 10px rgba(220,53,69,0.25); }
                100% { box-shadow: 0 0 0 0 rgba(220,53,69,0.0); }
            }
            `;
        document.head.appendChild(style);

        const requiredFields = [
            'year_level',
            'program',
            'profile_picture',
            'date_of_birth',
            'sex',
            'place_of_birth',
            'province',
            'civil_status',
            'religion',
            'email',
            'student_phone',
            'guardian_phone',
            'complete_address',
            'guardian_name'
        ];
        // Only highlight fields that are currently empty / not set
        requiredFields.forEach(field => {
            const wrapper = document.querySelector(`.info-item.editable[data-field="${field}"]`);
            const span = wrapper ? wrapper.querySelector('span') : null;
            const isEmpty = !span || span.innerText === 'Not set' || span.innerText.trim() === '';
            if (wrapper && isEmpty) {
                wrapper.classList.add('required-highlight');
            }
        });

        document.addEventListener('click', function(e) {
            const anchor = e.target.closest('a');
            if (!anchor) return;

            if (anchor.classList.contains('profile-field-link')) return;
            const href = anchor.getAttribute('href') || '';

            if (href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:')) return;
            if (href.includes('/login/logout.php') || href.includes('/student_side/index.php') || href.includes('update_profile.php')) return;

            e.preventDefault();
            if (typeof showToast === 'function') {
                showToast('Please complete the required profile fields before navigating away.', 'warning');
            } else {
                alert('Please complete the required profile fields before navigating away.');
            }

            reminderBanner.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }, { capture: true });
    }
});

function showEditModal(field, label, currentValue) {
    const editModal = document.getElementById('edit-modal');
    const editFieldInput = document.getElementById('edit-field');
    const editFieldLabel = document.getElementById('edit-field-label');
    const inputContainer = document.getElementById('edit-input-container');

    editFieldInput.value = field;
    editFieldLabel.innerText = `Edit ${label}`;
    inputContainer.innerHTML = '';

    let inputElement;

    switch (field) {
        case 'date_of_birth':
            inputElement = document.createElement('input');
            inputElement.type = 'date';
            if (currentValue !== 'Not set') {
                const dateParts = currentValue.split('/');
                inputElement.value = `${dateParts[2]}-${dateParts[0]}-${dateParts[1]}`;
            }
            break;

        case 'sex':
            inputElement = document.createElement('select');
            const sexOptions = ['Male', 'Female', 'Prefer not to say'];
            sexOptions.forEach(opt => {
                const option = document.createElement('option');
                option.value = opt;
                option.innerText = opt;
                if (opt === currentValue) {
                    option.selected = true;
                }
                inputElement.appendChild(option);
            });
            break;

        case 'civil_status':
            inputElement = document.createElement('select');
            const statusOptions = ['Single', 'Married', 'Widowed', 'Separated'];
            statusOptions.forEach(opt => {
                const option = document.createElement('option');
                option.value = opt;
                option.innerText = opt;
                if (opt === currentValue) {
                    option.selected = true;
                }
                inputElement.appendChild(option);
            });
            break;

        case 'personal_email':
            inputElement = document.createElement('input');
            inputElement.type = 'email';
            inputElement.value = currentValue !== 'Not set' ? currentValue : '';
            inputElement.placeholder = 'e.g., juan.delacruz@email.com';
            break;

        case 'student_phone':
        case 'guardian_phone':
            inputElement = document.createElement('input');
            inputElement.type = 'tel';
            inputElement.value = currentValue !== 'Not set' ? currentValue : '';
            inputElement.placeholder = 'e.g., 0912-345-6789';
            break;

        case 'complete_address':
            inputElement = document.createElement('input');
            inputElement.type = 'text';
            inputElement.value = currentValue !== 'Not set' ? currentValue : '';
            inputElement.placeholder = 'e.g., 123 Barangay St., City, Province';
            break;

        case 'guardian_name':
            inputElement = document.createElement('input');
            inputElement.type = 'text';
            inputElement.value = currentValue !== 'Not set' ? currentValue : '';
            inputElement.placeholder = 'e.g., Parent/Guardian Name';
            break;

        case 'year_level':
            inputElement = document.createElement('select');
            const yearLevelOptions = ['1st Year', '2nd Year', '3rd Year', '4th Year', '5th Year', 'Graduate Student'];
            yearLevelOptions.forEach(opt => {
                const option = document.createElement('option');
                option.value = opt;
                option.innerText = opt;
                if (opt === currentValue) {
                    option.selected = true;
                }
                inputElement.appendChild(option);
            });
            break;

        case 'program':
            inputElement = document.createElement('select');
            const programOptions = [
                { label: 'BS Computer Science', value: 'BS Computer Science' },
                { label: 'BS Information Technology', value: 'BS Information Technology' },
                { label: 'BS Business Administration', value: 'BS Business Administration' },
                { label: 'BS Psychology', value: 'BS Psychology' },
                { label: 'BS Education', value: 'BS Education' },
                { label: 'BS Engineering', value: 'BS Engineering' },
                { label: 'BS Nursing', value: 'BS Nursing' },
                { label: 'AB Communication', value: 'AB Communication' },
                { label: 'MS Computer Science', value: 'MS Computer Science' },
                { label: 'Master of Business Administration', value: 'MBA' },
                { label: 'MA Education', value: 'MA Education' },
                { label: 'PhD in Psychology', value: 'PhD in Psychology' }
            ];
            programOptions.forEach(opt => {
                const option = document.createElement('option');
                option.value = opt.value;
                option.innerText = opt.label;
                if (opt.value === currentValue) {
                    option.selected = true;
                }
                inputElement.appendChild(option);
            });
            break;

        default:
            inputElement = document.createElement('input');
            inputElement.type = 'text';
            inputElement.value = currentValue !== 'Not set' ? currentValue : '';
            if (field === 'province') {
                inputElement.placeholder = 'e.g., Metro Manila, Cebu, Davao';
            }
            break;
    }

    inputElement.id = 'edit-value';
    inputElement.name = 'value';
    inputElement.required = true;

    inputContainer.appendChild(inputElement);

    editModal.classList.add('active');
}

function hideEditModal() {
    const editModal = document.getElementById('edit-modal');
    editModal.classList.remove('active');
}

async function submitEditRequest() {
    const field = document.getElementById('edit-field').value;
    const valueInput = document.getElementById('edit-value');
    const saveBtn = document.getElementById('save-changes-btn');
    const value = valueInput.value;

    if (!value && valueInput.type !== 'date') {
        showToast('Please enter a value.', 'warning');
        return;
    }

    const formData = new FormData();
    formData.append('field', field);
    formData.append('value', value);

    saveBtn.classList.add('loading');
    saveBtn.disabled = true;

    try {
        const response = await fetch('operations/update_profile.php', {
            method: 'POST',
            body: formData
        });

        const rawText = await response.text();
        let result;
        try {
            result = JSON.parse(rawText);
        } catch (parseError) {
            console.error('Update failed: Not valid JSON. Raw response:', rawText);
            // If the value already changed in the database, users would see it upon refresh.
            // Avoid a scary error toast here; ask them to refresh.
            showToast('Saved, but received an unexpected response. Please refresh the page.', 'warning');
            hideEditModal();
            return;
        }

        if (result.success) {
            // Update the value on the page
            const displayElement = document.getElementById(`${field}-value`);
            if (displayElement) {
                if (field === 'date_of_birth' && value) {
                    const date = new Date(value);
                    displayElement.innerText = `${String(date.getUTCMonth() + 1).padStart(2, '0')}/${String(date.getUTCDate()).padStart(2, '0')}/${date.getUTCFullYear()}`;
                } else {
                    displayElement.innerText = value;
                }
            }

            if (result.new_age) {
                document.getElementById('age-value').innerText = result.new_age;
            }

            // Update highlight/reminder UI immediately (even if banner isn't present)
            const requiredFields = [
                'year_level',
                'program',
                'profile_picture',
                'date_of_birth',
                'sex',
                'place_of_birth',
                'province',
                'civil_status',
                'religion',
                'email',
                'student_phone',
                'guardian_phone',
                'complete_address',
                'guardian_name'
            ];

            let allFieldsFilled = true;
            requiredFields.forEach(fieldName => {
                const wrapper = document.querySelector(`.info-item.editable[data-field="${fieldName}"]`);
                const span = wrapper ? wrapper.querySelector('span') : null;
                const isEmpty = !span || span.innerText === 'Not set' || span.innerText.trim() === '';

                if (wrapper) {
                    const reminder = wrapper.querySelector('.field-reminder');
                    if (isEmpty) {
                        wrapper.classList.add('required-highlight');
                        allFieldsFilled = false;
                    } else {
                        wrapper.classList.remove('required-highlight');
                        if (reminder) reminder.remove();
                    }
                }
            });

            // Special-case profile picture: highlight the upload button if missing
            const uploadBtn = document.getElementById('open-upload-pic-modal');
            const avatarImg = document.querySelector('.profile-avatar img');
            const hasPhoto = !!(avatarImg && avatarImg.getAttribute('src') && avatarImg.getAttribute('src').trim() !== '');
            if (uploadBtn) {
                if (!hasPhoto) {
                    uploadBtn.classList.add('required-highlight');
                    allFieldsFilled = false;
                } else {
                    uploadBtn.classList.remove('required-highlight');
                }
            }

            const reminderBanner = document.querySelector('.profile-reminder-banner');
            if (reminderBanner) {
                reminderBanner.style.display = allFieldsFilled ? 'none' : '';
            }

            if (typeof window.refreshRecentActivity === 'function') {
                window.refreshRecentActivity();
            }
            showToast(allFieldsFilled ? 'Profile updated.' : result.message, 'success');

            hideEditModal();
        } else {
            showToast(result.message || 'An unknown error occurred.', 'error');
        }
    } catch (error) {
        console.error('Submission failed:', error);
        showToast('An unexpected error occurred. Please try again.', 'error');
    } finally {
        saveBtn.classList.remove('loading');
        saveBtn.disabled = false;
    }
}

function showToast(message, type = 'info') {
    const container = document.getElementById('toast-container');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;

    const icons = {
        success: 'fa-check-circle',
        error: 'fa-times-circle',
        warning: 'fa-exclamation-triangle',
        info: 'fa-info-circle'
    };

    const iconClass = icons[type] || icons['info'];

    toast.innerHTML = `
        <i class="fas ${iconClass} toast-icon"></i>
        <div class="toast-message">${message}</div>
    `;

    container.appendChild(toast);

    // Animate in
    setTimeout(() => {
        toast.classList.add('show');
    }, 100); // Small delay to allow element to be added to DOM

    // Animate out and remove
    setTimeout(() => {
        toast.classList.remove('show');
        // Remove the element after the transition ends
        toast.addEventListener('transitionend', () => {
            toast.remove();
        });
    }, 4000); // Toast visible for 4 seconds
}

