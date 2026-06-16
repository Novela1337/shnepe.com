<?php require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth_check.php';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Поиск — shnepe</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
    <?php include __DIR__ . '/includes/header.php'; ?>
    
    <main class="main-container">
        <div class="search-layout">
            <div class="search-header">
                <h1><i class="fas fa-search"></i> Поиск пользователей</h1>
                <div class="search-box-large">
                    <i class="fas fa-search"></i>
                    <input type="text" id="search-input" placeholder="Введите username, имя или email..." 
                           oninput="debouncedSearch()" autocomplete="off">
                </div>
            </div>
            
            <div id="search-results" class="search-results">
                <div class="search-placeholder">
                    <i class="fas fa-users"></i>
                    <p>Введите запрос для поиска пользователей</p>
                </div>
            </div>
        </div>
    </main>
    
    <script src="assets/js/app.js"></script>
    <script>
        let searchTimeout = null;
        
        document.addEventListener('DOMContentLoaded', () => {
            document.getElementById('search-input').focus();
            // Check for query param
            const urlParams = new URLSearchParams(window.location.search);
            const query = urlParams.get('q');
            if (query) {
                document.getElementById('search-input').value = query;
                performSearch(query);
            }
        });
        
        function debouncedSearch() {
            clearTimeout(searchTimeout);
            const query = document.getElementById('search-input').value.trim();
            if (query.length === 0) {
                document.getElementById('search-results').innerHTML = `
                    <div class="search-placeholder">
                        <i class="fas fa-users"></i>
                        <p>Введите запрос для поиска пользователей</p>
                    </div>
                `;
                return;
            }
            searchTimeout = setTimeout(() => performSearch(query), 300);
        }
        
        function performSearch(query) {
            const container = document.getElementById('search-results');
            container.innerHTML = `
                <div class="loading-spinner">
                    <i class="fas fa-circle-notch fa-spin"></i>
                    <span>Поиск...</span>
                </div>
            `;
            
            fetch(`api/search.php?action=users&q=${encodeURIComponent(query)}`)
                .then(r => r.json())
                .then(data => {
                    if (data.users && data.users.length > 0) {
                        container.innerHTML = `
                            <div class="search-count">Найдено: ${data.count}</div>
                            ${data.users.map(user => renderSearchUser(user)).join('')}
                        `;
                    } else {
                        container.innerHTML = `
                            <div class="search-empty">
                                <i class="fas fa-user-slash"></i>
                                <p>Пользователи не найдены</p>
                            </div>
                        `;
                    }
                })
                .catch(() => {
                    container.innerHTML = `
                        <div class="search-empty">
                            <i class="fas fa-exclamation-triangle"></i>
                            <p>Ошибка поиска</p>
                        </div>
                    `;
                });
        }
        
        function renderSearchUser(user) {
            const currentUserId = getCurrentUserId();
            const isMe = currentUserId && user.id == currentUserId;
            
            return `
                <div class="search-user-card">
                    <img src="${user.avatar || 'assets/images/default-avatar.png'}" alt="" class="search-user-avatar">
                    <div class="search-user-info">
                        <a href="profile.php?u=${user.username}" class="search-user-name">
                            ${escapeHtml(user.display_name || user.username)}
                        </a>
                        <span class="search-user-username">@${escapeHtml(user.username)}</span>
                        ${user.bio ? `<p class="search-user-bio">${escapeHtml(user.bio.substring(0, 120))}</p>` : ''}
                        ${user.country ? `<span class="search-user-country"><i class="fas fa-map-marker-alt"></i> ${escapeHtml(user.country)}</span>` : ''}
                    </div>
                    <div class="search-user-actions">
                        ${isMe ? `
                            <a href="profile.php" class="btn-sm"><i class="fas fa-user"></i> Вы</a>
                        ` : currentUserId ? `
                            <button class="btn-follow-sm ${user.is_following ? 'following' : ''}" 
                                    onclick="toggleFollowSearch(this, ${user.id})">
                                <i class="fas ${user.is_following ? 'fa-user-check' : 'fa-user-plus'}"></i>
                                ${user.is_following ? 'Подписан' : 'Подписаться'}
                            </button>
                            <a href="messages.php?user=${user.id}" class="btn-sm">
                                <i class="fas fa-envelope"></i>
                            </a>
                        ` : `
                            <a href="login.php" class="btn-sm">Войти</a>
                        `}
                    </div>
                </div>
            `;
        }
        
        function toggleFollowSearch(btn, userId) {
            toggleFollow(userId).then(() => {
                const isFollowing = btn.classList.contains('following');
                if (isFollowing) {
                    btn.classList.remove('following');
                    btn.innerHTML = '<i class="fas fa-user-plus"></i> Подписаться';
                } else {
                    btn.classList.add('following');
                    btn.innerHTML = '<i class="fas fa-user-check"></i> Подписан';
                }
            });
        }
    </script>
</body>
</html>
