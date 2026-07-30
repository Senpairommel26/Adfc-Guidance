<?php
require_once '../../config.php';

class SeniorCounselorFunctions {
    private $pdo;
    private $seniorCounselorId;

    public function __construct($seniorCounselorId) {
        // Use the application-wide PDO instance from config
        global $pdo;
        $this->pdo = $pdo;
        $this->seniorCounselorId = $seniorCounselorId;
    }

    // Get senior counselor's active cases count
    public function getActiveCasesCount() {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) as case_count 
            FROM cases c
            LEFT JOIN case_statuses cs ON c.status_id = cs.status_id
            WHERE c.assigned_to = ? 
            AND c.case_closed_date IS NULL
            AND c.status_id IS NOT NULL
            AND (cs.status_name IS NULL OR cs.status_name != 'Closed')
        ");
        $stmt->execute([$this->seniorCounselorId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['case_count'] ?? 0;
    }

    // Get high priority cases count
    public function getHighPriorityCasesCount() {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) as priority_count 
            FROM cases c
            JOIN priority_levels pl ON c.priority_id = pl.priority_id
            LEFT JOIN case_statuses cs ON c.status_id = cs.status_id
            WHERE c.assigned_to = ? 
            AND c.case_closed_date IS NULL 
            AND c.status_id IS NOT NULL
            AND (cs.status_name IS NULL OR cs.status_name != 'Closed')
            AND pl.priority_name = 'High'
        ");
        $stmt->execute([$this->seniorCounselorId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['priority_count'] ?? 0;
    }

    // Get team workload overview
    public function getTeamWorkload() {
        $stmt = $this->pdo->prepare("
            -- old workload query removed (used staff_profiles names)
        ");
        $stmt = $this->pdo->prepare("
            SELECT 
                u.UserID,
                CONCAT(u.FirstName, ' ', u.LastName) as counselor_name,
                COUNT(c.case_id) as active_cases,
                SUM(CASE WHEN pl.priority_name = 'High' THEN 1 ELSE 0 END) as priority_cases,
                MAX(c.updated_at) as last_update
            FROM users u
            LEFT JOIN staff_profiles sp ON u.UserID = sp.UserID
            LEFT JOIN cases c ON u.UserID = c.assigned_to AND c.case_closed_date IS NULL AND c.status_id IS NOT NULL
            LEFT JOIN case_statuses cs ON c.status_id = cs.status_id
            LEFT JOIN priority_levels pl ON c.priority_id = pl.priority_id
            WHERE u.Role IN ('General Counselor', 'Senior Counselor')
            AND (c.case_id IS NULL OR cs.status_name IS NULL OR cs.status_name != 'Closed')
            GROUP BY u.UserID, counselor_name
            ORDER BY active_cases DESC
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get critical action items
    public function getCriticalActionItems() {
        $stmt = $this->pdo->prepare("
            SELECT 
                c.case_id,
                c.case_number,
                CONCAT(s.FName, ' ', s.LName) as student_name,
                'New Referral' as action_type,
                'Awaiting case assignment' as description
            FROM cases c
            JOIN student_guidance s ON c.StudID = s.StudID
            WHERE c.assigned_to IS NULL
            AND c.case_closed_date IS NULL
            UNION
            SELECT 
                c.case_id,
                c.case_number,
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            $stmt->execute([$limit]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            WHERE c.assigned_to = ?
            AND c.case_closed_date IS NULL
            AND c.status_id IN (SELECT status_id FROM case_statuses WHERE status_name LIKE '%pending%closure%')
            ORDER BY case_id DESC
            LIMIT 10
        ");
        $stmt->execute([$this->seniorCounselorId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get recent activity
    public function getRecentActivity($limit = 10) {
        $stmt = $this->pdo->prepare("
            -- old recent activity query removed (used staff_profiles names)
        ");
        $stmt = $this->pdo->prepare("
            SELECT 
                al.log_id,
                al.action,
                al.table_name,
                al.record_id,
                al.created_at,
                CONCAT(u.FirstName, ' ', u.LastName) as staff_name,
                c.case_number,
                CONCAT(s.FName, ' ', s.LName) as student_name
            FROM activity_logs al
            LEFT JOIN users u ON al.UserID = u.UserID
            LEFT JOIN cases c ON al.record_id = c.case_id AND al.table_name = 'cases'
            LEFT JOIN student_guidance s ON c.StudGuidance_ID = s.StudGuidance_ID
            WHERE al.table_name IN ('cases', 'sessions', 'appointments')
            ORDER BY al.created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get team resolution rate
    public function getTeamResolutionRate() {
        $stmt = $this->pdo->prepare("
            SELECT 
                COUNT(*) as total_cases,
                SUM(CASE WHEN case_closed_date IS NOT NULL THEN 1 ELSE 0 END) as resolved_cases,
                CASE 
                    WHEN COUNT(*) > 0 THEN 
                        ROUND((SUM(CASE WHEN case_closed_date IS NOT NULL THEN 1 ELSE 0 END) * 100.0 / COUNT(*)), 1)
                    ELSE 0 
                END as resolution_rate
            FROM cases 
            WHERE assigned_to IN (
                SELECT UserID FROM guidance_users WHERE Role IN ('General Counselor', 'Senior Counselor')
            )
        ");
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>