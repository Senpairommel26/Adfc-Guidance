<?php
require_once __DIR__ . '/../../../config.php';
require_once '../includes/appointment_functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

header('Content-Type: application/json');

try {
    $startDate = isset($_GET['start_date']) ? sanitizeInput($_GET['start_date']) : date('Y-m-01');
    $endDate = isset($_GET['end_date']) ? sanitizeInput($_GET['end_date']) : date('Y-m-t');
    $counselorId = isset($_GET['counselor_id']) ? intval($_GET['counselor_id']) : null;

    $query = "
        SELECT a.*, 
               CONCAT(stu.LName, ', ', stu.FName, ' ', COALESCE(stu.MName, '')) as student_name,
               u.Username as counselor_name,
               c.case_number
        FROM appointments a
        LEFT JOIN student stu ON a.StudID = stu.StudID
        LEFT JOIN users u ON a.UserID = u.UserID
        LEFT JOIN cases c ON a.case_id = c.case_id
        WHERE a.appointment_date BETWEEN ? AND ?
        AND a.status != 'cancelled'
    ";

    $params = [$startDate . ' 00:00:00', $endDate . ' 23:59:59'];

    if ($counselorId && $counselorId !== 'all') {
        $query .= " AND a.UserID = ?";
        $params[] = $counselorId;
    }

    $query .= " ORDER BY a.appointment_date ASC";

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $appointments = $stmt->fetchAll();

    $formattedAppointments = [];
    foreach ($appointments as $appointment) {
        $formattedAppointments[] = [
            'appointment_id' => $appointment['appointment_id'],
            'StudID' => $appointment['StudID'],
            'UserID' => $appointment['UserID'],
            'case_id' => $appointment['case_id'],
            'appointment_date' => $appointment['appointment_date'],
            'duration_minutes' => $appointment['duration_minutes'],
            'appointment_type' => $appointment['appointment_type'],
            'student_name' => $appointment['student_name'],
            'counselor_name' => $appointment['counselor_name'],
            'case_number' => $appointment['case_number'],
            'notes' => $appointment['notes'],
            'status' => $appointment['status']
        ];
    }

    echo json_encode([
        'success' => true,
        'appointments' => $formattedAppointments,
        'count' => count($formattedAppointments)
    ]);

} catch (Exception $e) {
    error_log("Appointments read error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch appointments: ' . $e->getMessage()
    ]);
}
?>