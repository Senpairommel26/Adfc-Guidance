<?php
require_once __DIR__ . '/../../../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

header('Content-Type: application/json');

try {
    $reminderSchedule = isset($_POST['reminder_schedule']) ? intval($_POST['reminder_schedule']) : 48;
    
    // In a real system, you would save these settings to a database table
    // For now, we'll just return success
    // Example: save to guidance_settings table
    
    $query = "
        INSERT INTO guidance_settings (setting_key, setting_value, description, category, updated_by) 
        VALUES ('default_reminder_hours', ?, 'Default reminder hours before appointment', 'appointments', ?)
        ON DUPLICATE KEY UPDATE setting_value = ?, updated_by = ?, updated_at = NOW()
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([$reminderSchedule, $_SESSION['UserID'], $reminderSchedule, $_SESSION['UserID']]);

    echo json_encode([
        'success' => true,
        'message' => 'Reminder settings updated successfully'
    ]);

} catch (Exception $e) {
    error_log("Reminder settings error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to update reminder settings: ' . $e->getMessage()
    ]);
}
?>