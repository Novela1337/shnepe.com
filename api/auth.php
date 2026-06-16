<?php
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');


$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    if ($method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        
        switch ($action) {
            case 'register':
                handleRegister($data);
                break;
            case 'login':
                handleLogin($data);
                break;
            case 'logout':
                handleLogout();
                break;
            case 'change_password':
                handleChangePassword($data);
                break;
            case 'update_profile':
                handleUpdateProfile($data);
                break;
            case 'upload_avatar':
                handleUploadAvatar();
                break;
            case 'update_privacy':
                handleUpdatePrivacy($data);
                break;
            case 'update_notifications':
                handleUpdateNotifications($data);
                break;
            case 'logout_all':
                handleLogoutAll();
                break;
            case 'export_data':
                handleExportData();
                break;
            case 'clear_posts':
                handleClearPosts();
                break;
            case 'deactivate':
                handleDeactivateAccount();
                break;
            case 'delete_account':
                handleDeleteAccount($data);
                break;
            default:
                jsonResponse(['error' => 'Unknown action'], 400);
        }
    } elseif ($method === 'GET') {
        switch ($action) {
            case 'me':
                handleMe();
                break;
            case 'stats':
                handleGetAccountStats();
                break;
            case 'sessions':
                handleGetSessions();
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

// ============================================
// AUTH FUNCTIONS
// ============================================

function handleRegister(array $data): void {
    $username = trim($data['username'] ?? '');
    $email = trim($data['email'] ?? '');
    $displayName = trim($data['display_name'] ?? '');
    $password = $data['password'] ?? '';
    
    if (strlen($username) < 3 || strlen($username) > 50) {
        jsonResponse(['error' => 'Username must be 3-50 characters'], 400);
    }
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        jsonResponse(['error' => 'Username can only contain letters, numbers, and underscores'], 400);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonResponse(['error' => 'Invalid email address'], 400);
    }
    if (strlen($displayName) < 1 || strlen($displayName) > 255) {
        jsonResponse(['error' => 'Display name is required'], 400);
    }
    if (strlen($password) < 6) {
        jsonResponse(['error' => 'Password must be at least 6 characters'], 400);
    }
    
    $db = Database::getInstance();
    
    // Check if username exists
    $stmt = $db->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
        jsonResponse(['error' => 'Username already taken'], 400);
    }
    
    // Check if email exists
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        jsonResponse(['error' => 'Email already registered'], 400);
    }
    
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $db->prepare("INSERT INTO users (username, email, display_name, password_hash) VALUES (?, ?, ?, ?)");
    $stmt->execute([$username, $email, $displayName, $hash]);
    $userId = (int) $db->lastInsertId();
    
    // Auto login
    $_SESSION['user_id'] = $userId;
    $_SESSION['user_role'] = 'user';
    
    $user = getUserById($userId);
    jsonResponse(['success' => true, 'user' => $user]);
}

function handleLogin(array $data): void {
    $login = trim($data['login'] ?? '');
    $password = $data['password'] ?? '';
    
    if (empty($login) || empty($password)) {
        jsonResponse(['error' => 'Username/email and password are required'], 400);
    }
    
    $db = Database::getInstance();
    
    // Try username first, then email
    $stmt = $db->prepare("SELECT id, username, display_name, avatar, bio, country, role, password_hash, is_active FROM users WHERE username = ? OR email = ? LIMIT 1");
    $stmt->execute([$login, $login]);
    $user = $stmt->fetch();
    
    if (!$user || !password_verify($password, $user['password_hash'])) {
        jsonResponse(['error' => 'Invalid username/email or password'], 401);
    }
    
    if (isset($user['is_active']) && $user['is_active'] == 0) {
        jsonResponse(['error' => 'Account is deactivated. Contact support.'], 401);
    }
    
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_role'] = $user['role'];
    
    // Update last active
    $stmt = $db->prepare("UPDATE users SET last_active = NOW() WHERE id = ?");
    $stmt->execute([$user['id']]);
    
    unset($user['password_hash']);
    jsonResponse(['success' => true, 'user' => $user]);
}

function handleLogout(): void {
    $_SESSION = [];
    session_destroy();
    jsonResponse(['success' => true]);
}

function handleMe(): void {
    requireAuth();
    $user = getCurrentUser();
    if ($user) {
        $user['followers_count'] = getFollowersCount($user['id']);
        $user['following_count'] = getFollowingCount($user['id']);
        $user['unread_messages'] = getUnreadMessagesCount($user['id']);
    }
    jsonResponse(['user' => $user]);
}

function handleChangePassword(array $data): void {
    requireAuth();
    $currentPassword = $data['current_password'] ?? '';
    $newPassword = $data['new_password'] ?? '';
    
    if (strlen($newPassword) < 6) {
        jsonResponse(['error' => 'New password must be at least 6 characters'], 400);
    }
    
    $db = Database::getInstance();
    $stmt = $db->prepare("SELECT password_hash FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    
    if (!$user || !password_verify($currentPassword, $user['password_hash'])) {
        jsonResponse(['error' => 'Current password is incorrect'], 400);
    }
    
    $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
    $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
    $stmt->execute([$newHash, $_SESSION['user_id']]);
    
    jsonResponse(['success' => true]);
}

function handleUpdateProfile(array $data): void {
    requireAuth();
    
    $displayName = trim($data['display_name'] ?? '');
    $bio = trim($data['bio'] ?? '');
    $country = trim($data['country'] ?? '');
    $website = trim($data['website'] ?? '');
    
    if (strlen($displayName) < 1) {
        jsonResponse(['error' => 'Display name is required'], 400);
    }
    
    $db = Database::getInstance();
    $stmt = $db->prepare("UPDATE users SET display_name = ?, bio = ?, country = ?, website = ? WHERE id = ?");
    $stmt->execute([$displayName, $bio, $country, $website, $_SESSION['user_id']]);
    
    $user = getCurrentUser();
    jsonResponse(['success' => true, 'user' => $user]);
}

function handleUploadAvatar(): void {
    requireAuth();
    
    if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
        jsonResponse(['error' => 'No file uploaded'], 400);
    }
    
    $avatarUrl = uploadAvatar($_FILES['avatar'], $_SESSION['user_id']);
    if (!$avatarUrl) {
        jsonResponse(['error' => 'Failed to upload avatar. Max size: 5MB. Allowed: PNG, JPG, GIF, WebP, SVG'], 400);
    }
    
    $db = Database::getInstance();
    $stmt = $db->prepare("UPDATE users SET avatar = ? WHERE id = ?");
    $stmt->execute([$avatarUrl, $_SESSION['user_id']]);
    
    jsonResponse(['success' => true, 'avatar' => $avatarUrl]);
}

// ============================================
// PRIVACY FUNCTIONS
// ============================================

function handleUpdatePrivacy(array $data): void {
    requireAuth();
    
    $is_private = isset($data['is_private']) && $data['is_private'] ? 1 : 0;
    $show_email = isset($data['show_email']) && $data['show_email'] ? 1 : 0;
    $show_followers = isset($data['show_followers']) && $data['show_followers'] ? 1 : 0;
    $allow_messages = (int) ($data['allow_messages'] ?? 1);
    
    $db = Database::getInstance();
    $stmt = $db->prepare("UPDATE users SET 
        is_private = ?, 
        show_email = ?, 
        show_followers = ?, 
        allow_messages = ? 
        WHERE id = ?");
    $stmt->execute([$is_private, $show_email, $show_followers, $allow_messages, $_SESSION['user_id']]);
    
    jsonResponse(['success' => true]);
}

function handleUpdateNotifications(array $data): void {
    requireAuth();
    
    $notify_likes = isset($data['notify_likes']) && $data['notify_likes'] ? 1 : 0;
    $notify_comments = isset($data['notify_comments']) && $data['notify_comments'] ? 1 : 0;
    $notify_followers = isset($data['notify_followers']) && $data['notify_followers'] ? 1 : 0;
    $notify_messages = isset($data['notify_messages']) && $data['notify_messages'] ? 1 : 0;
    $email_notifications = isset($data['email_notifications']) && $data['email_notifications'] ? 1 : 0;
    
    $db = Database::getInstance();
    $stmt = $db->prepare("UPDATE users SET 
        notify_likes = ?, 
        notify_comments = ?, 
        notify_followers = ?, 
        notify_messages = ?, 
        email_notifications = ? 
        WHERE id = ?");
    $stmt->execute([$notify_likes, $notify_comments, $notify_followers, $notify_messages, $email_notifications, $_SESSION['user_id']]);
    
    jsonResponse(['success' => true]);
}

// ============================================
// SESSION FUNCTIONS
// ============================================

function handleLogoutAll(): void {
    requireAuth();
    
    // Regenerate session ID for current session
    session_regenerate_id(true);
    
    jsonResponse(['success' => true]);
}

function handleGetSessions(): void {
    requireAuth();
    
    // For simplicity, return only current session
    jsonResponse([
        'sessions' => [
            [
                'id' => session_id(),
                'is_current' => true,
                'device' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                'ip' => $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
                'last_active' => date('Y-m-d H:i:s'),
                'created_at' => date('Y-m-d H:i:s', time())
            ]
        ]
    ]);
}

// ============================================
// DATA MANAGEMENT FUNCTIONS
// ============================================

function handleExportData(): void {
    requireAuth();
    
    $db = Database::getInstance();
    $userId = $_SESSION['user_id'];
    
    // Get user data
    $user = getCurrentUser();
    
    // Get posts
    $stmt = $db->prepare("SELECT * FROM posts WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$userId]);
    $posts = $stmt->fetchAll();
    
    // Get comments
    $stmt = $db->prepare("SELECT * FROM comments WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$userId]);
    $comments = $stmt->fetchAll();
    
    // Get messages
    $stmt = $db->prepare("SELECT * FROM messages WHERE sender_id = ? OR receiver_id = ? ORDER BY created_at DESC");
    $stmt->execute([$userId, $userId]);
    $messages = $stmt->fetchAll();
    
    // Get likes
    $stmt = $db->prepare("SELECT * FROM post_likes WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$userId]);
    $likes = $stmt->fetchAll();
    
    // Get follows
    $stmt = $db->prepare("SELECT * FROM follows WHERE follower_id = ? OR following_id = ? ORDER BY created_at DESC");
    $stmt->execute([$userId, $userId]);
    $follows = $stmt->fetchAll();
    
    $data = [
        'user' => $user,
        'posts' => $posts,
        'comments' => $comments,
        'messages' => $messages,
        'likes' => $likes,
        'follows' => $follows,
        'export_date' => date('Y-m-d H:i:s'),
        'export_version' => '1.0'
    ];
    
    jsonResponse($data);
}

function handleClearPosts(): void {
    requireAuth();
    
    $db = Database::getInstance();
    $stmt = $db->prepare("DELETE FROM posts WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    
    jsonResponse(['success' => true]);
}

function handleGetAccountStats(): void {
    requireAuth();
    
    $db = Database::getInstance();
    $userId = $_SESSION['user_id'];
    
    // Total posts
    $stmt = $db->prepare("SELECT COUNT(*) FROM posts WHERE user_id = ?");
    $stmt->execute([$userId]);
    $total_posts = $stmt->fetchColumn();
    
    // Total comments
    $stmt = $db->prepare("SELECT COUNT(*) FROM comments WHERE user_id = ?");
    $stmt->execute([$userId]);
    $total_comments = $stmt->fetchColumn();
    
    // Total likes received
    $stmt = $db->prepare("SELECT SUM(likes_count) FROM posts WHERE user_id = ?");
    $stmt->execute([$userId]);
    $total_likes_received = $stmt->fetchColumn() ?: 0;
    
    // Total likes given
    $stmt = $db->prepare("SELECT COUNT(*) FROM post_likes WHERE user_id = ?");
    $stmt->execute([$userId]);
    $total_likes_given = $stmt->fetchColumn();
    
    // Followers count
    $followers_count = getFollowersCount($userId);
    
    // Following count
    $following_count = getFollowingCount($userId);
    
    // Get user creation date
    $user = getCurrentUser();
    
    jsonResponse([
        'total_posts' => (int) $total_posts,
        'total_comments' => (int) $total_comments,
        'total_likes_received' => (int) $total_likes_received,
        'total_likes_given' => (int) $total_likes_given,
        'followers_count' => $followers_count,
        'following_count' => $following_count,
        'created_at' => $user['created_at'] ?? date('Y-m-d')
    ]);
}

// ============================================
// ACCOUNT MANAGEMENT FUNCTIONS
// ============================================

function handleDeactivateAccount(): void {
    requireAuth();
    
    $db = Database::getInstance();
    $stmt = $db->prepare("UPDATE users SET is_active = 0, deactivated_at = NOW() WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    
    // Clear session
    $_SESSION = [];
    session_destroy();
    
    jsonResponse(['success' => true]);
}

function handleDeleteAccount(array $data): void {
    requireAuth();
    
    $password = $data['password'] ?? '';
    
    $db = Database::getInstance();
    $stmt = $db->prepare("SELECT password_hash FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    
    if (!$user || !password_verify($password, $user['password_hash'])) {
        jsonResponse(['error' => 'Неверный пароль'], 400);
    }
    
    // Delete all user data (cascading will handle related tables)
    $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    
    session_destroy();
    jsonResponse(['success' => true]);
}
?>