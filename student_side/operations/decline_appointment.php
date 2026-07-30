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
$reason = $data['reason'] ?? '';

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
    $stmt = $pdo->prepare("SELECT appointment_id, status, created_by, notes FROM appointments WHERE appointment_id = ? AND StudID = ?");
    $stmt->execute([$appointmentId, $studId]);
    $appointment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$appointment) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Appointment not found or access denied']);
        exit;
    }

    // Only allow declining if appointment was created by counselor
    if ($appointment['created_by'] == $student_id) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Use cancel instead for appointments you created']);
        exit;
    }

    // Append reason to notes
    $updatedNotes = $appointment['notes'];
    if ($reason) {
        $updatedNotes .= "\n\n[Student declined - Reason: " . $reason . "]";
    } else {
        $updatedNotes .= "\n\n[Student declined this appointment]";
    }

    // Update status to Declined
    $updateStmt = $pdo->prepare("UPDATE appointments SET status = 'Declined', notes = ?, updated_at = NOW() WHERE appointment_id = ?");
    $updateStmt->execute([$updatedNotes, $appointmentId]);

    // Log activity
    if (function_exists('logActivity')) {
        logActivity('decline_appointment', 'appointments', $appointmentId, json_encode([
            'old_status' => $appointment['status'],
            'new_status' => 'Declined',
            'reason' => $reason
        ]), $student_id);
    }

    $pdo->commit();

    echo json_encode(['success' => true, 'message' => 'Appointment declined. Your counselor has been notified.']);
} catch (PDOException $e) {
    if (isset($pdo)) {
        $pdo->rollBack();
    }
    error_log('Decline appointment error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
