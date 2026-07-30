<?php
/**
 * Database Configuration File
 * ADFC Guidance System - Root Config
 */

// Start output buffering to avoid "headers already sent" issues
if (!ob_get_level()) {
    ob_start();
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set('Asia/Manila');

class DatabaseConfig {
    // Database Configuration Constants
    // Update these values to match your new centralized database
    const DB_HOST = 'localhost';
    const DB_NAME = 'systemintegration';
    const DB_USER = 'root';
    const DB_PASS = '';
    const DB_CHARSET = 'utf8mb4';
    
    // Application Settings
    const APP_NAME = 'ADFC Guidance System';
    const APP_VERSION = '1.0.0';
    const DEBUG_MODE = true;

    // Email Configuration (for PHPMailer)
    const SMTP_HOST = 'smtp.example.com';
    const SMTP_USER = 'your_email@example.com';
    const SMTP_PASS = 'your_email_password';
    const SMTP_PORT = 587; // or 465
    const SMTP_SECURE = 'tls'; // or 'ssl'

    // Email "From" details
    const SMTP_FROM_EMAIL = 'no-reply@adfc-guidance.com';
    const SMTP_FROM_NAME = 'ADFC Guidance Office';
}

class DatabaseConnection {
    private $host;
    private $dbname;
    private $username;
    private $password;
    private $charset;
    public $pdo;
    public $error;

    public function __construct() {
        $this->host = DatabaseConfig::DB_HOST;
        $this->dbname = DatabaseConfig::DB_NAME;
        $this->username = DatabaseConfig::DB_USER;
        $this->password = DatabaseConfig::DB_PASS;
        $this->charset = DatabaseConfig::DB_CHARSET;
        $this->connect();
    }

    private function connect() {
        try {
            $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->dbname . ";charset=" . $this->charset;
            $this->pdo = new PDO($dsn, $this->username, $this->password);

            // Set PDO attributes
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $this->pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

        } catch (PDOException $e) {
            $this->error = "Connection failed: " . $e->getMessage();
            if (DatabaseConfig::DEBUG_MODE) {
                die($this->error);
            } else {
                error_log($this->error);
                die("Database connection error. Please try again later.");
            }
        }
    }

    public function getConnection() {
        return $this->pdo;
    }
}

// Utility function to get database connection
function getDB() {
    static $db = null;
    if ($db === null) {
        $db = new DatabaseConnection();
    }
    return $db->getConnection();
}

// Guidance settings helpers
function getGuidanceSetting(string $key, $default = null) {
    static $settingsCache = null;

    if ($settingsCache === null) {
        $settingsCache = [];
        try {
            $pdo = getDB();
            $stmt = $pdo->query('SELECT setting_key, setting_value FROM guidance_settings');
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                if (!isset($row['setting_key'])) {
                    continue;
                }
                $settingsCache[(string)$row['setting_key']] = $row['setting_value'];
            }
        } catch (Throwable $e) {
            // If table doesn't exist yet or DB not ready, fall back to defaults.
            $settingsCache = [];
        }
    }

    return array_key_exists($key, $settingsCache) ? $settingsCache[$key] : $default;
}

function getGuidanceSettingBool(string $key, bool $default = false): bool {
    $value = getGuidanceSetting($key, $default ? '1' : '0');
    if (is_bool($value)) {
        return $value;
    }
    $value = strtolower(trim((string)$value));
    return in_array($value, ['1', 'true', 'yes', 'on'], true);
}

// Security function for input sanitization
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Check if password meets strength requirements: min 8 chars, 1 uppercase, 1 number, 1 special char
function isStrongPassword($password) {
    if (strlen($password) < 8) {
        return false;
    }
    if (!preg_match('/[A-Z]/', $password)) {
        return false;
    }
    if (!preg_match('/[0-9]/', $password)) {
        return false;
    }
    if (!preg_match('/[!@#$%^&*()_+\-=\[\]{};:\'",.<>?\/\\|`~]/', $password)) {
        return false;
    }
    return true;
}

// Check if user is logged in (support both lowercase and legacy uppercase keys)
function isLoggedIn() {
	return (
		(isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) ||
		(isset($_SESSION['UserID']) && !empty($_SESSION['UserID']))
	);
}

// Check if user is logged in and is an Admin
function isAdmin() {
    if (!isLoggedIn()) {
        return false;
    }
    $role = strtolower($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? ''));
    return $role === 'admin';
}

// Check if user is logged in and is a Senior Counselor
function isSeniorCounselor() {
    if (!isLoggedIn()) {
        return false;
    }
    $role = strtolower($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? ''));
    return $role === 'senior counselor';
}

// Check if user is logged in and is a General Counselor
function isGeneralCounselor() {
    if (!isLoggedIn()) {
        return false;
    }
    $role = strtolower($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? ''));
    return $role === 'general counselor' || $role === 'counselor';
}

// Centralized activity logging helper
// Stores a human-readable message in `description` when available, and optional structured payload in `new_values`.
function logActivity($action, $table_name = null, $record_id = null, $details = null, $userIdOverride = null, $extraPayload = null) {
    global $pdo;

    // Write to a custom log file for debugging
    $debug_log = __DIR__ . '/activity_debug.log';
    file_put_contents($debug_log, date('Y-m-d H:i:s') . " - logActivity called: action=$action, table=$table_name, record=$record_id\n", FILE_APPEND);

    if (!$pdo instanceof PDO) {
        file_put_contents($debug_log, "  ERROR: PDO not available\n", FILE_APPEND);
        return;
    }

    try {
        $userId = $userIdOverride ?? ($_SESSION['user_id'] ?? ($_SESSION['UserID'] ?? null));
        
        file_put_contents($debug_log, "  UserID: " . ($userId ?? 'NULL') . "\n", FILE_APPEND);
        
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;

        $description = $details;
        if (!is_string($description) && $description !== null) {
            $description = json_encode($description);
        }

        $newValues = null;
        if ($extraPayload !== null) {
            $newValues = is_string($extraPayload) ? $extraPayload : json_encode($extraPayload);
        }

        // Prefer inserting into richer schemas (description/new_values/old_values), fallback to legacy schema.
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO activity_logs (UserID, action, table_name, record_id, description, new_values, old_values, ip_address, user_agent)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $result = $stmt->execute([
                $userId,
                $action,
                $table_name,
                $record_id,
                $description,
                $newValues,
                null,
                $ip,
                $userAgent
            ]);
        } catch (PDOException $e) {
            // Legacy schema without description/old_values
            $stmt = $pdo->prepare(
                "INSERT INTO activity_logs (UserID, action, table_name, record_id, new_values, ip_address, user_agent)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            $result = $stmt->execute([
                $userId,
                $action,
                $table_name,
                $record_id,
                $description,
                $ip,
                $userAgent
            ]);
        }
        
        file_put_contents($debug_log, "  Result: " . ($result ? 'SUCCESS' : 'FAILED') . "\n", FILE_APPEND);
        file_put_contents($debug_log, "  Last Insert ID: " . $pdo->lastInsertId() . "\n", FILE_APPEND);
    } catch (PDOException $e) {
        file_put_contents($debug_log, "  PDOException: " . $e->getMessage() . "\n", FILE_APPEND);
    }
}

// Initialize database connection
try {
    $database = new DatabaseConnection();
    $pdo = $database->getConnection();
} catch (Exception $e) {
    if (DatabaseConfig::DEBUG_MODE) {
        die("Database initialization failed: " . $e->getMessage());
    }
}

/**
 * Check whether a student's profile has the required fields filled.
 * This function is tolerant of schema variations: it fetches the student row
 * and verifies a small set of important fields are non-empty when present.
 * If DateOfBirth is set and Age is empty, it auto-calculates Age.
 */
function isStudentProfileComplete($studentId) {
    global $pdo;

    if (empty($studentId) || !$pdo instanceof PDO) return false;

    try {
        // NOTE: $studentId is session users.UserID
        // Required profile fields live in the student table (and should match the profile UI gating).
        $stmt = $pdo->prepare(
            "SELECT st.StudID, st.YearLvl, st.Course, st.DateOfBirth, st.Sex, st.Address, st.PhoneNo
             FROM student st
             INNER JOIN users u ON st.SchoolID = IF(u.Username LIKE 'g-%', SUBSTRING(u.Username, 3), u.Username)
             WHERE u.UserID = ?
             LIMIT 1"
        );
        $stmt->execute([$studentId]);
        $row = $stmt->fetch();

        if (!$row) return false;

        $required = ['YearLvl', 'Course', 'DateOfBirth', 'Sex', 'Address', 'PhoneNo'];
        foreach ($required as $field) {
            if (!empty($field) && (empty($row[$field]) || trim((string)$row[$field]) === '')) {
                return false;
            }
        }

        return true;
    } catch (PDOException $e) {
        if (DatabaseConfig::DEBUG_MODE) {
            error_log('isStudentProfileComplete error: ' . $e->getMessage());
        }
        return false;
    }
}

// Enforce profile completion for students: if a logged-in student hasn't filled
// the required profile fields, redirect them to the student profile page and
// prevent navigating elsewhere. This runs on every page that includes config.php.
if (isLoggedIn()) {
    $role = strtolower($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? ''));
    $studentId = $_SESSION['user_id'] ?? $_SESSION['UserID'] ?? null;

    if ($role === 'student' && !empty($studentId)) {
        // Determine the current request path to avoid redirect loops
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $isStudentArea = strpos($script, '/student_side/') !== false;
        $isProfilePage = strpos($script, '/student_side/index.php') !== false || strpos($script, '/student_side/student_profile.php') !== false;

        // Allow access to logout and profile update operations under student_side
        $allowPaths = [
            '/login/logout.php',
            '/student_side/operations/update_profile.php',
            '/student_side/operations/upload_profile_picture.php',
            '/student_side/operations/get_student_logs.php',
            '/student_side/index.php'
        ];

        $isAllowed = false;
        foreach ($allowPaths as $p) {
            if (strpos($script, $p) !== false) {
                $isAllowed = true;
                break;
            }
        }

        // If profile incomplete and current page is not an allowed path, redirect
        if (!isStudentProfileComplete($studentId) && !$isAllowed && !$isProfilePage) {
            header('Location: /adfc_guidance/student_side/index.php');
            exit();
        }
    }
}
?>