<?php
require_once __DIR__ . '/../../../config.php';

class GeneralCounselorAppointmentsFunctions {
    private $pdo;
    private $counselorId;

    public function __construct($counselorId) {
        global $pdo;
        $this->pdo = $pdo;
        $this->counselorId = $counselorId;
    }

    public function getDashboardStats() {
        $stats = [
            'today_total'      => 0,
            'week_total'       => 0,
            'last_week_total'  => 0,
            'availability_pct' => 0,
            'open_slots'       => 0,
            'reschedule_count' => 0,
        ];

        try {
                        $todaySql = "
                                SELECT COUNT(*) AS total
                                FROM appointments a
                                WHERE DATE(a.appointment_date) = CURDATE()
                                    AND a.UserID = :uid
                                    AND (a.status IS NULL OR a.status NOT IN ('Cancelled', 'Rejected'))
                        ";
            $stmt = $this->pdo->prepare($todaySql);
            $stmt->execute([':uid' => $this->counselorId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $stats['today_total'] = (int)($row['total'] ?? 0);

            $weekSql = "
                SELECT 
                    SUM(CASE WHEN YEARWEEK(a.appointment_date, 1) = YEARWEEK(CURDATE(), 1) THEN 1 ELSE 0 END) AS this_week,
                    SUM(CASE WHEN YEARWEEK(a.appointment_date, 1) = YEARWEEK(DATE_SUB(CURDATE(), INTERVAL 1 WEEK), 1) THEN 1 ELSE 0 END) AS last_week
                                FROM appointments a
                                WHERE a.UserID = :uid
                                    AND (a.status IS NULL OR a.status NOT IN ('Cancelled', 'Rejected'))
            ";
            $stmt = $this->pdo->prepare($weekSql);
            $stmt->execute([':uid' => $this->counselorId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $stats['week_total']      = (int)($row['this_week'] ?? 0);
            $stats['last_week_total'] = (int)($row['last_week'] ?? 0);

            $stats['reschedule_count'] = $this->getRescheduleCount();

            $dailyCapacity = $this->getDailySlotCapacity();
            if ($dailyCapacity > 0) {
                $used         = $stats['today_total'];
                $open         = max(0, $dailyCapacity - $used);
                $availability = ($open / $dailyCapacity) * 100;
                $stats['open_slots']       = $open;
                $stats['availability_pct'] = (int)round($availability);
            }

            if (!$this->isCounselorAvailable()) {
                $stats['open_slots']       = 0;
                $stats['availability_pct'] = 0;
            }
        } catch (PDOException $e) {
            error_log('GeneralCounselorAppointmentsFunctions::getDashboardStats error: ' . $e->getMessage());
        }

        return $stats;
    }

    public function isCounselorAvailable() {
        try {
            $key = 'counselor_availability_' . $this->counselorId;
            $stmt = $this->pdo->prepare("SELECT setting_value FROM guidance_settings WHERE setting_key = :key LIMIT 1");
            $stmt->execute([':key' => $key]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                return $row['setting_value'] !== '0';
            }
        } catch (PDOException $e) {
            error_log('GeneralCounselorAppointmentsFunctions::isCounselorAvailable error: ' . $e->getMessage());
        }

        return true;
    }

    private function getDailySlotCapacity() {
        try {
            $stmt = $this->pdo->prepare("SELECT setting_value FROM guidance_settings WHERE setting_key = 'daily_slots_per_counselor' LIMIT 1");
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row && is_numeric($row['setting_value'])) {
                return (int)$row['setting_value'];
            }
        } catch (PDOException $e) {
            error_log('GeneralCounselorAppointmentsFunctions::getDailySlotCapacity error: ' . $e->getMessage());
        }

        return 12;
    }

    private function getRescheduleCount() {
        try {
            $sql = "
                SELECT COUNT(*) AS total
                FROM appointments a
                WHERE a.UserID = :uid
                  AND a.status IN ('Reschedule Requested', 'Needs Reschedule', 'Pending Reschedule')
            ";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':uid' => $this->counselorId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return (int)($row['total'] ?? 0);
        } catch (PDOException $e) {
            error_log('GeneralCounselorAppointmentsFunctions::getRescheduleCount error: ' . $e->getMessage());
            return 0;
        }
    }

    public function getTodayAppointments() {
        try {
            $sql = "
                SELECT 
                    a.appointment_id,
                    a.case_id,
                    a.StudID,
                    a.appointment_date,
                    a.duration_minutes,
                    a.appointment_type,
                    a.location,
                    a.status,
                                        a.created_by,
                                        creator.Username as created_by_name,
                                        creator.Role as created_by_role,
                    c.case_number,
                    s.FName,
                    s.LName
                FROM appointments a
                LEFT JOIN cases c ON a.case_id = c.case_id
                LEFT JOIN student s ON a.StudID = s.StudID
                                LEFT JOIN users creator ON a.created_by = creator.UserID
                                WHERE DATE(a.appointment_date) = CURDATE()
                                    AND a.UserID = :uid
                                    AND (a.status IS NULL OR a.status NOT IN ('Cancelled', 'Rejected'))
                ORDER BY a.appointment_date ASC
            ";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':uid' => $this->counselorId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('GeneralCounselorAppointmentsFunctions::getTodayAppointments error: ' . $e->getMessage());
            return [];
        }
    }

    public function getActiveCaseStudents() {
        try {
            $sql = "
                SELECT 
                    c.case_id,
                    c.case_number,
                    c.title,
                    st.StudID,
                    st.FName,
                    st.LName
                FROM cases c
                INNER JOIN student_guidance sg ON c.StudGuidance_ID = sg.StudGuidance_ID
                INNER JOIN student st ON sg.StudID = st.StudID
                LEFT JOIN case_statuses cs ON c.status_id = cs.status_id
                WHERE c.assigned_to = :uid
                    AND (cs.status_name IS NULL OR cs.status_name != 'Closed')
                ORDER BY st.LName, st.FName
            ";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':uid' => $this->counselorId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('GeneralCounselorAppointmentsFunctions::getActiveCaseStudents error: ' . $e->getMessage());
            return [];
        }
    }

    public function getWeekAppointments(DateTime $weekStart) {
        $start = clone $weekStart;
        $start->setTime(0, 0, 0);
        $end = clone $start;
        $end->modify('+6 days')->setTime(23, 59, 59);

        try {
            $sql = "
                SELECT 
                    a.appointment_id,
                    a.case_id,
                    a.StudID,
                    a.appointment_date,
                    a.duration_minutes,
                    a.appointment_type,
                    a.location,
                    a.status,
                                        a.created_by,
                                        creator.Username as created_by_name,
                                        creator.Role as created_by_role,
                    c.case_number,
                    s.FName,
                    s.LName
                FROM appointments a
                LEFT JOIN cases c ON a.case_id = c.case_id
                LEFT JOIN student s ON a.StudID = s.StudID
                                LEFT JOIN users creator ON a.created_by = creator.UserID
                                WHERE a.UserID = :uid
                                    AND a.appointment_date BETWEEN :start_date AND :end_date
                                    AND (a.status IS NULL OR a.status NOT IN ('Cancelled', 'Rejected'))
                ORDER BY a.appointment_date ASC
            ";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':uid'        => $this->counselorId,
                ':start_date' => $start->format('Y-m-d H:i:s'),
                ':end_date'   => $end->format('Y-m-d H:i:s'),
            ]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('GeneralCounselorAppointmentsFunctions::getWeekAppointments error: ' . $e->getMessage());
            return [];
        }
    }
}
