<?php 
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

if (!isAdmin()) { 
    header('Location: ../index.php'); 
    exit; 
}

$currentUser = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ панель — shnepe</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="admin-body">
    <div class="admin-layout">
        <!-- Admin Sidebar -->
        <aside class="admin-sidebar">
            <div class="admin-logo">
                <i class="fas fa-moon"></i>
                <span>shnepe admin</span>
            </div>
            <nav class="admin-nav">
                <a href="#dashboard" class="admin-nav-item active" onclick="showAdminTab('dashboard', this)">
                    <i class="fas fa-tachometer-alt"></i> Дашборд
                </a>
                <a href="#analytics" class="admin-nav-item" onclick="showAdminTab('analytics', this)">
                    <i class="fas fa-chart-line"></i> Аналитика
                </a>
                <a href="#reports" class="admin-nav-item" onclick="showAdminTab('reports', this)">
                    <i class="fas fa-flag"></i> Жалобы
                    <span class="badge" id="reports-badge" style="display:none">0</span>
                </a>
                <a href="#users" class="admin-nav-item" onclick="showAdminTab('users', this)">
                    <i class="fas fa-users"></i> Пользователи
                </a>
                <a href="#posts" class="admin-nav-item" onclick="showAdminTab('posts', this)">
                    <i class="fas fa-th-list"></i> Посты
                </a>
                <a href="#settings" class="admin-nav-item" onclick="showAdminTab('settings', this)">
                    <i class="fas fa-cog"></i> Настройки
                </a>
            </nav>
            <div class="admin-sidebar-footer">
                <a href="../index.php" class="admin-nav-item">
                    <i class="fas fa-arrow-left"></i> На сайт
                </a>
                <a href="#" class="admin-nav-item" onclick="logout(); return false;">
                    <i class="fas fa-sign-out-alt"></i> Выйти
                </a>
            </div>
        </aside>
        
        <!-- Admin Content -->
        <main class="admin-main">
            <!-- Dashboard -->
            <div class="admin-section" id="admin-dashboard">
                <h1><i class="fas fa-tachometer-alt"></i> Дашборд</h1>
                
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-users"></i></div>
                        <div class="stat-info">
                            <span class="stat-value" id="stat-users">-</span>
                            <span class="stat-label">Пользователей</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-th-list"></i></div>
                        <div class="stat-info">
                            <span class="stat-value" id="stat-posts">-</span>
                            <span class="stat-label">Постов</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-envelope"></i></div>
                        <div class="stat-info">
                            <span class="stat-value" id="stat-messages">-</span>
                            <span class="stat-label">Сообщений</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-heart"></i></div>
                        <div class="stat-info">
                            <span class="stat-value" id="stat-likes">-</span>
                            <span class="stat-label">Лайков</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-user-plus"></i></div>
                        <div class="stat-info">
                            <span class="stat-value" id="stat-follows">-</span>
                            <span class="stat-label">Подписок</span>
                        </div>
                    </div>
                    <div class="stat-card highlight">
                        <div class="stat-icon"><i class="fas fa-flag"></i></div>
                        <div class="stat-info">
                            <span class="stat-value" id="stat-pending-reports">-</span>
                            <span class="stat-label">Жалоб на рассмотрении</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Analytics Section -->
            <div class="admin-section" id="admin-analytics" style="display:none">
                <h1><i class="fas fa-chart-line"></i> Аналитика и статистика</h1>
                
                <div class="analytics-controls">
                    <div class="period-selector">
                        <button class="period-btn active" data-period="week" onclick="loadAnalytics('week')">Неделя</button>
                        <button class="period-btn" data-period="month" onclick="loadAnalytics('month')">Месяц</button>
                        <button class="period-btn" data-period="year" onclick="loadAnalytics('year')">Год</button>
                    </div>
                    <div class="analytics-stats" id="today-stats">
                        <div class="stat-item">
                            <span class="stat-label">За 24 часа</span>
                            <span class="stat-value" id="stat-users-24h">-</span>
                            <span class="stat-unit">пользователей</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label">Постов</span>
                            <span class="stat-value" id="stat-posts-24h">-</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label">Комментариев</span>
                            <span class="stat-value" id="stat-comments-24h">-</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label">Лайков</span>
                            <span class="stat-value" id="stat-likes-24h">-</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label">Сообщений</span>
                            <span class="stat-value" id="stat-messages-24h">-</span>
                        </div>
                    </div>
                </div>
                
                <div class="analytics-charts">
                    <div class="chart-card">
                        <h3><i class="fas fa-user-plus"></i> Регистрации</h3>
                        <canvas id="registrations-chart" width="400" height="200"></canvas>
                    </div>
                    <div class="chart-card">
                        <h3><i class="fas fa-th-list"></i> Посты</h3>
                        <canvas id="posts-chart" width="400" height="200"></canvas>
                    </div>
                    <div class="chart-card">
                        <h3><i class="fas fa-heart"></i> Лайки</h3>
                        <canvas id="likes-chart" width="400" height="200"></canvas>
                    </div>
                    <div class="chart-card">
                        <h3><i class="fas fa-comment"></i> Комментарии</h3>
                        <canvas id="comments-chart" width="400" height="200"></canvas>
                    </div>
                </div>
                
                <div class="analytics-grid">
                    <div class="analytics-card">
                        <h3><i class="fas fa-users"></i> Топ активных пользователей</h3>
                        <div id="top-users-list" class="top-list">
                            <div class="loading-spinner"><i class="fas fa-circle-notch fa-spin"></i></div>
                        </div>
                    </div>
                    <div class="analytics-card">
                        <h3><i class="fas fa-fire"></i> Топ постов</h3>
                        <div id="top-posts-list" class="top-list">
                            <div class="loading-spinner"><i class="fas fa-circle-notch fa-spin"></i></div>
                        </div>
                    </div>
                </div>
                
                <div class="analytics-card">
                    <h3><i class="fas fa-clock"></i> Активность по часам (последние 24 часа)</h3>
                    <canvas id="hourly-chart" width="800" height="300"></canvas>
                </div>
            </div>
            
            <!-- Reports Section -->
            <div class="admin-section" id="admin-reports" style="display:none">
                <h1><i class="fas fa-flag"></i> Жалобы на посты</h1>
                
                <div class="reports-filters">
                    <div class="filter-group">
                        <label>Статус:</label>
                        <select id="report-status-filter" onchange="loadReports()">
                            <option value="all">Все</option>
                            <option value="pending">На рассмотрении</option>
                            <option value="reviewed">Рассмотрено</option>
                            <option value="dismissed">Отклонено</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Категория:</label>
                        <select id="report-reason-filter" onchange="loadReports()">
                            <option value="all">Все категории</option>
                            <option value="spam">Спам</option>
                            <option value="harassment">Оскорбления</option>
                            <option value="offensive">Нецензурная лексика</option>
                            <option value="copyright">Нарушение авторских прав</option>
                            <option value="other">Другое</option>
                        </select>
                    </div>
                    <div class="filter-stats">
                        <span class="stat-badge pending" id="pending-count">0</span>
                        <span class="stat-badge reviewed" id="reviewed-count">0</span>
                        <span class="stat-badge dismissed" id="dismissed-count">0</span>
                    </div>
                </div>
                
                <div id="reports-list" class="reports-grid">
                    <div class="loading-spinner">
                        <i class="fas fa-circle-notch fa-spin"></i>
                        <span>Загрузка...</span>
                    </div>
                </div>
            </div>
            
            <!-- Users Section -->
            <div class="admin-section" id="admin-users" style="display:none">
                <h1><i class="fas fa-users"></i> Пользователи</h1>
                
                <div class="admin-toolbar">
                    <div class="admin-search">
                        <i class="fas fa-search"></i>
                        <input type="text" id="admin-user-search" placeholder="Поиск пользователей..." oninput="searchAdminUsers()">
                    </div>
                </div>
                
                <div class="admin-table-wrapper">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Аватар</th>
                                <th>Username</th>
                                <th>Имя</th>
                                <th>Email</th>
                                <th>Роль</th>
                                <th>🏆 Достижения</th>
                                <th>Дата</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody id="admin-users-body">
                            <tr><td colspan="9" class="loading-cell"><i class="fas fa-circle-notch fa-spin"></i> Загрузка...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Posts Section -->
            <div class="admin-section" id="admin-posts" style="display:none">
                <h1><i class="fas fa-th-list"></i> Посты</h1>
                
                <div class="admin-toolbar">
                    <div class="admin-search">
                        <i class="fas fa-search"></i>
                        <input type="text" id="admin-post-search" placeholder="Поиск постов..." oninput="searchAdminPosts()">
                    </div>
                </div>
                
                <div class="admin-table-wrapper">
                    <table class="admin-table">
                        <thead>
                            <tr><th>ID</th><th>Автор</th><th>Содержание</th><th>Лайки</th><th>Дата</th><th>Действия</th></tr>
                        </thead>
                        <tbody id="admin-posts-body">
                            <tr><td colspan="6" class="loading-cell"><i class="fas fa-circle-notch fa-spin"></i> Загрузка...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Settings Section -->
            <div class="admin-section" id="admin-settings" style="display:none">
                <h1><i class="fas fa-cog"></i> Настройки</h1>
                <p>Настройки админ панели будут доступны в будущих обновлениях.</p>
            </div>
        </main>
    </div>
    
    <!-- Report Action Modal -->
    <div class="modal" id="report-action-modal" style="display:none">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header">
                <h3><i class="fas fa-gavel"></i> Действие с жалобой</h3>
                <button class="modal-close" onclick="closeModal('report-action-modal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <div id="report-post-preview" class="report-post-preview"></div>
                <div class="form-group">
                    <label>Комментарий администратора (необязательно):</label>
                    <textarea id="admin-note" rows="3" placeholder="Укажите причину решения..."></textarea>
                </div>
                <div class="report-action-buttons">
                    <button class="btn-secondary" onclick="closeModal('report-action-modal')">
                        <i class="fas fa-times"></i> Отмена
                    </button>
                    <button class="btn-warning" onclick="dismissReport()">
                        <i class="fas fa-check"></i> Отклонить жалобу
                    </button>
                    <button class="btn-danger" onclick="deletePostFromReport()">
                        <i class="fas fa-trash"></i> Удалить пост
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Achievements Management Modal -->
    <div class="modal" id="achievements-manage-modal" style="display:none">
        <div class="modal-content modal-large">
            <div class="modal-header">
                <h3><i class="fas fa-medal"></i> Управление достижениями: <span id="achievements-user-name"></span></h3>
                <button class="modal-close" onclick="closeModal('achievements-manage-modal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <div id="achievements-manage-list" class="achievements-manage-list">
                    <div class="loading-spinner">
                        <i class="fas fa-circle-notch fa-spin"></i>
                        <span>Загрузка...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../assets/js/app.js"></script>
    <script>
        let currentReportId = null;
        let currentManageUserId = null;
        let adminUsers = [];
        let adminPosts = [];
        
        document.addEventListener('DOMContentLoaded', () => {
            loadAdminStats();
            loadAdminUsers();
            loadAdminPosts();
            loadReportStats();
            loadReports();
        });
        
        function showAdminTab(tab, link) {
            document.querySelectorAll('.admin-section').forEach(s => s.style.display = 'none');
            const targetSection = document.getElementById('admin-' + tab);
            if (targetSection) targetSection.style.display = 'block';
            
            document.querySelectorAll('.admin-nav-item').forEach(i => i.classList.remove('active'));
            link.classList.add('active');
            
            if (tab === 'reports') {
                loadReports();
                loadReportStats();
            }
            if (tab === 'analytics') {
                loadAnalytics('week');
            }
        }
        
        async function loadAdminStats() {
            try {
                const res = await fetch('../api/admin.php?action=stats');
                const data = await res.json();
                if (data.error) return;
                
                document.getElementById('stat-users').textContent = data.users_count || 0;
                document.getElementById('stat-posts').textContent = data.posts_count || 0;
                document.getElementById('stat-messages').textContent = data.messages_count || 0;
                document.getElementById('stat-likes').textContent = data.likes_count || 0;
                document.getElementById('stat-follows').textContent = data.follows_count || 0;
                document.getElementById('stat-pending-reports').textContent = data.pending_reports || 0;
                
                const badge = document.getElementById('reports-badge');
                if (badge && data.pending_reports > 0) {
                    badge.textContent = data.pending_reports;
                    badge.style.display = 'inline';
                } else if (badge) {
                    badge.style.display = 'none';
                }
            } catch (e) {
                console.error('Error loading stats:', e);
            }
        }
        
        async function loadReportStats() {
            try {
                const res = await fetch('../api/admin.php?action=report_stats');
                const data = await res.json();
                if (data.stats) {
                    document.getElementById('pending-count').textContent = data.stats.pending || 0;
                    document.getElementById('reviewed-count').textContent = data.stats.reviewed || 0;
                    document.getElementById('dismissed-count').textContent = data.stats.dismissed || 0;
                }
            } catch (e) {
                console.error('Error loading report stats:', e);
            }
        }
        
        async function loadReports() {
            const status = document.getElementById('report-status-filter')?.value || 'all';
            const reason = document.getElementById('report-reason-filter')?.value || 'all';
            const container = document.getElementById('reports-list');
            
            if (!container) return;
            
            container.innerHTML = '<div class="loading-spinner"><i class="fas fa-circle-notch fa-spin"></i> Загрузка жалоб...</div>';
            
            try {
                const res = await fetch(`../api/admin.php?action=reports&status=${status}&reason=${reason}`);
                const data = await res.json();
                
                if (data.error) {
                    container.innerHTML = `<div class="empty-state"><i class="fas fa-exclamation-triangle"></i><p>${data.error}</p></div>`;
                    return;
                }
                
                if (data.reports && data.reports.length > 0) {
                    container.innerHTML = data.reports.map(report => `
                        <div class="report-card ${report.status_class}" data-report-id="${report.id}">
                            <div class="report-header">
                                <div class="report-badge ${report.status_class}">${report.status_text || 'На рассмотрении'}</div>
                                <div class="report-time">${report.time_ago || 'только что'}</div>
                            </div>
                            <div class="report-body">
                                <div class="report-reason">
                                    <i class="fas fa-tag"></i> ${report.reason_text || report.reason}
                                </div>
                                <div class="report-post">
                                    <div class="report-post-author">
                                        <img src="${report.post_author_avatar ? '../' + report.post_author_avatar : '../assets/images/default-avatar.png'}" 
                                             onerror="this.src='../assets/images/default-avatar.png'" alt="">
                                        <div>
                                            <a href="../profile.php?u=${report.post_author || '#'}" target="_blank">
                                                ${escapeHtml(report.post_author_name || report.post_author || 'Пользователь')}
                                            </a>
                                            <span>@${escapeHtml(report.post_author || '')}</span>
                                        </div>
                                    </div>
                                    <div class="report-post-content">
                                        ${escapeHtml((report.post_content || '').substring(0, 200))}${(report.post_content || '').length > 200 ? '...' : ''}
                                    </div>
                                </div>
                                <div class="report-reporter">
                                    <i class="fas fa-user"></i> Пожаловался: 
                                    <a href="../profile.php?u=${report.reporter_name || '#'}" target="_blank">
                                        ${escapeHtml(report.reporter_display_name || report.reporter_name || 'Пользователь')}
                                    </a>
                                    ${report.comment ? `<div class="report-comment"><i class="fas fa-comment"></i> "${escapeHtml(report.comment)}"</div>` : ''}
                                </div>
                                ${report.admin_note ? `<div class="report-admin-note"><i class="fas fa-gavel"></i> Админ: ${escapeHtml(report.admin_note)}</div>` : ''}
                            </div>
                            ${report.status === 'pending' ? `
                                <div class="report-footer">
                                    <div class="report-actions">
                                        <button class="btn-sm" onclick="openReportAction(${report.id}, '${escapeHtml(report.post_content || '').replace(/'/g, "\\'")}', '${escapeHtml(report.post_author || '')}')">
                                            <i class="fas fa-gavel"></i> Рассмотреть
                                        </button>
                                    </div>
                                </div>
                            ` : ''}
                        </div>
                    `).join('');
                } else {
                    container.innerHTML = '<div class="empty-state"><i class="fas fa-inbox"></i><p>Нет жалоб</p></div>';
                }
            } catch (e) {
                console.error('Error loading reports:', e);
                container.innerHTML = '<div class="empty-state"><i class="fas fa-exclamation-triangle"></i><p>Ошибка загрузки жалоб</p></div>';
            }
        }
        
 async function loadAnalytics(period = 'week') {
    console.log('Loading analytics for period:', period);
    
    document.querySelectorAll('.period-btn').forEach(btn => {
        btn.classList.remove('active');
        if (btn.dataset.period === period) btn.classList.add('active');
    });
    
    try {
        const res = await fetch(`../api/admin.php?action=analytics&period=${period}`);
        const data = await res.json();
        console.log('Analytics response:', data);
        
        if (data.error) {
            console.error('Analytics error:', data.error);
            showNotification(data.error, 'error');
            return;
        }
        
        // Обновляем статистику за 24 часа
        if (data.today_stats) {
            document.getElementById('stat-users-24h').textContent = data.today_stats.users_24h || 0;
            document.getElementById('stat-posts-24h').textContent = data.today_stats.posts_24h || 0;
            document.getElementById('stat-comments-24h').textContent = data.today_stats.comments_24h || 0;
            document.getElementById('stat-likes-24h').textContent = data.today_stats.likes_24h || 0;
            document.getElementById('stat-messages-24h').textContent = data.today_stats.messages_24h || 0;
        }
        
        // Регистрации
        if (data.registrations && data.registrations.length > 0) {
            renderChart('registrations-chart', data.registrations, '#10b981');
        } else {
            renderEmptyChart('registrations-chart', 'Нет данных о регистрациях');
        }
        
        // Посты
        if (data.posts && data.posts.length > 0) {
            renderChart('posts-chart', data.posts, '#3b82f6');
        } else {
            renderEmptyChart('posts-chart', 'Нет данных о постах');
        }
        
        // Лайки
        if (data.likes && data.likes.length > 0) {
            renderChart('likes-chart', data.likes, '#ef4444');
        } else {
            renderEmptyChart('likes-chart', 'Нет данных о лайках');
        }
        
        // Комментарии
        if (data.comments && data.comments.length > 0) {
            renderChart('comments-chart', data.comments, '#8b5cf6');
        } else {
            renderEmptyChart('comments-chart', 'Нет данных о комментариях');
        }
        
        // Почасовая активность
        if (data.hourly_activity && data.hourly_activity.length > 0) {
            const hours = data.hourly_activity.map(h => `${h.hour}:00`);
            const postsHourly = data.hourly_activity.map(h => h.posts || 0);
            const commentsHourly = data.hourly_activity.map(h => h.comments || 0);
            const likesHourly = data.hourly_activity.map(h => h.likes || 0);
            renderHourlyChart('hourly-chart', hours, postsHourly, commentsHourly, likesHourly);
        } else {
            renderEmptyChart('hourly-chart', 'Нет данных об активности');
        }
        
        // Топ пользователей
        if (data.top_users && data.top_users.length > 0) {
            const topUsersHtml = data.top_users.map(user => `
                <div class="top-user-item">
                    <img src="${user.avatar ? '../' + user.avatar : '../assets/images/default-avatar.png'}" onerror="this.src='../assets/images/default-avatar.png'">
                    <div class="top-user-info">
                        <a href="../profile.php?u=${escapeHtml(user.username)}" target="_blank">
                            ${escapeHtml(user.display_name || user.username)}
                        </a>
                        <span>@${escapeHtml(user.username)}</span>
                    </div>
                    <div class="top-user-stats">
                        <span title="Посты"><i class="fas fa-th-list"></i> ${user.posts_count || 0}</span>
                        <span title="Комментарии"><i class="fas fa-comment"></i> ${user.comments_count || 0}</span>
                        <span title="Лайки"><i class="fas fa-heart"></i> ${user.likes_given || 0}</span>
                    </div>
                </div>
            `).join('');
            document.getElementById('top-users-list').innerHTML = topUsersHtml;
        } else {
            document.getElementById('top-users-list').innerHTML = '<p class="text-muted" style="text-align:center;padding:20px;">Нет активных пользователей</p>';
        }
        
        // Топ постов
        if (data.top_posts && data.top_posts.length > 0) {
            const topPostsHtml = data.top_posts.map(post => `
                <div class="top-post-item">
                    <div class="top-post-content">
                        <div class="top-post-author">
                            <img src="${post.avatar ? '../' + post.avatar : '../assets/images/default-avatar.png'}" onerror="this.src='../assets/images/default-avatar.png'">
                            <span>@${escapeHtml(post.username)}</span>
                        </div>
                        <p>${escapeHtml((post.content || '').substring(0, 100))}${(post.content || '').length > 100 ? '...' : ''}</p>
                    </div>
                    <div class="top-post-stats">
                        <span><i class="fas fa-heart"></i> ${post.likes_count || 0}</span>
                        <span><i class="fas fa-eye"></i> ${post.views_count || 0}</span>
                        <span><i class="fas fa-comment"></i> ${post.comments_count || 0}</span>
                    </div>
                </div>
            `).join('');
            document.getElementById('top-posts-list').innerHTML = topPostsHtml;
        } else {
            document.getElementById('top-posts-list').innerHTML = '<p class="text-muted" style="text-align:center;padding:20px;">Нет популярных постов</p>';
        }
        
    } catch (e) {
        console.error('Error loading analytics:', e);
        showNotification('Ошибка загрузки аналитики', 'error');
    }
}

function renderEmptyChart(canvasId, message) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;
    
    const ctx = canvas.getContext('2d');
    const width = canvas.width;
    const height = canvas.height;
    
    ctx.clearRect(0, 0, width, height);
    ctx.fillStyle = '#94a3b8';
    ctx.font = '14px sans-serif';
    ctx.textAlign = 'center';
    ctx.fillText(message, width / 2, height / 2);
}

function renderChart(canvasId, data, color) {
    const canvas = document.getElementById(canvasId);
    if (!canvas || !data || data.length === 0) {
        renderEmptyChart(canvasId, 'Нет данных');
        return;
    }
    
    const ctx = canvas.getContext('2d');
    const width = canvas.width;
    const height = canvas.height;
    const padding = 50;
    const chartWidth = width - padding * 2;
    const chartHeight = height - padding * 2;
    const barWidth = Math.min(50, chartWidth / data.length - 4);
    const maxValue = Math.max(...data.map(d => d.count), 1);
    
    // Очищаем canvas
    ctx.clearRect(0, 0, width, height);
    
    // Рисуем оси
    ctx.beginPath();
    ctx.strokeStyle = '#2a2a45';
    ctx.lineWidth = 1;
    ctx.moveTo(padding, padding);
    ctx.lineTo(padding, height - padding);
    ctx.lineTo(width - padding, height - padding);
    ctx.stroke();
    
    // Рисуем столбцы
    data.forEach((item, index) => {
        const barHeight = (item.count / maxValue) * chartHeight;
        const x = padding + index * (barWidth + 4) + 2;
        const y = height - padding - barHeight;
        
        // Столбец
        ctx.fillStyle = color;
        ctx.fillRect(x, y, barWidth, barHeight);
        
        // Значение над столбцом
        ctx.fillStyle = '#94a3b8';
        ctx.font = '10px sans-serif';
        ctx.textAlign = 'center';
        ctx.fillText(item.count, x + barWidth / 2, y - 5);
        
        // Подпись под столбцом
        ctx.fillStyle = '#64748b';
        ctx.font = '9px sans-serif';
        ctx.save();
        ctx.translate(x + barWidth / 2, height - padding + 15);
        ctx.rotate(-0.3);
        ctx.fillText(item.date, 0, 0);
        ctx.restore();
    });
}

function renderHourlyChart(canvasId, hours, posts, comments, likes) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;
    
    const ctx = canvas.getContext('2d');
    const width = canvas.width;
    const height = canvas.height;
    const padding = 50;
    const chartWidth = width - padding * 2;
    const chartHeight = height - padding * 2;
    const step = chartWidth / 23;
    const maxValue = Math.max(...posts, ...comments, ...likes, 1);
    
    ctx.clearRect(0, 0, width, height);
    
    // Рисуем оси
    ctx.beginPath();
    ctx.strokeStyle = '#2a2a45';
    ctx.lineWidth = 1;
    ctx.moveTo(padding, padding);
    ctx.lineTo(padding, height - padding);
    ctx.lineTo(width - padding, height - padding);
    ctx.stroke();
    
    // Рисуем горизонтальные линии сетки
    ctx.strokeStyle = '#2a2a45';
    ctx.lineWidth = 0.5;
    for (let i = 0; i <= 4; i++) {
        const y = padding + (chartHeight / 4) * i;
        ctx.beginPath();
        ctx.moveTo(padding, y);
        ctx.lineTo(width - padding, y);
        ctx.stroke();
    }
    
    // Посты
    ctx.beginPath();
    ctx.strokeStyle = '#3b82f6';
    ctx.lineWidth = 2;
    posts.forEach((value, i) => {
        const x = padding + i * step;
        const y = height - padding - (value / maxValue) * chartHeight;
        if (i === 0) ctx.moveTo(x, y);
        else ctx.lineTo(x, y);
    });
    ctx.stroke();
    
    // Точки на линии постов
    ctx.fillStyle = '#3b82f6';
    posts.forEach((value, i) => {
        const x = padding + i * step;
        const y = height - padding - (value / maxValue) * chartHeight;
        ctx.beginPath();
        ctx.arc(x, y, 3, 0, 2 * Math.PI);
        ctx.fill();
    });
    
    // Комментарии
    ctx.beginPath();
    ctx.strokeStyle = '#8b5cf6';
    ctx.lineWidth = 2;
    comments.forEach((value, i) => {
        const x = padding + i * step;
        const y = height - padding - (value / maxValue) * chartHeight;
        if (i === 0) ctx.moveTo(x, y);
        else ctx.lineTo(x, y);
    });
    ctx.stroke();
    
    // Точки на линии комментариев
    ctx.fillStyle = '#8b5cf6';
    comments.forEach((value, i) => {
        const x = padding + i * step;
        const y = height - padding - (value / maxValue) * chartHeight;
        ctx.beginPath();
        ctx.arc(x, y, 3, 0, 2 * Math.PI);
        ctx.fill();
    });
    
    // Лайки
    ctx.beginPath();
    ctx.strokeStyle = '#ef4444';
    ctx.lineWidth = 2;
    likes.forEach((value, i) => {
        const x = padding + i * step;
        const y = height - padding - (value / maxValue) * chartHeight;
        if (i === 0) ctx.moveTo(x, y);
        else ctx.lineTo(x, y);
    });
    ctx.stroke();
    
    // Точки на линии лайков
    ctx.fillStyle = '#ef4444';
    likes.forEach((value, i) => {
        const x = padding + i * step;
        const y = height - padding - (value / maxValue) * chartHeight;
        ctx.beginPath();
        ctx.arc(x, y, 3, 0, 2 * Math.PI);
        ctx.fill();
    });
    
    // Подписи по оси X
    ctx.fillStyle = '#64748b';
    ctx.font = '9px sans-serif';
    for (let i = 0; i <= 6; i++) {
        const idx = Math.floor(i * 23 / 6);
        const x = padding + idx * step;
        ctx.fillText(hours[idx] || '', x - 10, height - padding + 15);
    }
    
    // Легенда
    ctx.fillStyle = '#3b82f6';
    ctx.fillRect(padding + 10, padding + 10, 12, 12);
    ctx.fillStyle = '#94a3b8';
    ctx.font = '11px sans-serif';
    ctx.fillText('Посты', padding + 28, padding + 21);
    
    ctx.fillStyle = '#8b5cf6';
    ctx.fillRect(padding + 10, padding + 30, 12, 12);
    ctx.fillText('Комментарии', padding + 28, padding + 41);
    
    ctx.fillStyle = '#ef4444';
    ctx.fillRect(padding + 10, padding + 50, 12, 12);
    ctx.fillText('Лайки', padding + 28, padding + 61);
}
        
        function renderChart(canvasId, data, color) {
            const canvas = document.getElementById(canvasId);
            if (!canvas || !data) return;
            
            const ctx = canvas.getContext('2d');
            const width = canvas.width;
            const height = canvas.height;
            const padding = 40;
            const chartWidth = width - padding * 2;
            const chartHeight = height - padding * 2;
            const barWidth = Math.min(40, chartWidth / (data.length || 1) - 5);
            const maxValue = Math.max(...(data.map(d => d.count) || [1]), 1);
            
            ctx.clearRect(0, 0, width, height);
            
            // Оси
            ctx.beginPath();
            ctx.strokeStyle = '#2a2a45';
            ctx.lineWidth = 1;
            ctx.moveTo(padding, padding);
            ctx.lineTo(padding, height - padding);
            ctx.lineTo(width - padding, height - padding);
            ctx.stroke();
            
            // Столбцы
            data.forEach((item, index) => {
                const barHeight = (item.count / maxValue) * chartHeight;
                const x = padding + index * (barWidth + 5) + 5;
                const y = height - padding - barHeight;
                
                ctx.fillStyle = color;
                ctx.fillRect(x, y, barWidth - 5, barHeight);
                
                ctx.fillStyle = '#94a3b8';
                ctx.font = '10px sans-serif';
                ctx.textAlign = 'center';
                ctx.fillText(item.count, x + (barWidth - 5) / 2, y - 5);
                
                ctx.fillStyle = '#64748b';
                ctx.font = '9px sans-serif';
                ctx.save();
                ctx.translate(x + (barWidth - 5) / 2, height - padding + 15);
                ctx.rotate(-0.5);
                ctx.fillText(item.date, 0, 0);
                ctx.restore();
            });
        }
        
        function renderHourlyChart(canvasId, hours, posts, comments, likes) {
            const canvas = document.getElementById(canvasId);
            if (!canvas) return;
            
            const ctx = canvas.getContext('2d');
            const width = canvas.width;
            const height = canvas.height;
            const padding = 40;
            const chartWidth = width - padding * 2;
            const chartHeight = height - padding * 2;
            const step = chartWidth / 23;
            const maxValue = Math.max(...posts, ...comments, ...likes, 1);
            
            ctx.clearRect(0, 0, width, height);
            
            // Оси
            ctx.beginPath();
            ctx.strokeStyle = '#2a2a45';
            ctx.lineWidth = 1;
            ctx.moveTo(padding, padding);
            ctx.lineTo(padding, height - padding);
            ctx.lineTo(width - padding, height - padding);
            ctx.stroke();
            
            // Посты
            ctx.beginPath();
            ctx.strokeStyle = '#3b82f6';
            ctx.lineWidth = 2;
            posts.forEach((value, i) => {
                const x = padding + i * step;
                const y = height - padding - (value / maxValue) * chartHeight;
                if (i === 0) ctx.moveTo(x, y);
                else ctx.lineTo(x, y);
            });
            ctx.stroke();
            
            // Комментарии
            ctx.beginPath();
            ctx.strokeStyle = '#8b5cf6';
            ctx.lineWidth = 2;
            comments.forEach((value, i) => {
                const x = padding + i * step;
                const y = height - padding - (value / maxValue) * chartHeight;
                if (i === 0) ctx.moveTo(x, y);
                else ctx.lineTo(x, y);
            });
            ctx.stroke();
            
            // Лайки
            ctx.beginPath();
            ctx.strokeStyle = '#ef4444';
            ctx.lineWidth = 2;
            likes.forEach((value, i) => {
                const x = padding + i * step;
                const y = height - padding - (value / maxValue) * chartHeight;
                if (i === 0) ctx.moveTo(x, y);
                else ctx.lineTo(x, y);
            });
            ctx.stroke();
            
            // Легенда
            ctx.fillStyle = '#3b82f6';
            ctx.fillRect(padding + 10, padding + 10, 12, 12);
            ctx.fillStyle = '#94a3b8';
            ctx.font = '11px sans-serif';
            ctx.fillText('Посты', padding + 28, padding + 21);
            
            ctx.fillStyle = '#8b5cf6';
            ctx.fillRect(padding + 10, padding + 30, 12, 12);
            ctx.fillText('Комментарии', padding + 28, padding + 41);
            
            ctx.fillStyle = '#ef4444';
            ctx.fillRect(padding + 10, padding + 50, 12, 12);
            ctx.fillText('Лайки', padding + 28, padding + 61);
        }
        
        function openReportAction(reportId, postContent, postAuthor) {
            currentReportId = reportId;
            document.getElementById('admin-note').value = '';
            
            const preview = document.getElementById('report-post-preview');
            if (preview) {
                preview.innerHTML = `
                    <div class="report-post-preview-content">
                        <strong>Пост от @${escapeHtml(postAuthor)}:</strong>
                        <p>${escapeHtml(postContent)}</p>
                    </div>
                `;
            }
            document.getElementById('report-action-modal').style.display = 'flex';
        }
        
        async function deletePostFromReport() {
            if (!currentReportId) return;
            const adminNote = document.getElementById('admin-note').value.trim();
            if (!confirm('Вы уверены, что хотите удалить этот пост? Это действие необратимо!')) return;
            
            try {
                const res = await fetch('../api/admin.php?action=delete_post_from_report', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ report_id: currentReportId, admin_note: adminNote })
                });
                const data = await res.json();
                if (data.success) {
                    closeModal('report-action-modal');
                    showNotification('Пост удален, жалоба рассмотрена', 'success');
                    loadReports();
                    loadReportStats();
                    loadAdminStats();
                } else {
                    showNotification(data.error || 'Ошибка', 'error');
                }
            } catch (e) {
                showNotification('Ошибка соединения', 'error');
            }
        }
        
        async function dismissReport() {
            if (!currentReportId) return;
            const adminNote = document.getElementById('admin-note').value.trim();
            if (!confirm('Отклонить жалобу? Пост останется на сайте.')) return;
            
            try {
                const res = await fetch('../api/admin.php?action=dismiss_report', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ report_id: currentReportId, admin_note: adminNote })
                });
                const data = await res.json();
                if (data.success) {
                    closeModal('report-action-modal');
                    showNotification('Жалоба отклонена', 'success');
                    loadReports();
                    loadReportStats();
                    loadAdminStats();
                } else {
                    showNotification(data.error || 'Ошибка', 'error');
                }
            } catch (e) {
                showNotification('Ошибка соединения', 'error');
            }
        }
        
        // Users management
        async function loadAdminUsers() {
            try {
                const res = await fetch('../api/admin.php?action=users');
                const data = await res.json();
                adminUsers = data.users || [];
                renderAdminUsers(adminUsers);
            } catch (e) {
                console.error('Error loading users:', e);
            }
        }
        
        function renderAdminUsers(users) {
            const tbody = document.getElementById('admin-users-body');
            if (!tbody) return;
            if (users.length === 0) {
                tbody.innerHTML = '<tr><td colspan="9" class="empty-cell">Нет пользователей</td></tr>';
                return;
            }
            tbody.innerHTML = users.map(u => `
                <table>
                    <td>${u.id}</td>
                    <td><img src="${u.avatar ? '../' + u.avatar : '../assets/images/default-avatar.png'}" class="table-avatar" onerror="this.src='../assets/images/default-avatar.png'"></td>
                    <td><a href="../profile.php?u=${u.username}" target="_blank">@${escapeHtml(u.username)}</a></td>
                    <td>${escapeHtml(u.display_name || '-')}</td>
                    <td>${escapeHtml(u.email || '-')}</td>
                    <td><span class="role-badge ${u.role}">${u.role}</span></td>
                    <td><span class="achievements-count">${u.achievements_count || 0}</span> 🏆</td>
                    <td>${new Date(u.created_at).toLocaleDateString('ru-RU')}</td>
                    <td>
                        <button class="btn-icon" title="Управление достижениями" onclick="openAchievementsModal(${u.id}, '${escapeHtml(u.username)}')">
                            <i class="fas fa-medal"></i>
                        </button>
                        <button class="btn-icon" onclick="toggleAdminRole(${u.id}, '${u.role === 'admin' ? 'user' : 'admin'}')">
                            <i class="fas ${u.role === 'admin' ? 'fa-user' : 'fa-shield-alt'}"></i>
                        </button>
                        <button class="btn-icon ${u.is_active == 1 ? 'btn-warning' : 'btn-success'}" 
                                onclick="toggleUserStatus(${u.id}, ${u.is_active == 1 ? 0 : 1})"
                                title="${u.is_active == 1 ? 'Заблокировать' : 'Разблокировать'}">
                            <i class="fas ${u.is_active == 1 ? 'fa-ban' : 'fa-check-circle'}"></i>
                        </button>
                    </td>
                </tr>
            `).join('');
        }
        
        function searchAdminUsers() {
            const query = document.getElementById('admin-user-search')?.value.toLowerCase() || '';
            const filtered = adminUsers.filter(u => 
                u.username.toLowerCase().includes(query) ||
                (u.display_name && u.display_name.toLowerCase().includes(query))
            );
            renderAdminUsers(filtered);
        }
        
        async function loadAdminPosts() {
            try {
                const res = await fetch('../api/admin.php?action=posts');
                const data = await res.json();
                adminPosts = data.posts || [];
                renderAdminPosts(adminPosts);
            } catch (e) {
                console.error('Error loading posts:', e);
            }
        }
        
        function renderAdminPosts(posts) {
            const tbody = document.getElementById('admin-posts-body');
            if (!tbody) return;
            if (posts.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="empty-cell">Нет постов</td></tr>';
                return;
            }
            tbody.innerHTML = posts.map(p => `
                <tr>
                    <td>${p.id}</td>
                    <td><a href="../profile.php?u=${p.username}" target="_blank">@${escapeHtml(p.username)}</a></td>
                    <td class="post-content-cell">${escapeHtml((p.content || '').substring(0, 100))}${(p.content || '').length > 100 ? '...' : ''}</td>
                    <td>${p.likes_count || 0}</td>
                    <td>${p.time_ago || ''}</td>
                    <td>
                        <button class="btn-icon btn-danger" onclick="deleteAdminPost(${p.id})">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                </tr>
            `).join('');
        }
        
        function searchAdminPosts() {
            const query = document.getElementById('admin-post-search')?.value.toLowerCase() || '';
            const filtered = adminPosts.filter(p => 
                (p.content && p.content.toLowerCase().includes(query)) ||
                (p.username && p.username.toLowerCase().includes(query))
            );
            renderAdminPosts(filtered);
        }
        
        async function deleteAdminUser(userId) {
            if (!confirm('Удалить пользователя? Это необратимо!')) return;
            try {
                const res = await fetch('../api/admin.php?action=delete_user', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ user_id: userId })
                });
                const data = await res.json();
                if (data.success) {
                    loadAdminUsers();
                    loadAdminStats();
                    showNotification('Пользователь удален', 'success');
                } else {
                    showNotification(data.error || 'Ошибка', 'error');
                }
            } catch (e) {
                showNotification('Ошибка соединения', 'error');
            }
        }
        
        async function deleteAdminPost(postId) {
            if (!confirm('Удалить пост?')) return;
            try {
                const res = await fetch('../api/admin.php?action=delete_post', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ post_id: postId })
                });
                const data = await res.json();
                if (data.success) {
                    loadAdminPosts();
                    loadAdminStats();
                    showNotification('Пост удален', 'success');
                } else {
                    showNotification(data.error || 'Ошибка', 'error');
                }
            } catch (e) {
                showNotification('Ошибка соединения', 'error');
            }
        }
        
        async function toggleAdminRole(userId, newRole) {
            try {
                const res = await fetch('../api/admin.php?action=update_user_role', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ user_id: userId, role: newRole })
                });
                const data = await res.json();
                if (data.success) {
                    loadAdminUsers();
                    showNotification('Роль обновлена', 'success');
                } else {
                    showNotification(data.error || 'Ошибка', 'error');
                }
            } catch (e) {
                showNotification('Ошибка соединения', 'error');
            }
        }
        
        async function toggleUserStatus(userId, isActive) {
            const action = isActive == 1 ? 'активировать' : 'заблокировать';
            if (!confirm(`Вы уверены, что хотите ${action} этого пользователя?`)) return;
            
            try {
                const res = await fetch('../api/admin.php?action=toggle_user_status', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ user_id: userId, is_active: isActive })
                });
                const data = await res.json();
                if (data.success) {
                    loadAdminUsers();
                    showNotification(`Пользователь ${action === 'заблокировать' ? 'заблокирован' : 'активирован'}`, 'success');
                } else {
                    showNotification(data.error || 'Ошибка', 'error');
                }
            } catch (e) {
                showNotification('Ошибка соединения', 'error');
            }
        }
        
        async function openAchievementsModal(userId, username) {
            currentManageUserId = userId;
            document.getElementById('achievements-user-name').textContent = username;
            document.getElementById('achievements-manage-modal').style.display = 'flex';
            
            const container = document.getElementById('achievements-manage-list');
            container.innerHTML = '<div class="loading-spinner"><i class="fas fa-circle-notch fa-spin"></i> Загрузка...</div>';
            
            try {
                const [allRes, userRes] = await Promise.all([
                    fetch('../api/admin.php?action=all_achievements'),
                    fetch(`../api/admin.php?action=user_achievements&user_id=${userId}`)
                ]);
                
                const allData = await allRes.json();
                const userData = await userRes.json();
                const userAchievements = userData.achievements || [];
                
                container.innerHTML = `
                    <div class="achievements-manage-grid">
                        ${allData.achievements.map(ach => {
                            const userAch = userAchievements.find(a => a.id === ach.id);
                            const isUnlocked = userAch?.is_unlocked || false;
                            
                            return `
                                <div class="achievement-manage-card ${isUnlocked ? 'unlocked' : 'locked'}">
                                    <div class="achievement-icon-small" style="background: ${isUnlocked ? ach.color : '#2a2a45'}">
                                        <i class="fas ${ach.icon}"></i>
                                    </div>
                                    <div class="achievement-manage-info">
                                        <div class="achievement-manage-name">${escapeHtml(ach.name)}</div>
                                        <div class="achievement-manage-desc">${escapeHtml(ach.description)}</div>
                                        <div class="achievement-manage-requirements">
                                            Требуется: ${ach.required_value} ${getTypeText(ach.type)}
                                            ${userAch ? `<br>Прогресс: ${userAch.progress} / ${ach.required_value}` : ''}
                                        </div>
                                    </div>
                                    <div class="achievement-manage-actions">
                                        ${!isUnlocked ? `
                                            <button class="btn-success btn-sm" onclick="grantAchievement('${ach.code}')">
                                                <i class="fas fa-plus"></i> Выдать
                                            </button>
                                        ` : `
                                            <button class="btn-danger btn-sm" onclick="revokeAchievement('${ach.code}')">
                                                <i class="fas fa-trash"></i> Отобрать
                                            </button>
                                        `}
                                    </div>
                                </div>
                            `;
                        }).join('')}
                    </div>
                `;
            } catch (e) {
                console.error('Error loading achievements:', e);
                container.innerHTML = '<div class="empty-state"><i class="fas fa-exclamation-triangle"></i><p>Ошибка загрузки</p></div>';
            }
        }
        
        async function grantAchievement(achievementCode) {
            if (!confirm('Выдать это достижение пользователю?')) return;
            
            try {
                const res = await fetch('../api/admin.php?action=add_achievement', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        user_id: currentManageUserId,
                        achievement_code: achievementCode
                    })
                });
                const data = await res.json();
                
                if (data.success) {
                    showNotification('Достижение выдано', 'success');
                    openAchievementsModal(currentManageUserId, document.getElementById('achievements-user-name').textContent);
                    loadAdminUsers();
                } else {
                    showNotification(data.error || 'Ошибка', 'error');
                }
            } catch (e) {
                showNotification('Ошибка соединения', 'error');
            }
        }
        
        async function revokeAchievement(achievementCode) {
            if (!confirm('Отобрать это достижение у пользователя?')) return;
            
            try {
                const res = await fetch('../api/admin.php?action=remove_achievement', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        user_id: currentManageUserId,
                        achievement_code: achievementCode
                    })
                });
                const data = await res.json();
                
                if (data.success) {
                    showNotification('Достижение отобрано', 'success');
                    openAchievementsModal(currentManageUserId, document.getElementById('achievements-user-name').textContent);
                    loadAdminUsers();
                } else {
                    showNotification(data.error || 'Ошибка', 'error');
                }
            } catch (e) {
                showNotification('Ошибка соединения', 'error');
            }
        }
        
        function getTypeText(type) {
            const types = {
                'posts': 'постов',
                'likes': 'лайков',
                'followers': 'подписчиков',
                'days': 'дней',
                'comments': 'комментариев',
                'reposts': 'репостов',
                'admin': 'администратор'
            };
            return types[type] || type;
        }
        
        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) modal.style.display = 'none';
        }
        
        function showNotification(message, type) {
            let container = document.getElementById('admin-notification');
            if (!container) {
                container = document.createElement('div');
                container.id = 'admin-notification';
                container.style.cssText = `position:fixed;top:20px;right:20px;z-index:9999;padding:12px 20px;border-radius:8px;font-size:14px;animation:slideIn 0.3s ease;`;
                document.body.appendChild(container);
            }
            const colors = { success: 'rgba(34,197,94,0.9)', error: 'rgba(239,68,68,0.9)', info: 'rgba(99,102,241,0.9)' };
            container.style.background = colors[type] || colors.info;
            container.style.color = 'white';
            container.textContent = message;
            container.style.display = 'block';
            setTimeout(() => { 
                container.style.opacity = '0'; 
                setTimeout(() => { 
                    container.style.display = 'none'; 
                    container.style.opacity = '1'; 
                }, 300); 
            }, 3000);
        }
        
        function logout() {
            fetch('../api/auth.php?action=logout', { method: 'POST' }).then(() => {
                localStorage.removeItem('shnepe_user');
                window.location.href = '../index.php';
            });
        }
        
        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        // Close modal on backdrop click
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('modal')) {
                e.target.style.display = 'none';
            }
        });
    </script>
</body>
</html>