<?php
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    if ($method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        
        switch ($action) {
            case 'toggle':
                handleToggleFollow($data);
                break;
            default:
                jsonResponse(['error' => 'Unknown action'], 400);
        }
    } elseif ($method === 'GET') {
        switch ($action) {
            case 'followers':
                handleGetFollowers();
                break;
            case 'following':
                handleGetFollowing();
                break;
            case 'status':
                handleFollowStatus();
                break;
            case 'suggestions':
                handleGetSuggestions();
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

function handleToggleFollow(array $data): void {
    requireAuth();
    
    $followingId = (int) ($data['user_id'] ?? 0);
    if (!$followingId) jsonResponse(['error' => 'User ID required'], 400);
    if ($followingId === $_SESSION['user_id']) jsonResponse(['error' => 'Cannot follow yourself'], 400);
    
    $db = Database::getInstance();
    
    $stmt = $db->prepare("SELECT id FROM follows WHERE follower_id = ? AND following_id = ? LIMIT 1");
    $stmt->execute([$_SESSION['user_id'], $followingId]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        $stmt = $db->prepare("DELETE FROM follows WHERE follower_id = ? AND following_id = ?");
        $stmt->execute([$_SESSION['user_id'], $followingId]);
        
        $followersCount = getFollowersCount($followingId);
        updateAchievementProgress($followingId, 'followers', $followersCount);
        
        jsonResponse([
            'success' => true,
            'following' => false,
            'followers_count' => $followersCount,
            'following_count' => getFollowingCount($_SESSION['user_id'])
        ]);
    } else {
        $stmt = $db->prepare("INSERT INTO follows (follower_id, following_id) VALUES (?, ?)");
        $stmt->execute([$_SESSION['user_id'], $followingId]);
        
        $followersCount = getFollowersCount($followingId);
        checkAndUnlockAchievements($followingId, 'followers', $followersCount);
        updateAchievementProgress($followingId, 'followers', $followersCount);
        
        jsonResponse([
            'success' => true,
            'following' => true,
            'followers_count' => $followersCount,
            'following_count' => getFollowingCount($_SESSION['user_id'])
        ]);
    }
}

function handleGetFollowers(): void {
    $userId = (int) ($_GET['user_id'] ?? 0);
    if (!$userId) jsonResponse(['error' => 'User ID required'], 400);
    
    $db = Database::getInstance();
    $stmt = $db->prepare("
        SELECT u.id, u.username, u.display_name, u.avatar, u.bio
        FROM follows f
        JOIN users u ON u.id = f.follower_id
        WHERE f.following_id = ?
        ORDER BY f.created_at DESC
    ");
    $stmt->execute([$userId]);
    $followers = $stmt->fetchAll();
    
    // Add follow status for logged in users
    if (isLoggedIn()) {
        foreach ($followers as &$user) {
            $user['is_following'] = isFollowing($_SESSION['user_id'], $user['id']);
        }
    }
    
    jsonResponse(['followers' => $followers, 'count' => count($followers)]);
}

function handleGetFollowing(): void {
    $userId = (int) ($_GET['user_id'] ?? 0);
    if (!$userId) jsonResponse(['error' => 'User ID required'], 400);
    
    $db = Database::getInstance();
    $stmt = $db->prepare("
        SELECT u.id, u.username, u.display_name, u.avatar, u.bio
        FROM follows f
        JOIN users u ON u.id = f.following_id
        WHERE f.follower_id = ?
        ORDER BY f.created_at DESC
    ");
    $stmt->execute([$userId]);
    $following = $stmt->fetchAll();
    
    // Add follow status for logged in users
    if (isLoggedIn()) {
        foreach ($following as &$user) {
            $user['is_following'] = isFollowing($_SESSION['user_id'], $user['id']);
        }
    }
    
    jsonResponse(['following' => $following, 'count' => count($following)]);
}

function handleFollowStatus(): void {
    requireAuth();
    
    $userId = (int) ($_GET['user_id'] ?? 0);
    if (!$userId) jsonResponse(['error' => 'User ID required'], 400);
    
    $isFollowing = isFollowing($_SESSION['user_id'], $userId);
    
    jsonResponse([
        'following' => $isFollowing,
        'followers_count' => getFollowersCount($userId),
        'following_count' => getFollowingCount($userId)
    ]);
}

function handleGetSuggestions(): void {
    requireAuth();
    
    $db = Database::getInstance();
    
    // Получаем пользователей, на которых не подписан текущий пользователь
    // Исключаем админов и себя
    $stmt = $db->prepare("
        SELECT u.id, u.username, u.display_name, u.avatar, u.bio
        FROM users u
        WHERE u.id != ? 
        AND u.id NOT IN (SELECT following_id FROM follows WHERE follower_id = ?)
        AND u.role != 'admin'
        ORDER BY RAND()
        LIMIT 5
    ");
    $stmt->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
    $users = $stmt->fetchAll();
    
    jsonResponse(['users' => $users]);
}
?>