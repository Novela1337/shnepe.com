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
    if ($method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        
        switch ($action) {
            case 'send':
                handleSendMessage($data);
                break;
            case 'mark_read':
                handleMarkRead($data);
                break;
            default:
                jsonResponse(['error' => 'Unknown action'], 400);
        }
    } elseif ($method === 'GET') {
        switch ($action) {
            case 'conversations':
                handleGetConversations();
                break;
            case 'chat':
                handleGetChat();
                break;
            case 'unread_count':
                handleGetUnreadCount();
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

function handleSendMessage(array $data): void {
    requireAuth();
    
    $receiverId = (int) ($data['receiver_id'] ?? 0);
    $content = trim($data['content'] ?? '');
    
    if (!$receiverId) jsonResponse(['error' => 'Receiver ID required'], 400);
    if (strlen($content) < 1) jsonResponse(['error' => 'Message content required'], 400);
    if ($receiverId === $_SESSION['user_id']) jsonResponse(['error' => 'Cannot message yourself'], 400);
    
    // Check if receiver exists
    $receiver = getUserById($receiverId);
    if (!$receiver) jsonResponse(['error' => 'User not found'], 404);
    
    $db = Database::getInstance();
    $stmt = $db->prepare("INSERT INTO messages (sender_id, receiver_id, content) VALUES (?, ?, ?)");
    $stmt->execute([$_SESSION['user_id'], $receiverId, $content]);
    $messageId = (int) $db->lastInsertId();
    
    // Get the sent message
    $stmt = $db->prepare("
        SELECT m.*, u.username, u.display_name, u.avatar as sender_avatar
        FROM messages m
        JOIN users u ON u.id = m.sender_id
        WHERE m.id = ?
        LIMIT 1
    ");
    $stmt->execute([$messageId]);
    $message = $stmt->fetch();
    $message['time_ago'] = timeAgo($message['created_at']);
    
    jsonResponse(['success' => true, 'message' => $message]);
}

function handleMarkRead(array $data): void {
    requireAuth();
    
    $senderId = (int) ($data['sender_id'] ?? 0);
    if (!$senderId) jsonResponse(['error' => 'Sender ID required'], 400);
    
    markMessagesAsRead($_SESSION['user_id'], $senderId);
    
    jsonResponse(['success' => true]);
}

function handleGetConversations(): void {
    requireAuth();
    
    $conversations = getConversations($_SESSION['user_id']);
    foreach ($conversations as &$conv) {
        $conv['time_ago'] = $conv['last_message_at'] ? timeAgo($conv['last_message_at']) : '';
    }
    
    jsonResponse(['conversations' => $conversations]);
}

function handleGetChat(): void {
    requireAuth();
    
    $userId = (int) ($_GET['user_id'] ?? 0);
    if (!$userId) jsonResponse(['error' => 'User ID required'], 400);
    
    // Get other user info
    $otherUser = getUserById($userId);
    if (!$otherUser) jsonResponse(['error' => 'User not found'], 404);
    
    // Get messages
    $messages = getMessagesBetween($_SESSION['user_id'], $userId);
    foreach ($messages as &$msg) {
        $msg['time_ago'] = timeAgo($msg['created_at']);
    }
    
    // Mark as read
    markMessagesAsRead($_SESSION['user_id'], $userId);
    
    jsonResponse(['messages' => $messages, 'user' => $otherUser]);
}

function handleGetUnreadCount(): void {
    requireAuth();
    
    $count = getUnreadMessagesCount($_SESSION['user_id']);
    jsonResponse(['count' => $count]);
}
?>
