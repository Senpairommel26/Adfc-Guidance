<?php
// operations/update_appointment.php
require_once __DIR__ . '/../../../config.php';
require_once '../includes/appointment_functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

header('Content-Type: application/json');

try {
    // Check if this is an update
    if (!isset($_POST['appointment_id']) || empty($_POST['appointment_id'])) {
        throw new Exception('Appointment ID is required for updates');
    }

    $appointmentId = intval($_POST['appointment_id']);

    // Extract and validate data
    $appointmentDate = sanitizeInput($_POST['appointment_date']);
    $appointmentTime = sanitizeInput($_POST['appointment_time']);
    $duration = intval($_POST['appointment_duration']);
    $appointmentType = sanitizeInput($_POST['appointment_type']);
    $studentId = intval($_POST['student_id']);
    $counselorId = intval($_POST['assigned_counselor']);
    $caseId = !empty($_POST['case_id']) ? intval($_POST['case_id']) : null;
    $notes = sanitizeInput($_POST['appointment_notes'] ?? '');
    $sendReminder = isset($_POST['send_reminder']) ? 1 : 0;
    // Admin-managed updates default to Accepted when status is not explicitly provided
    $status = sanitizeInput($_POST['appointment_status'] ?? 'Accepted');
    $location = sanitizeInput($_POST['appointment_location'] ?? 'Guidance Office');
    $sendReminder = isset($_POST['send_reminder']) ? 1 : 0;

    // Combine date and time
    $appointmentDateTime = $appointmentDate . ' ' . $appointmentTime . ':00';

    // Validate required fields
    if (empty($appointmentDate) || empty($appointmentTime) || empty($studentId) || empty($counselorId)) {
        throw new Exception('All required fields must be filled');
    }

    // Check if appointment exists
    $stmt = $pdo->prepare("SELECT * FROM appointments WHERE appointment_id = ?");
    $stmt->execute([$appointmentId]);
    $existingAppointment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$existingAppointment) {
        throw new Exception('Appointment not found');
    }

    // Check counselor availability (excluding current appointment)
    $conflictingAppointments = checkCounselorAvailability($pdo, $counselorId, $appointmentDateTime, $duration, $appointmentId);
    if (!empty($conflictingAppointments)) {
        throw new Exception('Counselor is not available at the selected time. Please choose a different time.');
    }

    // Verify the counselor exists and has the correct role (any role containing 'Counselor' or Admin)
    $roleCheck = $pdo->prepare("SELECT UserID FROM guidance_users WHERE UserID = ? AND (Role LIKE '%Counselor%' OR Role = 'Admin')");
    $roleCheck->execute([$counselorId]);
    if (!$roleCheck->fetch()) {
        throw new Exception('Invalid counselor selected. Please select a valid counselor.');
    }

    // Update appointment
    $query = "
        UPDATE appointments SET
            case_id = ?,
            StudID = ?,
            UserID = ?,
            appointment_date = ?,
            duration_minutes = ?,
            appointment_type = ?,
            status = ?,
            location = ?,
            notes = ?,
            reminder_sent = ?,
            updated_at = NOW()
        WHERE appointment_id = ?
    ";

    $stmt = $pdo->prepare($query);
    $stmt->execute([
        $caseId,
        $studentId,
        $counselorId,
        $appointmentDateTime,
        $duration,
        $appointmentType,
        $status,
        $location,
        $notes,
        $sendReminder,
        $appointmentId
    ]);

    // Log activity
    logActivity('update_appointment', 'appointments', $appointmentId, json_encode([
        'appointment_date' => $appointmentDateTime,
        'student_id' => $studentId,
        'counselor_id' => $counselorId,
        'type' => $appointmentType,
        'notes' => $notes,
        'reminder_sent' => $sendReminder
    ]));

    echo json_encode([
        'success' => true,
        'message' => 'Appointment updated successfully',
        'appointment_id' => $appointmentId
    ]);

        // Update cases with next appointment dates if case_id changed or updated
        if ($caseId) {
            $updateCaseStmt = $pdo->prepare("
                UPDATE cases SET 
                    next_appointment_date = (SELECT MIN(appointment_date) FROM appointments WHERE case_id = ? AND status = 'scheduled' AND appointment_date > NOW())
                WHERE case_id = ?
            ");
            $updateCaseStmt->execute([$caseId, $caseId]);
        }
    
        // Also update old case if case_id changed
        if ($existingAppointment['case_id'] && $existingAppointment['case_id'] != $caseId) {
            $updateOldCaseStmt = $pdo->prepare("
                UPDATE cases SET 
                    next_appointment_date = (SELECT MIN(appointment_date) FROM appointments WHERE case_id = ? AND status = 'scheduled' AND appointment_date > NOW())
                WHERE case_id = ?
            ");
            $updateOldCaseStmt->execute([$existingAppointment['case_id'], $existingAppointment['case_id']]);
        }

} catch (Exception $e) {
    error_log("Appointment update error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to update appointment: ' . $e->getMessage()
    ]);
}
?>