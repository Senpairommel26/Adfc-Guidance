// System Settings JavaScript
document.addEventListener('DOMContentLoaded', function() {
    const settingsForm = document.getElementById('settings-form');
    
    settingsForm.addEventListener('submit', function(e) {
        e.preventDefault();
        saveSettings();
    });
    
    // Initialize any dynamic behavior
    initializeSettings();
});

function initializeSettings() {
    // Add any initialization logic here
    console.log('System settings initialized');
}

async function saveSettings() {
    const form = document.getElementById('settings-form');
    const formData = new FormData(form);
    
    // Convert form data to object
    const settingsData = {};
    Array.prototype.forEach.call(form.elements, el => {
        // Handle checkboxes
        if (!el.name) {
            return;
        }
        if (el.type === 'checkbox') {
            settingsData[el.name] = el.checked ? '1' : '0';
        } else {
            settingsData[el.name] = el.value;
        }
    });
    
    try {
        const response = await fetch('operations/save_settings.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(settingsData)
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification(result.message, 'success');
            applyAppearanceFromForm(form);
        } else {
            showNotification(result.message, 'error');
        }
    } catch (error) {
        console.error('Error saving settings:', error);
        showNotification('Failed to save settings. Please try again.', 'error');
    }
}

function applyAppearanceFromForm(form) {
    const root = document.documentElement;
    if (!root) {
        return;
    }
    const themeSelect = form.querySelector('select[name="theme"]');
    let theme = themeSelect ? themeSelect.value : 'Light';
    if (theme === 'Auto') {
        const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
        theme = prefersDark ? 'Dark' : 'Light';
    }
    root.setAttribute('data-theme', theme);
    const compactInput = form.querySelector('input[name="compact_mode"]');
    const density = compactInput && compactInput.checked ? 'compact' : 'comfortable';
    root.setAttribute('data-density', density);
    const contrastInput = form.querySelector('input[name="high_contrast"]');
    const contrast = contrastInput && contrastInput.checked ? 'high' : 'normal';
    root.setAttribute('data-contrast', contrast);
}

function exportSettings() {
    window.open('operations/export_settings.php', '_blank');
}

function resetForm() {
    if (confirm('Are you sure you want to reset all changes?')) {
        document.getElementById('settings-form').reset();
    }
}

function showNotification(message, type = 'info') {
    // Create notification element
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
            .notification-success { border-left-color: var(--success); }
            .notification-error { border-left-color: var(--danger); }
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
