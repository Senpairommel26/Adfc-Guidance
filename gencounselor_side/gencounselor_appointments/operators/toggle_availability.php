<?php
require_once '../../../config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

if (!isLoggedIn() || (($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? '')) !== 'General Counselor')) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$currentUser = $_SESSION['user_id'] ?? ($_SESSION['UserID'] ?? null);

if (!$currentUser) {
    echo json_encode(['success' => false, 'message' => 'Missing user context.']);
    exit;
}

$settingKey = 'counselor_availability_' . $currentUser;

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT setting_value FROM guidance_settings WHERE setting_key = :key LIMIT 1');
    $stmt->execute([':key' => $settingKey]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    $current = $row ? (string)$row['setting_value'] : null;
    $new     = ($current === '0') ? '1' : '0';

    if ($row) {
        $update = $pdo->prepare('UPDATE guidance_settings SET setting_value = :val WHERE setting_key = :key');
        $update->execute([
            ':val' => $new,
            ':key' => $settingKey,
        ]);
    } else {
        $insert = $pdo->prepare('INSERT INTO guidance_settings (setting_key, setting_value) VALUES (:key, :val)');
        $insert->execute([
            ':key' => $settingKey,
            ':val' => $new,
        ]);
    }

    $pdo->commit();

    $available = ($new === '1');

    echo json_encode([
        'success'   => true,
        'available' => $available,
        'status'    => $available ? 'available' : 'unavailable',
    ]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('GC toggle_availability error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to update availability.']);
}
