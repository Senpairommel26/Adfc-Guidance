<?php
require_once __DIR__ . '/../../../config.php';
require_once '../includes/appointment_functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

header('Content-Type: application/json');

try {
    $appointmentId = intval($_POST['appointment_id']);
    
    // Get appointment details for logging before delete
    $appointment = getAppointmentById($pdo, $appointmentId);
    if (!$appointment) {
        throw new Exception('Appointment not found');
    }
    
    // Hard delete from database
    $query = "DELETE FROM appointments WHERE appointment_id = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$appointmentId]);
    
    // Log activity
    logActivity('delete_appointment', 'appointments', $appointmentId, json_encode(['action' => 'deleted']));

        // Update case with next appointment date if case_id exists
        if (!empty($appointment['case_id'])) {
            $updateCaseStmt = $pdo->prepare("
                UPDATE cases SET 
                    next_appointment_date = (SELECT MIN(appointment_date) FROM appointments WHERE case_id = ? AND status = 'scheduled' AND appointment_date > NOW())
                WHERE case_id = ?
            ");
            $updateCaseStmt->execute([$appointment['case_id'], $appointment['case_id']]);
        }

    echo json_encode([
        'success' => true,
        'message' => 'Appointment deleted successfully'
    ]);

} catch (Exception $e) {
    error_log("Appointment deletion error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to cancel appointment: ' . $e->getMessage()
    ]);
}
?>