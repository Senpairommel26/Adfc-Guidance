<?php
class SeniorMyCasesFunctions {
    private $pdo;
    private $seniorCounselorId;

    public function __construct($seniorCounselorId) {
        global $pdo;
        $this->pdo = $pdo;
        $this->seniorCounselorId = $seniorCounselorId;
    }

    public function getStats() {
        $stats = [
            'total_active'      => 0,
            'high_priority'     => 0,
            'followup_needed'   => 0,
            'ready_for_closure' => 0,
        ];

        try {
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM cases c LEFT JOIN case_statuses cs ON c.status_id = cs.status_id WHERE c.assigned_to = ? AND c.status_id IS NOT NULL AND (cs.status_name IS NULL OR cs.status_name != 'Closed')");
            $stmt->execute([$this->seniorCounselorId]);
            $stats['total_active'] = (int)($stmt->fetchColumn() ?: 0);

            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM cases c JOIN priority_levels pl ON c.priority_id = pl.priority_id LEFT JOIN case_statuses cs ON c.status_id = cs.status_id WHERE c.assigned_to = ? AND c.status_id IS NOT NULL AND (cs.status_name IS NULL OR cs.status_name != 'Closed') AND pl.priority_name = 'High'");
            $stmt->execute([$this->seniorCounselorId]);
            $stats['high_priority'] = (int)($stmt->fetchColumn() ?: 0);

            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM cases c JOIN case_statuses cs ON c.status_id = cs.status_id WHERE c.assigned_to = ? AND cs.status_name = 'Follow-up Needed'");
            $stmt->execute([$this->seniorCounselorId]);
            $stats['followup_needed'] = (int)($stmt->fetchColumn() ?: 0);

            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM cases c JOIN case_statuses cs ON c.status_id = cs.status_id WHERE c.assigned_to = ? AND cs.status_name = 'Pending Closure'");
            $stmt->execute([$this->seniorCounselorId]);
            $stats['ready_for_closure'] = (int)($stmt->fetchColumn() ?: 0);
        } catch (PDOException $e) {
            error_log('SeniorMyCasesFunctions::getStats error: ' . $e->getMessage());
        }

        return $stats;
    }

    public function getMyActiveCases($page = 1, $perPage = 25) {
        $page = max(1, (int)$page);
        $perPage = max(1, min(100, (int)$perPage));
        $offset = ($page - 1) * $perPage;

        try {
            $sql = "
                SELECT
                    c.case_id,
                    c.case_number,
                    c.title,
                    c.presenting_issue,
                    c.updated_at,
                    c.case_opened_date,
                    sg.StudID,
                    st.FName,
                    st.LName,
                    st.YearLvl,
                    pl.priority_name,
                    cs.status_name
                FROM cases c
                INNER JOIN student_guidance sg ON c.StudGuidance_ID = sg.StudGuidance_ID
                INNER JOIN student st ON sg.StudID = st.StudID
                LEFT JOIN priority_levels pl ON c.priority_id = pl.priority_id
                LEFT JOIN case_statuses cs ON c.status_id = cs.status_id
                WHERE c.assigned_to = :uid
                  AND c.status_id IS NOT NULL
                  AND (cs.status_name IS NULL OR cs.status_name != 'Closed')
                ORDER BY c.updated_at DESC, c.case_opened_date DESC
                LIMIT :limit OFFSET :offset
            ";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':uid', $this->seniorCounselorId, PDO::PARAM_INT);
            $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('SeniorMyCasesFunctions::getMyActiveCases error: ' . $e->getMessage());
            return [];
        }
    }

    public function getMyActiveCasesCount() {
        try {
            $sql = "
                SELECT COUNT(*) AS total
                FROM cases c
                LEFT JOIN case_statuses cs ON c.status_id = cs.status_id
                WHERE c.assigned_to = :uid
                  AND c.status_id IS NOT NULL
                  AND (cs.status_name IS NULL OR cs.status_name != 'Closed')
            ";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':uid' => $this->seniorCounselorId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return (int)($row['total'] ?? 0);
        } catch (PDOException $e) {
            error_log('SeniorMyCasesFunctions::getMyActiveCasesCount error: ' . $e->getMessage());
            return 0;
        }
    }

    public function getMyClosedCases($page = 1, $perPage = 25) {
        $page = max(1, (int)$page);
        $perPage = max(1, min(100, (int)$perPage));
        $offset = ($page - 1) * $perPage;

        try {
            $sql = "
                SELECT
                    c.case_id,
                    c.case_number,
                    c.title,
                    c.presenting_issue,
                    c.updated_at,
                    c.case_opened_date,
                    c.case_closed_date,
                    st.StudID,
                    st.FName,
                    st.LName,
                    st.YearLvl as YearLevel,
                    pl.priority_name,
                    cs.status_name
                FROM cases c
                INNER JOIN student_guidance sg ON c.StudGuidance_ID = sg.StudGuidance_ID
                INNER JOIN student st ON sg.StudID = st.StudID
                LEFT JOIN priority_levels pl ON c.priority_id = pl.priority_id
                LEFT JOIN case_statuses cs ON c.status_id = cs.status_id
                WHERE c.assigned_to = :uid
                  AND cs.status_name = 'Closed'
                ORDER BY c.case_closed_date DESC, c.case_opened_date DESC
                LIMIT :limit OFFSET :offset
            ";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':uid', $this->seniorCounselorId, PDO::PARAM_INT);
            $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('SeniorMyCasesFunctions::getMyClosedCases error: ' . $e->getMessage());
            return [];
        }
    }

    public function getMyClosedCasesCount() {
        try {
            $sql = "
                SELECT COUNT(*) AS total
                FROM cases c
                LEFT JOIN case_statuses cs ON c.status_id = cs.status_id
                WHERE c.assigned_to = :uid
                  AND cs.status_name = 'Closed'
            ";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':uid' => $this->seniorCounselorId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return (int)($row['total'] ?? 0);
        } catch (PDOException $e) {
            error_log('SeniorMyCasesFunctions::getMyClosedCasesCount error: ' . $e->getMessage());
            return 0;
        }
    }
}
