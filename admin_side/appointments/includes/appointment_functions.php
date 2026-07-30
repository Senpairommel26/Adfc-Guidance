<?php
// Appointment Management Functions

function getTodaysAppointments($pdo) {
    $query = "
        SELECT a.*, 
               CONCAT(stu.LName, ', ', stu.FName, ' ', COALESCE(stu.MName, '')) as student_name,
               u.Username as counselor_name,
               c.case_number,
               creator.Username as created_by_name,
               creator.Role as created_by_role
        FROM appointments a
        LEFT JOIN student stu ON a.StudID = stu.StudID
        LEFT JOIN users u ON a.UserID = u.UserID
        LEFT JOIN cases c ON a.case_id = c.case_id
        LEFT JOIN users creator ON a.created_by = creator.UserID
        WHERE DATE(a.appointment_date) = CURDATE() 
        AND a.status != 'cancelled' AND a.status != 'scheduled'
        ORDER BY a.appointment_date ASC
    ";
    $stmt = $pdo->query($query);
    return $stmt->fetchAll();
}

function getActiveStudents($pdo) {
    $query = "
        SELECT sg.StudID, stu.SchoolID,
               CONCAT(stu.LName, ', ', stu.FName, ' ', COALESCE(stu.MName, '')) as student_name
        FROM student_guidance sg
        INNER JOIN student stu ON sg.StudID = stu.StudID
        WHERE sg.StudGuidance_ID IN (SELECT DISTINCT StudGuidance_ID FROM cases WHERE (status_id IS NULL OR status_id NOT IN (SELECT status_id FROM case_statuses WHERE status_name = 'Closed')))
        ORDER BY stu.LName, stu.FName
    ";
    $stmt = $pdo->query($query);
    return $stmt->fetchAll();
}

if (!function_exists('getCounselors')) {
    function getCounselors($pdo) {
        $query = "SELECT u.UserID, u.Username 
                  FROM users u 
                  INNER JOIN guidance_users gu ON u.UserID = gu.UserID 
                  WHERE u.Role IN ('Counselor', 'Senior Counselor', 'General Counselor', 'Admin') 
                  ORDER BY u.Username";
        $stmt = $pdo->query($query);
        return $stmt->fetchAll();
    }
}

function getStudentCases($pdo, $studentId) {
    $query = "
        SELECT case_id, case_number, title 
        FROM cases 
        WHERE StudGuidance_ID = ? AND (status_id IS NULL OR status_id NOT IN (SELECT status_id FROM case_statuses WHERE status_name = 'Closed'))
        ORDER BY case_opened_date DESC
    ";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$studentId]);
    return $stmt->fetchAll();
}

function getAppointmentsByDateRange($pdo, $startDate, $endDate) {
    $query = "
        SELECT a.*, 
               CONCAT(st.LName, ', ', st.FName, ' ', COALESCE(st.MName, '')) as student_name,
               u.Username as counselor_name,
               c.case_number,
               creator.Username as created_by_name,
               creator.Role as created_by_role
        FROM appointments a
        LEFT JOIN student st ON a.StudID = st.StudID
        LEFT JOIN users u ON a.UserID = u.UserID
        LEFT JOIN cases c ON a.case_id = c.case_id
        LEFT JOIN users creator ON a.created_by = creator.UserID
        WHERE a.appointment_date BETWEEN ? AND ?
        AND a.status != 'cancelled'
        ORDER BY a.appointment_date ASC
    ";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$startDate, $endDate]);
    return $stmt->fetchAll();
}

function getAppointmentById($pdo, $appointmentId) {
    $query = "
        SELECT a.*, 
               CONCAT(st.LName, ', ', st.FName, ' ', COALESCE(st.MName, '')) as student_name,
               st.SchoolID,
               u.Username as counselor_name,
               c.case_number, c.case_id,
               creator.Username as created_by_name,
               creator.Role as created_by_role
        FROM appointments a
        LEFT JOIN student st ON a.StudID = st.StudID
        LEFT JOIN users u ON a.UserID = u.UserID
        LEFT JOIN cases c ON a.case_id = c.case_id
        LEFT JOIN users creator ON a.created_by = creator.UserID
        WHERE a.appointment_id = ?
    ";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$appointmentId]);
    return $stmt->fetch();
}

function checkCounselorAvailability($pdo, $counselorId, $appointmentDate, $duration, $excludeAppointmentId = null) {
    $query = "
        SELECT a.* 
        FROM appointments a
        WHERE a.UserID = ? 
        AND a.status != 'cancelled'
        AND a.appointment_id != COALESCE(?, 0)
        AND (
            (a.appointment_date <= ? AND DATE_ADD(a.appointment_date, INTERVAL a.duration_minutes MINUTE) > ?)
            OR (a.appointment_date < DATE_ADD(?, INTERVAL ? MINUTE) AND DATE_ADD(a.appointment_date, INTERVAL a.duration_minutes MINUTE) >= ?)
        )
    ";
    
    $endTime = date('Y-m-d H:i:s', strtotime("+$duration minutes", strtotime($appointmentDate)));
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([
        $counselorId,
        $excludeAppointmentId,
        $appointmentDate, $appointmentDate,
        $appointmentDate, $duration, $appointmentDate
    ]);
    
    return $stmt->fetchAll();
}

function logAppointmentActivity($pdo, $userId, $action, $appointmentId, $oldValues = null, $newValues = null) {
    $query = "
        INSERT INTO activity_logs (UserID, action, table_name, record_id, old_values, new_values, ip_address, user_agent) 
        VALUES (?, ?, 'appointments', ?, ?, ?, ?, ?)
    ";
    $stmt = $pdo->prepare($query);
    $stmt->execute([
        $userId,
        $action,
        $appointmentId,
        $oldValues,
        $newValues,
        $_SERVER['REMOTE_ADDR'],
        $_SERVER['HTTP_USER_AGENT']
    ]);
}
?>