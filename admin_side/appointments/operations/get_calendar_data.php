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
    $year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
    $month = isset($_GET['month']) ? intval($_GET['month']) : date('n');
    $counselorId = isset($_GET['counselor_id']) ? sanitizeInput($_GET['counselor_id']) : 'all';
    
    // Calculate start and end dates for the month
    $startDate = date('Y-m-01', mktime(0, 0, 0, $month, 1, $year));
    $endDate = date('Y-m-t', mktime(0, 0, 0, $month, 1, $year));
    
    // Get appointments for the month
    $appointments = getAppointmentsByDateRange($pdo, $startDate . ' 00:00:00', $endDate . ' 23:59:59');
    
    // Filter out 'scheduled' status (pending requests)
    $appointments = array_filter($appointments, function($appt) {
        return $appt['status'] !== 'scheduled';
    });
    
    // Filter by counselor if specified
    if ($counselorId && $counselorId !== 'all') {
        $appointments = array_filter($appointments, function($appt) use ($counselorId) {
            return $appt['UserID'] == $counselorId;
        });
    }
    
    // Format appointments for calendar
    $calendarData = [];
    foreach ($appointments as $appointment) {
        $date = date('Y-m-d', strtotime($appointment['appointment_date']));
        $time = date('g:i A', strtotime($appointment['appointment_date']));
        
        if (!isset($calendarData[$date])) {
            $calendarData[$date] = [];
        }
        
        $calendarData[$date][] = [
            'id' => $appointment['appointment_id'],
            'time' => $time,
            'title' => $appointment['student_name'],
            'type' => $appointment['appointment_type'],
            'duration' => $appointment['duration_minutes'],
            'counselor' => $appointment['counselor_name'],
            'status' => $appointment['status']
        ];
    }

    echo json_encode([
        'success' => true,
        'calendar_data' => $calendarData,
        'month' => $month,
        'year' => $year,
        'appointment_count' => count($appointments)
    ]);

} catch (Exception $e) {
    error_log("Calendar data error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch calendar data: ' . $e->getMessage()
    ]);
}
?>