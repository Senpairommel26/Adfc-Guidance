<?php
require_once __DIR__ . '/../../../config.php';

class GeneralCounselorCaseloadFunctions {
    private $pdo;
    private $counselorId;

    public function __construct($counselorId) {
        global $pdo;
        $this->pdo = $pdo;
        $this->counselorId = (int)$counselorId;
    }

    public function getStats() {
        $stats = [
            'total_active'      => 0,
            'high_priority'     => 0,
            'followup_needed'   => 0,
            'ready_for_closure' => 0,
        ];

        try {
            // Total Active
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM cases c LEFT JOIN case_statuses cs ON c.status_id = cs.status_id WHERE c.assigned_to = ? AND (cs.status_name IS NULL OR cs.status_name != 'Closed')");
            $stmt->execute([$this->counselorId]);
            $stats['total_active'] = (int)($stmt->fetchColumn() ?: 0);

            // High Priority
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM cases c JOIN priority_levels pl ON c.priority_id = pl.priority_id LEFT JOIN case_statuses cs ON c.status_id = cs.status_id WHERE c.assigned_to = ? AND (cs.status_name IS NULL OR cs.status_name != 'Closed') AND pl.priority_name = 'High'");
            $stmt->execute([$this->counselorId]);
            $stats['high_priority'] = (int)($stmt->fetchColumn() ?: 0);

            // Follow-up Needed
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM cases c JOIN case_statuses cs ON c.status_id = cs.status_id WHERE c.assigned_to = ? AND cs.status_name = 'Follow-up Needed'");
            $stmt->execute([$this->counselorId]);
            $stats['followup_needed'] = (int)($stmt->fetchColumn() ?: 0);

            // Ready for Closure
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM cases c JOIN case_statuses cs ON c.status_id = cs.status_id WHERE c.assigned_to = ? AND cs.status_name = 'Pending Closure'");
            $stmt->execute([$this->counselorId]);
            $stats['ready_for_closure'] = (int)($stmt->fetchColumn() ?: 0);

        } catch (PDOException $e) {
            error_log('GeneralCounselorCaseloadFunctions::getStats error: ' . $e->getMessage());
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
                  AND (cs.status_name IS NULL OR cs.status_name != 'Closed')
                ORDER BY c.updated_at DESC, c.case_opened_date DESC
                LIMIT :limit OFFSET :offset
            ";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':uid', $this->counselorId, PDO::PARAM_INT);
            $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('GeneralCounselorCaseloadFunctions::getMyActiveCases error: ' . $e->getMessage());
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
                  AND (cs.status_name IS NULL OR cs.status_name != 'Closed')
            ";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':uid' => $this->counselorId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return (int)($row['total'] ?? 0);
        } catch (PDOException $e) {
            error_log('GeneralCounselorCaseloadFunctions::getMyActiveCasesCount error: ' . $e->getMessage());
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
            $stmt->bindValue(':uid', $this->counselorId, PDO::PARAM_INT);
            $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('GeneralCounselorCaseloadFunctions::getMyClosedCases error: ' . $e->getMessage());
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
            $stmt->execute([':uid' => $this->counselorId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return (int)($row['total'] ?? 0);
        } catch (PDOException $e) {
            error_log('GeneralCounselorCaseloadFunctions::getMyClosedCasesCount error: ' . $e->getMessage());
            return 0;
        }
    }
}
