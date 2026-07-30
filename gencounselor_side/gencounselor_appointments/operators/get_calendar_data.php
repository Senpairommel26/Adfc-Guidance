<?php
require_once '../../../config.php';
require_once __DIR__ . '/../includes/gc_appointments_functions.php';

header('Content-Type: application/json');

if (!isLoggedIn() || (($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? '')) !== 'General Counselor')) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$currentUser = $_SESSION['user_id'] ?? ($_SESSION['UserID'] ?? null);

if (!$currentUser) {
    echo json_encode(['success' => false, 'message' => 'Missing user context.']);
    exit;
}

try {
    $weekStartParam = $_GET['week_start'] ?? '';
    $direction      = $_GET['direction'] ?? '';

    if ($weekStartParam) {
        $weekStart = new DateTime($weekStartParam);
    } else {
        $weekStart = new DateTime('Sunday this week');
    }

    if ($direction === 'prev') {
        $weekStart->modify('-7 days');
    } elseif ($direction === 'next') {
        $weekStart->modify('+7 days');
    }

    // Normalize to Sunday of the target week
    $weekStart->modify('Sunday this week');

    $weekEnd = clone $weekStart;
    $weekEnd->modify('+6 days');

    $helper       = new GeneralCounselorAppointmentsFunctions($currentUser);
    $appointments = $helper->getWeekAppointments($weekStart);

    // Build calendar structure similar to server-rendered view
    $timeSlots = [];
    for ($h = 8; $h <= 17; $h++) {
        $timeSlots[] = sprintf('%02d:00', $h);
    }

    $calendar = [];
    foreach ($appointments as $appt) {
        $startDt = new DateTime($appt['appointment_date']);
        $dayKey  = $startDt->format('Y-m-d');
        $slotKey = $startDt->format('H:00');

        if (!isset($calendar[$dayKey])) {
            $calendar[$dayKey] = [];
        }
        if (!isset($calendar[$dayKey][$slotKey])) {
            $calendar[$dayKey][$slotKey] = [];
        }

        $calendar[$dayKey][$slotKey][] = [
            'appointment_id'   => (int)($appt['appointment_id'] ?? 0),
            'FName'            => $appt['FName'] ?? '',
            'LName'            => $appt['LName'] ?? '',
            'appointment_type' => $appt['appointment_type'] ?? '',
        ];
    }

    $weekDays  = [];
    $todayStr  = (new DateTime())->format('Y-m-d');
    for ($i = 0; $i < 7; $i++) {
        $day = clone $weekStart;
        $day->modify('+' . $i . ' days');
        $dateStr = $day->format('Y-m-d');

        $weekDays[] = [
            'date'     => $dateStr,
            'label'    => $day->format('D j'),
            'is_today' => $dateStr === $todayStr,
        ];
    }

    echo json_encode([
        'success'            => true,
        'week_start'         => $weekStart->format('Y-m-d'),
        'week_end'           => $weekEnd->format('Y-m-d'),
        'month_label'        => $weekStart->format('F Y'),
        'range_label'        => $weekStart->format('M j') . ' - ' . $weekEnd->format('M j'),
        'appointment_count'  => count($appointments),
        'week_days'          => $weekDays,
        'time_slots'         => $timeSlots,
        'calendar'           => $calendar,
    ]);
} catch (Exception $e) {
    error_log('GC get_calendar_data error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch calendar data.',
    ]);
}
