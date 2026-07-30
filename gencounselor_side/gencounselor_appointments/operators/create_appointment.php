<?php
require_once '../../../config.php';
require_once __DIR__ . '/../includes/gc_appointments_functions.php';

header('Content-Type: application/json');

if (!isLoggedIn() || (($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? '')) !== 'General Counselor')) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$currentUser = $_SESSION['user_id'] ?? ($_SESSION['UserID'] ?? null);

$caseId          = isset($_POST['case_id']) ? (int)$_POST['case_id'] : 0;
$appointmentDate = $_POST['appointment_date'] ?? '';
$appointmentTime = $_POST['appointment_time'] ?? '';
$duration        = $_POST['duration'] ?? '';

if ($caseId <= 0 || !$appointmentDate || !$appointmentTime || !$duration) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields.']);
    exit;
}

// Enforce counselor availability toggle
$availabilityHelper = new GeneralCounselorAppointmentsFunctions($currentUser);
if (!$availabilityHelper->isCounselorAvailable()) {
    echo json_encode(['success' => false, 'message' => 'You are currently marked as unavailable for new bookings.']);
    exit;
}

$durationMinutes = 30;
if ($duration === '45m') {
    $durationMinutes = 45;
} elseif ($duration === '1h') {
    $durationMinutes = 60;
}

$dtString = $appointmentDate . ' ' . $appointmentTime . ':00';
$dt       = date('Y-m-d H:i:s', strtotime($dtString));

try {
    $pdo->beginTransaction();

    $studId = null;
    $stmt   = $pdo->prepare('SELECT sg.StudID FROM cases c LEFT JOIN student_guidance sg ON c.StudGuidance_ID = sg.StudGuidance_ID WHERE c.case_id = ? LIMIT 1');
    $stmt->execute([$caseId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $studId = (int)$row['StudID'];
    }

    $location        = $_POST['location'] ?? 'Counseling Office';
    $appointmentType = $_POST['appointment_type'] ?? 'Counseling Session';

    $insertSql = '
        INSERT INTO appointments 
            (case_id, StudID, UserID, appointment_date, duration_minutes, appointment_type, location, status, notes, reminder_sent, created_by, created_at, updated_at)
        VALUES 
            (:case_id, :stud_id, :user_id, :appointment_date, :duration_minutes, :appointment_type, :location, :status, :notes, :reminder_sent, :created_by, NOW(), NOW())
    ';
    $stmt = $pdo->prepare($insertSql);
    $stmt->execute([
        ':case_id'          => $caseId,
        ':stud_id'          => $studId,
        ':user_id'          => $currentUser,
        ':appointment_date' => $dt,
        ':duration_minutes' => $durationMinutes,
        ':appointment_type' => $appointmentType,
        ':location'         => $location,
        ':status'           => 'Scheduled',
        ':notes'            => '',
        ':reminder_sent'    => 0,
        ':created_by'       => $currentUser,
    ]);

    $appointmentId = (int)$pdo->lastInsertId();

    $updateSql = 'UPDATE cases SET next_appointment_date = :next_date, updated_at = NOW() WHERE case_id = :case_id';
    $stmt      = $pdo->prepare($updateSql);
    $stmt->execute([
        ':next_date' => $dt,
        ':case_id'   => $caseId,
    ]);

    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

    $newValues = [
        'case_id'          => $caseId,
        'StudID'           => $studId,
        'UserID'           => $currentUser,
        'appointment_date' => $dt,
        'duration_minutes' => $durationMinutes,
        'appointment_type' => $appointmentType,
        'location'         => $location,
        'status'           => 'Scheduled',
    ];

    $logSql = '
        INSERT INTO activity_logs 
            (UserID, action, table_name, record_id, old_values, new_values, ip_address, user_agent, created_at)
        VALUES
            (:user_id, :action, :table_name, :record_id, :old_values, :new_values, :ip_address, :user_agent, NOW())
    ';
    $stmt = $pdo->prepare($logSql);
    $stmt->execute([
        ':user_id'    => $currentUser,
        ':action'     => 'create',
        ':table_name' => 'appointments',
        ':record_id'  => $appointmentId,
        ':old_values' => null,
        ':new_values' => json_encode($newValues),
        ':ip_address' => $ipAddress,
        ':user_agent' => $userAgent,
    ]);

    $pdo->commit();

    echo json_encode(['success' => true, 'message' => 'Appointment created successfully.']);
} catch (PDOException $e) {
    $pdo->rollBack();
    error_log('GC create_appointment error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error while creating appointment.']);
}
