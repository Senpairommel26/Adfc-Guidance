<?php
// Guidance Settings Main Page
require_once '../../config.php';
if (!isAdmin()) {
    header('Location: ../../login_section.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Guidance Settings</title>
    <link rel="stylesheet" href="../admin_base.css">
    <link rel="stylesheet" href="guidance_settings.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Compact Toggle Switch */
        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 52px;  /* Reduced width */
            height: 26px; /* Reduced height */
            flex-shrink: 0;
        }
        
        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .toggle-switch .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            border-radius: 13px; /* Half of height */
            transition: .3s;
        }
        
        .toggle-switch .slider:before {
            position: absolute;
            content: "";
            height: 20px;
            width: 20px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            border-radius: 50%;
            transition: .3s;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }
        
        .toggle-switch input:checked + .slider {
            background-color: #4CAF50;
        }
        
        .toggle-switch input:checked + .slider:before {
            transform: translateX(26px); /* 52px - 20px - 3px*2 */
        }
        
        /* Hide the ON/OFF text */
        .slider:after {
            display: none;
        }
        
        /* Settings Card Styles */
        .settings-card {
            max-width: 420px;
            min-width: 300px;
            padding: 24px 20px 16px 20px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            background: #fff;
            margin-bottom: 20px;
            border: 1px solid #eaeaea;
        }
        
        .settings-card h2 {
            font-size: 1.15em;
            color: #2c5282;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            padding-bottom: 12px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .settings-card h2 i {
            font-size: 1em;
            color: #4a5568;
        }
        
        .settings-card .setting-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 12px;
            padding: 8px 0;
        }
        
        .settings-card label {
            font-weight: 500;
            color: #374151;
            font-size: 0.95em;
            flex: 1;
            min-width: 160px;
        }
        
        .settings-card .setting-desc {
            font-size: 0.85em;
            color: #6b7280;
            margin-top: -8px;
            margin-bottom: 12px;
            line-height: 1.4;
            padding: 0 2px;
        }
        
        .settings-card input[type="text"],
        .settings-card select {
            padding: 8px 12px;
            width: 180px;
            border: 1px solid #d1d9e6;
            border-radius: 6px;
            font-size: 0.95em;
            background: #f8fafc;
            transition: all 0.2s;
        }
        
        .settings-card input[type="text"]:focus,
        .settings-card select:focus {
            border-color: #4299e1;
            box-shadow: 0 0 0 3px rgba(66, 153, 225, 0.15);
            outline: none;
            background: #fff;
        }
        
        .settings-card select {
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='%236b7280' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 12px center;
            padding-right: 36px;
        }
        
        .settings-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 24px;
            margin-top: 20px;
        }
        
        .settings-header {
            margin-bottom: 24px;
        }
        
        .settings-header h1 {
            font-size: 1.8em;
            color: #1a365d;
            margin-bottom: 8px;
        }
        
        .settings-header p {
            color: #718096;
            font-size: 0.95em;
        }
        
        button[type="submit"] {
            background: #4299e1;
            color: white;
            border: none;
            padding: 12px 28px;
            border-radius: 8px;
            font-size: 1em;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            margin-top: 32px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        button[type="submit"]:hover {
            background: #3182ce;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(66, 153, 225, 0.2);
        }
        
        button[type="submit"]:active {
            transform: translateY(0);
        }
        
        button[type="submit"] i {
            font-size: 0.9em;
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .settings-grid {
                grid-template-columns: 1fr;
            }
            
            .settings-card {
                max-width: 100%;
                min-width: auto;
            }
            
            .settings-card .setting-row {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
            }
            
            .settings-card input[type="text"],
            .settings-card select {
                width: 100%;
                max-width: 100%;
            }
            
            .toggle-switch {
                align-self: flex-start;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-layout">
        <?php include '../sidebar.php'; ?>
        <main class="main-content">
            <header class="topbar">
                <div class="page-title">Guidance Settings</div>
            </header>
            <section class="content-area">
                <div class="settings-container">
                    <div class="settings-header">
                        <h1>Guidance System Settings</h1>
                        <p>Manage system-wide configuration and preferences for the guidance platform.</p>
                    </div>
                    <?php
                    // Load all settings grouped by category, removing duplicates by setting_key
                    $settings = [];
                    $seen = [];
                    try {
                        $stmt = $pdo->query("SELECT * FROM guidance_settings ORDER BY category, setting_id");
                        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                            $cat = $row['category'] ?: 'general';
                            $key = $row['setting_key'];
                            if (!isset($seen[$cat])) $seen[$cat] = [];
                            if (!in_array($key, $seen[$cat])) {
                                $settings[$cat][] = $row;
                                $seen[$cat][] = $key;
                            }
                        }
                    } catch (PDOException $e) {
                        echo '<div class="error">Failed to load settings.</div>';
                    }
                    ?>
                    
                    <form id="settings-form">
                        <div class="settings-grid">
                        <?php
                        $categoryIcons = [
                            'general' => 'fa-cog',
                            'user_management' => 'fa-users',
                            'notifications' => 'fa-bell',
                            'data_management' => 'fa-database',
                            'security' => 'fa-shield-alt',
                            'appearance' => 'fa-paint-brush',
                            'appointments' => 'fa-calendar-check',
                        ];
                        ?>
                        <?php foreach ($settings as $category => $catSettings): ?>
                            <div class="settings-card">
                                <h2><i class="fas <?= $categoryIcons[$category] ?? 'fa-cog' ?>"></i> <?= ucwords(str_replace('_', ' ', $category)) ?> Settings</h2>
                                <div style="display: flex; flex-direction: column; gap: 8px;">
                                <?php foreach ($catSettings as $setting): ?>
                                    <?php if ($category === 'general' && strpos($setting['setting_key'], 'counselor_availability') === 0) continue; ?>
                                    <div class="setting-row">
                                        <label for="setting_<?= htmlspecialchars($setting['setting_key']) ?>">
                                            <?= htmlspecialchars($setting['description'] ?: $setting['setting_key']) ?>
                                        </label>
                                        <?php
                                        $inputType = 'text';
                                        $hasDesc = !empty($setting['description']) && $setting['description'] !== $setting['setting_key'];
                                        if (in_array($setting['setting_key'], ['allow_registration','require_approval','email_notifications','appointment_reminders','case_updates','anonymize_records','two_factor_auth','password_policy','high_contrast','compact_mode'])) {
                                            $inputType = 'checkbox';
                                        } elseif (in_array($setting['setting_key'], ['theme'])) {
                                            $inputType = 'select_theme';
                                        } elseif (in_array($setting['setting_key'], ['language'])) {
                                            $inputType = 'select_language';
                                        } elseif (in_array($setting['setting_key'], ['school_year'])) {
                                            $inputType = 'select_school_year';
                                        } elseif (in_array($setting['setting_key'], ['timezone'])) {
                                            $inputType = 'select_timezone';
                                        } elseif (in_array($setting['setting_key'], ['date_format'])) {
                                            $inputType = 'select_date_format';
                                        } elseif (in_array($setting['setting_key'], ['reminder_time'])) {
                                            $inputType = 'select_reminder_time';
                                        }
                                        ?>
                                        <?php if ($inputType === 'checkbox'): ?>
                                            <label class="toggle-switch">
                                                <input type="checkbox" 
                                                       id="setting_<?= htmlspecialchars($setting['setting_key']) ?>" 
                                                       name="<?= htmlspecialchars($setting['setting_key']) ?>" 
                                                       value="1" 
                                                       <?= $setting['setting_value'] == '1' ? 'checked' : '' ?>>
                                                <span class="slider"></span>
                                            </label>
                                        <?php elseif ($inputType === 'select_theme'): ?>
                                            <select id="setting_<?= htmlspecialchars($setting['setting_key']) ?>" name="<?= htmlspecialchars($setting['setting_key']) ?>">
                                                <option value="Light" <?= $setting['setting_value'] == 'Light' ? 'selected' : '' ?>>Light</option>
                                                <option value="Dark" <?= $setting['setting_value'] == 'Dark' ? 'selected' : '' ?>>Dark</option>
                                                <option value="Auto" <?= $setting['setting_value'] == 'Auto' ? 'selected' : '' ?>>Auto (System)</option>
                                            </select>
                                        <?php elseif ($inputType === 'select_language'): ?>
                                            <select id="setting_<?= htmlspecialchars($setting['setting_key']) ?>" name="<?= htmlspecialchars($setting['setting_key']) ?>">
                                                <option value="English" <?= $setting['setting_value'] == 'English' ? 'selected' : '' ?>>English</option>
                                                <option value="Filipino" <?= $setting['setting_value'] == 'Filipino' ? 'selected' : '' ?>>Filipino</option>
                                            </select>
                                        <?php elseif ($inputType === 'select_school_year'): ?>
                                            <select id="setting_<?= htmlspecialchars($setting['setting_key']) ?>" name="<?= htmlspecialchars($setting['setting_key']) ?>">
                                                <?php for ($y = date('Y')+1; $y >= date('Y')-4; $y--): ?>
                                                    <?php $sy = ($y-1).'-'.$y; ?>
                                                    <option value="<?= $sy ?>" <?= $setting['setting_value'] == $sy ? 'selected' : '' ?>><?= $sy ?></option>
                                                <?php endfor; ?>
                                            </select>
                                        <?php elseif ($inputType === 'select_timezone'): ?>
                                            <select id="setting_<?= htmlspecialchars($setting['setting_key']) ?>" name="<?= htmlspecialchars($setting['setting_key']) ?>">
                                                <option value="Asia/Manila" <?= $setting['setting_value'] == 'Asia/Manila' ? 'selected' : '' ?>>Asia/Manila (UTC+8)</option>
                                                <option value="UTC" <?= $setting['setting_value'] == 'UTC' ? 'selected' : '' ?>>UTC</option>
                                                <option value="America/New_York" <?= $setting['setting_value'] == 'America/New_York' ? 'selected' : '' ?>>Eastern Time (ET)</option>
                                            </select>
                                        <?php elseif ($inputType === 'select_date_format'): ?>
                                            <select id="setting_<?= htmlspecialchars($setting['setting_key']) ?>" name="<?= htmlspecialchars($setting['setting_key']) ?>">
                                                <option value="MM/DD/YYYY" <?= $setting['setting_value'] == 'MM/DD/YYYY' ? 'selected' : '' ?>>MM/DD/YYYY</option>
                                                <option value="DD/MM/YYYY" <?= $setting['setting_value'] == 'DD/MM/YYYY' ? 'selected' : '' ?>>DD/MM/YYYY</option>
                                                <option value="YYYY-MM-DD" <?= $setting['setting_value'] == 'YYYY-MM-DD' ? 'selected' : '' ?>>YYYY-MM-DD (ISO)</option>
                                            </select>
                                        <?php elseif ($inputType === 'select_reminder_time'): ?>
                                            <select id="setting_<?= htmlspecialchars($setting['setting_key']) ?>" name="<?= htmlspecialchars($setting['setting_key']) ?>">
                                                <option value="1 hour" <?= $setting['setting_value'] == '1 hour' ? 'selected' : '' ?>>1 hour before</option>
                                                <option value="2 hours" <?= $setting['setting_value'] == '2 hours' ? 'selected' : '' ?>>2 hours before</option>
                                                <option value="24 hours" <?= $setting['setting_value'] == '24 hours' ? 'selected' : '' ?>>1 day before</option>
                                                <option value="48 hours" <?= $setting['setting_value'] == '48 hours' ? 'selected' : '' ?>>2 days before</option>
                                            </select>
                                        <?php else: ?>
                                            <input type="text" 
                                                   id="setting_<?= htmlspecialchars($setting['setting_key']) ?>" 
                                                   name="<?= htmlspecialchars($setting['setting_key']) ?>" 
                                                   value="<?= htmlspecialchars($setting['setting_value']) ?>"
                                                   placeholder="Enter value...">
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($hasDesc): ?>
                                        <div class="setting-desc"><?= htmlspecialchars($setting['description']) ?></div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        </div>
                        <button type="submit" class="action-btn">
                            <i class="fas fa-save"></i> Save All Settings
                        </button>
                    </form>
                </div>
            </section>
        </main>
    </div>
    <script src="guidance_settings.js"></script>
</body>
</html>