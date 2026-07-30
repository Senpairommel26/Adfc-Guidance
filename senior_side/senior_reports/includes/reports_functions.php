<?php
class SeniorReportsFunctions {
    private $pdo;
    private $seniorCounselorId;

    public function __construct($seniorCounselorId) {
        global $pdo;
        $this->pdo = $pdo;
        $this->seniorCounselorId = $seniorCounselorId;
    }

    public function getCounselors() {
        try {
            $sql = "
                SELECT UserID, Username
                FROM guidance_users
                WHERE (Role LIKE '%Counselor%' OR Role = 'Admin')
                ORDER BY Username
            ";
            $stmt = $this->pdo->query($sql);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('SeniorReportsFunctions::getCounselors error: ' . $e->getMessage());
            return [];
        }
    }

    public function getMetrics($startDate, $endDate, $counselorId = 'all') {
        $metrics = [
            'closure_rate'        => 0,
            'avg_resolution_time' => 0,
            'high_overdue'        => 0,
            'total_sessions'      => 0,
        ];

        if (!$startDate || !$endDate) {
            return $metrics;
        }

        // Normalize counselor filter
        $counselorFilter = null;
        if ($counselorId !== 'all' && $counselorId !== '' && $counselorId !== null) {
            $counselorFilter = (int)$counselorId;
        }

        // Case closure rate
        try {
            $sql = "
                SELECT
                    COUNT(*) AS total_cases,
                    SUM(CASE WHEN cs.status_name = 'Closed' THEN 1 ELSE 0 END) AS closed_cases
                FROM cases c
                LEFT JOIN case_statuses cs ON c.status_id = cs.status_id
                WHERE c.case_opened_date BETWEEN :start AND :end
            ";
            $params = [
                ':start' => $startDate,
                ':end'   => $endDate,
            ];
            if ($counselorFilter !== null) {
                $sql .= " AND c.assigned_to = :cid";
                $params[':cid'] = $counselorFilter;
            }
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $totalCases  = (int)($row['total_cases'] ?? 0);
            $closedCases = (int)($row['closed_cases'] ?? 0);
            if ($totalCases > 0) {
                $metrics['closure_rate'] = (int)round(($closedCases / $totalCases) * 100);
            }
        } catch (PDOException $e) {
            error_log('SeniorReportsFunctions::getMetrics closure error: ' . $e->getMessage());
        }

        // Average resolution time (days)
        try {
            $sql = "
                SELECT AVG(DATEDIFF(c.case_closed_date, c.case_opened_date)) AS avg_days
                FROM cases c
                WHERE c.case_closed_date IS NOT NULL
                  AND c.case_opened_date BETWEEN :start AND :end
            ";
            $params = [
                ':start' => $startDate,
                ':end'   => $endDate,
            ];
            if ($counselorFilter !== null) {
                $sql .= " AND c.assigned_to = :cid";
                $params[':cid'] = $counselorFilter;
            }
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $avgDays = $row && $row['avg_days'] !== null ? (float)$row['avg_days'] : 0;
            $metrics['avg_resolution_time'] = $avgDays > 0 ? (int)round($avgDays) : 0;
        } catch (PDOException $e) {
            error_log('SeniorReportsFunctions::getMetrics avg_resolution error: ' . $e->getMessage());
        }

        // High-priority overdue (open High priority cases in range)
        try {
            $sql = "
                SELECT COUNT(*) AS total
                FROM cases c
                LEFT JOIN case_statuses cs ON c.status_id = cs.status_id
                LEFT JOIN priority_levels pl ON c.priority_id = pl.priority_id
                WHERE pl.priority_name = 'High'
                  AND (cs.status_name IS NULL OR cs.status_name != 'Closed')
                  AND c.case_opened_date BETWEEN :start AND :end
            ";
            $params = [
                ':start' => $startDate,
                ':end'   => $endDate,
            ];
            if ($counselorFilter !== null) {
                $sql .= " AND c.assigned_to = :cid";
                $params[':cid'] = $counselorFilter;
            }
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $metrics['high_overdue'] = (int)($row['total'] ?? 0);
        } catch (PDOException $e) {
            error_log('SeniorReportsFunctions::getMetrics high_overdue error: ' . $e->getMessage());
        }

        // Total interventions (sessions) in range
        try {
            $sql = "
                SELECT COUNT(*) AS total
                FROM sessions s
                WHERE s.session_date BETWEEN :start AND :end
            ";
            $params = [
                ':start' => $startDate . ' 00:00:00',
                ':end'   => $endDate . ' 23:59:59',
            ];
            if ($counselorFilter !== null) {
                $sql .= " AND s.UserID = :cid";
                $params[':cid'] = $counselorFilter;
            }
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $metrics['total_sessions'] = (int)($row['total'] ?? 0);
        } catch (PDOException $e) {
            error_log('SeniorReportsFunctions::getMetrics total_sessions error: ' . $e->getMessage());
        }

        // Session type breakdown (counts per session_type) for richer cards
        try {
            $sql = "
                SELECT COALESCE(TRIM(s.session_type), 'Unspecified') AS session_type, COUNT(*) AS cnt
                FROM sessions s
                WHERE s.session_date BETWEEN :start_dt AND :end_dt
                GROUP BY COALESCE(TRIM(s.session_type), 'Unspecified')
            ";
            $params = [
                ':start_dt' => $startDate . ' 00:00:00',
                ':end_dt'   => $endDate . ' 23:59:59',
            ];
            if ($counselorFilter !== null) {
                $sql .= " AND s.UserID = :cid2";
                $params[':cid2'] = $counselorFilter;
            }
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $breakdown = [];
            while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $breakdown[$r['session_type']] = (int)$r['cnt'];
            }
            $metrics['session_type_breakdown'] = $breakdown;
        } catch (PDOException $e) {
            error_log('SeniorReportsFunctions::getMetrics session_type_breakdown error: ' . $e->getMessage());
            $metrics['session_type_breakdown'] = [];
        }

        return $metrics;
    }
}
