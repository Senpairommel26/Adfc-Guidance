<?php
// operations/get_appointment.php

// First, set headers and disable any output buffering
header('Content-Type: application/json');
ob_start(); // Start output buffering to catch any stray output

try {
    // Check if we're running in the correct environment
    if (!isset($_SERVER['HTTP_HOST'])) {
        throw new Exception("Direct access not allowed");
    }

    // Check if appointment ID is provided
    if (!isset($_GET['id']) || empty($_GET['id'])) {
        throw new Exception("No appointment ID provided");
    }

    $appointment_id = intval($_GET['id']);

    if ($appointment_id <= 0) {
        throw new Exception("Invalid appointment ID");
    }

    // Include config with error handling
    $configPath = realpath(dirname(__DIR__) . '/../../config.php');
    if (!$configPath || !file_exists($configPath)) {
        throw new Exception("Configuration file not found. Tried: " . dirname(__DIR__) . '/../../config.php');
    }

    require_once $configPath;

    // Check if PDO object exists
    if (!isset($pdo) || !($pdo instanceof PDO)) {
        throw new Exception("Database connection not initialized");
    }

    // Query to get appointment details with student and counselor info
    $query = "
        SELECT 
            a.appointment_id,
            a.StudID as student_id,
            stu.SchoolID as student_school_id,
            CONCAT(COALESCE(stu.FName,''), ' ', COALESCE(stu.MName,''), ' ', COALESCE(stu.LName,'')) as student_full_name,
            a.UserID as counselor_id,
            COALESCE(sp.FName, u.Username, '') as counselor_first_name,
            COALESCE(sp.LName, '') as counselor_last_name,
            CONCAT(COALESCE(sp.FName,''), ' ', COALESCE(sp.LName,'')) as counselor_name,
            u.Role as counselor_role,
            DATE(a.appointment_date) as date,
            TIME(a.appointment_date) as time,
            a.duration_minutes,
            a.appointment_type,
            a.location,
            a.status,
            a.notes,
            a.case_id,
            a.reminder_sent
        FROM appointments a
        LEFT JOIN student_guidance sg ON a.StudID = sg.StudID
        LEFT JOIN student stu ON sg.StudID = stu.StudID
        LEFT JOIN users u ON a.UserID = u.UserID
        LEFT JOIN guidance_users gu ON u.UserID = gu.UserID
        WHERE a.appointment_id = ?
    ";

    $stmt = $pdo->prepare($query);

    if (!$stmt) {
        throw new Exception("Failed to prepare SQL statement: " . json_encode($pdo->errorInfo()));
    }

    $stmt->execute([$appointment_id]);
    $appointment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$appointment) {
        throw new Exception("Appointment not found with ID: " . $appointment_id);
    }

    // Clear any stray output before sending JSON
    ob_end_clean();

    echo json_encode([
        'success' => true,
        'appointment' => $appointment
    ]);

} catch (Exception $e) {
    // Clean any output buffer before sending error
    ob_end_clean();

    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'debug' => [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString()
        ]
    ]);
}
?>