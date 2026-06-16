<?php
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    if ($method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        
        switch ($action) {
            case 'create':
                handleCreatePost($data);
                break;
            case 'like':
                handleLikePost($data);
                break;
            case 'delete':
                handleDeletePost($data);
                break;
            case 'add_comment':
                handleAddComment($data);
                break;
            case 'delete_comment':
                handleDeleteComment($data);
                break;
            case 'add_reaction':
                handleAddReaction($data);
                break;
            case 'edit':
                handleEditPost($data);
                break;
            case 'repost':
                handleRepost($data);
                break;
            case 'report':
                handleReportPost($data);
                break;
            default:
                jsonResponse(['error' => 'Unknown action'], 400);
        }
    } elseif ($method === 'GET') {
        switch ($action) {
            case 'feed':
                handleGetFeed();
                break;
            case 'user':
                handleGetUserPosts();
                break;
            case 'single':
                handleGetSinglePost();
                break;
            case 'trending':
                handleGetTrending();
                break;
            case 'liked':
                handleGetLikedPosts();
                break;
            case 'comments':
                handleGetComments();
                break;
            case 'edit_history':
                handleGetEditHistory();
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
// POST CRUD FUNCTIONS
// ============================================

function handleCreatePost(array $data): void {
    requireAuth();
    
    $content = trim($data['content'] ?? '');
    $repostId = (int) ($data['repost_id'] ?? 0);
    
    if (strlen($content) < 1 && (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK)) {
        jsonResponse(['error' => 'Post content or image is required'], 400);
    }
    
    $imageUrl = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = UPLOAD_DIR . 'posts/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $filename = 'post_' . $_SESSION['user_id'] . '_' . time() . '.' . $ext;
        $filepath = $uploadDir . $filename;
        
        $allowedTypes = ['image/png', 'image/jpeg', 'image/gif', 'image/webp'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $_FILES['image']['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mimeType, $allowedTypes)) {
            jsonResponse(['error' => 'Invalid image format'], 400);
        }
        
        if (move_uploaded_file($_FILES['image']['tmp_name'], $filepath)) {
            $imageUrl = 'assets/uploads/posts/' . $filename;
        }
    }
    
    $db = Database::getInstance();
    
    if ($repostId > 0) {
        $stmt = $db->prepare("UPDATE posts SET repost_count = repost_count + 1 WHERE id = ?");
        $stmt->execute([$repostId]);
    }
    
    $stmt = $db->prepare("INSERT INTO posts (user_id, content, image, repost_id, repost_user_id) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$_SESSION['user_id'], $content, $imageUrl, $repostId ?: null, $repostId ? $_SESSION['user_id'] : null]);
    $postId = (int) $db->lastInsertId();
    
    $post = getPostById($postId);
    
    // Check achievements
    $stmt = $db->prepare("SELECT COUNT(*) FROM posts WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $postCount = $stmt->fetchColumn();
    
    if (function_exists('checkAndUnlockAchievements')) {
        checkAndUnlockAchievements($_SESSION['user_id'], 'posts', $postCount);
        updateAchievementProgress($_SESSION['user_id'], 'posts', $postCount);
    }
    
    jsonResponse(['success' => true, 'post' => $post]);
}

function handleEditPost(array $data): void {
    requireAuth();
    
    $postId = (int) ($data['post_id'] ?? 0);
    $content = trim($data['content'] ?? '');
    $removeImage = isset($data['remove_image']) && $data['remove_image'] == '1';
    
    if (!$postId) jsonResponse(['error' => 'Post ID required'], 400);
    if (strlen($content) < 1) {
        jsonResponse(['error' => 'Post content is required'], 400);
    }
    
    $db = Database::getInstance();
    
    // Verify ownership
    $stmt = $db->prepare("SELECT user_id, content, image, edit_count FROM posts WHERE id = ? LIMIT 1");
    $stmt->execute([$postId]);
    $post = $stmt->fetch();
    
    if (!$post || $post['user_id'] != $_SESSION['user_id']) {
        jsonResponse(['error' => 'Permission denied'], 403);
    }
    
    // Save to history
    $stmt = $db->prepare("INSERT INTO post_edit_history (post_id, old_content, new_content, edited_by) VALUES (?, ?, ?, ?)");
    $stmt->execute([$postId, $post['content'], $content, $_SESSION['user_id']]);
    
    // Handle image
    $imageUrl = $post['image'];
    
    if ($removeImage) {
        $imageUrl = null;
    }
    
    // Handle new image upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = UPLOAD_DIR . 'posts/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $filename = 'post_' . $_SESSION['user_id'] . '_' . time() . '.' . $ext;
        $filepath = $uploadDir . $filename;
        
        $allowedTypes = ['image/png', 'image/jpeg', 'image/gif', 'image/webp'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $_FILES['image']['tmp_name']);
        finfo_close($finfo);
        
        if (in_array($mimeType, $allowedTypes) && move_uploaded_file($_FILES['image']['tmp_name'], $filepath)) {
            $imageUrl = 'assets/uploads/posts/' . $filename;
        }
    }
    
    $editCount = $post['edit_count'] + 1;
    $stmt = $db->prepare("UPDATE posts SET 
        content = ?, 
        image = ?, 
        edited_at = NOW(), 
        is_edited = 1, 
        edit_count = ?
        WHERE id = ?");
    $stmt->execute([$content, $imageUrl, $editCount, $postId]);
    
    $updatedPost = getPostById($postId);
    jsonResponse(['success' => true, 'post' => $updatedPost]);
}

function handleRepost(array $data): void {
    requireAuth();
    
    $originalPostId = (int) ($data['post_id'] ?? 0);
    $content = trim($data['content'] ?? '');
    
    if (!$originalPostId) jsonResponse(['error' => 'Original post ID required'], 400);
    
    $db = Database::getInstance();
    
    $stmt = $db->prepare("SELECT id, user_id FROM posts WHERE id = ? LIMIT 1");
    $stmt->execute([$originalPostId]);
    $originalPost = $stmt->fetch();
    
    if (!$originalPost) {
        jsonResponse(['error' => 'Original post not found'], 404);
    }
    
    // Проверка: нельзя репостить свой пост
    if ($originalPost['user_id'] == $_SESSION['user_id']) {
        jsonResponse(['error' => 'You cannot repost your own post'], 400);
    }
    
    $stmt = $db->prepare("SELECT id FROM posts WHERE repost_id = ? AND user_id = ? LIMIT 1");
    $stmt->execute([$originalPostId, $_SESSION['user_id']]);
    if ($stmt->fetch()) {
        jsonResponse(['error' => 'You already reposted this'], 400);
    }
    
    $stmt = $db->prepare("UPDATE posts SET repost_count = repost_count + 1 WHERE id = ?");
    $stmt->execute([$originalPostId]);
    
    $stmt = $db->prepare("INSERT INTO posts (user_id, content, repost_id, repost_user_id) VALUES (?, ?, ?, ?)");
    $stmt->execute([$_SESSION['user_id'], $content, $originalPostId, $originalPost['user_id']]);
    $repostId = (int) $db->lastInsertId();
    $post = getPostById($repostId);
    
    jsonResponse(['success' => true, 'post' => $post]);
}

function handleLikePost(array $data): void {
    requireAuth();
    
    $postId = (int) ($data['post_id'] ?? 0);
    if (!$postId) jsonResponse(['error' => 'Post ID required'], 400);
    
    $db = Database::getInstance();
    
    // Get post author
    $stmt = $db->prepare("SELECT user_id FROM posts WHERE id = ?");
    $stmt->execute([$postId]);
    $postAuthor = $stmt->fetch();
    
    $stmt = $db->prepare("SELECT id FROM post_likes WHERE post_id = ? AND user_id = ? LIMIT 1");
    $stmt->execute([$postId, $_SESSION['user_id']]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        $stmt = $db->prepare("DELETE FROM post_likes WHERE post_id = ? AND user_id = ?");
        $stmt->execute([$postId, $_SESSION['user_id']]);
        $stmt = $db->prepare("UPDATE posts SET likes_count = likes_count - 1 WHERE id = ?");
        $stmt->execute([$postId]);
        
        if ($postAuthor && function_exists('updateAchievementProgress')) {
            $stmt = $db->prepare("SELECT SUM(likes_count) FROM posts WHERE user_id = ?");
            $stmt->execute([$postAuthor['user_id']]);
            $totalLikes = $stmt->fetchColumn();
            updateAchievementProgress($postAuthor['user_id'], 'likes', $totalLikes);
        }
        
        jsonResponse(['success' => true, 'liked' => false]);
    } else {
        $stmt = $db->prepare("INSERT INTO post_likes (post_id, user_id) VALUES (?, ?)");
        $stmt->execute([$postId, $_SESSION['user_id']]);
        $stmt = $db->prepare("UPDATE posts SET likes_count = likes_count + 1 WHERE id = ?");
        $stmt->execute([$postId]);
        
        if ($postAuthor && function_exists('checkAndUnlockAchievements')) {
            $stmt = $db->prepare("SELECT SUM(likes_count) FROM posts WHERE user_id = ?");
            $stmt->execute([$postAuthor['user_id']]);
            $totalLikes = $stmt->fetchColumn();
            checkAndUnlockAchievements($postAuthor['user_id'], 'likes', $totalLikes);
            updateAchievementProgress($postAuthor['user_id'], 'likes', $totalLikes);
        }
        
        jsonResponse(['success' => true, 'liked' => true]);
    }
}

function handleDeletePost(array $data): void {
    requireAuth();
    
    $postId = (int) ($data['post_id'] ?? 0);
    if (!$postId) jsonResponse(['error' => 'Post ID required'], 400);
    
    $db = Database::getInstance();
    
    $stmt = $db->prepare("SELECT user_id FROM posts WHERE id = ? LIMIT 1");
    $stmt->execute([$postId]);
    $post = $stmt->fetch();
    
    if (!$post || ($post['user_id'] != $_SESSION['user_id'] && $_SESSION['user_role'] !== 'admin')) {
        jsonResponse(['error' => 'Permission denied'], 403);
    }
    
    $stmt = $db->prepare("DELETE FROM posts WHERE id = ?");
    $stmt->execute([$postId]);
    
    jsonResponse(['success' => true]);
}

// ============================================
// REPORT FUNCTION
// ============================================

function handleReportPost(array $data): void {
    requireAuth();
    
    $postId = (int) ($data['post_id'] ?? 0);
    $reason = $data['reason'] ?? 'spam';
    $comment = trim($data['comment'] ?? '');
    
    if (!$postId) {
        jsonResponse(['error' => 'Post ID required'], 400);
        return;
    }
    
    $db = Database::getInstance();
    
    // Create reports table if not exists
    try {
        $db->exec("CREATE TABLE IF NOT EXISTS post_reports (
            id INT AUTO_INCREMENT PRIMARY KEY,
            post_id INT NOT NULL,
            reporter_id INT NOT NULL,
            reason VARCHAR(50) DEFAULT 'spam',
            comment TEXT DEFAULT NULL,
            status ENUM('pending', 'reviewed', 'dismissed') DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            reviewed_at TIMESTAMP NULL DEFAULT NULL,
            reviewed_by INT DEFAULT NULL,
            admin_note TEXT DEFAULT NULL,
            FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
            FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
        )");
    } catch (PDOException $e) {
        // Table might already exist
    }
    
    // Check if post exists
    $stmt = $db->prepare("SELECT id FROM posts WHERE id = ?");
    $stmt->execute([$postId]);
    if (!$stmt->fetch()) {
        jsonResponse(['error' => 'Post not found'], 404);
        return;
    }
    
    // Check if already reported
    $stmt = $db->prepare("SELECT id FROM post_reports WHERE post_id = ? AND reporter_id = ?");
    $stmt->execute([$postId, $_SESSION['user_id']]);
    if ($stmt->fetch()) {
        jsonResponse(['error' => 'You already reported this post'], 400);
        return;
    }
    
    $stmt = $db->prepare("INSERT INTO post_reports (post_id, reporter_id, reason, comment) VALUES (?, ?, ?, ?)");
    $result = $stmt->execute([$postId, $_SESSION['user_id'], $reason, $comment]);
    
    if ($result) {
        jsonResponse(['success' => true]);
    } else {
        jsonResponse(['error' => 'Failed to save report'], 500);
    }
}

// ============================================
// FEED FUNCTIONS
// ============================================

function handleGetFeed(): void {
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $limit = min(50, max(1, (int) ($_GET['limit'] ?? 20)));
    $offset = ($page - 1) * $limit;
    $feedType = $_GET['type'] ?? 'all';
    
    $db = Database::getInstance();
    
    if ($feedType === 'following' && isLoggedIn()) {
        $stmt = $db->prepare("
            SELECT p.*, u.username, u.display_name, u.avatar as user_avatar,
                (SELECT COUNT(*) FROM post_likes WHERE post_id = p.id AND user_id = ?) as user_liked,
                (SELECT COUNT(*) FROM follows WHERE follower_id = ? AND following_id = p.user_id) as is_following,
                (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comments_count,
                COALESCE(p.views_count, 0) as views_count,
                p.is_edited, p.edit_count, p.repost_count,
                ru.username as repost_username, ru.display_name as repost_display_name
            FROM posts p
            JOIN users u ON u.id = p.user_id
            LEFT JOIN users ru ON ru.id = p.repost_user_id
            WHERE p.user_id IN (SELECT following_id FROM follows WHERE follower_id = ?)
            ORDER BY p.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id'], $limit, $offset]);
    } else {
        $stmt = $db->prepare("
            SELECT p.*, u.username, u.display_name, u.avatar as user_avatar,
                COALESCE((SELECT COUNT(*) FROM post_likes WHERE post_id = p.id AND user_id = ?), 0) as user_liked,
                1 as is_following,
                (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comments_count,
                COALESCE(p.views_count, 0) as views_count,
                p.is_edited, p.edit_count, p.repost_count,
                ru.username as repost_username, ru.display_name as repost_display_name
            FROM posts p
            JOIN users u ON u.id = p.user_id
            LEFT JOIN users ru ON ru.id = p.repost_user_id
            ORDER BY p.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $userId = isLoggedIn() ? $_SESSION['user_id'] : 0;
        $stmt->execute([$userId, $limit, $offset]);
    }
    
    $posts = $stmt->fetchAll();
    foreach ($posts as &$post) {
        $post['time_ago'] = timeAgo($post['created_at']);
        $post['user_liked'] = (int) ($post['user_liked'] ?? 0) > 0;
        $post['is_following'] = (int) ($post['is_following'] ?? 0) > 0;
        $post['comments_count'] = (int) ($post['comments_count'] ?? 0);
        $post['views_count'] = (int) ($post['views_count'] ?? 0);
        $post['repost_count'] = (int) ($post['repost_count'] ?? 0);
        
        try {
            $incStmt = $db->prepare("UPDATE posts SET views_count = views_count + 1 WHERE id = ?");
            $incStmt->execute([$post['id']]);
        } catch (Exception $e) {}
    }
    
    jsonResponse(['posts' => $posts, 'feed_type' => $feedType]);
}

function handleGetUserPosts(): void {
    $userId = (int) ($_GET['user_id'] ?? 0);
    if (!$userId) {
        $username = $_GET['username'] ?? '';
        if ($username) {
            $user = getUserByUsername($username);
            if ($user) $userId = $user['id'];
        }
    }
    if (!$userId) jsonResponse(['error' => 'User ID or username required'], 400);
    
    $db = Database::getInstance();
    $stmt = $db->prepare("
        SELECT p.*, u.username, u.display_name, u.avatar as user_avatar,
            COALESCE((SELECT COUNT(*) FROM post_likes WHERE post_id = p.id AND user_id = ?), 0) as user_liked,
            (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comments_count,
            COALESCE(p.views_count, 0) as views_count,
            p.is_edited, p.edit_count, p.repost_count,
            ru.username as repost_username, ru.display_name as repost_display_name
        FROM posts p
        JOIN users u ON u.id = p.user_id
        LEFT JOIN users ru ON ru.id = p.repost_user_id
        WHERE p.user_id = ?
        ORDER BY p.created_at DESC
        LIMIT 50
    ");
    $userId_current = isLoggedIn() ? $_SESSION['user_id'] : 0;
    $stmt->execute([$userId_current, $userId]);
    
    $posts = $stmt->fetchAll();
    foreach ($posts as &$post) {
        $post['time_ago'] = timeAgo($post['created_at']);
        $post['user_liked'] = (int) ($post['user_liked'] ?? 0) > 0;
        $post['comments_count'] = (int) ($post['comments_count'] ?? 0);
        $post['views_count'] = (int) ($post['views_count'] ?? 0);
        $post['repost_count'] = (int) ($post['repost_count'] ?? 0);
    }
    
    jsonResponse(['posts' => $posts]);
}

function handleGetSinglePost(): void {
    $postId = (int) ($_GET['id'] ?? 0);
    if (!$postId) jsonResponse(['error' => 'Post ID required'], 400);
    
    try {
        $db = Database::getInstance();
        $incStmt = $db->prepare("UPDATE posts SET views_count = views_count + 1 WHERE id = ?");
        $incStmt->execute([$postId]);
    } catch (Exception $e) {}
    
    $post = getPostById($postId);
    if (!$post) jsonResponse(['error' => 'Post not found'], 404);
    
    jsonResponse(['post' => $post]);
}

function handleGetLikedPosts(): void {
    requireAuth();
    
    $db = Database::getInstance();
    $stmt = $db->prepare("
        SELECT p.*, u.username, u.display_name, u.avatar as user_avatar,
            1 as user_liked,
            (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comments_count,
            COALESCE(p.views_count, 0) as views_count,
            p.is_edited, p.edit_count, p.repost_count
        FROM posts p
        JOIN users u ON u.id = p.user_id
        WHERE p.id IN (SELECT post_id FROM post_likes WHERE user_id = ?)
        ORDER BY p.created_at DESC
        LIMIT 50
    ");
    $stmt->execute([$_SESSION['user_id']]);
    
    $posts = $stmt->fetchAll();
    foreach ($posts as &$post) {
        $post['time_ago'] = timeAgo($post['created_at']);
        $post['user_liked'] = true;
        $post['comments_count'] = (int) ($post['comments_count'] ?? 0);
        $post['views_count'] = (int) ($post['views_count'] ?? 0);
        $post['repost_count'] = (int) ($post['repost_count'] ?? 0);
    }
    
    jsonResponse(['posts' => $posts]);
}

function handleGetEditHistory(): void {
    requireAuth();
    
    $postId = (int) ($_GET['post_id'] ?? 0);
    if (!$postId) jsonResponse(['error' => 'Post ID required'], 400);
    
    $db = Database::getInstance();
    
    $stmt = $db->prepare("SELECT user_id FROM posts WHERE id = ?");
    $stmt->execute([$postId]);
    $post = $stmt->fetch();
    
    if (!$post || ($post['user_id'] != $_SESSION['user_id'] && $_SESSION['user_role'] !== 'admin')) {
        jsonResponse(['error' => 'Permission denied'], 403);
    }
    
    $stmt = $db->prepare("
        SELECT h.*, u.username, u.display_name 
        FROM post_edit_history h
        JOIN users u ON u.id = h.edited_by
        WHERE h.post_id = ? 
        ORDER BY h.edited_at DESC
    ");
    $stmt->execute([$postId]);
    $history = $stmt->fetchAll();
    
    foreach ($history as &$item) {
        $item['time_ago'] = timeAgo($item['edited_at']);
    }
    
    jsonResponse(['history' => $history]);
}

// ============================================
// COMMENT FUNCTIONS
// ============================================

function handleAddComment(array $data): void {
    requireAuth();
    
    $postId = (int) ($data['post_id'] ?? 0);
    $content = trim($data['content'] ?? '');
    
    if (!$postId) jsonResponse(['error' => 'Post ID required'], 400);
    if (strlen($content) < 1) jsonResponse(['error' => 'Comment content required'], 400);
    if (strlen($content) > 1000) jsonResponse(['error' => 'Comment too long (max 1000 characters)'], 400);
    
    $db = Database::getInstance();
    
    $stmt = $db->prepare("SELECT id FROM posts WHERE id = ? LIMIT 1");
    $stmt->execute([$postId]);
    if (!$stmt->fetch()) {
        jsonResponse(['error' => 'Post not found'], 404);
    }
    
    $stmt = $db->prepare("INSERT INTO comments (post_id, user_id, content) VALUES (?, ?, ?)");
    $stmt->execute([$postId, $_SESSION['user_id'], $content]);
    $commentId = (int) $db->lastInsertId();
    
    // Check achievements for comments
    $stmt = $db->prepare("SELECT COUNT(*) FROM comments WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $userComments = $stmt->fetchColumn();
    
    if (function_exists('checkAndUnlockAchievements')) {
        checkAndUnlockAchievements($_SESSION['user_id'], 'comments', $userComments);
        updateAchievementProgress($_SESSION['user_id'], 'comments', $userComments);
    }
    
    $stmt = $db->prepare("
        SELECT c.*, u.username, u.display_name, u.avatar 
        FROM comments c
        JOIN users u ON u.id = c.user_id
        WHERE c.id = ?
    ");
    $stmt->execute([$commentId]);
    $comment = $stmt->fetch();
    $comment['time_ago'] = timeAgo($comment['created_at']);
    $comment['can_delete'] = true;
    
    jsonResponse(['success' => true, 'comment' => $comment]);
}

function handleDeleteComment(array $data): void {
    requireAuth();
    
    $commentId = (int) ($data['comment_id'] ?? 0);
    if (!$commentId) jsonResponse(['error' => 'Comment ID required'], 400);
    
    $db = Database::getInstance();
    
    $stmt = $db->prepare("SELECT user_id FROM comments WHERE id = ? LIMIT 1");
    $stmt->execute([$commentId]);
    $comment = $stmt->fetch();
    
    if (!$comment || ($comment['user_id'] != $_SESSION['user_id'] && $_SESSION['user_role'] !== 'admin')) {
        jsonResponse(['error' => 'Permission denied'], 403);
    }
    
    $stmt = $db->prepare("DELETE FROM comments WHERE id = ?");
    $stmt->execute([$commentId]);
    
    jsonResponse(['success' => true]);
}

function handleGetComments(): void {
    $postId = (int) ($_GET['post_id'] ?? 0);
    if (!$postId) jsonResponse(['error' => 'Post ID required'], 400);
    
    $db = Database::getInstance();
    $stmt = $db->prepare("
        SELECT c.*, u.username, u.display_name, u.avatar
        FROM comments c
        JOIN users u ON u.id = c.user_id
        WHERE c.post_id = ?
        ORDER BY c.created_at ASC
        LIMIT 100
    ");
    $stmt->execute([$postId]);
    $comments = $stmt->fetchAll();
    
    foreach ($comments as &$comment) {
        $comment['time_ago'] = timeAgo($comment['created_at']);
        $comment['can_delete'] = ($_SESSION['user_id'] ?? 0) == $comment['user_id'] || ($_SESSION['user_role'] ?? '') === 'admin';
    }
    
    jsonResponse(['comments' => $comments, 'count' => count($comments)]);
}

// ============================================
// REACTION FUNCTIONS
// ============================================

function handleAddReaction(array $data): void {
    requireAuth();
    
    $postId = (int) ($data['post_id'] ?? 0);
    $reactionType = $data['reaction_type'] ?? 'like';
    
    $allowedReactions = ['like', 'love', 'haha', 'wow', 'sad', 'angry'];
    if (!in_array($reactionType, $allowedReactions)) {
        jsonResponse(['error' => 'Invalid reaction type'], 400);
    }
    
    if (!$postId) jsonResponse(['error' => 'Post ID required'], 400);
    
    $db = Database::getInstance();
    
    $stmt = $db->prepare("SELECT id FROM posts WHERE id = ? LIMIT 1");
    $stmt->execute([$postId]);
    if (!$stmt->fetch()) {
        jsonResponse(['error' => 'Post not found'], 404);
    }
    
    $stmt = $db->prepare("SELECT id, reaction_type FROM post_reactions WHERE post_id = ? AND user_id = ? LIMIT 1");
    $stmt->execute([$postId, $_SESSION['user_id']]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        if ($existing['reaction_type'] === $reactionType) {
            $stmt = $db->prepare("DELETE FROM post_reactions WHERE post_id = ? AND user_id = ?");
            $stmt->execute([$postId, $_SESSION['user_id']]);
            $stmt = $db->prepare("SELECT COUNT(*) FROM post_reactions WHERE post_id = ?");
            $stmt->execute([$postId]);
            $count = $stmt->fetchColumn();
            jsonResponse(['success' => true, 'reaction' => null, 'action' => 'removed', 'count' => (int) $count]);
        } else {
            $stmt = $db->prepare("UPDATE post_reactions SET reaction_type = ? WHERE post_id = ? AND user_id = ?");
            $stmt->execute([$reactionType, $postId, $_SESSION['user_id']]);
            $stmt = $db->prepare("SELECT COUNT(*) FROM post_reactions WHERE post_id = ?");
            $stmt->execute([$postId]);
            $count = $stmt->fetchColumn();
            jsonResponse(['success' => true, 'reaction' => $reactionType, 'action' => 'updated', 'count' => (int) $count]);
        }
    } else {
        $stmt = $db->prepare("INSERT INTO post_reactions (post_id, user_id, reaction_type) VALUES (?, ?, ?)");
        $stmt->execute([$postId, $_SESSION['user_id'], $reactionType]);
        $stmt = $db->prepare("SELECT COUNT(*) FROM post_reactions WHERE post_id = ?");
        $stmt->execute([$postId]);
        $count = $stmt->fetchColumn();
        jsonResponse(['success' => true, 'reaction' => $reactionType, 'action' => 'added', 'count' => (int) $count]);
    }
}

// ============================================
// TRENDING FUNCTIONS
// ============================================

function handleGetTrending(): void {
    $db = Database::getInstance();
    
    $stmt = $db->prepare("
        SELECT content 
        FROM posts 
        WHERE created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)
        ORDER BY created_at DESC
        LIMIT 500
    ");
    $stmt->execute();
    $posts = $stmt->fetchAll();
    
    $hashtags = [];
    foreach ($posts as $post) {
        preg_match_all('/#([a-zA-Z0-9_\p{Cyrillic}]+)/u', $post['content'], $matches);
        foreach ($matches[1] as $tag) {
            $tag = mb_strtolower($tag);
            $hashtags[$tag] = ($hashtags[$tag] ?? 0) + 1;
        }
    }
    
    arsort($hashtags);
    $topics = array_slice($hashtags, 0, 5);
    
    $result = [];
    foreach ($topics as $hashtag => $count) {
        $result[] = ['hashtag' => $hashtag, 'count' => $count];
    }
    
    jsonResponse(['topics' => $result]);
}

// ============================================
// HELPER FUNCTIONS
// ============================================

function getPostById(int $postId): ?array {
    $db = Database::getInstance();
    $stmt = $db->prepare("
        SELECT p.*, u.username, u.display_name, u.avatar as user_avatar,
            COALESCE((SELECT COUNT(*) FROM post_likes WHERE post_id = p.id AND user_id = ?), 0) as user_liked,
            (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comments_count,
            COALESCE(p.views_count, 0) as views_count,
            p.is_edited, p.edit_count, p.repost_count,
            ru.username as repost_username, ru.display_name as repost_display_name
        FROM posts p
        JOIN users u ON u.id = p.user_id
        LEFT JOIN users ru ON ru.id = p.repost_user_id
        WHERE p.id = ?
        LIMIT 1
    ");
    $userId = isLoggedIn() ? $_SESSION['user_id'] : 0;
    $stmt->execute([$userId, $postId]);
    $post = $stmt->fetch();
    
    if ($post) {
        $post['time_ago'] = timeAgo($post['created_at']);
        $post['user_liked'] = (int) ($post['user_liked'] ?? 0) > 0;
        $post['comments_count'] = (int) ($post['comments_count'] ?? 0);
        $post['views_count'] = (int) ($post['views_count'] ?? 0);
        $post['repost_count'] = (int) ($post['repost_count'] ?? 0);
    }
    
    return $post ?: null;
}
?>