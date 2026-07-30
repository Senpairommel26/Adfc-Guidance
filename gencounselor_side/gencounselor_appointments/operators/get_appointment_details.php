<?php
require_once '../../../config.php';
require_once '../../../admin_side/appointments/includes/appointment_functions.php';

header('Content-Type: application/json');

if (!isLoggedIn() || (($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? '')) !== 'General Counselor')) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$currentUser = $_SESSION['user_id'] ?? ($_SESSION['UserID'] ?? null);
$appointmentId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($appointmentId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid ID']);
    exit();
}

try {
    $appointment = getAppointmentById($pdo, $appointmentId);
    
    if (!$appointment) {
        echo json_encode(['success' => false, 'message' => 'Appointment not found']);
        exit();
    }

    // Check if the appointment belongs to the current user (optional, depending on requirements)
    // For now, assuming if they can see it in the list, they can view details.
    
    $studentName = $appointment['student_name'] ?? '';
    $schoolId    = $appointment['SchoolID'] ?? '';
    $caseNumber  = $appointment['case_number'] ?? '';
    $caseId      = $appointment['case_id'] ?? '';
    $status      = $appointment['status'] ?? '';
    $type        = $appointment['appointment_type'] ?? 'Session';
    $location    = $appointment['location'] ?? '';
    
    $start = new DateTime($appointment['appointment_date']);
    $end   = clone $start;
    $end->modify('+' . (int)($appointment['duration_minutes'] ?? 0) . ' minutes');
    
    $dateLabel = $start->format('F j, Y');
    $timeLabel = $start->format('g:i A') . ' - ' . $end->format('g:i A');

    echo json_encode([
        'success' => true,
        'data' => [
            'student_name' => $studentName,
            'school_id' => $schoolId,
            'case_number' => $caseNumber,
            'case_id' => $caseId,
            'date_label' => $dateLabel,
            'time_label' => $timeLabel,
            'type' => $type,
            'location' => $location,
            'status' => $status
        ]
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
