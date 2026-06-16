<?php
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    requireAdmin();
    
    if ($method === 'GET') {
        switch ($action) {
            case 'stats':
                handleGetStats();
                break;
            case 'users':
                handleGetAllUsers();
                break;
            case 'posts':
                handleGetAllPosts();
                break;
            case 'reports':
                handleGetReports();
                break;
            case 'report_stats':
                handleGetReportStats();
                break;
            case 'user_achievements':
                handleGetUserAchievements();
                break;
            case 'all_achievements':
                handleGetAllAchievements();
                break;
            case 'analytics':
                handleGetAnalytics();
                break;
            default:
                jsonResponse(['error' => 'Unknown action: ' . $action], 400);
        }
    } elseif ($method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        
        switch ($action) {
            case 'delete_user':
                handleAdminDeleteUser($data);
                break;
            case 'delete_post':
                handleAdminDeletePost($data);
                break;
            case 'update_user_role':
                handleUpdateUserRole($data);
                break;
            case 'review_report':
                handleReviewReport($data);
                break;
            case 'delete_post_from_report':
                handleDeletePostFromReport($data);
                break;
            case 'dismiss_report':
                handleDismissReport($data);
                break;
            case 'add_achievement':
                handleAddAchievement($data);
                break;
            case 'remove_achievement':
                handleRemoveAchievement($data);
                break;
            case 'toggle_user_status':
                handleToggleUserStatus($data);
                break;
            default:
                jsonResponse(['error' => 'Unknown action: ' . $action], 400);
        }
    } else {
        jsonResponse(['error' => 'Method not allowed'], 405);
    }
} catch (Exception $e) {
    jsonResponse(['error' => $e->getMessage()], 500);
}

// ============================================
// STATS FUNCTIONS
// ============================================

function handleGetStats(): void {
    $db = Database::getInstance();
    
    $usersCount = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $postsCount = $db->query("SELECT COUNT(*) FROM posts")->fetchColumn();
    $messagesCount = $db->query("SELECT COUNT(*) FROM messages")->fetchColumn();
    $followsCount = $db->query("SELECT COUNT(*) FROM follows")->fetchColumn();
    $likesCount = $db->query("SELECT COUNT(*) FROM post_likes")->fetchColumn();
    
    $pendingReports = 0;
    $totalReports = 0;
    try {
        $pendingReports = $db->query("SELECT COUNT(*) FROM post_reports WHERE status = 'pending'")->fetchColumn();
        $totalReports = $db->query("SELECT COUNT(*) FROM post_reports")->fetchColumn();
    } catch (PDOException $e) {}
    
    $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE DATE(created_at) = CURDATE()");
    $stmt->execute();
    $newUsersToday = $stmt->fetchColumn();
    
    $stmt = $db->prepare("SELECT COUNT(*) FROM posts WHERE DATE(created_at) = CURDATE()");
    $stmt->execute();
    $newPostsToday = $stmt->fetchColumn();
    
    jsonResponse([
        'users_count' => (int) $usersCount,
        'posts_count' => (int) $postsCount,
        'messages_count' => (int) $messagesCount,
        'follows_count' => (int) $followsCount,
        'likes_count' => (int) $likesCount,
        'new_users_today' => (int) $newUsersToday,
        'new_posts_today' => (int) $newPostsToday,
        'pending_reports' => (int) $pendingReports,
        'total_reports' => (int) $totalReports,
    ]);
}

function handleGetAllUsers(): void {
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $limit = min(100, max(1, (int) ($_GET['limit'] ?? 50)));
    $offset = ($page - 1) * $limit;
    
    $db = Database::getInstance();
    $stmt = $db->prepare("
        SELECT id, username, email, display_name, avatar, bio, country, role, created_at, is_active
        FROM users
        ORDER BY created_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$limit, $offset]);
    $users = $stmt->fetchAll();
    
    foreach ($users as &$user) {
        $user['followers_count'] = getFollowersCount($user['id']);
        $user['following_count'] = getFollowingCount($user['id']);
        
        // Get achievements count
        $stmt2 = $db->prepare("SELECT COUNT(*) FROM user_achievements WHERE user_id = ? AND unlocked_at IS NOT NULL");
        $stmt2->execute([$user['id']]);
        $user['achievements_count'] = (int) $stmt2->fetchColumn();
    }
    
    $total = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    
    jsonResponse(['users' => $users, 'total' => (int) $total, 'page' => $page]);
}

function handleGetAllPosts(): void {
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $limit = min(100, max(1, (int) ($_GET['limit'] ?? 50)));
    $offset = ($page - 1) * $limit;
    
    $db = Database::getInstance();
    $stmt = $db->prepare("
        SELECT p.*, u.username, u.display_name, u.avatar as user_avatar
        FROM posts p
        JOIN users u ON u.id = p.user_id
        ORDER BY p.created_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$limit, $offset]);
    $posts = $stmt->fetchAll();
    
    foreach ($posts as &$post) {
        $post['time_ago'] = timeAgo($post['created_at']);
    }
    
    $total = $db->query("SELECT COUNT(*) FROM posts")->fetchColumn();
    
    jsonResponse(['posts' => $posts, 'total' => (int) $total, 'page' => $page]);
}

function handleAdminDeleteUser(array $data): void {
    $userId = (int) ($data['user_id'] ?? 0);
    if (!$userId) jsonResponse(['error' => 'User ID required'], 400);
    if ($userId === $_SESSION['user_id']) jsonResponse(['error' => 'Cannot delete yourself'], 400);
    
    $db = Database::getInstance();
    $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    
    jsonResponse(['success' => true]);
}

function handleAdminDeletePost(array $data): void {
    $postId = (int) ($data['post_id'] ?? 0);
    if (!$postId) jsonResponse(['error' => 'Post ID required'], 400);
    
    $db = Database::getInstance();
    $stmt = $db->prepare("DELETE FROM posts WHERE id = ?");
    $stmt->execute([$postId]);
    
    jsonResponse(['success' => true]);
}

function handleUpdateUserRole(array $data): void {
    $userId = (int) ($data['user_id'] ?? 0);
    $role = $data['role'] ?? '';
    
    if (!$userId) jsonResponse(['error' => 'User ID required'], 400);
    if (!in_array($role, ['user', 'admin'])) jsonResponse(['error' => 'Invalid role'], 400);
    if ($userId === $_SESSION['user_id']) jsonResponse(['error' => 'Cannot change your own role'], 400);
    
    $db = Database::getInstance();
    $stmt = $db->prepare("UPDATE users SET role = ? WHERE id = ?");
    $stmt->execute([$role, $userId]);
    
    jsonResponse(['success' => true]);
}

function handleToggleUserStatus(array $data): void {
    $userId = (int) ($data['user_id'] ?? 0);
    $isActive = (int) ($data['is_active'] ?? 1);
    
    if (!$userId) jsonResponse(['error' => 'User ID required'], 400);
    if ($userId === $_SESSION['user_id']) jsonResponse(['error' => 'Cannot change your own status'], 400);
    
    $db = Database::getInstance();
    $stmt = $db->prepare("UPDATE users SET is_active = ? WHERE id = ?");
    $stmt->execute([$isActive, $userId]);
    
    jsonResponse(['success' => true]);
}

// ============================================
// REPORTS FUNCTIONS
// ============================================

function handleGetReports(): void {
    $status = $_GET['status'] ?? 'pending';
    $reason = $_GET['reason'] ?? 'all';
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $limit = min(100, max(1, (int) ($_GET['limit'] ?? 20)));
    $offset = ($page - 1) * $limit;
    
    $db = Database::getInstance();
    
    try {
        $test = $db->query("SELECT 1 FROM post_reports LIMIT 1");
    } catch (PDOException $e) {
        jsonResponse(['reports' => [], 'total' => 0, 'error' => 'Reports table not created yet']);
        return;
    }
    
    $sql = "
        SELECT r.*, 
               p.content as post_content, p.user_id as post_author_id,
               u.username as post_author, u.display_name as post_author_name, u.avatar as post_author_avatar,
               rep.username as reporter_name, rep.display_name as reporter_display_name, rep.avatar as reporter_avatar
        FROM post_reports r
        JOIN posts p ON p.id = r.post_id
        JOIN users u ON u.id = p.user_id
        JOIN users rep ON rep.id = r.reporter_id
        WHERE 1=1
    ";
    $params = [];
    
    if ($status !== 'all') {
        $sql .= " AND r.status = ?";
        $params[] = $status;
    }
    
    if ($reason !== 'all') {
        $sql .= " AND r.reason = ?";
        $params[] = $reason;
    }
    
    $sql .= " ORDER BY 
        CASE WHEN r.status = 'pending' THEN 0 ELSE 1 END,
        r.created_at DESC
        LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $reports = $stmt->fetchAll();
    
    foreach ($reports as &$report) {
        $report['time_ago'] = timeAgo($report['created_at']);
        $report['reason_text'] = getReasonText($report['reason']);
        $report['status_text'] = getStatusText($report['status']);
        $report['status_class'] = getStatusClass($report['status']);
    }
    
    $countSql = "SELECT COUNT(*) FROM post_reports r WHERE 1=1";
    $countParams = [];
    if ($status !== 'all') {
        $countSql .= " AND r.status = ?";
        $countParams[] = $status;
    }
    if ($reason !== 'all') {
        $countSql .= " AND r.reason = ?";
        $countParams[] = $reason;
    }
    $stmt = $db->prepare($countSql);
    $stmt->execute($countParams);
    $total = $stmt->fetchColumn();
    
    jsonResponse([
        'reports' => $reports,
        'total' => (int) $total,
        'page' => $page,
        'status' => $status,
        'reason' => $reason
    ]);
}

function handleGetReportStats(): void {
    $db = Database::getInstance();
    
    $stats = [
        'pending' => 0,
        'reviewed' => 0,
        'dismissed' => 0,
        'spam' => 0,
        'harassment' => 0,
        'offensive' => 0,
        'copyright' => 0,
        'other' => 0
    ];
    
    try {
        $statuses = ['pending', 'reviewed', 'dismissed'];
        foreach ($statuses as $status) {
            $stmt = $db->prepare("SELECT COUNT(*) FROM post_reports WHERE status = ?");
            $stmt->execute([$status]);
            $stats[$status] = (int) $stmt->fetchColumn();
        }
        
        $reasons = ['spam', 'harassment', 'offensive', 'copyright', 'other'];
        foreach ($reasons as $reason) {
            $stmt = $db->prepare("SELECT COUNT(*) FROM post_reports WHERE reason = ?");
            $stmt->execute([$reason]);
            $stats[$reason] = (int) $stmt->fetchColumn();
        }
    } catch (PDOException $e) {}
    
    jsonResponse(['stats' => $stats]);
}

function handleReviewReport(array $data): void {
    $reportId = (int) ($data['report_id'] ?? 0);
    $adminNote = trim($data['admin_note'] ?? '');
    
    if (!$reportId) jsonResponse(['error' => 'Report ID required'], 400);
    
    $db = Database::getInstance();
    
    $stmt = $db->prepare("UPDATE post_reports SET 
        status = 'reviewed', 
        reviewed_at = NOW(), 
        reviewed_by = ?,
        admin_note = ?
        WHERE id = ?");
    $stmt->execute([$_SESSION['user_id'], $adminNote, $reportId]);
    
    jsonResponse(['success' => true]);
}

function handleDeletePostFromReport(array $data): void {
    $reportId = (int) ($data['report_id'] ?? 0);
    $adminNote = trim($data['admin_note'] ?? '');
    
    if (!$reportId) jsonResponse(['error' => 'Report ID required'], 400);
    
    $db = Database::getInstance();
    
    $stmt = $db->prepare("SELECT post_id FROM post_reports WHERE id = ?");
    $stmt->execute([$reportId]);
    $report = $stmt->fetch();
    
    if ($report) {
        $stmt = $db->prepare("DELETE FROM posts WHERE id = ?");
        $stmt->execute([$report['post_id']]);
        
        $stmt = $db->prepare("UPDATE post_reports SET 
            status = 'reviewed', 
            reviewed_at = NOW(), 
            reviewed_by = ?,
            admin_note = ?
            WHERE id = ?");
        $stmt->execute([$_SESSION['user_id'], $adminNote ?: 'Пост удален за нарушение правил', $reportId]);
    }
    
    jsonResponse(['success' => true]);
}

function handleDismissReport(array $data): void {
    $reportId = (int) ($data['report_id'] ?? 0);
    $adminNote = trim($data['admin_note'] ?? '');
    
    if (!$reportId) jsonResponse(['error' => 'Report ID required'], 400);
    
    $db = Database::getInstance();
    
    $stmt = $db->prepare("UPDATE post_reports SET 
        status = 'dismissed', 
        reviewed_at = NOW(), 
        reviewed_by = ?,
        admin_note = ?
        WHERE id = ?");
    $stmt->execute([$_SESSION['user_id'], $adminNote ?: 'Жалоба отклонена', $reportId]);
    
    jsonResponse(['success' => true]);
}

// ============================================
// ACHIEVEMENTS FUNCTIONS
// ============================================

function handleGetUserAchievements(): void {
    $userId = (int) ($_GET['user_id'] ?? 0);
    if (!$userId) jsonResponse(['error' => 'User ID required'], 400);
    
    $db = Database::getInstance();
    
    $stmt = $db->prepare("
        SELECT a.*, ua.unlocked_at, ua.progress
        FROM achievements a
        LEFT JOIN user_achievements ua ON ua.achievement_id = a.id AND ua.user_id = ?
        ORDER BY a.required_value ASC
    ");
    $stmt->execute([$userId]);
    $achievements = $stmt->fetchAll();
    
    foreach ($achievements as &$ach) {
        $ach['is_unlocked'] = !is_null($ach['unlocked_at']);
        $ach['progress'] = (int) ($ach['progress'] ?? 0);
        $ach['progress_percent'] = min(100, round(($ach['progress'] / max(1, $ach['required_value'])) * 100));
    }
    
    jsonResponse(['achievements' => $achievements]);
}

function handleGetAllAchievements(): void {
    $db = Database::getInstance();
    $stmt = $db->query("SELECT * FROM achievements ORDER BY required_value ASC");
    $achievements = $stmt->fetchAll();
    jsonResponse(['achievements' => $achievements]);
}

function handleAddAchievement(array $data): void {
    $userId = (int) ($data['user_id'] ?? 0);
    $achievementCode = $data['achievement_code'] ?? '';
    
    if (!$userId) jsonResponse(['error' => 'User ID required'], 400);
    if (!$achievementCode) jsonResponse(['error' => 'Achievement code required'], 400);
    
    $result = addAchievementToUser($userId, $achievementCode);
    
    if ($result) {
        jsonResponse(['success' => true, 'message' => 'Достижение выдано']);
    } else {
        jsonResponse(['error' => 'Достижение уже есть или не существует'], 400);
    }
}

function handleRemoveAchievement(array $data): void {
    $userId = (int) ($data['user_id'] ?? 0);
    $achievementCode = $data['achievement_code'] ?? '';
    
    if (!$userId) jsonResponse(['error' => 'User ID required'], 400);
    if (!$achievementCode) jsonResponse(['error' => 'Achievement code required'], 400);
    
    $result = removeAchievementFromUser($userId, $achievementCode);
    
    if ($result) {
        jsonResponse(['success' => true, 'message' => 'Достижение отобрано']);
    } else {
        jsonResponse(['error' => 'Достижение не найдено'], 400);
    }
}

// ============================================
// ANALYTICS FUNCTIONS
// ============================================

function handleGetAnalytics(): void {
    requireAdmin();
    
    $db = Database::getInstance();
    $period = $_GET['period'] ?? 'week';
    
    // Определяем интервал и формат даты
    switch ($period) {
        case 'day':
            $interval = '1 DAY';
            $dateFormat = '%H:00';
            $groupFormat = '%H';
            break;
        case 'week':
            $interval = '7 DAY';
            $dateFormat = '%Y-%m-%d';
            $groupFormat = '%Y-%m-%d';
            break;
        case 'month':
            $interval = '30 DAY';
            $dateFormat = '%Y-%m-%d';
            $groupFormat = '%Y-%m-%d';
            break;
        case 'year':
            $interval = '365 DAY';
            $dateFormat = '%Y-%m';
            $groupFormat = '%Y-%m';
            break;
        default:
            $interval = '7 DAY';
            $dateFormat = '%Y-%m-%d';
            $groupFormat = '%Y-%m-%d';
    }
    
    // Регистрации по дням
    $stmt = $db->prepare("
        SELECT DATE_FORMAT(created_at, '$dateFormat') as date, COUNT(*) as count
        FROM users
        WHERE created_at > DATE_SUB(NOW(), INTERVAL $interval)
        GROUP BY DATE_FORMAT(created_at, '$groupFormat')
        ORDER BY date ASC
    ");
    $stmt->execute();
    $registrations = $stmt->fetchAll();
    
    // Если нет данных за период, создаем пустые данные для отображения
    if (empty($registrations)) {
        $registrations = [];
        $days = $period === 'week' ? 7 : ($period === 'month' ? 30 : ($period === 'year' ? 12 : 7));
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = date($period === 'year' ? 'Y-m' : 'Y-m-d', strtotime("-$i days"));
            $registrations[] = ['date' => $date, 'count' => 0];
        }
    }
    
    // Посты по дням
    $stmt = $db->prepare("
        SELECT DATE_FORMAT(created_at, '$dateFormat') as date, COUNT(*) as count
        FROM posts
        WHERE created_at > DATE_SUB(NOW(), INTERVAL $interval)
        GROUP BY DATE_FORMAT(created_at, '$groupFormat')
        ORDER BY date ASC
    ");
    $stmt->execute();
    $posts = $stmt->fetchAll();
    
    if (empty($posts)) {
        $posts = [];
        $days = $period === 'week' ? 7 : ($period === 'month' ? 30 : ($period === 'year' ? 12 : 7));
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = date($period === 'year' ? 'Y-m' : 'Y-m-d', strtotime("-$i days"));
            $posts[] = ['date' => $date, 'count' => 0];
        }
    }
    
    // Лайки по дням
    $stmt = $db->prepare("
        SELECT DATE_FORMAT(created_at, '$dateFormat') as date, COUNT(*) as count
        FROM post_likes
        WHERE created_at > DATE_SUB(NOW(), INTERVAL $interval)
        GROUP BY DATE_FORMAT(created_at, '$groupFormat')
        ORDER BY date ASC
    ");
    $stmt->execute();
    $likes = $stmt->fetchAll();
    
    if (empty($likes)) {
        $likes = [];
        $days = $period === 'week' ? 7 : ($period === 'month' ? 30 : ($period === 'year' ? 12 : 7));
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = date($period === 'year' ? 'Y-m' : 'Y-m-d', strtotime("-$i days"));
            $likes[] = ['date' => $date, 'count' => 0];
        }
    }
    
    // Комментарии по дням
    $stmt = $db->prepare("
        SELECT DATE_FORMAT(created_at, '$dateFormat') as date, COUNT(*) as count
        FROM comments
        WHERE created_at > DATE_SUB(NOW(), INTERVAL $interval)
        GROUP BY DATE_FORMAT(created_at, '$groupFormat')
        ORDER BY date ASC
    ");
    $stmt->execute();
    $comments = $stmt->fetchAll();
    
    if (empty($comments)) {
        $comments = [];
        $days = $period === 'week' ? 7 : ($period === 'month' ? 30 : ($period === 'year' ? 12 : 7));
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = date($period === 'year' ? 'Y-m' : 'Y-m-d', strtotime("-$i days"));
            $comments[] = ['date' => $date, 'count' => 0];
        }
    }
    
    // Сообщения по дням
    $stmt = $db->prepare("
        SELECT DATE_FORMAT(created_at, '$dateFormat') as date, COUNT(*) as count
        FROM messages
        WHERE created_at > DATE_SUB(NOW(), INTERVAL $interval)
        GROUP BY DATE_FORMAT(created_at, '$groupFormat')
        ORDER BY date ASC
    ");
    $stmt->execute();
    $messages = $stmt->fetchAll();
    
    if (empty($messages)) {
        $messages = [];
        $days = $period === 'week' ? 7 : ($period === 'month' ? 30 : ($period === 'year' ? 12 : 7));
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = date($period === 'year' ? 'Y-m' : 'Y-m-d', strtotime("-$i days"));
            $messages[] = ['date' => $date, 'count' => 0];
        }
    }
    
    // Топ активных пользователей
    $stmt = $db->prepare("
        SELECT u.id, u.username, u.display_name, u.avatar,
            (SELECT COUNT(*) FROM posts WHERE user_id = u.id) as posts_count,
            (SELECT COUNT(*) FROM comments WHERE user_id = u.id) as comments_count,
            (SELECT COUNT(*) FROM post_likes WHERE user_id = u.id) as likes_given
        FROM users u
        ORDER BY ((SELECT COUNT(*) FROM posts WHERE user_id = u.id) + 
                  (SELECT COUNT(*) FROM comments WHERE user_id = u.id) + 
                  (SELECT COUNT(*) FROM post_likes WHERE user_id = u.id)) DESC
        LIMIT 10
    ");
    $stmt->execute();
    $topUsers = $stmt->fetchAll();
    
    // Топ постов по лайкам (исправлено - убраны несуществующие колонки)
    $stmt = $db->prepare("
        SELECT p.id, p.content, p.likes_count, u.username, u.display_name, u.avatar
        FROM posts p
        JOIN users u ON u.id = p.user_id
        ORDER BY p.likes_count DESC
        LIMIT 10
    ");
    $stmt->execute();
    $topPosts = $stmt->fetchAll();
    
    // Добавляем views_count и comments_count через отдельные запросы
    foreach ($topPosts as &$post) {
        // Получаем количество просмотров
        $stmt = $db->prepare("SELECT views_count FROM posts WHERE id = ?");
        $stmt->execute([$post['id']]);
        $views = $stmt->fetchColumn();
        $post['views_count'] = $views ? (int) $views : 0;
        
        // Получаем количество комментариев
        $stmt = $db->prepare("SELECT COUNT(*) FROM comments WHERE post_id = ?");
        $stmt->execute([$post['id']]);
        $post['comments_count'] = (int) $stmt->fetchColumn();
    }
    
    // Активность по часам (за последние 24 часа)
    $hourlyData = [];
    for ($i = 0; $i < 24; $i++) {
        $hourlyData[$i] = ['posts' => 0, 'comments' => 0, 'likes' => 0];
    }
    
    $stmt = $db->prepare("
        SELECT HOUR(created_at) as hour, COUNT(*) as count
        FROM posts
        WHERE created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)
        GROUP BY HOUR(created_at)
    ");
    $stmt->execute();
    while ($row = $stmt->fetch()) {
        $hourlyData[$row['hour']]['posts'] = $row['count'];
    }
    
    $stmt = $db->prepare("
        SELECT HOUR(created_at) as hour, COUNT(*) as count
        FROM comments
        WHERE created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)
        GROUP BY HOUR(created_at)
    ");
    $stmt->execute();
    while ($row = $stmt->fetch()) {
        $hourlyData[$row['hour']]['comments'] = $row['count'];
    }
    
    $stmt = $db->prepare("
        SELECT HOUR(created_at) as hour, COUNT(*) as count
        FROM post_likes
        WHERE created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)
        GROUP BY HOUR(created_at)
    ");
    $stmt->execute();
    while ($row = $stmt->fetch()) {
        $hourlyData[$row['hour']]['likes'] = $row['count'];
    }
    
    $hourlyActivity = [];
    for ($i = 0; $i < 24; $i++) {
        $hourlyActivity[] = [
            'hour' => $i,
            'posts' => $hourlyData[$i]['posts'],
            'comments' => $hourlyData[$i]['comments'],
            'likes' => $hourlyData[$i]['likes']
        ];
    }
    
    // Общая статистика за 24 часа
    $stmt = $db->prepare("
        SELECT 
            (SELECT COUNT(*) FROM users WHERE created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)) as users_24h,
            (SELECT COUNT(*) FROM posts WHERE created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)) as posts_24h,
            (SELECT COUNT(*) FROM comments WHERE created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)) as comments_24h,
            (SELECT COUNT(*) FROM post_likes WHERE created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)) as likes_24h,
            (SELECT COUNT(*) FROM messages WHERE created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)) as messages_24h
    ");
    $stmt->execute();
    $todayStats = $stmt->fetch();
    
    jsonResponse([
        'registrations' => $registrations,
        'posts' => $posts,
        'likes' => $likes,
        'comments' => $comments,
        'messages' => $messages,
        'top_users' => $topUsers,
        'top_posts' => $topPosts,
        'hourly_activity' => $hourlyActivity,
        'today_stats' => $todayStats,
        'period' => $period
    ]);
}

// ============================================
// HELPER FUNCTIONS
// ============================================

function getReasonText($reason): string {
    $reasons = [
        'spam' => 'Спам',
        'harassment' => 'Оскорбления / домогательства',
        'offensive' => 'Нецензурная лексика',
        'copyright' => 'Нарушение авторских прав',
        'other' => 'Другое'
    ];
    return $reasons[$reason] ?? $reason;
}

function getStatusText($status): string {
    $statuses = [
        'pending' => 'На рассмотрении',
        'reviewed' => 'Рассмотрено',
        'dismissed' => 'Отклонено'
    ];
    return $statuses[$status] ?? $status;
}

function getStatusClass($status): string {
    $classes = [
        'pending' => 'status-pending',
        'reviewed' => 'status-reviewed',
        'dismissed' => 'status-dismissed'
    ];
    return $classes[$status] ?? '';
}
?>