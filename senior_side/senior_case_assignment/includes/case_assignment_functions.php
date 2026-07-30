<?php
class SeniorCaseAssignmentFunctions {
    private $pdo;
    private $seniorCounselorId;

    public function __construct($seniorCounselorId) {
        global $pdo;
        $this->pdo = $pdo;
        $this->seniorCounselorId = $seniorCounselorId;
    }

    public function getTeamWorkload() {
        try {
            $sql = "
                SELECT 
                    u.UserID,
                    u.Username,
                    u.FirstName AS FName,
                    u.LastName AS LName,
                    COUNT(CASE WHEN c.case_id IS NOT NULL AND (cs.status_name IS NULL OR cs.status_name != 'Closed') THEN 1 END) AS active_cases,
                    SUM(CASE WHEN c.case_id IS NOT NULL AND (cs.status_name IS NULL OR cs.status_name != 'Closed') AND pl.priority_name = 'High' THEN 1 ELSE 0 END) AS high_count,
                    SUM(CASE WHEN c.case_id IS NOT NULL AND (cs.status_name IS NULL OR cs.status_name != 'Closed') AND pl.priority_name = 'Medium' THEN 1 ELSE 0 END) AS medium_count,
                    SUM(CASE WHEN c.case_id IS NOT NULL AND (cs.status_name IS NULL OR cs.status_name != 'Closed') AND pl.priority_name = 'Low' THEN 1 ELSE 0 END) AS low_count
                FROM users u
                LEFT JOIN staff_profiles sp ON u.UserID = sp.UserID
                LEFT JOIN cases c ON u.UserID = c.assigned_to
                LEFT JOIN case_statuses cs ON c.status_id = cs.status_id
                LEFT JOIN priority_levels pl ON c.priority_id = pl.priority_id
                WHERE u.Role IN ('Counselor', 'Senior Counselor', 'General Counselor')
                GROUP BY u.UserID, u.Username, u.FirstName, u.LastName
                ORDER BY active_cases DESC, u.Username
            ";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $maxPerCounselor = $this->getMaxCasesPerCounselor();

            foreach ($rows as &$row) {
                $cases = (int)($row['active_cases'] ?? 0);
                $row['high_count'] = (int)($row['high_count'] ?? 0);
                $row['medium_count'] = (int)($row['medium_count'] ?? 0);
                $row['low_count'] = (int)($row['low_count'] ?? 0);
                $loadPct = 0;
                if ($maxPerCounselor > 0) {
                    $loadPct = min(100, (int)round(($cases / $maxPerCounselor) * 100));
                }
                $row['load_pct'] = $loadPct;
            }

            return $rows;
        } catch (PDOException $e) {
            error_log('SeniorCaseAssignmentFunctions::getTeamWorkload error: ' . $e->getMessage());
            return [];
        }
    }

    public function getUnassignedCases() {
        try {
            $sql = "
                SELECT 
                    c.case_id,
                    c.case_number,
                    c.title,
                    c.presenting_issue,
                    c.case_opened_date,
                    c.created_at,
                    c.priority_id,
                    c.referral_source,
                    s.StudID,
                    s.FName,
                    s.LName,
                    s.YearLevel,
                    pl.priority_name
                FROM cases c
                INNER JOIN student_guidance s ON c.StudGuidance_ID = s.StudGuidance_ID
                LEFT JOIN case_statuses cs ON c.status_id = cs.status_id
                LEFT JOIN priority_levels pl ON c.priority_id = pl.priority_id
                WHERE c.assigned_to IS NULL
                  AND (cs.status_name IS NULL OR cs.status_name != 'Closed')
                ORDER BY c.case_opened_date DESC, c.created_at DESC
                LIMIT 100
            ";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('SeniorCaseAssignmentFunctions::getUnassignedCases error: ' . $e->getMessage());
            return [];
        }
    }

    public function getSummaryStats() {
        $summary = [
            'team_members'        => 0,
            'unassigned_cases'    => 0,
            'team_capacity_pct'   => 0,
            'high_workload_count' => 0,
        ];

        $team = $this->getTeamWorkload();
        $unassigned = $this->getUnassignedCases();
        $summary['team_members']     = count($team);
        $summary['unassigned_cases'] = count($unassigned);

        $maxPerCounselor = $this->getMaxCasesPerCounselor();
        $totalCapacity   = $summary['team_members'] * $maxPerCounselor;

        $totalCases = 0;
        $highLoad   = 0;
        foreach ($team as $member) {
            $cases = (int)$member['active_cases'];
            $totalCases += $cases;
            if ((int)$member['load_pct'] >= 90) {
                $highLoad++;
            }
        }

        $summary['high_workload_count'] = $highLoad;
        if ($totalCapacity > 0) {
            $summary['team_capacity_pct'] = min(100, (int)round(($totalCases / $totalCapacity) * 100));
        }

        return $summary;
    }

    private function getMaxCasesPerCounselor() {
        try {
            $stmt = $this->pdo->prepare("SELECT setting_value FROM guidance_settings WHERE setting_key = 'max_cases_per_counselor' LIMIT 1");
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row && is_numeric($row['setting_value'])) {
                return (int)$row['setting_value'];
            }
        } catch (PDOException $e) {
            error_log('SeniorCaseAssignmentFunctions::getMaxCasesPerCounselor error: ' . $e->getMessage());
        }

        return 40;
    }
}
