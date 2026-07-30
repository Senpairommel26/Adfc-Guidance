<?php

require_once __DIR__ . '/../../config.php';
global $pdo;
if (!isset($pdo)) {
    $pdo = getDB();
}

function getStudIdByUserId($user_id) {
    global $pdo;
    try {
        // Link via users.Username = student.SchoolID
        // Handle g- prefix: if username starts with 'g-', strip it to match SchoolID
        $stmt = $pdo->prepare("SELECT s.StudID FROM student s 
                               INNER JOIN users u ON s.SchoolID = IF(u.Username LIKE 'g-%', SUBSTRING(u.Username, 3), u.Username)
                               WHERE u.UserID = ? LIMIT 1");
        $stmt->execute([$user_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? (int)$row['StudID'] : null;
    } catch (PDOException $e) {
        error_log("Get StudID by UserID error: " . $e->getMessage());
        return null;
    }
}

function getStudGuidanceIdByStudId($stud_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT StudGuidance_ID FROM student_guidance WHERE StudID = ? LIMIT 1");
        $stmt->execute([$stud_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? (int)$row['StudGuidance_ID'] : null;
    } catch (PDOException $e) {
        error_log("Get StudGuidance_ID by StudID error: " . $e->getMessage());
        return null;
    }
}

// NOTE: In student-side pages, $student_id is the logged-in users.UserID
function getStudentProfile($student_id) {
    global $pdo;
    
    try {
        // Link via student.SchoolID = users.Username
        // Handle g- prefix: if username starts with 'g-', strip it to match SchoolID
        // Explicitly select fields to avoid column name conflicts between student and student_guidance
        $query = "SELECT 
                st.StudID, st.StudType, st.SchoolID, st.FName, st.LName, st.MName, st.ExtName,
                st.Age, st.DateOfBirth, st.PlaceOfBirth, st.Province, st.Sex, st.CivilStatus,
                st.Religion, st.Nationality, st.PhoneNo, st.EmailAddr, st.FathersName, st.MothersMName,
                st.Course, st.YearLvl, st.Semester, st.Block, st.DeptID, st.Summer,
                st.CHEDScholar, st.EnrollmentClass, st.Address, st.Guardian, st.LastSchoolAtt,
                st.QRcode, st.IsGraduate, st.GrantAuthorityNumber, st.YearGranted, st.DateGranted,
                sg.StudGuidance_ID, sg.profile_picture, sg.PersonalEmail, sg.StudentPhone,
                sg.GuardianPhone, sg.GuardianName, sg.CompleteAddress,
                u.Username, u.Role
              FROM users u
              INNER JOIN student st ON st.SchoolID = IF(u.Username LIKE 'g-%', SUBSTRING(u.Username, 3), u.Username)
              LEFT JOIN student_guidance sg ON sg.StudID = st.StudID
              WHERE u.UserID = ?
              LIMIT 1";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$student_id]);
        $student = $stmt->fetch();
        return $student ?: null;
    } catch (PDOException $e) {
        error_log("Get student profile error: " . $e->getMessage());
        return null;
    }
}

function getStudentCases($student_id) {
    global $pdo;
    
    try {
         $studId = getStudIdByUserId($student_id);
         if (!$studId) return [];
         $studGuidanceId = getStudGuidanceIdByStudId($studId);
         if (!$studGuidanceId) return [];

         $query = "SELECT c.case_id, c.case_number, c.case_type_id, ct.type_name, c.status_id, cs.status_name,
                    COALESCE(u.Username, cu.Username) as counselor_name
                FROM cases c 
                LEFT JOIN case_types ct ON c.case_type_id = ct.case_type_id
                LEFT JOIN case_statuses cs ON c.status_id = cs.status_id
                LEFT JOIN users u ON c.assigned_to = u.UserID
                LEFT JOIN case_counselors cc ON c.case_id = cc.case_id AND cc.removed_date IS NULL
                LEFT JOIN users cu ON cc.UserID = cu.UserID
                WHERE c.StudGuidance_ID = ? 
                ORDER BY c.case_opened_date DESC";
         $stmt = $pdo->prepare($query);
         $stmt->execute([$studGuidanceId]);
         return $stmt->fetchAll();
        
    } catch (PDOException $e) {
        error_log("Get student cases error: " . $e->getMessage());
        return [];
    }
}

function submitUpdateRequest($student_id, $field, $new_value) {
    global $pdo;

    $allowedFields = [
        'date_of_birth'   => 'DateOfBirth',
        'age'             => 'Age',
        'sex'             => 'Sex',
        'civil_status'    => 'CivilStatus',
        'religion'        => 'Religion',
        'place_of_birth'  => 'PlaceOfBirth',
        'province'        => 'Province',
        'email'           => 'email',
    ];

    if (!isset($allowedFields[$field])) {
        return ['success' => false, 'message' => 'Invalid field selected'];
    }

    $column = $allowedFields[$field];

    try {
        if ($field === 'email') {
            if (!filter_var($new_value, FILTER_VALIDATE_EMAIL)) {
                return ['success' => false, 'message' => 'Invalid email format'];
            }
            $query = "UPDATE guidance_users SET email = ? WHERE UserID = ?";
            $stmt = $pdo->prepare($query);
            $stmt->execute([$new_value, $student_id]); // student_id is same as UserID
            
            if (function_exists('logActivity')) {
                logActivity('student_update_email', 'guidance_users', $student_id);
            }
            return ['success' => true, 'message' => 'Email updated successfully'];
        }

        $studId = getStudIdByUserId($student_id);
        if (!$studId) {
            return ['success' => false, 'message' => 'Student record not found'];
        }

        if ($column === 'DateOfBirth') {
            $timestamp = strtotime($new_value);
            if ($timestamp === false) {
                return ['success' => false, 'message' => 'Invalid date format'];
            }
            $new_value = date('Y-m-d', $timestamp);
        }

        // These fields live in the student table
        $query = "UPDATE student SET {$column} = ? WHERE StudID = ?";
        $stmt = $pdo->prepare($query);
        
        $stmt->execute([
            $new_value,
            $studId,
        ]);

        if (function_exists('logActivity')) {
            logActivity('student_update_profile', 'student', $studId, null, $student_id);
        }
        
        return ['success' => true, 'message' => 'Profile updated successfully'];
        
    } catch (PDOException $e) {
        error_log("Submit update request error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to update profile: ' . $e->getMessage()];
    }
}

function getStudentActivityLogs($student_id, $limit = 10) {
    global $pdo;
    
    try {
        $query = "SELECT action, created_at, new_values 
                  FROM activity_logs 
                  WHERE UserID = ?
                  ORDER BY created_at DESC 
                  LIMIT ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$student_id, $limit]);
        return $stmt->fetchAll();
        
    } catch (PDOException $e) {
        error_log("Get student logs error: " . $e->getMessage());
        return [];
    }
}

function getStudentAppointments($student_id, $type = 'upcoming', $limit = null) {
    global $pdo;
    
    try {
         $studId = getStudIdByUserId($student_id);
         if (!$studId) return [];

         $query = "SELECT a.*, u.Username as counselor_name, u.Role as counselor_role,
                    creator.Username as created_by_name, creator.Role as created_by_role
                FROM appointments a 
                LEFT JOIN users u ON a.UserID = u.UserID 
                LEFT JOIN users creator ON a.created_by = creator.UserID
                  WHERE a.StudID = ?";
        
        switch ($type) {
            case 'upcoming':
                $query .= " AND a.appointment_date >= NOW() AND (a.status IS NULL OR LOWER(a.status) NOT IN ('cancelled', 'rejected'))";
                break;
            case 'past':
                $query .= " AND a.appointment_date < NOW() AND (a.status IS NULL OR LOWER(a.status) NOT IN ('cancelled', 'rejected'))";
                break;
            case 'cancelled':
                $query .= " AND LOWER(a.status) IN ('cancelled', 'rejected')";
                break;
        }
        
        $query .= " ORDER BY a.appointment_date " . ($type === 'upcoming' ? 'ASC' : 'DESC');
        
        if ($limit) {
            $query .= " LIMIT ?";
            $stmt = $pdo->prepare($query);
            $stmt->execute([$studId, $limit]);
        } else {
            $stmt = $pdo->prepare($query);
            $stmt->execute([$studId]);
        }
        
        return $stmt->fetchAll();
        
    } catch (PDOException $e) {
        error_log("Get student appointments error: " . $e->getMessage());
        return [];
    }
}

function createAppointment($student_id, $appointment_data) {
    global $pdo;
    
    try {
        $pdo->beginTransaction();
        
        $appointment_date = $appointment_data['preferred_date'] . ' ' . $appointment_data['preferred_time'] . ':00';
        $location = isset($appointment_data['location']) ? $appointment_data['location'] : 'Guidance Office';
        $notes = isset($appointment_data['concern']) ? $appointment_data['concern'] : '';
        
        // Get the actual StudID from student table for appointments
        $studId = getStudIdByUserId($student_id);
        if (!$studId) {
            throw new Exception('Student record not found');
        }
        
        $counselorId = null;
        $caseId = null;
        
        // Cases table uses StudGuidance_ID, not StudID
        $studGuidanceId = getStudGuidanceIdByStudId($studId);
        if ($studGuidanceId) {
            // Try to find counselor from case_counselors first
            $caseStmt = $pdo->prepare("SELECT cc.UserID, c.case_id FROM case_counselors cc 
                                       JOIN cases c ON cc.case_id = c.case_id 
                                       WHERE c.StudGuidance_ID = ? AND cc.removed_date IS NULL 
                                       AND c.status_id = 1
                                       ORDER BY cc.assigned_date DESC LIMIT 1");
            $caseStmt->execute([$studGuidanceId]);
            $caseRow = $caseStmt->fetch(PDO::FETCH_ASSOC);
            
            if ($caseRow) {
                $counselorId = $caseRow['UserID'];
                $caseId = $caseRow['case_id'];
            } else {
                // If no case_counselors, try assigned_to field
                $caseStmt2 = $pdo->prepare("SELECT c.assigned_to, c.case_id FROM cases c
                                           WHERE c.StudGuidance_ID = ? 
                                           AND c.assigned_to IS NOT NULL
                                           AND c.status_id = 1
                                           ORDER BY c.case_opened_date DESC LIMIT 1");
                $caseStmt2->execute([$studGuidanceId]);
                $caseRow2 = $caseStmt2->fetch(PDO::FETCH_ASSOC);
                
                if ($caseRow2) {
                    $counselorId = $caseRow2['assigned_to'];
                    $caseId = $caseRow2['case_id'];
                }
            }
        }
        
        // If still no counselor found, try to get any available counselor (fallback)
        if (!$counselorId) {
            $fallbackStmt = $pdo->prepare("SELECT UserID FROM users 
                                          WHERE LOWER(Role) IN ('general counselor', 'senior counselor')
                                          AND UserID IS NOT NULL
                                          ORDER BY RAND() LIMIT 1");
            $fallbackStmt->execute();
            $fallbackRow = $fallbackStmt->fetch(PDO::FETCH_ASSOC);
            if ($fallbackRow) {
                $counselorId = $fallbackRow['UserID'];
            }
        }
        
        // Appointments table uses StudID (from student table)
        $query = "INSERT INTO appointments (case_id, StudID, UserID, appointment_date, duration_minutes, 
                  appointment_type, location, status, notes, reminder_sent, created_by, created_at) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, 'scheduled', ?, 0, ?, NOW())";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute([
            $caseId,
            $studId,
            $counselorId,
            $appointment_date,
            $appointment_data['duration'],
            $appointment_data['appointment_type'],
            $location,
            $notes,
            $student_id
        ]);
        
        $appointment_id = $pdo->lastInsertId();
        
        if ($caseId) {
            $updateCaseStmt = $pdo->prepare("
                UPDATE cases SET 
                    next_appointment_date = (SELECT MIN(appointment_date) FROM appointments WHERE case_id = ? AND status = 'scheduled' AND appointment_date > NOW())
                WHERE case_id = ?
            ");
            $updateCaseStmt->execute([$caseId, $caseId]);
        }
        
        logActivity('appointment_scheduled', 'appointments', $appointment_id, null, $student_id);
        
        $pdo->commit();

        return ['success' => true, 'message' => 'Appointment scheduled successfully', 'appointment_id' => $appointment_id];
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("Create appointment error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to schedule appointment: ' . $e->getMessage()];
    }
}

function cancelAppointment($appointment_id, $student_id) {
    global $pdo;
    
    try {
        $pdo->beginTransaction();
        
        // Get the actual StudID from student table
        $studId = getStudIdByUserId($student_id);
        if (!$studId) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Student record not found'];
        }
        
        $query = "UPDATE appointments SET status = 'cancelled' WHERE appointment_id = ? AND StudID = ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$appointment_id, $studId]);
        
        if ($stmt->rowCount() > 0) {
            // Log the cancellation
            logActivity('appointment_cancelled', 'appointments', $appointment_id, null, $student_id);
            
            $pdo->commit();
            return ['success' => true, 'message' => 'Appointment cancelled successfully'];
        } else {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Appointment not found or access denied'];
        }
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("Cancel appointment error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to cancel appointment: ' . $e->getMessage()];
    }
}

function updateAppointment($appointment_id, $student_id, $appointment_data) {
    global $pdo;
    
    try {
        $pdo->beginTransaction();
        
        // Get the actual StudID from student table
        $studId = getStudIdByUserId($student_id);
        if (!$studId) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Student record not found'];
        }
        
        // Verify the appointment belongs to the student and was created by them
        $checkStmt = $pdo->prepare("SELECT created_by FROM appointments WHERE appointment_id = ? AND StudID = ?");
        $checkStmt->execute([$appointment_id, $studId]);
        $appointment = $checkStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$appointment) {
            return ['success' => false, 'message' => 'Appointment not found or access denied'];
        }
        
        // Only allow update if student created it
        if ($appointment['created_by'] != $student_id) {
            return ['success' => false, 'message' => 'You can only edit appointments you created'];
        }
        
        $appointment_date = $appointment_data['preferred_date'] . ' ' . $appointment_data['preferred_time'] . ':00';
        $location = isset($appointment_data['location']) ? $appointment_data['location'] : 'Guidance Office';
        $notes = isset($appointment_data['concern']) ? $appointment_data['concern'] : '';
        
        // Update appointment
        $query = "UPDATE appointments SET 
                  appointment_date = ?, 
                  duration_minutes = ?, 
                  appointment_type = ?, 
                  location = ?, 
                  notes = ?
                  WHERE appointment_id = ? AND StudID = ?";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute([
            $appointment_date,
            $appointment_data['duration'],
            $appointment_data['appointment_type'],
            $location,
            $notes,
            $appointment_id,
            $student_id
        ]);
        
        if ($stmt->rowCount() > 0) {
            // Log the update
            logActivity('appointment_updated', 'appointments', $appointment_id, null, $student_id);
            
            $pdo->commit();
            return ['success' => true, 'message' => 'Appointment updated successfully'];
        } else {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Failed to update appointment'];
        }
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("Update appointment error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to update appointment: ' . $e->getMessage()];
    }
}

function getStudentStats($student_id) {
    global $pdo;
    
    try {
        $studId = getStudIdByUserId($student_id);
        if (!$studId) {
            return [
                'total_appointments' => 0,
                'upcoming_appointments' => 0,
                'completed_sessions' => 0,
                'pending_requests' => 0,
                'session_hours' => 0
            ];
        }
        
        $studGuidanceId = getStudGuidanceIdByStudId($studId);
        
        $stats = [
            'total_appointments' => 0,
            'upcoming_appointments' => 0,
            'completed_sessions' => 0,
            'pending_requests' => 0,
            'session_hours' => 0
        ];
        
        // Total appointments
        $query = "SELECT COUNT(*) FROM appointments WHERE StudID = ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$studId]);
        $stats['total_appointments'] = $stmt->fetchColumn();
        
        // Upcoming appointments
        $query = "SELECT COUNT(*) FROM appointments WHERE StudID = ? AND appointment_date >= NOW() AND (status IS NULL OR LOWER(status) NOT IN ('cancelled', 'rejected'))";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$studId]);
        $stats['upcoming_appointments'] = $stmt->fetchColumn();
        
        // Completed sessions
        if ($studGuidanceId) {
            $query = "SELECT COUNT(*) FROM sessions s 
                      JOIN cases c ON s.case_id = c.case_id 
                      WHERE c.StudGuidance_ID = ?";
            $stmt = $pdo->prepare($query);
            $stmt->execute([$studGuidanceId]);
            $stats['completed_sessions'] = $stmt->fetchColumn();
        }
        
        // Pending update requests (keep student_id as UserID for activity logs)
        $query = "SELECT COUNT(*) FROM activity_logs 
                  WHERE UserID = ? AND action = 'update_request' 
                  AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$student_id]);
        $stats['pending_requests'] = $stmt->fetchColumn();
        
        // Session hours - sum of duration from completed appointments or sessions
        $query = "SELECT COALESCE(SUM(duration_minutes), 0) as total_minutes 
                  FROM appointments 
                  WHERE StudID = ? AND LOWER(status) = 'completed'";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$studId]);
        $result = $stmt->fetch();
        $total_minutes = $result['total_minutes'] ?? 0;
        
        // Also add session durations if available
        if ($studGuidanceId) {
            $sessionQuery = "SELECT COALESCE(SUM(s.duration_minutes), 0) as session_minutes 
                            FROM sessions s 
                            JOIN cases c ON s.case_id = c.case_id 
                            WHERE c.StudGuidance_ID = ?";
            $sessionStmt = $pdo->prepare($sessionQuery);
            $sessionStmt->execute([$studGuidanceId]);
            $sessionResult = $sessionStmt->fetch();
            $total_minutes += ($sessionResult['session_minutes'] ?? 0);
        }
        
        $stats['session_hours'] = round($total_minutes / 60, 1);
        
        return $stats;
        
    } catch (PDOException $e) {
        error_log("Get student stats error: " . $e->getMessage());
        return [
            'total_appointments' => 0,
            'upcoming_appointments' => 0,
            'completed_sessions' => 0,
            'pending_requests' => 0
        ];
    }
}

function formatStudentName($student) {
    $name = $student['FName'];
    if (!empty($student['MName'])) {
        $name .= ' ' . $student['MName'];
    }
    $name .= ' ' . $student['LName'];
    if (!empty($student['ExtName'])) {
        $name .= ' ' . $student['ExtName'];
    }
    return $name;
}

function calculateAge($date_of_birth) {
    if (empty($date_of_birth)) return null;
    
    $birth_date = new DateTime($date_of_birth);
    $today = new DateTime();
    $age = $today->diff($birth_date);
    return $age->y;
}

function getPendingAppointmentRequests($student_id) {
    global $pdo;
    
    try {
        $studId = getStudIdByUserId($student_id);
        if (!$studId) return 0;
        
        $query = "SELECT COUNT(*) as count FROM appointments 
                  WHERE StudID = ? AND status = 'scheduled' AND created_by = ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$studId, $student_id]);
        $result = $stmt->fetch();
        
        return $result ? $result['count'] : 0;
        
    } catch (PDOException $e) {
        error_log("Get pending requests error: " . $e->getMessage());
        return 0;
    }
}

function getStudentNotifications($student_id, $limit = 5) {
    global $pdo;
    
    try {
        $notifications = [];

        // 1. Get "Accepted" notifications from logs
        $apptQuery = "SELECT appointment_id FROM appointments WHERE StudID = ?";
        $stmt = $pdo->prepare($apptQuery);
        $stmt->execute([$student_id]);
        $apptIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (!empty($apptIds)) {
            $placeholders = implode(',', array_fill(0, count($apptIds), '?'));
            
            // Get logs for these appointments where status changed to Accepted OR created as Accepted
            // We check for 'create' action with status 'Accepted' OR 'update' action with status 'Accepted'
            $query = "SELECT al.*, a.appointment_date, u.Username as actor_name, 'acceptance' as type
                      FROM activity_logs al
                      JOIN appointments a ON al.record_id = a.appointment_id
                      LEFT JOIN guidance_users u ON al.UserID = u.UserID
                      WHERE al.table_name = 'appointments' 
                      AND al.record_id IN ($placeholders)
                      AND (
                          (al.action = 'update_status' AND al.new_values LIKE '%\"status\":\"Accepted\"%')
                          OR 
                          (al.action = 'create' AND al.new_values LIKE '%\"status\":\"Accepted\"%')
                      )
                      ORDER BY al.created_at DESC
                      LIMIT ?";
                      
            $params = array_merge($apptIds, [$limit]);
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        // 2. Generate "24 Hour Reminder" notifications dynamically
        // Find appointments coming up in the next 24 hours (and haven't passed yet)
        $reminderQuery = "SELECT a.*, u.Username as counselor_name 
                          FROM appointments a
                          LEFT JOIN guidance_users u ON a.UserID = u.UserID
                          WHERE a.StudID = ? 
                          AND a.status = 'Accepted'
                          AND a.appointment_date BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 24 HOUR)
                          ORDER BY a.appointment_date ASC";
        
        $stmt = $pdo->prepare($reminderQuery);
        $stmt->execute([$student_id]);
        $upcoming = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($upcoming as $appt) {
            // Create a synthetic notification object
            $notifications[] = [
                'type' => 'reminder',
                'created_at' => date('Y-m-d H:i:s'), // "Just now" effectively
                'appointment_date' => $appt['appointment_date'],
                'actor_name' => 'System',
                'message' => 'Reminder: You have an appointment tomorrow at ' . date('g:i A', strtotime($appt['appointment_date']))
            ];
        }

        // Sort combined notifications by date (newest first)
        usort($notifications, function($a, $b) {
            return strtotime($b['created_at']) - strtotime($a['created_at']);
        });

        return array_slice($notifications, 0, $limit);
        
    } catch (PDOException $e) {
        error_log("Get student notifications error: " . $e->getMessage());
        return [];
    }
}

// Report a new case by student
function reportStudentCase($student_id, $case_type_id, $case_description, $case_date = null, $involves_student = false, $reported_student_id = '', $evidence_path = null) {
    global $pdo;
    try {
        $pdo->beginTransaction();
        
        // Get student's StudID and StudGuidance_ID
        $studId = getStudIdByUserId($student_id);
        if (!$studId) {
            $pdo->rollBack();
            return ['success' => false, 'error' => 'Student record not found'];
        }
        
        $studGuidanceId = getStudGuidanceIdByStudId($studId);
        if (!$studGuidanceId) {
            $pdo->rollBack();
            return ['success' => false, 'error' => 'Student guidance record not found'];
        }
        
        $case_number = 'CASE-' . strtoupper(uniqid());
        // Use provided case_date if given, otherwise use today's date
        $opened_date = $case_date ? date('Y-m-d', strtotime($case_date)) : date('Y-m-d');

        // Insert using StudGuidance_ID and set created_by to student's UserID
        // Status is NULL to indicate 'awaiting review' by staff
        $query = "INSERT INTO cases (StudGuidance_ID, case_number, case_type_id, title, description, status_id, created_by, case_opened_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$studGuidanceId, $case_number, $case_type_id, null, $case_description, null, $student_id, $opened_date]);
        $case_id = $pdo->lastInsertId();
        
        // If evidence file was uploaded, save it as a case document
        if ($evidence_path && $case_id) {
            $docStmt = $pdo->prepare("INSERT INTO case_documents (case_id, UserID, document_name, file_path, file_type, document_category, description, upload_date) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
            $file_ext = pathinfo($evidence_path, PATHINFO_EXTENSION);
            $file_type = $file_ext;
            $docStmt->execute([
                $case_id,
                $student_id,
                'Case Evidence',
                $evidence_path,
                $file_type,
                'Evidence',
                'Evidence submitted with case report'
            ]);
        }
        
        // If this involves reporting another student, store the information for admin/counselor review
        // Do NOT automatically create misconduct records - let senior counselor/admin decide
        if ($involves_student && !empty($reported_student_id)) {
            // Verify the reported student exists and log for admin review
            // Handle g-prefix: strip it if present
            $cleanReportedId = (strpos($reported_student_id, 'g-') === 0) ? substr($reported_student_id, 2) : $reported_student_id;
            $checkStmt = $pdo->prepare('SELECT SchoolID, CONCAT(FName, " ", LName) as name, Course, YearLvl FROM student WHERE SchoolID = ?');
            $checkStmt->execute([$cleanReportedId]);
            $reportedStudent = $checkStmt->fetch(PDO::FETCH_ASSOC);
            
            if ($reportedStudent) {
                // Store reported student info in activity log for admin review
                // This allows admin/senior counselor to decide whether to create misconduct record
                if (function_exists('logActivity')) {
                    logActivity(
                        'flag_student_involvement', 
                        'cases', 
                        $case_id, 
                        'Student involvement reported - awaiting admin/senior counselor decision', 
                        null,
                        [
                            'reported_student_id' => $reported_student_id,
                            'reported_student_name' => $reportedStudent['name'],
                            'reported_student_course' => $reportedStudent['Course'],
                            'reported_student_year' => $reportedStudent['YearLvl'],
                            'pending_admin_review' => true
                        ]
                    );
                }
            } else {
                // Student not found - log warning but don't fail the case creation
                error_log("Warning: Reported student ID $reported_student_id not found when creating case $case_id");
            }
        }
        
        $pdo->commit();

        // Log activity: student created a case (pending review)
        if (function_exists('logActivity')) {
            try {
                logActivity('create_case', 'cases', $case_id, json_encode(['involves_student_report' => $involves_student]));
            } catch (Exception $e) {
                error_log('Failed to log activity for create_case: ' . $e->getMessage());
            }
        }

        return ['success' => true];
    } catch (PDOException $e) {
        $pdo->rollBack();
        $msg = $e->getMessage();
        error_log("Report student case error: " . $msg);
        return ['success' => false, 'error' => $msg];
    }
}

// Get student cases filtered by array of status_ids (e.g., [1] for Active)
function getStudentCasesByStatus($student_id, $status_ids = []) {
    global $pdo;
    try {
        $studId = getStudIdByUserId($student_id);
        if (!$studId) return [];
        $studGuidanceId = getStudGuidanceIdByStudId($studId);
        if (!$studGuidanceId) return [];

        $base = "SELECT c.case_id, c.case_number, c.case_type_id, ct.type_name, c.status_id, cs.status_name, 
                  COALESCE(u.Username, cu.Username) as counselor_name, c.case_opened_date 
                  FROM cases c
                  LEFT JOIN case_types ct ON c.case_type_id = ct.case_type_id
                  LEFT JOIN case_statuses cs ON c.status_id = cs.status_id
                  LEFT JOIN users u ON c.assigned_to = u.UserID
                  LEFT JOIN case_counselors cc ON c.case_id = cc.case_id AND cc.removed_date IS NULL
                  LEFT JOIN users cu ON cc.UserID = cu.UserID
                  WHERE c.StudGuidance_ID = ?";

        if (!empty($status_ids)) {
            $placeholders = implode(',', array_fill(0, count($status_ids), '?'));
            $base .= " AND c.status_id IN ($placeholders)";
            $params = array_merge([$studGuidanceId], $status_ids);
        } else {
            $params = [$studGuidanceId];
        }

        $base .= " ORDER BY c.case_opened_date DESC";
        $stmt = $pdo->prepare($base);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Get student cases by status error: " . $e->getMessage());
        return [];
    }
}

// Get student cases that are pending review (status_id IS NULL and created by student)
function getPendingCases($student_id) {
    global $pdo;
    try {
        $studId = getStudIdByUserId($student_id);
        if (!$studId) return [];
        $studGuidanceId = getStudGuidanceIdByStudId($studId);
        if (!$studGuidanceId) return [];
        
        $query = "SELECT c.case_id, c.case_number, c.case_type_id, ct.type_name, c.status_id, c.case_opened_date, c.description
                  FROM cases c
                  LEFT JOIN case_types ct ON c.case_type_id = ct.case_type_id
                  WHERE c.StudGuidance_ID = ? AND c.status_id IS NULL AND c.created_by = ?
                  ORDER BY c.case_opened_date DESC";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$studGuidanceId, $student_id]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Get pending cases error: " . $e->getMessage());
        return [];
    }
}

// Delete a pending case submitted by the student (only if status_id IS NULL)
function deleteStudentPendingCase($student_id, $case_id) {
    global $pdo;
    try {
        $pdo->beginTransaction();

        $studId = getStudIdByUserId($student_id);
        if (!$studId) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Student not found.'];
        }
        $studGuidanceId = getStudGuidanceIdByStudId($studId);
        if (!$studGuidanceId) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Student guidance record not found.'];
        }

        // Ensure the case belongs to the student and is still pending (status_id IS NULL)
        $stmt = $pdo->prepare("SELECT case_id FROM cases WHERE case_id = ? AND StudGuidance_ID = ? AND status_id IS NULL");
        $stmt->execute([$case_id, $studGuidanceId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Case not found or cannot be deleted.'];
        }

        // Delete the case
        $del = $pdo->prepare("DELETE FROM cases WHERE case_id = ?");
        $del->execute([$case_id]);

        // Log activity
        if (function_exists('logActivity')) {
            try {
                logActivity('delete_case', 'cases', $case_id);
            } catch (Exception $e) {
                // continue even if logging fails
            }
        }

        $pdo->commit();
        return ['success' => true];
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log('deleteStudentPendingCase error: ' . $e->getMessage());
        return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
    }
}