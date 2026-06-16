<?php 
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth_check.php';

$profileUsername = $_GET['u'] ?? '';
$isOwnProfile = false;
$profileUser = null;

if ($profileUsername) {
    $profileUser = getUserByUsername($profileUsername);
} elseif (isLoggedIn()) {
    $profileUser = getCurrentUser();
    $isOwnProfile = true;
} else {
    header('Location: login.php');
    exit;
}

if (!$profileUser) {
    header('Location: index.php');
    exit;
}

if (!$isOwnProfile && isLoggedIn() && $profileUser['id'] == ($_SESSION['user_id'] ?? 0)) {
    $isOwnProfile = true;
}

$followersCount = getFollowersCount($profileUser['id']);
$followingCount = getFollowingCount($profileUser['id']);
$isFollowingUser = isLoggedIn() && !$isOwnProfile ? isFollowing($_SESSION['user_id'], $profileUser['id']) : false;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($profileUser['display_name'] ?? $profileUser['username']); ?> — shnepe</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
    <?php include __DIR__ . '/includes/header.php'; ?>
    
    <main class="main-container">
        <div class="profile-layout">
            <!-- Profile Header -->
            <div class="profile-header">
                <div class="profile-cover"></div>
                <div class="profile-info-container">
                    <div class="profile-avatar">
                        <img src="<?php echo htmlspecialchars($profileUser['avatar'] ?? 'assets/images/default-avatar.png'); ?>" alt="avatar">
                    </div>
                    <div class="profile-details">
                        <h1><?php echo htmlspecialchars($profileUser['display_name'] ?: $profileUser['username']); ?></h1>
                        <span class="profile-username">@<?php echo htmlspecialchars($profileUser['username']); ?></span>
                        
                        <?php if ($profileUser['bio']): ?>
                        <p class="profile-bio"><?php echo nl2br(htmlspecialchars(mb_substr($profileUser['bio'], 0, 50))); ?>
                        <?php if (mb_strlen($profileUser['bio']) > 50): ?>...<?php endif; ?>
                        </p>
                        <?php endif; ?>
                        
<div class="profile-meta">
    <?php if ($profileUser['country']): 
        $flag = getFlagFromCountry($profileUser['country']);
    ?>
    <span><i class="fas fa-map-marker-alt"></i> <?php echo $flag; ?> <?php echo htmlspecialchars($profileUser['country']); ?></span>
    <?php endif; ?>
    <span><i class="fas fa-calendar-alt"></i> Присоединился <?php echo date('F Y', strtotime($profileUser['created_at'])); ?></span>
</div>
                        
                        <div class="profile-stats">
                            <a href="#" class="stat-item" onclick="showFollowers(<?php echo $profileUser['id']; ?>); return false;">
                                <strong id="followers-count"><?php echo $followersCount; ?></strong>
                                <span>подписчиков</span>
                            </a>
                            <a href="#" class="stat-item" onclick="showFollowing(<?php echo $profileUser['id']; ?>); return false;">
                                <strong id="following-count"><?php echo $followingCount; ?></strong>
                                <span>подписок</span>
                            </a>
                        </div>
                    </div>
                    
                    <!-- ACHIEVEMENTS BADGES -->
                    <div class="profile-achievements">
                        <div class="achievements-badges" id="profile-achievements-badges">
                            <div class="loading-spinner-small">
                                <i class="fas fa-circle-notch fa-spin"></i>
                            </div>
                        </div>
                        <button class="achievements-show-all" onclick="showAllAchievements()" title="Все достижения">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                    
                    <div class="profile-actions">
                        <?php if ($isOwnProfile): ?>
                            <a href="settings.php" class="btn-edit-profile">
                                <i class="fas fa-cog"></i> Редактировать профиль
                            </a>
                        <?php elseif (isLoggedIn()): ?>
                            <button class="btn-follow <?php echo $isFollowingUser ? 'following' : ''; ?>" 
                                    id="follow-btn" 
                                    onclick="toggleFollow(<?php echo $profileUser['id']; ?>)">
                                <i class="fas <?php echo $isFollowingUser ? 'fa-user-check' : 'fa-user-plus'; ?>"></i>
                                <span><?php echo $isFollowingUser ? 'Подписан' : 'Подписаться'; ?></span>
                            </button>
                            <button class="btn-message" onclick="window.location.href='messages.php?user=<?php echo $profileUser['id']; ?>'">
                                <i class="fas fa-envelope"></i> Написать
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Profile Content -->
            <div class="profile-content">
                <aside class="profile-sidebar">
                    <?php if ($profileUser['country']): ?>
                    <div class="profile-card">
                        <h3><i class="fas fa-globe"></i> Страна</h3>
                        <p><?php echo htmlspecialchars($profileUser['country']); ?></p>
                    </div>
                    <?php endif; ?>
                    <div class="profile-card">
                        <h3><i class="fas fa-info-circle"></i> Информация</h3>
                        <p>ID пользователя: <?php echo $profileUser['id']; ?></p>
                        <p>Username: @<?php echo htmlspecialchars($profileUser['username']); ?></p>
                    </div>
                </aside>
                
                <section class="profile-feed">
                    <div class="feed-tabs">
                        <button class="tab-btn active" onclick="switchTab('posts', this, <?php echo $profileUser['id']; ?>)">
                            <i class="fas fa-th-list"></i> Посты
                        </button>
                        <?php if ($isOwnProfile): ?>
                        <button class="tab-btn" onclick="switchTab('liked', this, <?php echo $profileUser['id']; ?>)">
                            <i class="fas fa-heart"></i> Понравилось
                        </button>
                        <?php endif; ?>
                    </div>
                    
                    <div id="profile-posts" class="posts-container">
                        <div class="loading-spinner">
                            <i class="fas fa-circle-notch fa-spin"></i>
                            <span>Загрузка постов...</span>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </main>
    
    <!-- Followers/Following Modal -->
    <div class="modal" id="users-modal" style="display:none">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="users-modal-title">Подписчики</h3>
                <button class="modal-close" onclick="closeModal('users-modal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body" id="users-modal-body">
            </div>
        </div>
    </div>
    
    <!-- Comment Modal -->
    <div class="modal" id="comment-modal" style="display:none">
        <div class="modal-content modal-large">
            <div class="modal-header">
                <h3><i class="fas fa-comments"></i> Комментарии</h3>
                <button class="modal-close" onclick="closeModal('comment-modal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body" id="comment-modal-body">
                <div id="comments-list" class="comments-list"></div>
                <div class="comment-input-area">
                    <textarea id="comment-content" placeholder="Напишите комментарий..." rows="3"></textarea>
                    <button class="btn-primary" onclick="submitComment()">
                        <i class="fas fa-paper-plane"></i> Отправить
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- All Achievements Modal -->
    <div class="modal" id="achievements-modal" style="display:none">
        <div class="modal-content modal-large">
            <div class="modal-header">
                <h3><i class="fas fa-trophy"></i> Все достижения</h3>
                <button class="modal-close" onclick="closeModal('achievements-modal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body" id="achievements-modal-body">
                <div class="loading-spinner">
                    <i class="fas fa-circle-notch fa-spin"></i>
                    <span>Загрузка...</span>
                </div>
            </div>
        </div>
    </div>
    
    <script src="assets/js/app.js"></script>
    <script>
        const profileUserId = <?php echo $profileUser['id']; ?>;
        const isOwnProfile = <?php echo $isOwnProfile ? 'true' : 'false'; ?>;
        let currentTab = 'posts';
        let currentPostId = null;
        
        document.addEventListener('DOMContentLoaded', () => {
            loadUserPosts(profileUserId, 'posts');
            loadAchievementsBadges();
        });
        
        function loadUserPosts(userId, type) {
            const container = document.getElementById('profile-posts');
            let url = type === 'posts' ? `api/posts.php?action=user&user_id=${userId}` : `api/posts.php?action=liked`;
            container.innerHTML = `<div class="loading-spinner"><i class="fas fa-circle-notch fa-spin"></i><span>Загрузка...</span></div>`;
            fetch(url).then(r => r.json()).then(data => {
                if (data.posts && data.posts.length > 0) {
                    container.innerHTML = data.posts.map(post => renderProfilePost(post)).join('');
                } else {
                    let emptyMessage = type === 'posts' 
                        ? `<div class="empty-state"><i class="fas fa-inbox"></i><p>Пока нет постов</p>${isOwnProfile ? '<button class="btn-primary" onclick="window.location.href=\'index.php\'">Создать первый пост</button>' : ''}</div>`
                        : `<div class="empty-state"><i class="fas fa-heart-broken"></i><p>Вы еще не лайкнули ни один пост</p><a href="index.php" class="btn-primary">Посмотреть ленту</a></div>`;
                    container.innerHTML = emptyMessage;
                }
            }).catch(() => { container.innerHTML = '<div class="empty-state"><i class="fas fa-exclamation-triangle"></i><p>Ошибка загрузки</p></div>'; });
        }
        
        function renderProfilePost(post) {
            const currentUserId = getCurrentUserId();
            const isOwner = currentUserId && currentUserId == post.user_id;
            return `
                <div class="post-card" data-post-id="${post.id}">
                    <div class="post-header">
                        <img src="${escapeHtml(post.user_avatar || 'assets/images/default-avatar.png')}" class="post-avatar" onclick="window.location.href='profile.php?u=${escapeHtml(post.username)}'">
                        <div class="post-meta">
                            <a href="profile.php?u=${escapeHtml(post.username)}" class="post-author">${escapeHtml(post.display_name || post.username)}</a>
                            <span class="post-time">${escapeHtml(post.time_ago)}</span>
                        </div>
                        ${isOwner ? `<button class="post-menu" onclick="deletePost(${post.id})"><i class="fas fa-trash"></i></button>` : ''}
                    </div>
                    <div class="post-content">${formatPostContent(escapeHtml(post.content))}</div>
                    ${post.image ? `<div class="post-image"><img src="${escapeHtml(post.image)}" alt=""></div>` : ''}
                    <div class="post-actions-row">
                        <div class="post-buttons">
                            <button class="post-button like-btn ${post.user_liked ? 'liked' : ''}" onclick="toggleLikeInProfile(${post.id}, this)"><i class="fas fa-heart"></i> <span class="likes-count">${post.likes_count || 0}</span></button>
                            <button class="post-button" onclick="showCommentsInProfile(${post.id})"><i class="fas fa-comment"></i> <span class="comments-count">${post.comments_count || 0}</span></button>
                        </div>
                        <div class="post-views"><i class="fas fa-eye"></i> <span>${post.views_count || 0}</span></div>
                    </div>
                </div>
            `;
        }
        
        function loadAchievementsBadges() {
            const container = document.getElementById('profile-achievements-badges');
            if (!container) return;
            fetch(`api/achievements.php?action=user&user_id=${profileUserId}`).then(r => r.json()).then(data => {
                if (data.unlocked && data.unlocked.length > 0) {
                    const displayed = data.unlocked.slice(0, 8);
                    const remaining = data.unlocked.length - 8;
                    let badgesHtml = '';
                    displayed.forEach(ach => {
                        badgesHtml += `<div class="achievement-badge" data-tooltip="${escapeHtml(ach.name)}: ${escapeHtml(ach.description)}" style="background: ${ach.color}"><i class="fas ${ach.icon}"></i><span class="achievement-badge-name">${escapeHtml(ach.name)}</span></div>`;
                    });
                    if (remaining > 0) badgesHtml += `<div class="achievement-badge more-badge" onclick="showAllAchievements()"><i class="fas fa-ellipsis-h"></i><span class="achievement-badge-name">+${remaining}</span></div>`;
                    container.innerHTML = badgesHtml;
                    document.querySelectorAll('.achievement-badge[data-tooltip]').forEach(badge => {
                        badge.addEventListener('mouseenter', showTooltip);
                        badge.addEventListener('mouseleave', hideTooltip);
                    });
                } else container.innerHTML = '<div class="no-achievements">Нет достижений</div>';
            }).catch(() => { container.innerHTML = '<div class="no-achievements">—</div>'; });
        }
        
        function showTooltip(e) {
            const tooltip = document.createElement('div');
            tooltip.className = 'achievement-tooltip';
            tooltip.textContent = e.target.closest('.achievement-badge').dataset.tooltip;
            tooltip.style.position = 'absolute';
            tooltip.style.top = (e.target.getBoundingClientRect().top + window.scrollY - 40) + 'px';
            tooltip.style.left = (e.target.getBoundingClientRect().left + window.scrollX) + 'px';
            tooltip.style.zIndex = '10000';
            tooltip.id = 'temp-tooltip';
            document.body.appendChild(tooltip);
        }
        
        function hideTooltip() { const tooltip = document.getElementById('temp-tooltip'); if (tooltip) tooltip.remove(); }
        
        function showAllAchievements() {
            const modal = document.getElementById('achievements-modal');
            const body = document.getElementById('achievements-modal-body');
            modal.style.display = 'flex';
            body.innerHTML = '<div class="loading-spinner"><i class="fas fa-circle-notch fa-spin"></i> Загрузка...</div>';
            Promise.all([fetch(`api/achievements.php?action=user&user_id=${profileUserId}`).then(r => r.json()), fetch(`api/achievements.php?action=all`).then(r => r.json())]).then(([userData, allData]) => {
                const unlockedIds = (userData.unlocked || []).map(a => a.id);
                body.innerHTML = `<div class="achievements-stats"><div class="stats-card"><span class="stats-number">${userData.count || 0}</span><span class="stats-label">получено</span></div><div class="stats-card"><span class="stats-number">${allData.achievements?.length || 0}</span><span class="stats-label">всего</span></div></div><div class="achievements-grid">${(allData.achievements || []).map(ach => { const isUnlocked = unlockedIds.includes(ach.id); return `<div class="achievement-card ${isUnlocked ? 'unlocked' : 'locked'}"><div class="achievement-icon-large" style="background: ${isUnlocked ? ach.color : '#2a2a45'}"><i class="fas ${ach.icon}"></i></div><div class="achievement-info"><div class="achievement-name">${escapeHtml(ach.name)}</div><div class="achievement-desc">${escapeHtml(ach.description)}</div>${!isUnlocked ? `<div class="achievement-progress">Требуется: ${ach.required_value} ${getTypeText(ach.type)}</div>` : ''}</div>${isUnlocked ? '<div class="achievement-check"><i class="fas fa-check-circle"></i></div>' : ''}</div>`; }).join('')}</div>`;
            });
        }
        
        function getTypeText(type) { const types = { 'posts': 'постов', 'likes': 'лайков', 'followers': 'подписчиков', 'days': 'дней', 'comments': 'комментариев', 'reposts': 'репостов', 'admin': 'администратор' }; return types[type] || type; }
        
        function switchTab(tab, btn, userId) { if (currentTab === tab) return; currentTab = tab; document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active')); btn.classList.add('active'); loadUserPosts(userId, tab); }
        
        function toggleLikeInProfile(postId, btn) {
            if (!isLoggedIn()) { window.location.href = 'login.php'; return; }
            fetch('api/posts.php?action=like', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ post_id: postId }) }).then(r => r.json()).then(data => {
                if (data.success) {
                    const countSpan = btn.querySelector('.likes-count');
                    let currentCount = parseInt(countSpan.textContent);
                    if (data.liked) { btn.classList.add('liked'); countSpan.textContent = currentCount + 1; if (currentTab === 'liked') loadUserPosts(profileUserId, 'liked'); }
                    else { btn.classList.remove('liked'); countSpan.textContent = currentCount - 1; if (currentTab === 'liked') { const postCard = btn.closest('.post-card'); if (postCard) { postCard.style.opacity = '0'; setTimeout(() => { postCard.remove(); if (document.getElementById('profile-posts').children.length === 0) document.getElementById('profile-posts').innerHTML = '<div class="empty-state"><i class="fas fa-heart-broken"></i><p>Вы еще не лайкнули ни один пост</p><a href="index.php" class="btn-primary">Посмотреть ленту</a></div>'; }, 300); } } }
                }
            });
        }
        
        function showCommentsInProfile(postId) {
            currentPostId = postId;
            const modal = document.getElementById('comment-modal');
            const commentsList = document.getElementById('comments-list');
            commentsList.innerHTML = '<div class="loading-spinner"><i class="fas fa-circle-notch fa-spin"></i> Загрузка...</div>';
            modal.style.display = 'flex';
            fetch(`api/posts.php?action=comments&post_id=${postId}`).then(r => r.json()).then(data => {
                if (data.comments && data.comments.length > 0) commentsList.innerHTML = data.comments.map(comment => `<div class="comment-item"><img src="${comment.avatar || 'assets/images/default-avatar.png'}" class="comment-avatar"><div class="comment-content"><div class="comment-header"><a href="profile.php?u=${comment.username}" class="comment-author">${escapeHtml(comment.display_name || comment.username)}</a><span class="comment-time">${comment.time_ago}</span>${comment.can_delete ? `<button class="comment-delete" onclick="deleteCommentInProfile(${comment.id}, ${postId})"><i class="fas fa-trash"></i></button>` : ''}</div><p class="comment-text">${escapeHtml(comment.content)}</p></div></div>`).join('');
                else commentsList.innerHTML = '<div class="empty-state"><i class="fas fa-comment-slash"></i><p>Нет комментариев</p></div>';
            });
        }
        
        function submitComment() {
            const content = document.getElementById('comment-content').value.trim();
            if (!content) { showNotification('Напишите комментарий', 'error'); return; }
            fetch('api/posts.php?action=add_comment', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ post_id: currentPostId, content: content }) }).then(r => r.json()).then(data => {
                if (data.success) { document.getElementById('comment-content').value = ''; showCommentsInProfile(currentPostId); const postCard = document.querySelector(`[data-post-id="${currentPostId}"]`); if (postCard) { const commentsSpan = postCard.querySelector('.comments-count'); if (commentsSpan) commentsSpan.textContent = parseInt(commentsSpan.textContent) + 1; } }
            });
        }
        
        function deleteCommentInProfile(commentId, postId) { if (!confirm('Удалить комментарий?')) return; fetch('api/posts.php?action=delete_comment', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ comment_id: commentId }) }).then(() => showCommentsInProfile(postId)); }
        
        function formatPostContent(content) { content = content.replace(/(https?:\/\/[^\s]+)/g, '<a href="$1" target="_blank" rel="noopener noreferrer">$1</a>'); content = content.replace(/@([a-zA-Z0-9_]+)/g, '<a href="profile.php?u=$1">@$1</a>'); content = content.replace(/#([a-zA-Z0-9_\u0400-\u04FF]+)/g, '<a href="search.php?q=%23$1">#$1</a>'); content = content.replace(/\n/g, '<br>'); return content; }
        
        function deletePost(postId) {
            if (!confirm('Удалить этот пост?')) return;
            fetch('api/posts.php?action=delete', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ post_id: postId }) }).then(r => r.json()).then(data => {
                if (data.success) { const post = document.querySelector(`[data-post-id="${postId}"]`); if (post) { post.style.opacity = '0'; setTimeout(() => { post.remove(); if (document.getElementById('profile-posts').children.length === 0 && currentTab === 'posts') document.getElementById('profile-posts').innerHTML = '<div class="empty-state"><i class="fas fa-inbox"></i><p>Пока нет постов</p></div>'; }, 300); } }
            });
        }
        
        function showFollowers(userId) { fetch(`api/follows.php?action=followers&user_id=${userId}`).then(r => r.json()).then(data => { document.getElementById('users-modal-title').textContent = 'Подписчики'; document.getElementById('users-modal-body').innerHTML = data.followers.length > 0 ? data.followers.map(u => renderUserItem(u)).join('') : '<p class="empty-modal">Нет подписчиков</p>'; document.getElementById('users-modal').style.display = 'flex'; }); }
        function showFollowing(userId) { fetch(`api/follows.php?action=following&user_id=${userId}`).then(r => r.json()).then(data => { document.getElementById('users-modal-title').textContent = 'Подписки'; document.getElementById('users-modal-body').innerHTML = data.following.length > 0 ? data.following.map(u => renderUserItem(u)).join('') : '<p class="empty-modal">Нет подписок</p>'; document.getElementById('users-modal').style.display = 'flex'; }); }
        function renderUserItem(user) { return `<div class="user-list-item"><img src="${user.avatar || 'assets/images/default-avatar.png'}" class="user-list-avatar"><div class="user-list-info"><a href="profile.php?u=${user.username}" class="user-list-name">${escapeHtml(user.display_name || user.username)}</a><span class="user-list-username">@${escapeHtml(user.username)}</span></div><a href="profile.php?u=${user.username}" class="btn-sm">Профиль</a></div>`; }
        
        function toggleFollow(userId) {
            if (!isLoggedIn()) { window.location.href = 'login.php'; return; }
            const btn = document.getElementById('follow-btn'); const originalHtml = btn.innerHTML; btn.disabled = true;
            fetch('api/follows.php?action=toggle', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ user_id: userId }) }).then(r => r.json()).then(data => {
                if (data.success) { if (data.following) { btn.classList.add('following'); btn.innerHTML = '<i class="fas fa-user-check"></i> <span>Подписан</span>'; } else { btn.classList.remove('following'); btn.innerHTML = '<i class="fas fa-user-plus"></i> <span>Подписаться</span>'; } document.getElementById('followers-count').textContent = data.followers_count; } btn.disabled = false;
            }).catch(() => { btn.disabled = false; btn.innerHTML = originalHtml; });
        }
        
        function closeModal(modalId) { document.getElementById(modalId).style.display = 'none'; }
        document.addEventListener('click', function(e) { if (e.target.classList.contains('modal')) e.target.style.display = 'none'; });
        
        function escapeHtml(text) { if (!text) return ''; const div = document.createElement('div'); div.textContent = text; return div.innerHTML; }
        function isLoggedIn() { return !!localStorage.getItem('shnepe_user'); }
        function getCurrentUserId() { const user = localStorage.getItem('shnepe_user'); return user ? JSON.parse(user).id : null; }
        function showNotification(message, type) { let container = document.getElementById('notification-container'); if (!container) { container = document.createElement('div'); container.id = 'notification-container'; container.style.cssText = 'position:fixed;top:80px;right:20px;z-index:9999;display:flex;flex-direction:column;gap:8px;'; document.body.appendChild(container); } const notif = document.createElement('div'); const colors = { success: 'rgba(34,197,94,0.9)', error: 'rgba(239,68,68,0.9)', info: 'rgba(99,102,241,0.9)' }; notif.style.cssText = `padding:12px 20px;background:${colors[type] || colors.info};color:white;border-radius:8px;font-size:14px;font-weight:500;animation:slideIn 0.3s ease;`; notif.textContent = message; container.appendChild(notif); setTimeout(() => { notif.style.opacity = '0'; setTimeout(() => notif.remove(), 300); }, 3000); }
    </script>
</body>
</html>