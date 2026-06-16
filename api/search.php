<?php
require_once __DIR__ . '/../includes/functions.php';
// Дополнительная проверка для API
if (!in_array($_GET['action'] ?? '', ['register', 'login'])) {
    requireAuth();
}

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    if ($method === 'GET') {
        switch ($action) {
            case 'users':
                handleSearchUsers();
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

function handleSearchUsers(): void {
    $query = trim($_GET['q'] ?? '');
    if (strlen($query) < 1) {
        jsonResponse(['users' => []]);
    }
    
    $db = Database::getInstance();
    $search = '%' . $query . '%';
    
    $stmt = $db->prepare("
        SELECT id, username, display_name, avatar, bio, country, role
        FROM users
        WHERE username LIKE ? OR display_name LIKE ? OR email LIKE ?
        ORDER BY 
            CASE WHEN username = ? THEN 0 ELSE 1 END,
            display_name ASC
        LIMIT 50
    ");
    $stmt->execute([$search, $search, $search, $query]);
    $users = $stmt->fetchAll();
    
    // Add follow status for logged in users
    if (isLoggedIn()) {
        foreach ($users as &$user) {
            $user['is_following'] = isFollowing($_SESSION['user_id'], $user['id']);
        }
    }
    
    jsonResponse(['users' => $users, 'count' => count($users)]);
}
?>
