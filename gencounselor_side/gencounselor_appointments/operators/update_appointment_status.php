<?php
require_once '../../../config.php';

header('Content-Type: application/json');

if (!isLoggedIn() || (($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? '')) !== 'General Counselor')) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$currentUser    = $_SESSION['user_id'] ?? ($_SESSION['UserID'] ?? null);
$appointmentId  = isset($_POST['appointment_id']) ? (int)$_POST['appointment_id'] : 0;
$newStatus      = $_POST['new_status'] ?? '';
$reason         = trim($_POST['reason'] ?? '');

$allowedStatuses = ['Cancelled', 'Reschedule Requested', 'Accepted', 'Rejected'];

if ($appointmentId <= 0 || !in_array($newStatus, $allowedStatuses, true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid request data.']);
    exit();
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT appointment_id, status, appointment_date, case_id, StudID, UserID, notes FROM appointments WHERE appointment_id = ? FOR UPDATE');
    $stmt->execute([$appointmentId]);
    $appointment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$appointment) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Appointment not found.']);
        exit();
    }

    $oldValues = [
        'status'           => $appointment['status'],
        'appointment_date' => $appointment['appointment_date'],
        'notes'            => $appointment['notes'] ?? null,
        'UserID'           => $appointment['UserID'],
    ];
    $newNotes = $appointment['notes'] ?? null;
    
    // If accepting an unassigned appointment, assign it to the current counselor
    $assignCounselor = false;
    if ($newStatus === 'Accepted' && $appointment['UserID'] === null) {
        $assignCounselor = true;
    }

    if ($newStatus === 'Rejected' && $reason !== '') {
        $existingNotes = trim((string)($appointment['notes'] ?? ''));
        if ($existingNotes !== '') {
            $newNotes = 'Rejection reason: ' . $reason . "\n\n" . $existingNotes;
        } else {
            $newNotes = 'Rejection reason: ' . $reason;
        }

        $updateSql = 'UPDATE appointments SET status = :status, notes = :notes, updated_at = NOW() WHERE appointment_id = :id';
        $stmt      = $pdo->prepare($updateSql);
        $stmt->execute([
            ':status' => $newStatus,
            ':notes'  => $newNotes,
            ':id'     => $appointmentId,
        ]);
    } elseif ($assignCounselor) {
        // Accept and assign counselor
        $updateSql = 'UPDATE appointments SET status = :status, UserID = :counselor_id, updated_at = NOW() WHERE appointment_id = :id';
        $stmt      = $pdo->prepare($updateSql);
        $stmt->execute([
            ':status' => $newStatus,
            ':counselor_id' => $currentUser,
            ':id'     => $appointmentId,
        ]);
    } else {
        $updateSql = 'UPDATE appointments SET status = :status, updated_at = NOW() WHERE appointment_id = :id';
        $stmt      = $pdo->prepare($updateSql);
        $stmt->execute([
            ':status' => $newStatus,
            ':id'     => $appointmentId,
        ]);
    }

    if (!empty($appointment['case_id'])) {
        $caseUpdateSql = 'UPDATE cases SET updated_at = NOW() WHERE case_id = :case_id';
        $stmt          = $pdo->prepare($caseUpdateSql);
        $stmt->execute([':case_id' => $appointment['case_id']]);
    }

    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

    $newValues = $oldValues;
    $newValues['status'] = $newStatus;
    if (array_key_exists('notes', $newValues)) {
        $newValues['notes'] = $newNotes;
    }
    if ($assignCounselor) {
        $newValues['UserID'] = $currentUser;
    }

    $logSql = '
        INSERT INTO activity_logs 
            (UserID, action, table_name, record_id, old_values, new_values, ip_address, user_agent, created_at)
        VALUES
            (:user_id, :action, :table_name, :record_id, :old_values, :new_values, :ip_address, :user_agent, NOW())
    ';
    $stmt = $pdo->prepare($logSql);
    $stmt->execute([
        ':user_id'    => $currentUser,
        ':action'     => 'update',
        ':table_name' => 'appointments',
        ':record_id'  => $appointmentId,
        ':old_values' => json_encode($oldValues),
        ':new_values' => json_encode($newValues),
        ':ip_address' => $ipAddress,
        ':user_agent' => $userAgent,
    ]);

    $pdo->commit();

    echo json_encode(['success' => true, 'message' => 'Appointment status updated.']);
} catch (PDOException $e) {
    $pdo->rollBack();
    error_log('GC update_appointment_status error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error while updating appointment.']);
}
