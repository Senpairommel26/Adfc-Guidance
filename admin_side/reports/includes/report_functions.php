<?php

function getCurrentSchoolYear() {
    $currentMonth = date('n');
    $currentYear = date('Y');
    
    if ($currentMonth >= 6) {
        return $currentYear . '-' . ($currentYear + 1);
    } else {
        return ($currentYear - 1) . '-' . $currentYear;
    }
}

function getTotalCasesCount($pdo) {
    $query = "SELECT COUNT(*) as total FROM cases";
    $stmt = $pdo->query($query);
    return $stmt->fetch()['total'];
}

function getActiveStudentsCount($pdo) {
    $query = "
        SELECT COUNT(DISTINCT StudGuidance_ID) as total 
        FROM cases 
        WHERE (status_id IS NULL OR status_id NOT IN (SELECT status_id FROM case_statuses WHERE status_name = 'Closed'))
    ";
    $stmt = $pdo->query($query);
    $row = $stmt->fetch();
    return (int)($row['total'] ?? 0);
}

function getMonthlyAppointmentsCount($pdo) {
    $query = "
        SELECT COUNT(*) as total 
        FROM appointments 
        WHERE MONTH(appointment_date) = MONTH(CURRENT_DATE()) 
        AND YEAR(appointment_date) = YEAR(CURRENT_DATE())
        AND status != 'cancelled'
    ";
    $stmt = $pdo->query($query);
    return $stmt->fetch()['total'];
}

function getResolutionRate($pdo) {
    $query = "
        SELECT 
            COUNT(*) as total_cases,
            SUM(CASE WHEN status_id = (SELECT status_id FROM case_statuses WHERE status_name = 'Closed') THEN 1 ELSE 0 END) as closed_cases
        FROM cases
        WHERE case_opened_date >= DATE_SUB(CURRENT_DATE(), INTERVAL 1 YEAR)
    ";
    $stmt = $pdo->query($query);
    $result = $stmt->fetch();
    
    if ($result['total_cases'] > 0) {
        return round(($result['closed_cases'] / $result['total_cases']) * 100);
    }
    
    return 0;
}

if (!function_exists('getCounselors')) {
    function getCounselors($pdo) {
        $query = "SELECT u.UserID, u.Username 
                  FROM users u 
                  INNER JOIN guidance_users gu ON u.UserID = gu.UserID 
                  WHERE u.Role IN ('Counselor', 'Senior Counselor', 'General Counselor', 'Admin') 
                  ORDER BY u.Username";
        $stmt = $pdo->query($query);
        return $stmt->fetchAll();
    }
}

function getCounselorWorkload($pdo, $startDate = null, $endDate = null, $counselorId = null) {
    if (!$startDate || !$endDate) {
        $year = (int)date('Y');
        $currentMonth = (int)date('n');
        if ($currentMonth >= 6) {
            $defaultStart = $year . '-06-01';
            $defaultEnd = ($year + 1) . '-05-31';
        } else {
            $defaultStart = ($year - 1) . '-06-01';
            $defaultEnd = $year . '-05-31';
        }
        if (!$startDate) $startDate = $defaultStart; // Start of school year
        if (!$endDate) $endDate = $defaultEnd; // End of school year
    }
    
    $query = "
        SELECT 
            u.UserID,
            u.Username,
            u.Role,
            ct.type_name,
            COUNT(c.case_id) as case_count
        FROM users u
        LEFT JOIN cases c ON u.UserID = c.assigned_to
        LEFT JOIN case_types ct ON c.case_type_id = ct.case_type_id
        WHERE u.Role IN ('Counselor', 'Senior Counselor', 'General Counselor')
        AND c.case_opened_date BETWEEN ? AND ?
    ";
    
    $params = [$startDate, $endDate];
    
    if ($counselorId && $counselorId !== 'all') {
        $query .= " AND u.UserID = ?";
        $params[] = $counselorId;
    }
    
    $query .= " GROUP BY u.UserID, u.Username, u.Role, ct.type_name ORDER BY u.Username, ct.type_name";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getCaseTypeDistribution($pdo, $startDate = null, $endDate = null, $status = 'all', $counselorId = 'all') {
    if (!$startDate || !$endDate) {
        $year = (int)date('Y');
        $currentMonth = (int)date('n');
        if ($currentMonth >= 6) {
            $defaultStart = $year . '-06-01';
            $defaultEnd = ($year + 1) . '-05-31';
        } else {
            $defaultStart = ($year - 1) . '-06-01';
            $defaultEnd = $year . '-05-31';
        }
        if (!$startDate) $startDate = $defaultStart; // Start of school year
        if (!$endDate) $endDate = $defaultEnd; // End of school year
    }
    
    $query = "
        SELECT 
            ct.type_name, 
            COUNT(*) as case_count
        FROM cases c 
        JOIN case_types ct ON c.case_type_id = ct.case_type_id 
        WHERE c.case_opened_date BETWEEN ? AND ?
    ";
    
    $params = [$startDate, $endDate];

    if ($status !== 'all') {
        $query .= " AND c.status_id = (SELECT status_id FROM case_statuses WHERE status_name = ?)";
        $params[] = $status;
    }

    if ($counselorId !== 'all' && $counselorId) {
        $query .= " AND c.assigned_to = ?";
        $params[] = $counselorId;
    }

    $query .= " GROUP BY ct.type_name ORDER BY case_count DESC";

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getMonthlyTrends($pdo, $startDate = null, $endDate = null) {
    if (!$startDate || !$endDate) {
        $year = (int)date('Y');
        $startDate = $year . '-01-01';
        $endDate = $year . '-12-31';
    }
    
    $query = "
        SELECT 
            YEAR(case_opened_date) as year,
            MONTH(case_opened_date) as month,
            ct.type_name,
            COUNT(c.case_id) as case_count
        FROM cases c
        LEFT JOIN case_types ct ON c.case_type_id = ct.case_type_id
        WHERE case_opened_date BETWEEN ? AND ?
        GROUP BY YEAR(case_opened_date), MONTH(case_opened_date), ct.type_name
        ORDER BY YEAR(case_opened_date), MONTH(case_opened_date), ct.type_name
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([$startDate, $endDate]);
    return $stmt->fetchAll();
}

function getPerformanceMetrics($pdo, $startDate = null, $endDate = null) {
    if (!$startDate || !$endDate) {
        $year = (int)date('Y');
        $currentMonth = (int)date('n');
        if ($currentMonth >= 6) {
            $defaultStart = $year . '-06-01';
            $defaultEnd = ($year + 1) . '-05-31';
        } else {
            $defaultStart = ($year - 1) . '-06-01';
            $defaultEnd = $year . '-05-31';
        }
        if (!$startDate) $startDate = $defaultStart; // Start of school year
        if (!$endDate) $endDate = $defaultEnd; // End of school year
    }
    
    $metrics = [];
    
    // Case Closure Rate
    $closureQuery = "
        SELECT 
            COUNT(*) as total_cases,
            SUM(CASE WHEN status_id = (SELECT status_id FROM case_statuses WHERE status_name = 'Closed') THEN 1 ELSE 0 END) as closed_cases
        FROM cases
        WHERE case_opened_date BETWEEN ? AND ?
    ";
    $stmt = $pdo->prepare($closureQuery);
    $stmt->execute([$startDate, $endDate]);
    $closureData = $stmt->fetch();
    $metrics['closure_rate'] = $closureData['total_cases'] > 0 ? 
        round(($closureData['closed_cases'] / $closureData['total_cases']) * 100) : 0;
    
    // Average Resolution Time
    $resolutionQuery = "
        SELECT AVG(DATEDIFF(case_closed_date, case_opened_date)) as avg_days
        FROM cases
        WHERE case_closed_date IS NOT NULL 
        AND case_opened_date BETWEEN ? AND ?
    ";
    $stmt = $pdo->prepare($resolutionQuery);
    $stmt->execute([$startDate, $endDate]);
    $resolutionData = $stmt->fetch();
    $metrics['avg_resolution_time'] = $resolutionData['avg_days'] ? round($resolutionData['avg_days']) : 0;
    
    // Total New Referrals
    $referralsQuery = "
        SELECT COUNT(*) as total_referrals
        FROM cases
        WHERE case_opened_date BETWEEN ? AND ?
    ";
    $stmt = $pdo->prepare($referralsQuery);
    $stmt->execute([$startDate, $endDate]);
    $referralsData = $stmt->fetch();
    $metrics['total_referrals'] = $referralsData['total_referrals'];
    
    // Student Satisfaction (placeholder - would come from surveys table)
    $metrics['satisfaction_rating'] = 4.8;
    $metrics['survey_count'] = 87;
    
    return $metrics;
}

function getDateRangeForFilter($timeRange) {
    $currentYear = (int)date('Y');
    
    switch ($timeRange) {
        case 'current-month':
            return [
                date('Y-m-01'),
                date('Y-m-t')
            ];
        case 'current-quarter':
            $currentMonth = date('n');
            $quarter = ceil($currentMonth / 3);
            $startMonth = (($quarter - 1) * 3) + 1;
            $endMonth = $quarter * 3;
            return [
                date("Y-{$startMonth}-01"),
                date("Y-{$endMonth}-t")
            ];
        case 'current-year':
            $currentMonth = (int)date('n');
            if ($currentMonth >= 6) {
                return [
                    $currentYear . '-06-01',
                    ($currentYear + 1) . '-05-31'
                ];
            } else {
                return [
                    ($currentYear - 1) . '-06-01',
                    $currentYear . '-05-31'
                ];
            }
        case 'last-6months':
            return [
                date('Y-m-01', strtotime('-6 months')),
                date('Y-m-t')
            ];
        case 'last-year':
            $currentMonth = (int)date('n');
            if ($currentMonth >= 6) {
                return [
                    ($currentYear - 1) . '-06-01',
                    $currentYear . '-05-31'
                ];
            } else {
                return [
                    ($currentYear - 2) . '-06-01',
                    ($currentYear - 1) . '-05-31'
                ];
            }
        default:
            $currentMonth = (int)date('n');
            if ($currentMonth >= 6) {
                return [
                    $currentYear . '-06-01',
                    ($currentYear + 1) . '-05-31'
                ];
            } else {
                return [
                    ($currentYear - 1) . '-06-01',
                    $currentYear . '-05-31'
                ];
            }
    }
}

// Student demographics: only students who have user credentials (linked in users table)
function getStudentGenderDistribution($pdo, $startDate = null, $endDate = null, $status = 'all', $counselorId = 'all') {
    $sql = "
        SELECT 
            CASE 
                WHEN s.Sex IS NULL OR TRIM(s.Sex) = '' THEN 'Not Specified'
                WHEN UPPER(TRIM(s.Sex)) IN ('M','MALE','1') THEN 'Male'
                WHEN UPPER(TRIM(s.Sex)) IN ('F','FEMALE','2') THEN 'Female'
                ELSE 'Other'
            END AS gender,
            COUNT(DISTINCT s.StudID) AS student_count
        FROM student s
        INNER JOIN users u ON s.SchoolID = IF(u.Username LIKE 'g-%', SUBSTRING(u.Username, 3), u.Username)
        WHERE u.Role = 'Student'
        GROUP BY gender
        HAVING student_count > 0
        ORDER BY student_count DESC
    ";

    $stmt = $pdo->query($sql);
    return $stmt->fetchAll();
}