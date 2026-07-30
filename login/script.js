document.addEventListener('DOMContentLoaded', function() {

        // --- Registration Student ID Auto-Suggest ---
    const AUTO_SUGGEST_DEBUG = true;
        const schoolIdInput = document.getElementById('register-school-id');
        const suggestDropdown = document.getElementById('register-id-suggest-dropdown');
        // Map of form field IDs to student object keys
        const fieldMap = {
            'register-first-name': 'FName',
            'register-last-name': 'LName',
            'register-name-ext': 'ExtName',
            'register-year-level': 'YearLevel',
            'register-program': 'Program',
            'register-email': 'EmailAddr',
        };

        let suggestTimeout = null;
        let lastSuggestValue = '';

        function clearSuggestDropdown() {
            suggestDropdown.innerHTML = '';
            suggestDropdown.style.display = 'none';
        }

        function renderSuggestions(students) {
            if (!students.length) {
                clearSuggestDropdown();
                return;
            }
            suggestDropdown.innerHTML = '';
            students.forEach(student => {
                const div = document.createElement('div');
                div.className = 'suggestion-item';
                div.innerHTML = `<span class="s-main">${student.StudID} - ${student.SchoolID} - ${student.LName}, ${student.FName}${student.MName ? ' ' + student.MName : ''}${student.ExtName ? ' ' + student.ExtName : ''}</span>` +
                    `<span class="s-sub">${student.Program || ''} ${student.YearLevel ? ' | ' + student.YearLevel : ''}</span>`;
                div.addEventListener('mousedown', function(e) {
                    // Fill all mapped fields
                    schoolIdInput.value = student.SchoolID;
                    
                    // Auto-fill username with SchoolID
                    const usernameInput = document.getElementById('register-username');
                    if (usernameInput) {
                        usernameInput.value = student.SchoolID;
                        usernameInput.readOnly = true; // Make it read-only since it must equal SchoolID
                    }
                    
                    for (const [fieldId, key] of Object.entries(fieldMap)) {
                        const el = document.getElementById(fieldId);
                        if (el) {
                            if (el.tagName === 'SELECT') {
                                // If value not present, add it as an option
                                let found = false;
                                for (let i = 0; i < el.options.length; i++) {
                                    if (el.options[i].value === (student[key] || '')) {
                                        found = true;
                                        break;
                                    }
                                }
                                if (!found && student[key]) {
                                    const opt = document.createElement('option');
                                    opt.value = student[key];
                                    opt.textContent = student[key];
                                    el.appendChild(opt);
                                }
                                el.value = student[key] || '';
                            } else {
                                el.value = student[key] || '';
                            }
                        }
                    }
                    clearSuggestDropdown();
                });
                suggestDropdown.appendChild(div);
            });
            // Show dropdown under input; parent wrapper is position:relative
            suggestDropdown.style.position = 'absolute';
            suggestDropdown.style.left = '0';
            suggestDropdown.style.top = '100%';
            suggestDropdown.style.display = 'block';
            suggestDropdown.style.width = '100%';
        }

        if (schoolIdInput && suggestDropdown) {
            schoolIdInput.addEventListener('input', function() {
                const val = this.value.trim();
                if (val.length < 2) {
                    clearSuggestDropdown();
                    return;
                }
                if (val === lastSuggestValue) return;
                lastSuggestValue = val;
                if (suggestTimeout) clearTimeout(suggestTimeout);
                suggestTimeout = setTimeout(() => {
                    const url = `login/student_autosuggest.php?q=${encodeURIComponent(val)}${AUTO_SUGGEST_DEBUG ? '&debug=1' : ''}`;
                    if (AUTO_SUGGEST_DEBUG) console.log('[autosuggest] fetching', url);

                    fetch(url)
                        .then(async (r) => {
                            const contentType = r.headers.get('content-type') || '';
                            if (AUTO_SUGGEST_DEBUG) console.log('[autosuggest] status', r.status, 'content-type', contentType);
                            if (!contentType.includes('application/json')) {
                                const text = await r.text();
                                if (AUTO_SUGGEST_DEBUG) console.log('[autosuggest] non-json response', text.slice(0, 300));
                                throw new Error('Non-JSON response from autosuggest endpoint');
                            }
                            return r.json();
                        })
                        .then(data => {
                            if (AUTO_SUGGEST_DEBUG) console.log('[autosuggest] response', data);
                            if (data && data.success && Array.isArray(data.results) && data.results.length) {
                                renderSuggestions(data.results);
                            } else {
                                if (AUTO_SUGGEST_DEBUG) console.log('[autosuggest] no results or not success', data && data.message);
                                clearSuggestDropdown();
                            }
                        })
                        .catch((err) => {
                            if (AUTO_SUGGEST_DEBUG) console.error('[autosuggest] error', err);
                            clearSuggestDropdown();
                        });
                }, 250);
            });
            // Hide dropdown on blur (with delay to allow click)
            schoolIdInput.addEventListener('blur', function() {
                setTimeout(clearSuggestDropdown, 200);
            });
        }
    const showLoginBtn = document.getElementById('show-login-btn');
    const showRegisterBtn = document.getElementById('show-register-btn');
    const loginForm = document.getElementById('login-form-container');
    const registerForm = document.getElementById('register-form-container');

    const forgotPasswordLink = document.getElementById('forgot-password-link');
    const forgotPasswordModal = document.getElementById('forgot-password-modal');
    const closeModalBtn = forgotPasswordModal.querySelector('.close-btn');
    const resetPasswordBtn = document.getElementById('reset-password-btn');
    const resetEmailInput = document.getElementById('reset-email');

    showLoginBtn.addEventListener('click', () => {
        loginForm.classList.remove('hidden');
        registerForm.classList.add('hidden');
        showLoginBtn.classList.add('active');
        showRegisterBtn.classList.remove('active');
    });

    showRegisterBtn.addEventListener('click', () => {
        registerForm.classList.remove('hidden');
        loginForm.classList.add('hidden');
        showRegisterBtn.classList.add('active');
        showLoginBtn.classList.remove('active');
    });

    // Initialize view based on URL hash or query param
    try {
        const hash = (window.location.hash || '').toLowerCase();
        const params = new URLSearchParams(window.location.search);
        const tab = (params.get('tab') || params.get('mode') || '').toLowerCase();

        if (hash === '#register' || tab === 'register') {
            showRegisterBtn.click();
        } else {
            showLoginBtn.click();
        }

        // Keep in sync if hash changes (e.g., navigating back/forward)
        window.addEventListener('hashchange', () => {
            const h = (window.location.hash || '').toLowerCase();
            if (h === '#register') {
                showRegisterBtn.click();
            } else {
                showLoginBtn.click();
            }
        });
    } catch (e) {
        // Fallback to login if any error occurs
        showLoginBtn.click();
    }

    // Handle registration via AJAX
    const registerFormElement = document.getElementById('register-form');
    if (registerFormElement) {
        const clearBtn = document.getElementById('register-clear-btn');
        if (clearBtn) {
            clearBtn.addEventListener('click', function() {
                registerFormElement.reset();
            });
        }

        const backToLoginLink = document.getElementById('back-to-login-link');
        if (backToLoginLink) {
            backToLoginLink.addEventListener('click', function(e) {
                e.preventDefault();
                showLoginBtn.click();
            });
        }
        registerFormElement.addEventListener('submit', async function(e) {
            e.preventDefault();

            const submitBtn = registerFormElement.querySelector('button[type="submit"]');
            submitBtn.disabled = true;
            submitBtn.textContent = 'Registering...';

            const formData = new FormData(registerFormElement);

            try {
                const response = await fetch('login/register.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                // Simple confirmation dialog
                const modal = document.createElement('div');
                modal.style.position = 'fixed';
                modal.style.left = '0';
                modal.style.top = '0';
                modal.style.width = '100%';
                modal.style.height = '100%';
                modal.style.display = 'flex';
                modal.style.alignItems = 'center';
                modal.style.justifyContent = 'center';
                modal.style.background = 'rgba(0,0,0,0.4)';
                modal.style.zIndex = 2000;

                const box = document.createElement('div');
                box.style.background = '#fff';
                box.style.padding = '20px';
                box.style.borderRadius = '8px';
                box.style.maxWidth = '420px';
                box.style.width = '90%';
                box.style.textAlign = 'center';

                box.innerHTML = `<h3 style="margin-top:0">${result.success ? 'Registration Successful' : 'Registration Failed'}</h3>
                    <p>${(result.message || '').replace(/\n/g, '<br>')}</p>`;

                const ok = document.createElement('button');
                ok.className = 'submit-btn';
                ok.textContent = result.success ? 'Go to Login' : 'Close';
                ok.style.marginTop = '12px';

                ok.addEventListener('click', function() {
                    document.body.removeChild(modal);
                    if (result.success) {
                        // Go back to login on success
                        showLoginBtn.click();
                        registerFormElement.reset();
                    }
                });

                box.appendChild(ok);
                modal.appendChild(box);
                document.body.appendChild(modal);

            } catch (error) {
                console.error('Registration error:', error);
                alert('Registration failed. Please try again.');
            } finally {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Register Account';
            }
        });
    }

    // Forgot password modal
    forgotPasswordLink.addEventListener('click', (e) => {
        e.preventDefault();
        forgotPasswordModal.classList.remove('hidden');
    });

    closeModalBtn.addEventListener('click', () => {
        forgotPasswordModal.classList.add('hidden');
    });

    window.addEventListener('click', (e) => {
        if (e.target === forgotPasswordModal) {
            forgotPasswordModal.classList.add('hidden');
        }
    });

    resetPasswordBtn.addEventListener('click', async () => {
        const email = resetEmailInput.value;
        if (!email) {
            alert('Please enter your email address.'); 
            return;
        }

        resetPasswordBtn.textContent = 'Sending...';
        resetPasswordBtn.disabled = true;

        let alertMessage = '';

        try {
            const response = await fetch('request_reset.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ email: email })
            });
 
            const result = await response.json();
            alertMessage = result.message;
 
            if (result.reset_link) {
                alertMessage += `\n\nReset Link: ${result.reset_link}`;
            }

            if (result.success) {
                forgotPasswordModal.classList.add('hidden');
                resetEmailInput.value = '';
            }

        } catch (error) {
            console.error('Error requesting password reset:', error);
            alertMessage = 'An unexpected error occurred. Please try again.';
        } finally {
            resetPasswordBtn.textContent = 'Send Reset Link';
            resetPasswordBtn.disabled = false;
            if (alertMessage) alert(alertMessage);
        }
    });
});