<?php
require_once '../../../config.php';

header('Content-Type: application/json');

if (!isLoggedIn() || (($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? '')) !== 'General Counselor')) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$appointmentId = isset($_POST['appointment_id']) ? (int)$_POST['appointment_id'] : 0;
$notes         = isset($_POST['notes']) ? trim($_POST['notes']) : '';

if ($appointmentId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid appointment ID.']);
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE appointments SET notes = ?, updated_at = NOW() WHERE appointment_id = ?");
    $stmt->execute([$notes, $appointmentId]);

    echo json_encode(['success' => true, 'message' => 'Notes updated successfully.']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
