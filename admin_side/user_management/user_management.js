document.addEventListener('DOMContentLoaded', function() {
    // Modal elements
    const createUserModal = document.getElementById('create-user-modal');
    const closeModalBtns = document.querySelectorAll('.close-modal');

    // Event listeners
    closeModalBtns.forEach(btn => {
        btn.addEventListener('click', () => hideModal(btn.closest('.modal-overlay')));
    });

    window.addEventListener('click', (e) => {
        if (e.target.classList.contains('modal-overlay')) {
            hideModal(e.target);
        }
    });

    const createDobInput = document.getElementById('create-dob');
    const createAgeInput = document.getElementById('create-age');
    if (createDobInput && createAgeInput) {
        createDobInput.addEventListener('change', () => {
            const age = calculateAgeFromDob(createDobInput.value);
            createAgeInput.value = age !== null ? age : '';
        });
    }

    const editDobInput = document.getElementById('edit-dob');
    const editAgeInput = document.getElementById('edit-age');
    if (editDobInput && editAgeInput) {
        editDobInput.addEventListener('change', () => {
            const age = calculateAgeFromDob(editDobInput.value);
            editAgeInput.value = age !== null ? age : '';
        });
    }
});

function calculateAgeFromDob(dobValue) {
    if (!dobValue) {
        return null;
    }
    const today = new Date();
    const birthDate = new Date(dobValue);
    if (isNaN(birthDate.getTime()) || birthDate > today) {
        return null;
    }
    let age = today.getFullYear() - birthDate.getFullYear();
    const monthDiff = today.getMonth() - birthDate.getMonth();
    if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
        age--;
    }
    if (age < 0) {
        return null;
    }
    if (age > 120) {
        return 120;
    }
    return age;
}

// --- Modal Functions ---

function showModal(modal) {
    if (modal) {
        modal.style.display = 'flex';
    }
}

function hideModal(modal) {
    if (modal) {
        modal.style.display = 'none';
    }
}

function showCreateModal() {
    const modal = document.getElementById('create-user-modal');
    const form = document.getElementById('create-user-form');
    clearCreateUserForm();
    showModal(modal);
}

function clearCreateUserForm() {
    const form = document.getElementById('create-user-form');
    if (!form) {
        return;
    }
    form.reset();
    const counselorIdInput = document.getElementById('create-counselor-id');
    if (counselorIdInput) {
        counselorIdInput.value = '';
        counselorIdInput.readOnly = false;
    }
    toggleRoleFields();
}

function hideCreateModal() {
    const modal = document.getElementById('create-user-modal');
    hideModal(modal);
}

function toggleRoleFields() {
    const role = document.getElementById('create-role').value;
    const studentFields = document.getElementById('student-fields');
    const counselorFields = document.getElementById('counselor-fields');

    studentFields.classList.add('hidden');
    counselorFields.classList.add('hidden');

    if (role === 'Student') {
        studentFields.classList.remove('hidden');
    } else if (role === 'Admin' || role.includes('Counselor')) {
        counselorFields.classList.remove('hidden');
        loadNextStaffId();
    }
}

async function loadNextStaffId() {
    const counselorIdInput = document.getElementById('create-counselor-id');
    if (!counselorIdInput) {
        return;
    }

    try {
        counselorIdInput.readOnly = true;
        const response = await fetch('operations/get_next_staff_id.php');
        const data = await response.json();

        if (data.success && data.next_id) {
            counselorIdInput.value = data.next_id;
        } else {
            counselorIdInput.value = '';
            counselorIdInput.readOnly = false;
            console.error('Failed to fetch next staff ID:', data.message || 'Unknown error');
        }
    } catch (error) {
        counselorIdInput.value = '';
        counselorIdInput.readOnly = false;
        console.error('Error fetching next staff ID:', error);
    }
}

async function createUser() {
    const form = document.getElementById('create-user-form');
    const formData = new FormData(form);

    // --- Client-side validation ---
    const password = formData.get('password');
    const confirmPassword = formData.get('confirm_password');

    if (password !== confirmPassword) {
        alert('Error: Passwords do not match.');
        return;
    }

    // Basic strong password check to match backend policy
    const strongPasswordPattern = /^(?=.*[A-Z])(?=.*\d)(?=.*[!@#$%^&*()_+\-=[\]{};:'",.<>?/\\|`~]).{8,}$/;
    if (!strongPasswordPattern.test(password)) {
        alert('Error: Password must be at least 8 characters with at least 1 uppercase letter, 1 number, and 1 special character.');
        return;
    }

    let missingField = false;
    for (let [key, value] of formData.entries()) {
        const field = form.querySelector(`[name="${key}"]`);
        if (field.required && !value.trim()) {
            missingField = true;
            break;
        }
    }

    if (missingField) {
        alert('Error: Please fill out all required fields.');
        return;
    }
    // --- End validation ---

    try {
        const response = await fetch('operations/create_user.php', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();

        if (result.success) {
            alert('User created successfully!');
            hideCreateModal();
            location.reload(); // Reload to show the new user in the list
        } else {
            alert('Error: ' + result.message);
        }
    } catch (error) {
        console.error('Error creating user:', error);
        alert('An unexpected error occurred. Please try again.');
    }
}

// --- User Action Functions --- (editUser, updateUser, deleteUser remain for modal functionality)

// User actions
async function editUser(userId) {
    const modal = document.getElementById('edit-user-modal');
    const form = document.getElementById('edit-user-form');
    form.reset();

    try {
        const response = await fetch(`operations/get_user.php?user_id=${userId}`);
        const result = await response.json();

        if (result.success) {
            const user = result.user;
            // Populate common fields
            form.querySelector('#edit-user-id').value = user.UserID;
            form.querySelector('#edit-username').value = user.Username;
            form.querySelector('#edit-role').value = user.Role;
            form.querySelector('#edit-email').value = user.email || '';

            // Populate role-specific fields
            if (user.Role === 'Student') {
                form.querySelector('#edit-school-id').value = user.SchoolID || '';
                form.querySelector('#edit-stud-type').value = user.StudType || 'Regular';
                form.querySelector('#edit-fname').value = user.FName || '';
                form.querySelector('#edit-lname').value = user.LName || '';
                form.querySelector('#edit-mname').value = user.MName || '';
                form.querySelector('#edit-ext-name').value = user.ExtName || '';
                form.querySelector('#edit-dob').value = user.DateOfBirth || '';
                form.querySelector('#edit-age').value = user.Age || '';
                form.querySelector('#edit-sex').value = user.Sex || '';
                form.querySelector('#edit-civil-status').value = user.CivilStatus || '';
                form.querySelector('#edit-place-birth').value = user.PlaceOfBirth || '';
                form.querySelector('#edit-province').value = user.Province || '';
                form.querySelector('#edit-religion').value = user.Religion || '';
            } else { // Admin or Counselor
                // Populate staff details
                form.querySelector('#edit-staff-fname').value = user.FName || '';
                form.querySelector('#edit-staff-lname').value = user.LName || '';
                form.querySelector('#edit-staff-mname').value = user.MName || '';
                form.querySelector('#edit-staff-age').value = user.Age || '';
                form.querySelector('#edit-staff-contact').value = user.ContactNumber || '';
                // Use counselor_id and specialization from staff_profiles
                form.querySelector('#edit-counselor-id').value = user.counselor_id || '';
                const specEl = form.querySelector('#edit-specialization');
                if (specEl) specEl.value = user.specialization || '';
            }
            
            // Populate current profile picture
            const currentPic = form.querySelector('#edit-current-picture');
            const defaultAvatar = `https://ui-avatars.com/api/?name=${encodeURIComponent(user.Username)}&background=004aad&color=fff`;
            const cacheBust = Date.now();
            
            if (user.profile_picture) {
                // Handle both absolute and relative paths
                const picturePath = user.profile_picture.startsWith('/') 
                    ? user.profile_picture 
                    : `../../${user.profile_picture}`;
                currentPic.src = `${picturePath}?v=${cacheBust}`;
            } else {
                currentPic.src = defaultAvatar;
            }

            toggleEditRoleFields();
            showModal(modal);
        } else {
            alert('Error: ' + result.message);
        }
    } catch (error) {
        console.error('Error fetching user details:', error);
        alert('An unexpected error occurred.');
    }
}

async function updateUser() {
    const form = document.getElementById('edit-user-form');
    const formData = new FormData(form);
    const updateBtn = document.getElementById('update-user-btn');

    // Debug: Log form data
    console.log('Form data being sent:');
    for (let pair of formData.entries()) {
        console.log(pair[0] + ': ' + pair[1]);
    }

    const password = formData.get('password');
    if (password) {
        if (password !== formData.get('confirm_password')) {
            alert('Error: Passwords do not match.');
            return;
        }

        // Basic strong password check to match backend policy
        const strongPasswordPattern = /^(?=.*[A-Z])(?=.*\d)(?=.*[!@#$%^&*()_+\-=[\]{};:'",.<>?/\\|`~]).{8,}$/;
        if (!strongPasswordPattern.test(password)) {
            alert('Error: Password must be at least 8 characters with at least 1 uppercase letter, 1 number, and 1 special character.');
            return;
        }
    }

    updateBtn.querySelector('.btn-text').style.display = 'none';
    updateBtn.querySelector('.btn-spinner').style.display = 'inline-block';
    updateBtn.disabled = true;

    try {
        const response = await fetch('operations/update_user.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();

        if (result.success) {
            // Use a more subtle notification if available, otherwise alert
            alert('User updated successfully!'); 
            // If a new picture was uploaded, update the image in the modal
            if (result.new_picture_path) {
                const currentPic = form.querySelector('#edit-current-picture');
                const cacheBust = Date.now();
                const picturePath = result.new_picture_path.startsWith('/') 
                    ? result.new_picture_path 
                    : `../../${result.new_picture_path}`;
                currentPic.src = `${picturePath}?v=${cacheBust}`;
                form.querySelector('#edit-profile-picture').value = ''; // Clear the file input
            }
            // Instead of reloading the whole page, let's just refresh the user list.
            // We need to re-implement the dynamic search/fetch functionality for this to work.
            // For now, we will keep the reload to ensure the main list is updated.
            location.reload();
        } else {
            alert('Error: ' + result.message);
        }
    } catch (error) {
        console.error('Error updating user:', error);
        alert('An unexpected error occurred.');
    } finally {
        updateBtn.querySelector('.btn-text').style.display = 'inline-block';
        updateBtn.querySelector('.btn-spinner').style.display = 'none';
        updateBtn.disabled = false;
    }
}

async function deleteUser(userId, username) {
    if (confirm(`Are you sure you want to permanently delete the user "${username}"? This action cannot be undone.`)) {
        try {
            const response = await fetch('operations/delete_user.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ user_id: userId })
            });

            const result = await response.json();

            if (result.success) {
                alert('User deleted successfully!');
                location.reload(); // Reload the page to refresh the user list
            } else {
                alert('Error: ' + result.message);
            }
        } catch (error) {
            console.error('Error deleting user:', error);
            alert('An unexpected error occurred. Please try again.');
        }
    }
}

function exportUsers() {
    // Reverted to simple export, no search term
    const exportUrl = `operations/export_users.php`;
    window.open(exportUrl, '_blank');
}

// --- Modal Visibility and Field Toggling ---

// Modal visibility functions
function hideEditModal() {
    const modal = document.getElementById('edit-user-modal');
    hideModal(modal);
}

function toggleEditRoleFields() {
    const role = document.getElementById('edit-role').value;
    const studentFields = document.getElementById('edit-student-fields');
    const counselorFields = document.getElementById('edit-counselor-fields');

    studentFields.classList.add('hidden');
    counselorFields.classList.add('hidden');

    if (role === 'Student') {
        studentFields.classList.remove('hidden');
    } else if (role === 'Admin' || role.includes('Counselor')) {
        counselorFields.classList.remove('hidden');
    }
}