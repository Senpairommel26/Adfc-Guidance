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
    
    // Combine date and time
    $appointmentDateTime = $appointmentDate . ' ' . $appointmentTime . ':00';
    $location = sanitizeInput($_POST['appointment_location'] ?? 'Guidance Office');
    
    // If Admin is creating the appointment, default to 'Accepted' so it shows on calendar
    // If Student is creating (via other endpoint), it defaults to 'scheduled' (Pending)
    $status = sanitizeInput($_POST['appointment_status'] ?? 'Accepted');
    
    // If counselor not provided, try to infer from student's active case counselor
    if (empty($counselorId) && !empty($studentId)) {
        // Try to find most recent active counselor assigned to any case for this student
        // $studentId is StudID from student_guidance table
        $inferStmt = $pdo->prepare("SELECT cc.UserID FROM case_counselors cc 
                                    JOIN cases c ON cc.case_id = c.case_id 
                                    JOIN student_guidance sg ON c.StudGuidance_ID = sg.StudGuidance_ID 
                                    WHERE sg.StudID = ? AND cc.removed_date IS NULL 
                                    ORDER BY cc.assigned_date DESC LIMIT 1");
        $inferStmt->execute([$studentId]);
        $inferRow = $inferStmt->fetch(PDO::FETCH_ASSOC);
        if ($inferRow && !empty($inferRow['UserID'])) {
            $counselorId = intval($inferRow['UserID']);
        }
    }

    // If no case_id provided, try to infer the student's most recent active case and use it
    if (empty($caseId) && !empty($studentId)) {
        $caseInferStmt = $pdo->prepare("SELECT c.case_id FROM cases c 
                                        JOIN student_guidance sg ON c.StudGuidance_ID = sg.StudGuidance_ID 
                                        WHERE sg.StudID = ? 
                                        AND (c.status_id IS NULL OR c.status_id NOT IN (SELECT status_id FROM case_statuses WHERE status_name = 'Closed')) 
                                        ORDER BY c.case_opened_date DESC LIMIT 1");
        $caseInferStmt->execute([$studentId]);
        $caseInferRow = $caseInferStmt->fetch(PDO::FETCH_ASSOC);
        if ($caseInferRow && !empty($caseInferRow['case_id'])) {
            $caseId = intval($caseInferRow['case_id']);
        }
    }

    // If still no counselor and a case_id was provided, try to get counselor from that case
    if (empty($counselorId) && !empty($caseId)) {
        $caseStmt = $pdo->prepare("SELECT cc.UserID FROM case_counselors cc WHERE cc.case_id = ? AND cc.removed_date IS NULL ORDER BY cc.assigned_date DESC LIMIT 1");
        $caseStmt->execute([$caseId]);
        $caseRow = $caseStmt->fetch(PDO::FETCH_ASSOC);
        if ($caseRow && !empty($caseRow['UserID'])) {
            $counselorId = intval($caseRow['UserID']);
        }
    }

    // Validate required fields
    if (empty($appointmentDate) || empty($appointmentTime) || empty($studentId) || empty($counselorId)) {
        throw new Exception('All required fields must be filled');
    }
    
    // Verify the counselor exists and has the correct role (any role containing 'Counselor' or Admin)
    $stmt = $pdo->prepare("SELECT UserID FROM guidance_users WHERE UserID = ? AND (Role LIKE '%Counselor%' OR Role = 'Admin')");
    $stmt->execute([$counselorId]);
    if (!$stmt->fetch()) {
        throw new Exception('Invalid counselor selected. Please select a valid counselor.');
    }
    
    // Check counselor availability
    $conflictingAppointments = checkCounselorAvailability($pdo, $counselorId, $appointmentDateTime, $duration);
    if (!empty($conflictingAppointments)) {
        throw new Exception('Counselor is not available at the selected time. Please choose a different time.');
    }
    
    // Create appointment
    $query = "
        INSERT INTO appointments (
            case_id, StudID, UserID, appointment_date, duration_minutes, 
            appointment_type, location, status, notes, reminder_sent, 
            created_by, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([
        $caseId,
        $studentId,
        $counselorId,
        $appointmentDateTime,
        $duration,
        $appointmentType,
        $location,
        $status,
        $notes,
        $sendReminder,
        $_SESSION['UserID']
    ]);
    
    $appointmentId = $pdo->lastInsertId();
    
    // Log activity
    logActivity('create_appointment', 'appointments', $appointmentId, json_encode([
        'appointment_date' => $appointmentDateTime,
        'student_id' => $studentId,
        'counselor_id' => $counselorId,
        'type' => $appointmentType
    ]));

        // Update case with next appointment date if case_id is provided
        if ($caseId) {
            $updateCaseStmt = $pdo->prepare("
                UPDATE cases SET 
                    next_appointment_date = (SELECT MIN(appointment_date) FROM appointments WHERE case_id = ? AND status = 'scheduled' AND appointment_date > NOW())
                WHERE case_id = ?
            ");
            $updateCaseStmt->execute([$caseId, $caseId]);
        }
    
    // If reminder is requested, schedule it (in a real system, this would integrate with a notification system)
    if ($sendReminder) {
        // This would typically add to a notification queue
        // For now, we just log it
        error_log("Reminder scheduled for appointment ID: $appointmentId");
    }

    echo json_encode([
        'success' => true,
        'message' => 'Appointment scheduled successfully',
        'appointment_id' => $appointmentId
    ]);

} catch (Exception $e) {
    error_log("Appointment creation error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to schedule appointment: ' . $e->getMessage()
    ]);
}
?>