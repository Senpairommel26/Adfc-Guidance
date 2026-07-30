<?php
require_once '../../config.php';
require_once '../include/student_functions.php';

header('Content-Type: application/json');

if (!isLoggedIn() || ($_SESSION['user_role'] ?? '') !== 'Student') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$student_id = $_SESSION['user_id'];

$data = json_decode(file_get_contents('php://input'), true);
$appointmentId = $data['appointment_id'] ?? 0;

if (!$appointmentId) {
    echo json_encode(['success' => false, 'message' => 'Missing appointment ID']);
    exit;
}

try {
    $studId = getStudIdByUserId($student_id);
    if (!$studId) {
        echo json_encode(['success' => false, 'message' => 'Student record not found']);
        exit;
    }

    $pdo->beginTransaction();

    // Verify the appointment belongs to the student
    $stmt = $pdo->prepare("SELECT appointment_id, status, created_by FROM appointments WHERE appointment_id = ? AND StudID = ?");
    $stmt->execute([$appointmentId, $studId]);
    $appointment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$appointment) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Appointment not found or access denied']);
        exit;
    }

    // Only allow confirming if appointment was created by counselor
    if ($appointment['created_by'] == $student_id) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'You cannot confirm your own appointment request']);
        exit;
    }

    // Update status to Confirmed
    $updateStmt = $pdo->prepare("UPDATE appointments SET status = 'Confirmed', updated_at = NOW() WHERE appointment_id = ?");
    $updateStmt->execute([$appointmentId]);

    // Log activity
    if (function_exists('logActivity')) {
        logActivity('confirm_appointment', 'appointments', $appointmentId, json_encode([
            'old_status' => $appointment['status'],
            'new_status' => 'Confirmed'
        ]), $student_id);
    }

    $pdo->commit();

    echo json_encode(['success' => true, 'message' => 'Appointment confirmed successfully']);
} catch (PDOException $e) {
    if (isset($pdo)) {
        $pdo->rollBack();
    }
    error_log('Confirm appointment error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
