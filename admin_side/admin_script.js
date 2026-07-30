document.addEventListener('DOMContentLoaded', function() {
    const navItems = document.querySelectorAll('.nav-item');
    
    navItems.forEach(item => {
        item.addEventListener('click', function(e) {
            navItems.forEach(nav => nav.classList.remove('active'));
            this.classList.add('active');

            // Navigate to the child anchor's href when clicking anywhere on the item
            const link = this.querySelector('a.nav-link');
            if (link && link.getAttribute('href')) {
                window.location.href = link.getAttribute('href');
            }
        });
    });

    const notificationIcon = document.querySelector('.notification-icon');
    if (notificationIcon) {
        notificationIcon.addEventListener('click', function() {
            window.location.href = '../logs/index.php';
        });
    }

    const logoutButtons = document.querySelectorAll('.logout-btn');
    if (logoutButtons.length) {
        let modal = document.getElementById('logoutConfirmModal');

        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'logoutConfirmModal';
            modal.className = 'modal';
            modal.style.display = 'none';
            modal.innerHTML = `
                <div class="modal-content">
                    <div class="modal-header">
                        <h3>Confirm Logout</h3>
                        <span class="modal-close">&times;</span>
                    </div>
                    <div class="modal-body">
                        <p>Are you sure you want to log out of your session?</p>
                        <div class="modal-actions">
                            <button type="button" id="logoutCancelBtn" class="btn btn-secondary">Cancel</button>
                            <button type="button" id="logoutConfirmBtn" class="btn btn-primary">Logout</button>
                        </div>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
        }

        const closeBtn = modal.querySelector('.modal-close');
        const cancelBtn = document.getElementById('logoutCancelBtn');
        const confirmBtn = document.getElementById('logoutConfirmBtn');

        const fallbackHref = '/login/logout.php';
        let targetHref = fallbackHref;

        function openLogoutModal(event) {
            event.preventDefault();
            const link = event.currentTarget;
            const href = link.getAttribute('href') || link.getAttribute('data-logout-href');
            if (href) {
                targetHref = href;
            } else {
                targetHref = fallbackHref;
            }

            modal.style.display = 'block';
            if (document.body) {
                document.body.classList.add('modal-open');
            }
        }

        function closeLogoutModal() {
            modal.style.display = 'none';
            if (document.body) {
                document.body.classList.remove('modal-open');
            }
        }

        logoutButtons.forEach(function (btn) {
            btn.addEventListener('click', openLogoutModal);
        });

        if (closeBtn) {
            closeBtn.addEventListener('click', function (e) {
                e.preventDefault();
                closeLogoutModal();
            });
        }

        if (cancelBtn) {
            cancelBtn.addEventListener('click', function (e) {
                e.preventDefault();
                closeLogoutModal();
            });
        }

        if (confirmBtn) {
            confirmBtn.addEventListener('click', function (e) {
                e.preventDefault();
                window.location.href = targetHref || fallbackHref;
            });
        }

        window.addEventListener('click', function (e) {
            if (e.target === modal) {
                closeLogoutModal();
            }
        });
    }

    const dashboardCaseFilterBtn = document.getElementById('dashboard-case-filter');
    if (dashboardCaseFilterBtn) {
        dashboardCaseFilterBtn.addEventListener('click', function() {
            window.location.href = '../reports/index.php?report_type=case-type&time_range=current-year';
        });
    }

    const dashboardWorkloadExportBtn = document.getElementById('dashboard-workload-export');
    if (dashboardWorkloadExportBtn) {
        dashboardWorkloadExportBtn.addEventListener('click', function() {
            window.location.href = '../reports/index.php?report_type=counselor-workload&time_range=current-year';
        });
    }

    function toggleSidebar() {
        const sidebar = document.querySelector('.sidebar');
        sidebar.classList.toggle('collapsed');
    }

    function setActiveNavItem() {
        const currentPage = window.location.pathname.split('/').pop();
        const navLinks = document.querySelectorAll('.nav-link');
        
        navLinks.forEach(link => {
            const linkHref = link.getAttribute('href');
            if (linkHref === currentPage || (currentPage === '' && linkHref === 'index.php')) {
                link.parentElement.classList.add('active');
            }
        });
    }

    function applyAppearanceSettings() {
        var path = window.location.pathname || '';
        var prefix = '';
        if (path.toLowerCase().indexOf('/adfc_guidance/') === 0) {
            prefix = '/adfc_guidance';
        }
        var urls = [
            prefix + '/admin_side/guidance_settings/operations/get_settings.php',
            '/admin_side/guidance_settings/operations/get_settings.php'
        ];

        function applyFromData(data) {
            if (!data || !data.success || !data.settings) {
                return;
            }
            var flat = {};
            Object.keys(data.settings).forEach(function(category) {
                var group = data.settings[category];
                if (!Array.isArray(group)) {
                    return;
                }
                group.forEach(function(setting) {
                    if (setting && setting.setting_key !== undefined) {
                        flat[setting.setting_key] = setting.setting_value;
                    }
                });
            });
            var root = document.documentElement;
            if (!root) {
                return;
            }
            var theme = flat.theme || 'Light';
            if (theme === 'Auto') {
                var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                theme = prefersDark ? 'Dark' : 'Light';
            }
            root.setAttribute('data-theme', theme);
            var density = flat.compact_mode === '1' ? 'compact' : 'comfortable';
            root.setAttribute('data-density', density);
            var contrast = flat.high_contrast === '1' ? 'high' : 'normal';
            root.setAttribute('data-contrast', contrast);
        }

        function tryFetch(i) {
            if (i >= urls.length) {
                return;
            }
            fetch(urls[i], {
                method: 'GET',
                credentials: 'same-origin'
            })
                .then(function(response) {
                    if (!response.ok) {
                        return null;
                    }
                    return response.json();
                })
                .then(function(data) {
                    if (data && data.success) {
                        applyFromData(data);
                        return;
                    }
                    tryFetch(i + 1);
                })
                .catch(function() {
                    tryFetch(i + 1);
                });
        }

        tryFetch(0);
    }

    setActiveNavItem();
    applyAppearanceSettings();

    const avatarContainers = document.querySelectorAll('.user-avatar');
    avatarContainers.forEach(container => {
        const fileInput = container.querySelector('.user-avatar-input');
        const overlay = container.querySelector('.user-avatar-overlay');
        const img = container.querySelector('img');
        const userProfile = container.closest('.user-profile');
        const userId = userProfile ? userProfile.getAttribute('data-user-id') : null;

        if (!fileInput || !overlay || !img || !userId) {
            return;
        }

        function openPicker(e) {
            e.stopPropagation();
            fileInput.click();
        }

        overlay.addEventListener('click', openPicker);
        container.addEventListener('click', openPicker);

        fileInput.addEventListener('change', () => {
            const file = fileInput.files[0];
            if (!file) return;

            const reader = new FileReader();
            reader.onload = e => {
                img.src = e.target.result;
            };
            reader.readAsDataURL(file);

            const formData = new FormData();
            formData.append('profile_picture', file);
            formData.append('user_id', userId);

            fetch('../../admin_side/admin_dashboard/upload_user_picture.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (!data.success) {
                    alert(data.message || 'Failed to update profile picture.');
                }
            })
            .catch(() => {
                alert('An error occurred while uploading profile picture.');
            });
        });
    });
});