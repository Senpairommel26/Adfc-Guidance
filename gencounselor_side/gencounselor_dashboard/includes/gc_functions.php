<?php
require_once __DIR__ . '/../../../config.php';

class GeneralCounselorFunctions {
    private $pdo;
    private $counselorId;

    public function __construct($counselorId) {
        global $pdo;
        $this->pdo = $pdo;
        $this->counselorId = $counselorId;
    }

    // Active cases assigned to this counselor (not closed, exclude pending evaluation)
    public function getActiveCaseloadCount() {
                $sql = "
                        SELECT COUNT(*) AS total
                        FROM cases c
                        LEFT JOIN case_statuses cs ON c.status_id = cs.status_id
                        WHERE c.assigned_to = ?
                            AND c.status_id IS NOT NULL
                            AND (cs.status_name IS NULL OR cs.status_name != 'Closed')
                ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$this->counselorId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)($row['total'] ?? 0);
    }

    // High priority active cases
    public function getHighPriorityCount() {
                $sql = "
                        SELECT COUNT(*) AS total
                        FROM cases c
                        JOIN priority_levels pl ON c.priority_id = pl.priority_id
                        LEFT JOIN case_statuses cs ON c.status_id = cs.status_id
                        WHERE c.assigned_to = ?
                            AND c.status_id IS NOT NULL
                            AND (cs.status_name IS NULL OR cs.status_name != 'Closed')
                            AND pl.priority_name = 'High'
                ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$this->counselorId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)($row['total'] ?? 0);
    }

    // Cases with next/target dates due within the next 7 days (simplified: opened within last 7 days and still active)
    public function getDueThisWeekCount() {
                $sql = "
                        SELECT COUNT(*) AS total
                        FROM cases c
                        LEFT JOIN case_statuses cs ON c.status_id = cs.status_id
                        WHERE c.assigned_to = ?
                            AND c.status_id IS NOT NULL
                            AND (cs.status_name IS NULL OR cs.status_name != 'Closed')
                            AND c.case_opened_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$this->counselorId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)($row['total'] ?? 0);
    }

    // Resolution rate for this counselor (closed vs total assigned)
    public function getResolutionRate() {
        $sql = "
            SELECT 
                COUNT(*) AS total_cases,
                SUM(CASE WHEN cs.status_name = 'Closed' THEN 1 ELSE 0 END) AS closed_cases
            FROM cases c
            LEFT JOIN case_statuses cs ON c.status_id = cs.status_id
            WHERE c.assigned_to = ?
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$this->counselorId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $total = (int)($row['total_cases'] ?? 0);
        $closed = (int)($row['closed_cases'] ?? 0);
        if ($total <= 0) return 0;
        return round(($closed * 100.0) / $total, 1);
    }

    // Overdue actions: active cases where last_session_date is older than 14 days
    public function getOverdueActionsCount() {
                $sql = "
                        SELECT COUNT(*) AS total
                        FROM cases c
                        LEFT JOIN case_statuses cs ON c.status_id = cs.status_id
                        WHERE c.assigned_to = ?
                            AND c.status_id IS NOT NULL
                            AND (cs.status_name IS NULL OR cs.status_name = 'Active')
                            AND c.last_session_date IS NOT NULL
                            AND c.last_session_date <= DATE_SUB(CURDATE(), INTERVAL 14 DAY)
                ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$this->counselorId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)($row['total'] ?? 0);
    }

    // Today's schedule: today's appointments for this counselor
    public function getTodaysSchedule() {
                $sql = "
                        SELECT a.appointment_id,
                                     a.appointment_date,
                                     a.duration_minutes,
                                     a.appointment_type,
                                     a.status,
                                     c.case_number,
                                     CONCAT(st.FName, ' ', st.LName) AS student_name
                        FROM appointments a
                        LEFT JOIN cases c ON a.case_id = c.case_id
                        LEFT JOIN student st ON a.StudID = st.StudID
                        WHERE a.UserID = ?
                            AND DATE(a.appointment_date) = CURDATE()
                            AND a.status != 'cancelled'
                        ORDER BY a.appointment_date ASC
                ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$this->counselorId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Urgent action feed: high-priority or soon-due cases for this counselor
    public function getUrgentActionFeed($limit = 10) {
        $sql = "
            SELECT 
                c.case_id,
                c.case_number,
                CONCAT(st.FName, ' ', st.LName) AS student_name,
                pl.priority_name,
                cs.status_name,
                c.case_opened_date,
                c.last_session_date
            FROM cases c
            JOIN student_guidance sg ON c.StudGuidance_ID = sg.StudGuidance_ID
            LEFT JOIN student st ON sg.StudID = st.StudID
            LEFT JOIN case_statuses cs ON c.status_id = cs.status_id
            LEFT JOIN priority_levels pl ON c.priority_id = pl.priority_id
            WHERE c.assigned_to = ?
              AND (cs.status_name IS NULL OR cs.status_name != 'Closed')
              AND (
                    (pl.priority_name = 'High')
                 OR (c.last_session_date IS NOT NULL AND c.last_session_date <= DATE_SUB(CURDATE(), INTERVAL 14 DAY))
                 )
            ORDER BY
                CASE WHEN pl.priority_name = 'High' THEN 1 ELSE 2 END,
                c.last_session_date ASC
            LIMIT ?
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$this->counselorId, $limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
