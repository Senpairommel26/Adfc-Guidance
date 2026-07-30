<?php
require_once __DIR__ . '/../../../config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
	http_response_code(401);
	echo json_encode(['success' => false, 'message' => 'Unauthorized']);
	exit();
}

try {
	if (!$pdo instanceof PDO) {
		throw new RuntimeException('Database connection not available');
	}

	$isAdminUser = isAdmin();
	if ($isAdminUser) {
		$stmt = $pdo->query('SELECT setting_key, setting_value, description, category, updated_at FROM guidance_settings ORDER BY category, setting_id');
	} else {
		$stmt = $pdo->prepare('SELECT setting_key, setting_value, description, category, updated_at FROM guidance_settings WHERE category = ? ORDER BY setting_id');
		$stmt->execute(['appearance']);
	}

	$settings = [];
	while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
		$cat = $row['category'] ?: 'general';
		if (!isset($settings[$cat])) {
			$settings[$cat] = [];
		}
		$settings[$cat][] = $row;
	}

	echo json_encode([
		'success' => true,
		'settings' => $settings
	]);
} catch (Throwable $e) {
	error_log('get_settings.php error: ' . $e->getMessage());
	http_response_code(500);
	echo json_encode(['success' => false, 'message' => 'Failed to load settings']);
}

