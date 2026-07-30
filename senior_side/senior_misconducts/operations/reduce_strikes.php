<?php
// admin_side/misconducts/operations/reduce_strikes.php
require_once '../../../config.php';
if (!isAdmin() && !isSeniorCounselor()) {
    die(json_encode(['success'=>false,'error'=>'Unauthorized']));
}

$student_id = trim($_POST['student_id'] ?? '');
$new_strikes = (int)($_POST['new_strikes'] ?? 0);
$justification = trim($_POST['justification'] ?? '');
$currentUserId = $_SESSION['user_id'] ?? $_SESSION['UserID'] ?? 0;

if (!$student_id || !$justification) {
    die(json_encode(['success'=>false,'error'=>'All fields required']));
}

if ($new_strikes < 0 || $new_strikes > 4) {
    die(json_encode(['success'=>false,'error'=>'Invalid strike count']));
}

try {
    // Get current record (use ORDER BY to get the most recent one if there are duplicates)
    $checkStmt = $pdo->prepare('SELECT id, strikes, reason FROM misconducts WHERE student_id = ? ORDER BY date_recorded DESC LIMIT 1');
    $checkStmt->execute([$student_id]);
    $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$existing) {
        die(json_encode(['success'=>false,'error'=>'No misconduct record found']));
    }
    
    $old_strikes = (int)$existing['strikes'];
    
    if ($new_strikes >= $old_strikes) {
        die(json_encode(['success'=>false,'error'=>'New strike count must be less than current']));
    }
    
    // If strikes reduced to 0, clear the reason as well
    if ($new_strikes == 0) {
        $updateStmt = $pdo->prepare('UPDATE misconducts SET strikes = ?, reason = "", date_recorded = NOW() WHERE id = ?');
        $ok = $updateStmt->execute([$new_strikes, $existing['id']]);
    } else {
        // Update strikes by ID (not student_id to avoid issues with duplicates)
        $updateStmt = $pdo->prepare('UPDATE misconducts SET strikes = ?, date_recorded = NOW() WHERE id = ?');
        $ok = $updateStmt->execute([$new_strikes, $existing['id']]);
    }
    
    if ($ok) {
        // Log the reduction in activity_logs
        $logData = json_encode([
            'student_id' => $student_id,
            'old_strikes' => $old_strikes,
            'new_strikes' => $new_strikes,
            'reduction' => $old_strikes - $new_strikes,
            'justification' => $justification,
            'reduced_by' => $currentUserId
        ]);
        
        logActivity('reduce_strikes', 'misconducts', $existing['id'],
            "Reduced strikes from {$old_strikes} to {$new_strikes} for {$student_id}. Reason: {$justification}",
            null, $logData);
        
        echo json_encode(['success'=>true, 'message'=>'Strikes reduced successfully']);
    } else {
        echo json_encode(['success'=>false,'error'=>'Failed to update record']);
    }
    
} catch (Exception $e) {
    error_log("Error in reduce_strikes: " . $e->getMessage());
    echo json_encode(['success'=>false,'error'=>'Database error']);
}
