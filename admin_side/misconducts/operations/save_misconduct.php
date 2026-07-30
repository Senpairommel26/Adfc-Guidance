<?php
// admin_side/misconducts/operations/save_misconduct.php
require_once '../../../config.php';
if (!isAdmin() && !isSeniorCounselor()) die(json_encode(['success'=>false,'error'=>'Unauthorized']));

$student_id = trim($_POST['student_id'] ?? '');
$reason = trim($_POST['reason'] ?? '');
$category = trim($_POST['category'] ?? '');
$case_id = !empty($_POST['case_id']) ? (int)$_POST['case_id'] : null;
$strikes = (int)($_POST['strikes'] ?? 1);
$currentUserId = $_SESSION['user_id'] ?? $_SESSION['UserID'] ?? 0;

if (!$student_id || !$reason || !$category || $strikes < 1) {
    die(json_encode(['success'=>false,'error'=>'All required fields must be filled.']));
}

// Get student info
// Handle g-prefix: strip it if present
$cleanStudentId = (strpos($student_id, 'g-') === 0) ? substr($student_id, 2) : $student_id;
$stmt = $pdo->prepare('SELECT SchoolID, CONCAT(FName, " ", LName) as name, Course, YearLvl FROM student WHERE SchoolID = ?');
$stmt->execute([$cleanStudentId]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    die(json_encode(['success'=>false,'error'=>'Student not found.']));
}

// Format reason with category and case link
$formattedReason = "Added: [{$category}] {$reason}";
if ($case_id) {
    // Get case number
    $caseStmt = $pdo->prepare('SELECT case_number FROM cases WHERE case_id = ?');
    $caseStmt->execute([$case_id]);
    $caseRow = $caseStmt->fetch(PDO::FETCH_ASSOC);
    if ($caseRow) {
        $formattedReason .= " [Case: {$caseRow['case_number']}]";
    }
}

// Check if misconduct record exists (get the one we should update)
// Order by date to get the most recent one if there are duplicates
$check = $pdo->prepare('SELECT id, strikes FROM misconducts WHERE student_id = ? ORDER BY date_recorded DESC LIMIT 1');
$check->execute([$student_id]);
$existing = $check->fetch();

$oldStrikes = 0;
$newStrikes = $strikes;

if ($existing) {
    $oldStrikes = (int)$existing['strikes'];
    $newStrikes = $oldStrikes + $strikes;
    
    // Update existing record by ID (not student_id to avoid issues with duplicates)
    $stmt = $pdo->prepare('UPDATE misconducts SET strikes=?, reason=?, date_recorded=NOW() WHERE id=?');
    $ok = $stmt->execute([$newStrikes, $formattedReason, $existing['id']]);
    
    if ($ok) {
        logActivity('update_misconduct', 'misconducts', $existing['id'], 
            "Added {$strikes} strike(s) to {$student_id}. Category: {$category}. Old: {$oldStrikes}, New Total: {$newStrikes}");
    }
} else {
    // Insert new record
    $stmt = $pdo->prepare('INSERT INTO misconducts (student_id, name, course, year_level, reason, strikes, date_recorded) VALUES (?,?,?,?,?,?,NOW())');
    $ok = $stmt->execute([$student_id, $student['name'], $student['Course'], $student['YearLvl'], $formattedReason, $strikes]);
    
    if ($ok) {
        $misconductId = $pdo->lastInsertId();
        logActivity('create_misconduct', 'misconducts', $misconductId,
            "Created misconduct record for {$student_id}. Category: {$category}. Strikes: {$strikes}");
    }
}

// Guardian Notification Logic
if ($ok && $newStrikes >= 2) {
    try {
        // Get guardian info
        $guardianStmt = $pdo->prepare('
            SELECT sg.GuardianName, sg.GuardianPhone, s.EmailAddr
            FROM student s
            LEFT JOIN student_guidance sg ON s.StudID = sg.StudID
            WHERE s.SchoolID = ?
        ');
        $guardianStmt->execute([$student_id]);
        $guardianInfo = $guardianStmt->fetch(PDO::FETCH_ASSOC);
        
        $notificationType = '';
        $message = '';
        
        if ($newStrikes == 2) {
            $notificationType = 'detention';
            $message = "Your child/ward {$student['name']} has received 2 strikes and will serve detention.";
        } elseif ($newStrikes == 3) {
            $notificationType = 'warning';
            $message = "URGENT: Your child/ward {$student['name']} has received 3 strikes. This is their last warning before expulsion.";
        } elseif ($newStrikes >= 4) {
            $notificationType = 'expulsion';
            $message = "CRITICAL: Your child/ward {$student['name']} has received 4 strikes and faces expulsion. Please contact the guidance office immediately.";
        }
        
        if ($message && $guardianInfo && $guardianInfo['GuardianName']) {
            // Log notification in activity_logs
            $notificationData = json_encode([
                'student_id' => $student_id,
                'student_name' => $student['name'],
                'guardian_name' => $guardianInfo['GuardianName'],
                'strikes' => $newStrikes,
                'type' => $notificationType,
                'message' => $message,
                'category' => $category
            ]);
            
            logActivity(
                'guardian_notification',
                'misconducts',
                $existing['id'] ?? $misconductId ?? 0,
                "Guardian notification sent for {$student_id}. Type: {$notificationType}",
                null,
                $notificationData
            );
        }
    } catch (Exception $e) {
        error_log("Error sending guardian notification: " . $e->getMessage());
    }
}

echo json_encode(['success'=>$ok, 'new_strikes'=>$newStrikes]);
