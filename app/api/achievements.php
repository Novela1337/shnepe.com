<?php
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    if ($method === 'GET') {
        switch ($action) {
            case 'user':
                handleGetUserAchievements();
                break;
            case 'all':
                handleGetAllAchievements();
                break;
            case 'stats':
                handleGetAchievementStats();
                break;
            default:
                jsonResponse(['error' => 'Unknown action'], 400);
        }
    } else {
        jsonResponse(['error' => 'Method not allowed'], 405);
    }
} catch (Exception $e) {
    jsonResponse(['error' => $e->getMessage()], 500);
}

function handleGetUserAchievements(): void {
    $userId = (int) ($_GET['user_id'] ?? 0);
    if (!$userId && isLoggedIn()) $userId = $_SESSION['user_id'];
    if (!$userId) jsonResponse(['error' => 'User ID required'], 400);
    
    $db = Database::getInstance();
    $stmt = $db->prepare("SELECT a.*, ua.unlocked_at, ua.progress FROM achievements a JOIN user_achievements ua ON ua.achievement_id = a.id WHERE ua.user_id = ? AND ua.unlocked_at IS NOT NULL ORDER BY ua.unlocked_at DESC");
    $stmt->execute([$userId]);
    $unlocked = $stmt->fetchAll();
    
    $stmt = $db->prepare("SELECT a.*, ua.progress FROM achievements a LEFT JOIN user_achievements ua ON ua.achievement_id = a.id AND ua.user_id = ? WHERE ua.unlocked_at IS NULL ORDER BY a.required_value ASC");
    $stmt->execute([$userId]);
    $inProgress = $stmt->fetchAll();
    foreach ($inProgress as &$achievement) { $achievement['progress'] = (int) ($achievement['progress'] ?? 0); $achievement['progress_percent'] = min(100, round(($achievement['progress'] / $achievement['required_value']) * 100)); }
    jsonResponse(['unlocked' => $unlocked, 'in_progress' => $inProgress, 'count' => count($unlocked)]);
}

function handleGetAllAchievements(): void {
    $db = Database::getInstance();
    $stmt = $db->query("SELECT * FROM achievements ORDER BY required_value ASC");
    jsonResponse(['achievements' => $stmt->fetchAll()]);
}

function handleGetAchievementStats(): void {
    requireAuth();
    $db = Database::getInstance();
    $stmt = $db->prepare("SELECT (SELECT COUNT(*) FROM posts WHERE user_id = ?) as total_posts, (SELECT COUNT(*) FROM comments WHERE user_id = ?) as total_comments, (SELECT COUNT(*) FROM post_likes WHERE user_id = ?) as total_likes_given, (SELECT SUM(likes_count) FROM posts WHERE user_id = ?) as total_likes_received, (SELECT COUNT(*) FROM follows WHERE following_id = ?) as followers_count, (SELECT COUNT(*) FROM follows WHERE follower_id = ?) as following_count, (SELECT COUNT(*) FROM posts WHERE repost_user_id = ? AND user_id != repost_id) as total_reposts, DATEDIFF(NOW(), created_at) as days_on_site FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id']]);
    jsonResponse(['stats' => $stmt->fetch()]);
}
?>