<?php
require_once __DIR__ . '/../../../config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	http_response_code(405);
	echo json_encode(['success' => false, 'message' => 'Method not allowed']);
	exit();
}

if (!isAdmin()) {
	http_response_code(403);
	echo json_encode(['success' => false, 'message' => 'Forbidden']);
	exit();
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!is_array($data)) {
	http_response_code(400);
	echo json_encode(['success' => false, 'message' => 'Invalid JSON body']);
	exit();
}

try {
	if (!$pdo instanceof PDO) {
		throw new RuntimeException('Database connection not available');
	}

	$updatedBy = $_SESSION['user_id'] ?? ($_SESSION['UserID'] ?? null);

	$pdo->beginTransaction();

	$updateStmt = $pdo->prepare(
		'UPDATE guidance_settings
		 SET setting_value = ?, updated_by = ?, updated_at = NOW()
		 WHERE setting_key = ?'
	);
	$insertStmt = $pdo->prepare(
		'INSERT INTO guidance_settings (setting_key, setting_value, description, category, updated_by)
		 VALUES (?, ?, ?, ?, ?)'
	);

	$updatedCount = 0;
	foreach ($data as $key => $value) {
		if (!is_string($key) || $key === '' || !preg_match('/^[a-zA-Z0-9_]+$/', $key)) {
			continue;
		}

		if (is_array($value) || is_object($value)) {
			$value = json_encode($value);
		}
		$value = (string)($value ?? '');

		$updateStmt->execute([$value, $updatedBy, $key]);
		$count = $updateStmt->rowCount();
		if ($count === 0) {
			$category = 'general';
			if (in_array($key, ['theme', 'language', 'compact_mode', 'high_contrast'], true)) {
				$category = 'appearance';
			}
			$insertStmt->execute([$key, $value, $key, $category, $updatedBy]);
			$updatedCount++;
		} else {
			$updatedCount += $count;
		}
	}

	$pdo->commit();

	logActivity('update_settings', 'guidance_settings', null, 'Updated guidance settings', $updatedBy, ['count' => $updatedCount]);

	echo json_encode([
		'success' => true,
		'message' => 'Settings saved successfully'
	]);
} catch (Throwable $e) {
	if ($pdo instanceof PDO && $pdo->inTransaction()) {
		$pdo->rollBack();
	}
	error_log('save_settings.php error: ' . $e->getMessage());
	http_response_code(500);
	echo json_encode(['success' => false, 'message' => 'Failed to save settings']);
}

