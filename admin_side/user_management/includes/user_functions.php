<?php
require_once __DIR__ . '/../../../config.php';

function getUsersPaginated($search = '', $page = 1, $perPage = 10, $roleFilter = 'all') {
    global $pdo;

    $page = max(1, (int)$page);
    $perPage = max(1, (int)$perPage);
    $offset = ($page - 1) * $perPage;

    try {

        $whereSql = '';
        $params = [];
        $join = 'INNER JOIN guidance_users gu ON u.UserID = gu.UserID';
        if ($search !== '') {
            $whereSql = 'WHERE (u.Username LIKE ? OR u.Role LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
        }
        if (!empty($roleFilter) && strtolower($roleFilter) !== 'all') {
            $whereSql .= ($whereSql === '' ? 'WHERE ' : ' AND ') . 'LOWER(u.Role) = ?';
            $params[] = strtolower($roleFilter);
        }

        $countSql = "SELECT COUNT(*) AS total FROM users u $join {$whereSql}";
        $stmt = $pdo->prepare($countSql);
        $stmt->execute($params);
        $total = (int)$stmt->fetchColumn();

        $query = "SELECT u.UserID, u.Username, u.Role, gu.GuidanceUserID
            FROM users u
            $join
            {$whereSql}
            ORDER BY u.Role, u.Username
            LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $users = $stmt->fetchAll();

        return [
            'users' => $users,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
        ];
    } catch (PDOException $e) {
        error_log('getUsersPaginated error: ' . $e->getMessage());
        return [
            'users' => [],
            'total' => 0,
            'page' => $page,
            'per_page' => $perPage,
        ];
    }
}

function getAllUsers() {
    global $pdo;
    
    try {
        $query = "SELECT u.UserID, u.Username, u.Role, gu.GuidanceUserID
            FROM users u
            INNER JOIN guidance_users gu ON u.UserID = gu.UserID
            ORDER BY u.Role, u.Username";
        $stmt = $pdo->query($query);
        $users = $stmt->fetchAll();
        return $users;
    } catch (PDOException $e) {
        error_log("Get users error: " . $e->getMessage());
        return [];
    }
}
function createUser($user_data) {
    global $pdo;
    
    try {
        $pdo->beginTransaction();
        $hashed_password = password_hash($user_data['password'], PASSWORD_DEFAULT);
        
        // Insert into users table with optional staff info (Email/FirstName/LastName/Phone)
        $query = "INSERT INTO users (Username, Password, Role, Email, FirstName, LastName, Phone) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($query);
        $stmt->execute([
            $user_data['username'],
            $hashed_password,
            $user_data['role'],
            $user_data['email'] ?? null,
            $user_data['staff_fname'] ?? ($user_data['fname'] ?? null),
            $user_data['staff_lname'] ?? ($user_data['lname'] ?? null),
            $user_data['staff_contact'] ?? null
        ]);
        $user_id = $pdo->lastInsertId();
        
        // Link to guidance_users table (store optional profile/contact as fallback)
        $stmt = $pdo->prepare("INSERT INTO guidance_users (UserID, profile_picture, contact_number) VALUES (?, ?, ?)");
        $stmt->execute([
            $user_id,
            $user_data['profile_picture'] ?? null,
            $user_data['staff_contact'] ?? null
        ]);

        if ($user_data['role'] === 'Student') {
            // Insert into student table (NO UserID field in new schema)
            $query = "INSERT INTO student (SchoolID, FName, LName, MName, ExtName, Age, DateOfBirth, PlaceOfBirth, Province, Sex, CivilStatus, Religion, Course, YearLvl, PhoneNo, EmailAddr, Address, Guardian) 
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($query);
            $stmt->execute([
                $user_data['school_id'],
                $user_data['fname'],
                $user_data['lname'],
                $user_data['mname'] ?? '',
                $user_data['ext_name'] ?? '',
                $user_data['age'] ?? null,
                $user_data['date_of_birth'] ?? null,
                $user_data['place_of_birth'] ?? '',
                $user_data['province'] ?? '',
                $user_data['sex'] ?? '',
                $user_data['civil_status'] ?? '',
                $user_data['religion'] ?? '',
                $user_data['course'] ?? '',
                $user_data['year_level'] ?? '',
                $user_data['phone_no'] ?? '',
                $user_data['email_addr'] ?? '',
                $user_data['address'] ?? '',
                $user_data['guardian'] ?? ''
            ]);
            
            $stud_id = $pdo->lastInsertId();
            
            // Insert into student_guidance (guidance-specific fields)
            $query = "INSERT INTO student_guidance (StudID, profile_picture, PersonalEmail, StudentPhone, GuardianPhone, GuardianName, CompleteAddress) 
                      VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($query);
            $stmt->execute([
                $stud_id,
                $user_data['profile_picture'] ?? null,
                $user_data['email_addr'] ?? '',
                $user_data['phone_no'] ?? '',
                $user_data['guardian_phone'] ?? '',
                $user_data['guardian'] ?? '',
                $user_data['address'] ?? ''
            ]);
        } else {
            // Staff (Admin / Counselors): ensure staff_profiles entry with avatar + contact + counselor fields
            $stmt = $pdo->prepare("INSERT INTO staff_profiles (UserID, profile_picture, contact_number, counselor_id, specialization) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([
                $user_id,
                $user_data['profile_picture'] ?? null,
                $user_data['staff_contact'] ?? null,
                $user_data['counselor_id'] ?? null,
                $user_data['specialization'] ?? null
            ]);
        }
        
        $pdo->commit();

        $role = $user_data['role'];
        $roleSlug = strtolower(str_replace(' ', '_', $role));
        logActivity('create_user_' . $roleSlug, 'guidance_users', $user_id);
        if ($role === 'Student') {
            logActivity('create_student_profile', 'students', $user_id);
        }

        return ['success' => true, 'message' => 'User created successfully', 'user_id' => $user_id];
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("Create user error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to create user: ' . $e->getMessage()];
    }
}

function updateUser($user_id, $user_data) {
    global $pdo;
    
    try {
        $pdo->beginTransaction();
        
        // Update users table (auth + core staff fields)
        $email = $user_data['email'] ?? null;
        $query = "UPDATE users SET Username = ?, Role = ?, Email = ?, FirstName = ?, LastName = ?, Phone = ? WHERE UserID = ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute([
            $user_data['username'],
            $user_data['role'],
            $email,
            $user_data['staff_fname'] ?? ($user_data['fname'] ?? null),
            $user_data['staff_lname'] ?? ($user_data['lname'] ?? null),
            $user_data['staff_contact'] ?? null,
            $user_id
        ]);
        
        // Update guidance_users table (profile extras)
        $query = "UPDATE guidance_users SET contact_number = ?, updated_at = NOW() WHERE UserID = ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute([
            $user_data['contact_number'] ?? null,
            $user_id
        ]);
        
        // Update staff_profiles for Admin/Counselor roles
        if (strcasecmp($user_data['role'], 'Student') !== 0) {
            // If no staff_profiles row exists yet, insert it
            $stmt = $pdo->prepare("SELECT StaffProfileID FROM staff_profiles WHERE UserID = ? LIMIT 1");
            $stmt->execute([$user_id]);
            $exists = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($exists) {
                $query = "UPDATE staff_profiles SET contact_number = COALESCE(?, contact_number)";
                $params = [$user_data['staff_contact'] ?? null];
                // Update profile_picture if provided
                if (!empty($user_data['profile_picture'])) {
                    $query .= ", profile_picture = ?";
                    $params[] = $user_data['profile_picture'];
                }
                // Update counselor_id and specialization if provided
                if (array_key_exists('counselor_id', $user_data)) {
                    $query .= ", counselor_id = ?";
                    $params[] = $user_data['counselor_id'] ?? null;
                }
                if (array_key_exists('specialization', $user_data)) {
                    $query .= ", specialization = ?";
                    $params[] = $user_data['specialization'] ?? null;
                }
                
                $query .= ", updated_at = NOW() WHERE UserID = ?";
                $params[] = $user_id;
                $stmt = $pdo->prepare($query);
                $stmt->execute($params);
            } else {
                $stmt = $pdo->prepare("INSERT INTO staff_profiles (UserID, profile_picture, contact_number, counselor_id, specialization) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([
                    $user_id,
                    $user_data['profile_picture'] ?? null,
                    $user_data['staff_contact'] ?? null,
                    $user_data['counselor_id'] ?? null,
                    $user_data['specialization'] ?? null
                ]);
            }
        }

        if (!empty($user_data['password'])) {
            $hashed_password = password_hash($user_data['password'], PASSWORD_DEFAULT);
            $query = "UPDATE users SET Password = ? WHERE UserID = ?";
            $stmt = $pdo->prepare($query);
            $stmt->execute([$hashed_password, $user_id]);
        }
        
        if ($user_data['role'] === 'Student') {
            // Get StudID from SchoolID (which matches Username)
            $stmt = $pdo->prepare("SELECT u.Username FROM users u WHERE u.UserID = ? LIMIT 1");
            $stmt->execute([$user_id]);
            $userRow = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($userRow) {
                // Handle g-prefix: strip it if present
                $schoolId = (strpos($userRow['Username'], 'g-') === 0) ? substr($userRow['Username'], 2) : $userRow['Username'];
                $stmt = $pdo->prepare("SELECT StudID FROM student WHERE SchoolID = ? LIMIT 1");
                $stmt->execute([$schoolId]);
                $studRow = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($studRow) {
                    $stud_id = $studRow['StudID'];
                
                    // Update student table (academic master record)
                    $query = "UPDATE student 
                              SET SchoolID = ?, FName = ?, LName = ?, MName = ?, ExtName = ?, 
                                  Age = ?, DateOfBirth = ?, PlaceOfBirth = ?, Province = ?, Sex = ?, 
                                  CivilStatus = ?, Religion = ?, Course = ?, YearLvl = ?, 
                                  PhoneNo = ?, EmailAddr = ?, Address = ?, Guardian = ?
                              WHERE StudID = ?";
                    $stmt = $pdo->prepare($query);
                    $stmt->execute([
                        $user_data['school_id'] ?? '',
                        $user_data['fname'] ?? '',
                        $user_data['lname'] ?? '',
                        $user_data['mname'] ?? '',
                        $user_data['ext_name'] ?? '',
                        $user_data['age'] ?? null,
                        $user_data['date_of_birth'] ?? null,
                        $user_data['place_of_birth'] ?? '',
                        $user_data['province'] ?? '',
                        $user_data['sex'] ?? '',
                        $user_data['civil_status'] ?? '',
                        $user_data['religion'] ?? '',
                        $user_data['course'] ?? '',
                        $user_data['year_level'] ?? '',
                        $user_data['phone_no'] ?? '',
                        $email,
                        $user_data['address'] ?? '',
                        $user_data['guardian'] ?? '',
                        $stud_id
                    ]);
                    
                    // Update student_guidance table (guidance-specific fields)
                    $query = "UPDATE student_guidance 
                              SET profile_picture = ?, PersonalEmail = ?, StudentPhone = ?, 
                                  GuardianPhone = ?, GuardianName = ?, CompleteAddress = ?
                              WHERE StudID = ?";
                    $stmt = $pdo->prepare($query);
                    $stmt->execute([
                        $user_data['profile_picture'] ?? null,
                        $email,
                        $user_data['phone_no'] ?? '',
                        $user_data['guardian_phone'] ?? '',
                        $user_data['guardian'] ?? '',
                        $user_data['address'] ?? '',
                        $stud_id
                    ]);
                }
            }
        }
        
        $pdo->commit();

        logActivity('update_user', 'users', $user_id);
        if ($user_data['role'] === 'Student') {
            logActivity('update_student_profile', 'student', $user_id);
        }

        return ['success' => true, 'message' => 'User updated successfully'];
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("Update user error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to update user: ' . $e->getMessage()];
    }
}

function deleteUser($user_id) {
    global $pdo;
    
    try {
        $pdo->beginTransaction();
        
        // First check if user exists and get role
        $query = "SELECT Role FROM users WHERE UserID = ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        if (!$user) {
            throw new Exception('User not found');
        }
        
        // First remove activity logs tied to this user to satisfy FK constraint
        $query = "DELETE FROM activity_logs WHERE UserID = ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$user_id]);

        // If student, remove guidance-side data and unlink the academic student record
        if (strcasecmp($user['Role'], 'Student') === 0) {
            // Resolve StudID using SchoolID (which matches Username)
            $stmtUser = $pdo->prepare("SELECT Username FROM users WHERE UserID = ? LIMIT 1");
            $stmtUser->execute([$user_id]);
            $userRow = $stmtUser->fetch(PDO::FETCH_ASSOC);
            
            if ($userRow) {
                // Handle g-prefix: strip it if present
                $cleanUsername = (strpos($userRow['Username'], 'g-') === 0) ? substr($userRow['Username'], 2) : $userRow['Username'];
                $stmtStud = $pdo->prepare("SELECT StudID FROM student WHERE SchoolID = ? LIMIT 1");
                $stmtStud->execute([$cleanUsername]);
                $studRow = $stmtStud->fetch(PDO::FETCH_ASSOC);
                $studId = $studRow['StudID'] ?? null;

                if ($studId) {
                    // Delete student_guidance row (attributes not in student table)
                    $stmt = $pdo->prepare("DELETE FROM student_guidance WHERE StudID = ?");
                    $stmt->execute([$studId]);

                    // Optionally delete student appointments tied to StudID
                    $stmt = $pdo->prepare("DELETE FROM appointments WHERE StudID = ?");
                    $stmt->execute([$studId]);

                    // Log student profile deletion (under current admin account)
                    logActivity('delete_student_profile', 'student_guidance', $studId);
                }
            }
        }
        
        // Delete from guidance_users (profile table)
        $stmt = $pdo->prepare("DELETE FROM guidance_users WHERE UserID = ?");
        $stmt->execute([$user_id]);

        // Finally delete from users table (auth table)
        $stmt = $pdo->prepare("DELETE FROM users WHERE UserID = ?");
        $stmt->execute([$user_id]);

        // Log user deletion (under current admin account)
        logActivity('delete_user', 'guidance_users', $user_id);

        $pdo->commit();
        return ['success' => true, 'message' => 'User deleted successfully'];
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("Delete user error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to delete user: ' . $e->getMessage()];
    }
}

function checkUsernameExists($username, $exclude_user_id = null) {
    global $pdo;
    
    try {
        if ($exclude_user_id) {
            $query = "SELECT UserID FROM users WHERE Username = ? AND UserID != ?";
            $stmt = $pdo->prepare($query);
            $stmt->execute([$username, $exclude_user_id]);
        } else {
            $query = "SELECT UserID FROM users WHERE Username = ?";
            $stmt = $pdo->prepare($query);
            $stmt->execute([$username]);
        }
        
        return $stmt->fetch() !== false;
        
    } catch (PDOException $e) {
        error_log("Check username exists error: " . $e->getMessage());
        return false;
    }
}

function exportUsers() {
    global $pdo;
    
    try {
        $query = "SELECT 
                        u.UserID, u.Username, u.Role,
                        st.FName, st.LName, st.MName, st.SchoolID, st.StudType
                  FROM users u
                  INNER JOIN guidance_users gu ON u.UserID = gu.UserID
                  LEFT JOIN student st ON st.SchoolID = IF(u.Username LIKE 'g-%', SUBSTRING(u.Username, 3), u.Username)
                  LEFT JOIN student_guidance sg ON sg.StudID = st.StudID
                  ORDER BY u.Role, u.Username";
        $stmt = $pdo->query($query);
        return $stmt->fetchAll();
        
    } catch (PDOException $e) {
        error_log("Export users error: " . $e->getMessage());
        return [];
    }
}
function getUserWithDetails($user_id) {
    global $pdo;

    try {
        // Base user info including auth + contact fields commonly stored in users
        $stmt = $pdo->prepare(
            "SELECT UserID, Username, Role, Email, FirstName, LastName, Phone FROM users WHERE UserID = ?"
        );
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            error_log("getUserWithDetails: User not found for UserID = $user_id");
            return null;
        }

        // Normalize email field expected by frontend
        if (isset($user['Email'])) {
            $user['email'] = $user['Email'];
        }

        // Pull staff profile (for Admin/Counselor roles) – provides profile_picture, contact_number, StaffProfileID, counselor_id, specialization
        $stmt = $pdo->prepare(
            "SELECT StaffProfileID, profile_picture, contact_number, counselor_id, specialization FROM staff_profiles WHERE UserID = ?"
        );
        $stmt->execute([$user_id]);
        $staff = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        // Also pull guidance_users (legacy extras) – may contain contact_number, profile_picture
        $stmt = $pdo->prepare("SELECT GuidanceUserID, profile_picture AS guidance_profile_picture, contact_number AS guidance_contact_number FROM guidance_users WHERE UserID = ?");
        $stmt->execute([$user_id]);
        $guidance = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        // Merge optional staff/guidance data
        $user = array_merge($user, $staff, $guidance);

        // If student, enrich with student + student_guidance
        if (strcasecmp($user['Role'], 'Student') === 0) {
            // Handle g-prefix: strip it if present
            $cleanUsername = (strpos($user['Username'], 'g-') === 0) ? substr($user['Username'], 2) : $user['Username'];
            $stmt = $pdo->prepare(
                "SELECT st.*, sg.profile_picture, sg.PersonalEmail, sg.StudentPhone, sg.GuardianPhone, sg.GuardianName, sg.CompleteAddress
                 FROM student st
                 LEFT JOIN student_guidance sg ON st.StudID = sg.StudID
                 WHERE st.SchoolID = ?"
            );
            $stmt->execute([$cleanUsername]);
            $student_details = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($student_details) {
                $user = array_merge($user, $student_details);
            } else {
                error_log("getUserWithDetails: No student record found for SchoolID/Username = " . $user['Username']);
            }
        } else {
            // Map users table name fields to UI-expected keys for staff
            // UI expects FName/LName/MName/ContactNumber/StaffProfileID
            $user['FName'] = $user['FirstName'] ?? ($user['FName'] ?? null);
            $user['LName'] = $user['LastName'] ?? ($user['LName'] ?? null);
            $user['MName'] = $user['MiddleName'] ?? null;
            // Prefer staff_profiles contact_number; fallback to users.Phone or guidance contact number
            $user['ContactNumber'] = $user['contact_number'] ?? $user['Phone'] ?? ($user['guidance_contact_number'] ?? null);
            // Prefer staff profile picture; fallback to guidance profile
            if (!empty($user['profile_picture'])) {
                $user['profile_picture'] = $user['profile_picture'];
            } elseif (!empty($user['guidance_profile_picture'])) {
                $user['profile_picture'] = $user['guidance_profile_picture'];
            }
        }

        error_log("getUserWithDetails: Successfully retrieved user data for UserID = $user_id");
        return $user;

    } catch (PDOException $e) {
        error_log("Get user details error: " . $e->getMessage());
        return null;
    }
}
?>