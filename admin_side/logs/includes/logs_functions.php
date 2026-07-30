<?php
require_once '../../../config.php';

function getActivityLogs($filters = [], $page = 1, $per_page = 10, $sort_by = 'created_at', $sort_order = 'desc') {
    global $pdo;
    
    try {
        $base_query = "FROM activity_logs al LEFT JOIN users u ON al.UserID = u.UserID LEFT JOIN guidance_users gu ON u.UserID = gu.UserID WHERE 1=1";
        $params = [];
        
        if (!empty($filters['search'])) {
            $base_query .= " AND (al.action LIKE ? OR al.table_name LIKE ? OR al.ip_address LIKE ? OR u.Username LIKE ?)";
            $search_term = "%{$filters['search']}%";
            $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term]);
        }

        if (!empty($filters['user_id']) && $filters['user_id'] !== 'all') {
            $base_query .= " AND al.UserID = ?";
            $params[] = $filters['user_id'];
        }

        if (!empty($filters['action']) && $filters['action'] !== 'all') {
            // Handle specific action filters
            switch ($filters['action']) {
                case 'login':
                case 'logout':
                    // Exact match for login or logout
                    $base_query .= " AND al.action = ?";
                    $params[] = $filters['action'];
                    break;
                case 'system':
                    // System-level actions: no associated user or system user id (0)
                    $base_query .= " AND (al.UserID IS NULL OR al.UserID = 0)";
                    break;
                default:
                    // Fallback to partial match for other action types
                    $base_query .= " AND al.action LIKE ?";
                    $params[] = "%{$filters['action']}%";
                    break;
            }
        }

        if (!empty($filters['date_range']) && $filters['date_range'] !== 'all') {
            switch ($filters['date_range']) {
                case 'today':
                    $base_query .= " AND DATE(al.created_at) = CURDATE()";
                    break;
                case 'week':
                    $base_query .= " AND al.created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
                    break;
                case 'month':
                    $base_query .= " AND al.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
                    break;
            }
        }

        $count_query = "SELECT COUNT(*) as total $base_query";
        $stmt = $pdo->prepare($count_query);
        $stmt->execute($params);
        $total_rows = $stmt->fetch()['total'];

        $total_pages = ceil($total_rows / $per_page);
        $page = max(1, min($page, $total_pages));
        $offset = ($page - 1) * $per_page;

        $valid_sort_columns = ['created_at', 'UserID', 'action', 'ip_address'];
        $sort_by = in_array($sort_by, $valid_sort_columns) ? $sort_by : 'created_at';
        $sort_order = strtoupper($sort_order) === 'ASC' ? 'ASC' : 'DESC';
        
        $data_query = "SELECT al.*, u.Username, u.Role $base_query ORDER BY $sort_by $sort_order LIMIT ? OFFSET ?";
        $params[] = $per_page;
        $params[] = $offset;
        
        $stmt = $pdo->prepare($data_query);
        $stmt->execute($params);
        $logs = $stmt->fetchAll();

        return [
            'logs' => $logs,
            'pagination' => [
                'current_page' => $page,
                'total_pages' => $total_pages,
                'total_records' => $total_rows,
                'per_page' => $per_page
            ]
        ];

    } catch (PDOException $e) {
        error_log("Get activity logs error: " . $e->getMessage());
        return ['logs' => [], 'pagination' => []];
    }
}

function getLogsStatistics() {
    global $pdo;
    
    try {
        $stats = [];

        $query = "SELECT COUNT(*) as total_logs FROM activity_logs";
        $stmt = $pdo->query($query);
        $stats['total_logs'] = $stmt->fetch()['total_logs'];

        $query = "SELECT COUNT(*) as monthly_logs FROM activity_logs 
                  WHERE MONTH(created_at) = MONTH(CURDATE()) 
                  AND YEAR(created_at) = YEAR(CURDATE())";
        $stmt = $pdo->query($query);
        $stats['monthly_logs'] = $stmt->fetch()['monthly_logs'];

        // Total number of users in the system
        $query = "SELECT COUNT(*) as total_users FROM guidance_users";
        $stmt = $pdo->query($query);
        $stats['active_users'] = $stmt->fetch()['total_users'];

        $query = "SELECT COUNT(DISTINCT UserID) as today_users 
                  FROM activity_logs 
                  WHERE DATE(created_at) = CURDATE()";
        $stmt = $pdo->query($query);
        $stats['today_users'] = $stmt->fetch()['today_users'];

        $query = "SELECT COUNT(*) as security_events 
                  FROM activity_logs 
                  WHERE action LIKE '%fail%' OR action LIKE '%error%'
                  AND created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
        $stmt = $pdo->query($query);
        $stats['security_events'] = $stmt->fetch()['security_events'];

        $query = "SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 1) as size_mb 
                  FROM information_schema.tables 
                  WHERE table_schema = DATABASE()";
        $stmt = $pdo->query($query);
        $stats['db_size'] = $stmt->fetch()['size_mb'];

        return $stats;

    } catch (PDOException $e) {
        error_log("Get logs statistics error: " . $e->getMessage());
        return [];
    }
}

function clearOldLogs($days_old = 90) {
    global $pdo;
    
    try {
        $days_old = max(30, min(365, $days_old));

        $count_query = "SELECT COUNT(*) as count FROM activity_logs 
                        WHERE created_at < DATE_SUB(CURDATE(), INTERVAL ? DAY)";
        $stmt = $pdo->prepare($count_query);
        $stmt->execute([$days_old]);
        $count = $stmt->fetch()['count'];

        if ($count > 0) {
            $delete_query = "DELETE FROM activity_logs 
                             WHERE created_at < DATE_SUB(CURDATE(), INTERVAL ? DAY)";
            $stmt = $pdo->prepare($delete_query);
            
            if ($stmt->execute([$days_old])) {
                return [
                    'success' => true,
                    'message' => "Successfully cleared $count log entries older than $days_old days.",
                    'cleared_count' => $count
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Failed to clear logs.'
                ];
            }
        } else {
            return [
                'success' => true,
                'message' => 'No logs found to clear for the specified period.',
                'cleared_count' => 0
            ];
        }

    } catch (PDOException $e) {
        error_log("Clear old logs error: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'Database error: ' . $e->getMessage()
        ];
    }
}

function exportLogsToCSV($filters = []) {
    global $pdo;
    
    try {
         $query = "SELECT al.created_at, u.Username, al.action, al.table_name, 
                    al.record_id, al.ip_address, al.user_agent 
                FROM activity_logs al 
                LEFT JOIN users u ON al.UserID = u.UserID 
                WHERE 1=1";
        $params = [];
        
        if (!empty($filters['search'])) {
            $query .= " AND (al.action LIKE ? OR al.table_name LIKE ? OR al.ip_address LIKE ? OR u.Username LIKE ?)";
            $search_term = "%{$filters['search']}%";
            $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term]);
        }

        if (!empty($filters['user_id']) && $filters['user_id'] !== 'all') {
            $query .= " AND al.UserID = ?";
            $params[] = $filters['user_id'];
        }

        if (!empty($filters['action']) && $filters['action'] !== 'all') {
            $query .= " AND al.action LIKE ?";
            $params[] = "%{$filters['action']}%";
        }

        if (!empty($filters['date_range']) && $filters['date_range'] !== 'all') {
            switch ($filters['date_range']) {
                case 'today':
                    $query .= " AND DATE(al.created_at) = CURDATE()";
                    break;
                case 'week':
                    $query .= " AND al.created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
                    break;
                case 'month':
                    $query .= " AND al.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
                    break;
            }
        }

        $query .= " ORDER BY al.created_at DESC";

        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll();

    } catch (PDOException $e) {
        error_log("Export logs error: " . $e->getMessage());
        return [];
    }
}
?>