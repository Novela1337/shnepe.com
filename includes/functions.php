<?php
require_once __DIR__ . '/db.php';

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && $_SESSION['user_id'] > 0;
}

function isAdmin(): bool {
    return isLoggedIn() && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function requireAuth(): void {
    if (!isLoggedIn()) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }
}

function requireAdmin(): void {
    if (!isAdmin()) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Forbidden - Admin only']);
        exit;
    }
}

function getCurrentUser(): ?array {
    if (!isLoggedIn()) return null;
    $db = Database::getInstance();
    $stmt = $db->prepare("SELECT id, username, email, display_name, avatar, bio, country, role, created_at, 
                          is_private, show_email, show_followers, allow_messages, website,
                          notify_likes, notify_comments, notify_followers, notify_messages, email_notifications,
                          is_active, last_active
                          FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function sanitize(string $text): string {
    return htmlspecialchars(trim($text), ENT_QUOTES, 'UTF-8');
}

function jsonResponse(array $data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

function getUserById(int $userId): ?array {
    $db = Database::getInstance();
    $stmt = $db->prepare("SELECT id, username, display_name, avatar, bio, country, role, created_at,
                          is_private, show_email, show_followers, allow_messages, website,
                          is_active
                          FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function getUserByUsername(string $username): ?array {
    $db = Database::getInstance();
    $stmt = $db->prepare("SELECT id, username, display_name, avatar, bio, country, role, created_at,
                          is_private, show_email, show_followers, allow_messages, website,
                          is_active
                          FROM users WHERE username = ? LIMIT 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function getFollowersCount(int $userId): int {
    $db = Database::getInstance();
    $stmt = $db->prepare("SELECT COUNT(*) FROM follows WHERE following_id = ?");
    $stmt->execute([$userId]);
    return (int) $stmt->fetchColumn();
}

function getFollowingCount(int $userId): int {
    $db = Database::getInstance();
    $stmt = $db->prepare("SELECT COUNT(*) FROM follows WHERE follower_id = ?");
    $stmt->execute([$userId]);
    return (int) $stmt->fetchColumn();
}

function isFollowing(int $followerId, int $followingId): bool {
    if ($followerId === $followingId) return false;
    $db = Database::getInstance();
    $stmt = $db->prepare("SELECT id FROM follows WHERE follower_id = ? AND following_id = ? LIMIT 1");
    $stmt->execute([$followerId, $followingId]);
    return (bool) $stmt->fetch();
}

function timeAgo(string $datetime): string {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) return 'только что';
    if ($diff < 3600) return floor($diff / 60) . ' мин назад';
    if ($diff < 86400) return floor($diff / 3600) . ' ч назад';
    if ($diff < 604800) return floor($diff / 86400) . ' д назад';
    if ($diff < 2592000) return floor($diff / 604800) . ' нед назад';
    return date('d.m.Y', $time);
}

function uploadAvatar(array $file, int $userId): ?string {
    if ($file['error'] !== UPLOAD_ERR_OK) return null;
    if ($file['size'] > MAX_AVATAR_SIZE) return null;
    
    $allowedTypes = ['image/png', 'image/jpeg', 'image/gif', 'image/webp', 'image/svg+xml'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mimeType, $allowedTypes)) return null;
    
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    if (!$ext) {
        $extMap = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/gif' => 'gif', 'image/webp' => 'webp', 'image/svg+xml' => 'svg'];
        $ext = $extMap[$mimeType] ?? 'png';
    }
    
    $filename = 'avatar_' . $userId . '_' . time() . '.' . $ext;
    $filepath = AVATAR_DIR . $filename;
    
    if (!is_dir(AVATAR_DIR)) {
        mkdir(AVATAR_DIR, 0755, true);
    }
    
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return 'assets/uploads/avatars/' . $filename;
    }
    return null;
}

function getUnreadMessagesCount(int $userId): int {
    $db = Database::getInstance();
    $stmt = $db->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND read_at IS NULL");
    $stmt->execute([$userId]);
    return (int) $stmt->fetchColumn();
}

function getConversations(int $userId): array {
    $db = Database::getInstance();
    $stmt = $db->prepare("
        SELECT 
            u.id,
            u.username,
            u.display_name,
            u.avatar,
            m.content as last_message,
            m.created_at as last_message_at,
            (SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND sender_id = u.id AND read_at IS NULL) as unread_count
        FROM (
            SELECT 
                CASE WHEN sender_id = ? THEN receiver_id ELSE sender_id END as other_id,
                MAX(created_at) as max_date
            FROM messages
            WHERE sender_id = ? OR receiver_id = ?
            GROUP BY other_id
        ) conv
        JOIN users u ON u.id = conv.other_id
        LEFT JOIN messages m ON m.created_at = conv.max_date
            AND ((m.sender_id = ? AND m.receiver_id = u.id) OR (m.sender_id = u.id AND m.receiver_id = ?))
        ORDER BY conv.max_date DESC
    ");
    $stmt->execute([$userId, $userId, $userId, $userId, $userId, $userId]);
    return $stmt->fetchAll();
}

function getMessagesBetween(int $userId, int $otherId): array {
    $db = Database::getInstance();
    $stmt = $db->prepare("
        SELECT m.*, u.username, u.display_name, u.avatar as sender_avatar
        FROM messages m
        JOIN users u ON u.id = m.sender_id
        WHERE (m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?)
        ORDER BY m.created_at ASC
        LIMIT 500
    ");
    $stmt->execute([$userId, $otherId, $otherId, $userId]);
    return $stmt->fetchAll();
}

function markMessagesAsRead(int $receiverId, int $senderId): void {
    $db = Database::getInstance();
    $stmt = $db->prepare("UPDATE messages SET read_at = NOW() WHERE receiver_id = ? AND sender_id = ? AND read_at IS NULL");
    $stmt->execute([$receiverId, $senderId]);
}

// ============================================
// ACHIEVEMENTS FUNCTIONS
// ============================================

function checkAndUnlockAchievements(int $userId, string $type, int $currentValue): void {
    $db = Database::getInstance();
    
    $stmt = $db->prepare("SELECT id, code, name, description, icon, color, required_value FROM achievements WHERE type = ? AND required_value <= ?");
    $stmt->execute([$type, $currentValue]);
    $achievements = $stmt->fetchAll();
    
    foreach ($achievements as $achievement) {
        $stmt = $db->prepare("SELECT id FROM user_achievements WHERE user_id = ? AND achievement_id = ? AND unlocked_at IS NOT NULL");
        $stmt->execute([$userId, $achievement['id']]);
        if ($stmt->fetch()) continue;
        
        $stmt = $db->prepare("INSERT INTO user_achievements (user_id, achievement_id, progress, unlocked_at) 
                              VALUES (?, ?, ?, NOW()) 
                              ON DUPLICATE KEY UPDATE unlocked_at = NOW()");
        $stmt->execute([$userId, $achievement['id'], $currentValue]);
        
        createAchievementNotification($userId, $achievement);
    }
}

function updateAchievementProgress(int $userId, string $type, int $currentValue): void {
    $db = Database::getInstance();
    
    $stmt = $db->prepare("SELECT id, required_value FROM achievements WHERE type = ? AND required_value > ?");
    $stmt->execute([$type, $currentValue]);
    $achievements = $stmt->fetchAll();
    
    foreach ($achievements as $achievement) {
        $stmt = $db->prepare("INSERT INTO user_achievements (user_id, achievement_id, progress) 
                              VALUES (?, ?, ?) 
                              ON DUPLICATE KEY UPDATE progress = ?");
        $stmt->execute([$userId, $achievement['id'], $currentValue, $currentValue]);
    }
}

function createAchievementNotification(int $userId, array $achievement): void {
    $db = Database::getInstance();
    
    $db->exec("CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        type VARCHAR(50) NOT NULL,
        title VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        data TEXT DEFAULT NULL,
        is_read TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    $message = "Вы получили достижение \"{$achievement['name']}\"! {$achievement['description']}";
    
    $stmt = $db->prepare("INSERT INTO notifications (user_id, type, title, message, data) 
                          VALUES (?, 'achievement', ?, ?, ?)");
    $stmt->execute([$userId, $achievement['name'], $message, json_encode($achievement)]);
}

function getUserNotifications(int $userId, int $limit = 20): array {
    $db = Database::getInstance();
    $stmt = $db->prepare("
        SELECT * FROM notifications 
        WHERE user_id = ? 
        ORDER BY created_at DESC 
        LIMIT ?
    ");
    $stmt->execute([$userId, $limit]);
    return $stmt->fetchAll();
}

function markNotificationAsRead(int $notificationId, int $userId): void {
    $db = Database::getInstance();
    $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    $stmt->execute([$notificationId, $userId]);
}

function getUnreadNotificationsCount(int $userId): int {
    $db = Database::getInstance();
    $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$userId]);
    return (int) $stmt->fetchColumn();
}

function addAchievementToUser(int $userId, string $achievementCode): bool {
    $db = Database::getInstance();
    
    $stmt = $db->prepare("SELECT id, name, description, icon, color FROM achievements WHERE code = ?");
    $stmt->execute([$achievementCode]);
    $achievement = $stmt->fetch();
    
    if (!$achievement) return false;
    
    $stmt = $db->prepare("SELECT id FROM user_achievements WHERE user_id = ? AND achievement_id = ? AND unlocked_at IS NOT NULL");
    $stmt->execute([$userId, $achievement['id']]);
    if ($stmt->fetch()) return false;
    
    $stmt = $db->prepare("INSERT INTO user_achievements (user_id, achievement_id, progress, unlocked_at) 
                          VALUES (?, ?, ?, NOW()) 
                          ON DUPLICATE KEY UPDATE unlocked_at = NOW()");
    $stmt->execute([$userId, $achievement['id'], 1]);
    
    createAchievementNotification($userId, $achievement);
    
    return true;
}

function removeAchievementFromUser(int $userId, string $achievementCode): bool {
    $db = Database::getInstance();
    
    $stmt = $db->prepare("SELECT id FROM achievements WHERE code = ?");
    $stmt->execute([$achievementCode]);
    $achievement = $stmt->fetch();
    
    if (!$achievement) return false;
    
    $stmt = $db->prepare("DELETE FROM user_achievements WHERE user_id = ? AND achievement_id = ?");
    $stmt->execute([$userId, $achievement['id']]);
    
    return true;
}

// ============================================
// FLAG FUNCTIONS
// ============================================

function getFlagEmoji($countryCode) {
    $flags = [
        'RU' => '🇷🇺', 'US' => '🇺🇸', 'UA' => '🇺🇦', 'DE' => '🇩🇪', 'FR' => '🇫🇷',
        'GB' => '🇬🇧', 'IT' => '🇮🇹', 'ES' => '🇪🇸', 'PL' => '🇵🇱', 'TR' => '🇹🇷',
        'KZ' => '🇰🇿', 'BY' => '🇧🇾', 'UZ' => '🇺🇿', 'CN' => '🇨🇳', 'JP' => '🇯🇵',
        'IN' => '🇮🇳', 'BR' => '🇧🇷', 'CA' => '🇨🇦', 'AU' => '🇦🇺', 'IL' => '🇮🇱',
        'AE' => '🇦🇪', 'EG' => '🇪🇬', 'KR' => '🇰🇷', 'NL' => '🇳🇱', 'SE' => '🇸🇪',
        'NO' => '🇳🇴', 'FI' => '🇫🇮', 'DK' => '🇩🇰', 'CH' => '🇨🇭', 'AT' => '🇦🇹',
        'BE' => '🇧🇪', 'PT' => '🇵🇹', 'GR' => '🇬🇷', 'CZ' => '🇨🇿', 'HU' => '🇭🇺',
        'RO' => '🇷🇴', 'BG' => '🇧🇬', 'RS' => '🇷🇸', 'HR' => '🇭🇷', 'GE' => '🇬🇪',
        'AM' => '🇦🇲', 'AZ' => '🇦🇿', 'KG' => '🇰🇬', 'TJ' => '🇹🇯', 'MD' => '🇲🇩',
        'LV' => '🇱🇻', 'LT' => '🇱🇹', 'EE' => '🇪🇪', 'MX' => '🇲🇽', 'AR' => '🇦🇷',
        'CL' => '🇨🇱', 'PE' => '🇵🇪', 'CO' => '🇨🇴', 'ZA' => '🇿🇦'
    ];
    return $flags[$countryCode] ?? '🌍';
}

function getFlagFromCountry($countryName) {
    $countryFlags = [
        'Russia' => '🇷🇺', 'Russian Federation' => '🇷🇺',
        'USA' => '🇺🇸', 'United States' => '🇺🇸',
        'Ukraine' => '🇺🇦', 'Germany' => '🇩🇪',
        'France' => '🇫🇷', 'United Kingdom' => '🇬🇧',
        'Italy' => '🇮🇹', 'Spain' => '🇪🇸',
        'Poland' => '🇵🇱', 'Turkey' => '🇹🇷',
        'Kazakhstan' => '🇰🇿', 'Belarus' => '🇧🇾',
        'Uzbekistan' => '🇺🇿', 'China' => '🇨🇳',
        'Japan' => '🇯🇵', 'India' => '🇮🇳',
        'Brazil' => '🇧🇷', 'Canada' => '🇨🇦',
        'Australia' => '🇦🇺', 'Israel' => '🇮🇱',
        'UAE' => '🇦🇪', 'Egypt' => '🇪🇬',
        'South Korea' => '🇰🇷', 'Netherlands' => '🇳🇱',
        'Sweden' => '🇸🇪', 'Norway' => '🇳🇴',
        'Finland' => '🇫🇮', 'Denmark' => '🇩🇰',
        'Switzerland' => '🇨🇭', 'Austria' => '🇦🇹',
        'Belgium' => '🇧🇪', 'Portugal' => '🇵🇹',
        'Greece' => '🇬🇷', 'Czech Republic' => '🇨🇿',
        'Hungary' => '🇭🇺', 'Romania' => '🇷🇴',
        'Bulgaria' => '🇧🇬', 'Serbia' => '🇷🇸',
        'Croatia' => '🇭🇷', 'Georgia' => '🇬🇪',
        'Armenia' => '🇦🇲', 'Azerbaijan' => '🇦🇿',
        'Kyrgyzstan' => '🇰🇬', 'Tajikistan' => '🇹🇯',
        'Moldova' => '🇲🇩', 'Latvia' => '🇱🇻',
        'Lithuania' => '🇱🇹', 'Estonia' => '🇪🇪',
        'Mexico' => '🇲🇽', 'Argentina' => '🇦🇷',
        'Chile' => '🇨🇱', 'Peru' => '🇵🇪',
        'Colombia' => '🇨🇴', 'South Africa' => '🇿🇦'
    ];
    
    foreach ($countryFlags as $name => $flag) {
        if (stripos($countryName, $name) !== false) {
            return $flag;
        }
    }
    return '🌍';
}
?>