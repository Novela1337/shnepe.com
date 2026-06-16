<?php
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    if ($method === 'GET') {
        switch ($action) {
            case 'unread':
                handleGetUnreadNotifications();
                break;
            case 'all':
                handleGetAllNotifications();
                break;
            default:
                jsonResponse(['error' => 'Unknown action'], 400);
        }
    } elseif ($method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        
        switch ($action) {
            case 'mark_read':
                handleMarkNotificationRead($data);
                break;
            case 'mark_all_read':
                handleMarkAllRead();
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

function handleGetUnreadNotifications(): void {
    requireAuth();
    
    $db = Database::getInstance();
    $stmt = $db->prepare("SELECT * FROM notifications WHERE user_id = ? AND is_read = 0 ORDER BY created_at DESC");
    $stmt->execute([$_SESSION['user_id']]);
    $notifications = $stmt->fetchAll();
    
    jsonResponse(['notifications' => $notifications, 'count' => count($notifications)]);
}

function handleGetAllNotifications(): void {
    requireAuth();
    
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $limit = min(50, max(1, (int) ($_GET['limit'] ?? 20)));
    $offset = ($page - 1) * $limit;
    
    $db = Database::getInstance();
    $stmt = $db->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ? OFFSET ?");
    $stmt->execute([$_SESSION['user_id'], $limit, $offset]);
    $notifications = $stmt->fetchAll();
    
    $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $total = $stmt->fetchColumn();
    
    jsonResponse(['notifications' => $notifications, 'total' => $total, 'page' => $page]);
}

function handleMarkNotificationRead(array $data): void {
    requireAuth();
    
    $notificationId = (int) ($data['id'] ?? 0);
    if (!$notificationId) jsonResponse(['error' => 'Notification ID required'], 400);
    
    markNotificationAsRead($notificationId, $_SESSION['user_id']);
    jsonResponse(['success' => true]);
}

function handleMarkAllRead(): void {
    requireAuth();
    
    $db = Database::getInstance();
    $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    
    jsonResponse(['success' => true]);
}
?>