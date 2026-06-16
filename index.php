<?php 
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth_check.php';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>shnepe — Лента новостей</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
    <?php include __DIR__ . '/includes/header.php'; ?>
    
    <main class="main-container">
        <div class="feed-layout">
            <!-- Left sidebar -->
            <aside class="sidebar-left">
                <div class="user-card">
                    <div class="user-card-avatar">
                        <img src="<?php echo htmlspecialchars(getCurrentUser()['avatar'] ?? 'assets/images/default-avatar.png'); ?>" alt="avatar">
                    </div>
                    <div class="user-card-info">
                        <h3><?php echo htmlspecialchars(getCurrentUser()['display_name'] ?? getCurrentUser()['username']); ?></h3>
                        <span class="username">@<?php echo htmlspecialchars(getCurrentUser()['username']); ?></span>
                    </div>
                    <div class="user-card-stats">
                        <div class="stat">
                            <span class="stat-value" id="sidebar-following">0</span>
                            <span class="stat-label">Подписки</span>
                        </div>
                        <div class="stat">
                            <span class="stat-value" id="sidebar-followers">0</span>
                            <span class="stat-label">Подписчики</span>
                        </div>
                    </div>
                </div>
                
                <nav class="sidebar-nav">
                    <a href="index.php" class="nav-item active">
                        <i class="fas fa-home"></i>
                        <span>Лента</span>
                    </a>
                    <a href="search.php" class="nav-item">
                        <i class="fas fa-search"></i>
                        <span>Поиск</span>
                    </a>
                    <a href="messages.php" class="nav-item">
                        <i class="fas fa-envelope"></i>
                        <span>Сообщения</span>
                        <span class="badge" id="nav-msg-badge" style="display:none">0</span>
                    </a>
                    <a href="profile.php" class="nav-item">
                        <i class="fas fa-user"></i>
                        <span>Профиль</span>
                    </a>
                    <?php if (isAdmin()): ?>
                    <a href="admin/index.php" class="nav-item nav-admin">
                        <i class="fas fa-shield-alt"></i>
                        <span>Админ панель</span>
                    </a>
                    <?php endif; ?>
                </nav>
            </aside>
            
            <!-- Main feed -->
            <section class="feed-main">
                <!-- Create Post -->
                <div class="create-post">
                    <div class="create-post-avatar">
                        <img src="<?php echo htmlspecialchars(getCurrentUser()['avatar'] ?? 'assets/images/default-avatar.png'); ?>" alt="avatar">
                    </div>
                    <div class="create-post-form">
                        <textarea id="post-content" placeholder="Что нового?" maxlength="255" style="resize: none;"></textarea>
                        <div class="char-counter">
                            <span id="char-count">0</span>/255
                        </div>
                        <div class="create-post-actions">
                            <button type="button" class="btn-attach" id="emoji-btn" title="Добавить смайлик">
                                <i class="far fa-smile-wink"></i>
                            </button>
                            <label class="btn-attach" title="Прикрепить изображение">
                                <i class="fas fa-image"></i>
                                <input type="file" id="post-image" accept="image/*" style="display:none">
                            </label>
                            <span id="image-name" class="image-name"></span>
                            <button class="btn-post" onclick="createPost()">
                                <i class="fas fa-paper-plane"></i> Опубликовать
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Feed Tabs -->
                <div class="feed-tabs">
                    <button class="feed-tab-btn active" data-feed-type="all" onclick="switchFeedType('all', this)">
                        <i class="fas fa-globe"></i> Все посты
                    </button>
                    <button class="feed-tab-btn" data-feed-type="following" onclick="switchFeedType('following', this)">
                        <i class="fas fa-users"></i> Подписки
                    </button>
                </div>
                
                <!-- Posts Container -->
                <div id="posts-container" class="posts-container">
                    <div class="loading-spinner">
                        <i class="fas fa-circle-notch fa-spin"></i>
                        <span>Загрузка...</span>
                    </div>
                </div>
                
                <div id="load-more-container" style="text-align: center; margin-top: 20px; display: none;">
                    <button class="btn-load-more" onclick="loadMorePosts()">
                        <i class="fas fa-arrow-down"></i> Загрузить еще
                    </button>
                </div>
            </section>
            
            <!-- Right sidebar -->
            <aside class="sidebar-right">
                <div class="trends">
                    <h3><i class="fas fa-chart-line"></i> В тренде</h3>
                    <div class="trend-list" id="trending-topics">
                        <div class="trend-item">
                            <span class="trend-tag">#shnepe</span>
                            <span class="trend-count">Новая соцсеть</span>
                        </div>
                    </div>
                </div>
                
                <div class="suggestions" id="suggestions-box">
                    <h3><i class="fas fa-user-plus"></i> Кого подписаться</h3>
                    <div class="suggestions-list" id="suggestions-list">
                        <div class="loading-spinner">
                            <i class="fas fa-circle-notch fa-spin"></i>
                        </div>
                    </div>
                </div>
                
                <div class="footer-links">
                    <p>&copy; <?php echo date('Y'); ?> shnepe</p>
                    <p>Социальная сеть</p>
                </div>
            </aside>
        </div>
    </main>
    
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
    
    <!-- Edit Post Modal -->
    <div class="modal" id="edit-modal" style="display:none">
        <div class="modal-content" style="max-width: 550px;">
            <div class="modal-header">
                <h3><i class="fas fa-edit"></i> Редактировать пост</h3>
                <button class="modal-close" onclick="closeModal('edit-modal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Текст поста</label>
                    <textarea id="edit-content" rows="5" placeholder="Текст поста..." maxlength="255" style="resize: none;"></textarea>
                    <div class="char-counter">
                        <span id="edit-char-count">0</span>/255
                    </div>
                </div>
                
                <div class="form-group" id="edit-current-image-container" style="display:none;">
                    <label>Текущее изображение</label>
                    <div class="current-image-wrapper">
                        <img id="edit-current-image" src="" alt="Текущее изображение">
                        <button type="button" class="remove-image-btn" id="edit-remove-image-btn" onclick="toggleRemoveImage()">
                            <i class="fas fa-trash-alt"></i> Удалить изображение
                        </button>
                    </div>
                    <div id="edit-image-remove-check" style="display:none;">
                        <span class="warning-text"><i class="fas fa-exclamation-triangle"></i> Изображение будет удалено при сохранении</span>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Новое изображение</label>
                    <div class="image-upload-area" id="edit-image-upload-area">
                        <input type="file" id="edit-image" accept="image/*" style="display:none">
                        <button type="button" class="btn-upload-image" onclick="document.getElementById('edit-image').click()">
                            <i class="fas fa-cloud-upload-alt"></i> Выбрать изображение
                        </button>
                        <div id="edit-image-preview" class="image-preview" style="display:none;">
                            <img id="edit-image-preview-img" src="" alt="Preview">
                            <button type="button" class="cancel-image-btn" onclick="cancelNewImage()">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        <div id="edit-image-name" class="image-name"></div>
                    </div>
                    <small>Поддерживаются форматы: PNG, JPG, GIF, WebP. Макс. 5MB</small>
                </div>
                
                <div class="edit-buttons">
                    <button type="button" class="btn-secondary" onclick="closeModal('edit-modal')">
                        <i class="fas fa-times"></i> Отмена
                    </button>
                    <button type="button" class="btn-primary" onclick="saveEdit()">
                        <i class="fas fa-save"></i> Сохранить изменения
                    </button>
                </div>
            </div>
        </div>
    </div>
    
<!-- Repost Modal -->
<div class="modal" id="repost-modal" style="display:none">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header">
            <h3><i class="fas fa-retweet"></i> Репост</h3>
            <button class="modal-close" onclick="closeModal('repost-modal')">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <div class="repost-preview" id="repost-preview">
                <!-- Здесь будет отображаться превью поста -->
                <div class="repost-original-info">
                    <i class="fas fa-quote-left"></i>
                    <span id="repost-original-author">Загрузка...</span>
                </div>
                <div id="repost-original-content" class="repost-original-content"></div>
            </div>
            <div class="form-group">
                <label>Ваш комментарий (необязательно):</label>
                <textarea id="repost-content" rows="3" placeholder="Напишите что-нибудь к этому репосту..." maxlength="255" style="resize: none;"></textarea>
                <div class="char-counter" style="text-align: right; margin-top: 5px;">
                    <span id="repost-char-count">0</span>/255
                </div>
            </div>
            <div class="repost-buttons">
                <button type="button" class="btn-secondary" onclick="closeModal('repost-modal')">
                    <i class="fas fa-times"></i> Отмена
                </button>
                <button type="button" class="btn-primary" onclick="submitRepost()" style="background: var(--success);">
                    <i class="fas fa-retweet"></i> Сделать репост
                </button>
            </div>
        </div>
    </div>
</div>
    
    <!-- Edit History Modal -->
    <div class="modal" id="history-modal" style="display:none">
        <div class="modal-content modal-large">
            <div class="modal-header">
                <h3><i class="fas fa-history"></i> История правок</h3>
                <button class="modal-close" onclick="closeModal('history-modal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body" id="history-content">
                <div class="loading-spinner">
                    <i class="fas fa-circle-notch fa-spin"></i>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Report Modal -->
    <div class="modal" id="report-modal" style="display:none">
        <div class="modal-content" style="max-width: 450px;">
            <div class="modal-header">
                <h3><i class="fas fa-flag" style="color: var(--warning);"></i> Пожаловаться на пост</h3>
                <button class="modal-close" onclick="closeModal('report-modal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <p style="margin-bottom: 15px; color: var(--text-muted);">Пожалуйста, укажите причину жалобы:</p>
                <div class="report-reasons">
                    <label class="report-reason"><input type="radio" name="report_reason" value="spam"><span>📢 Спам</span></label>
                    <label class="report-reason"><input type="radio" name="report_reason" value="harassment"><span>💬 Оскорбления</span></label>
                    <label class="report-reason"><input type="radio" name="report_reason" value="offensive"><span>⚠️ Нецензурная лексика</span></label>
                    <label class="report-reason"><input type="radio" name="report_reason" value="copyright"><span>©️ Нарушение авторских прав</span></label>
                    <label class="report-reason"><input type="radio" name="report_reason" value="other"><span>❓ Другое</span></label>
                </div>
                <div class="report-comment-container">
                    <textarea id="report-comment" rows="3" placeholder="Дополнительный комментарий..."></textarea>
                </div>
                <div class="report-buttons">
                    <button class="btn-secondary" onclick="closeModal('report-modal')">Отмена</button>
                    <button class="btn-primary" onclick="submitReport()" style="background: var(--warning);">Отправить жалобу</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Emoji Picker -->
    <div id="simple-emoji-picker" class="simple-emoji-picker" style="display:none;">
        <div class="emoji-categories">
            <button class="emoji-cat active" data-cat="smileys">😊</button>
            <button class="emoji-cat" data-cat="people">👨</button>
            <button class="emoji-cat" data-cat="animals">🐱</button>
            <button class="emoji-cat" data-cat="food">🍕</button>
            <button class="emoji-cat" data-cat="activities">⚽</button>
            <button class="emoji-cat" data-cat="travel">✈️</button>
            <button class="emoji-cat" data-cat="objects">💡</button>
            <button class="emoji-cat" data-cat="symbols">❤️</button>
        </div>
        <div class="emoji-grid" id="emoji-grid"></div>
    </div>
    
    <script src="assets/js/app.js"></script>
    <script>
        let currentFeedType = 'all';
        let currentPage = 1;
        let isLoading = false;
        let hasMorePosts = true;
        let currentPostId = null;
        let currentEditPostId = null;
        let currentEditImageUrl = null;
        let currentEditHasImage = false;
        let currentEditRemoveImageFlag = false;
        let currentEditNewImageFile = null;
        let currentRepostId = null;
        let currentReportPostId = null;
        
        // Emoji data
        const emojisByCategory = {
            smileys: ['😀','😃','😄','😁','😆','😅','😂','🤣','😊','😇','🙂','🙃','😉','😌','😍','🥰','😘','😗','😙','😚','😋','😛','😝','😜','🤪','🤨','🧐','🤓','😎','🤩','🥳','😏','😒','😞','😔','😟','😕','🙁','😣','😖','😫','😩','🥺','😢','😭','😤','😠','😡','🤬','🤯','😳','🥵','🥶','😱','😨','😰','😥','😓','🤗','🤔','🤭','🤫','🤥','😶','😐','😑','😬','🙄','😯','😦','😧','😮','😲','🥱','😴','🤤','😪','😵','🤐','🥴','🤢','🤮','🤧','😷','🤒','🤕','🤑','🤠'],
            people: ['👋','🤚','🖐️','✋','🖖','👌','🤌','🤏','✌️','🤞','🤟','🤘','🤙','👈','👉','👆','🖕','👇','☝️','👍','👎','✊','👊','🤛','🤜','👏','🙌','👐','🤲','🤝','🙏','💅','💪'],
            animals: ['🐶','🐱','🐭','🐹','🐰','🦊','🐻','🐼','🐨','🐯','🦁','🐮','🐷','🐸','🐵','🐒','🐔','🐧','🐦','🐤','🐣','🐥','🐺','🐗','🐴','🦄','🐝','🐛','🦋','🐌','🐞','🐜','🦟','🦗','🐢','🐍','🦎','🐙','🦑','🐠','🐟','🐡','🐬','🐳','🐋','🦈'],
            food: ['🍎','🍐','🍊','🍋','🍌','🍉','🍇','🍓','🫐','🍈','🍒','🍑','🥭','🍍','🥥','🥝','🍅','🍆','🥑','🥦','🥬','🥒','🌶️','🌽','🥕','🥔','🍠','🥐','🥯','🍞','🥖','🥨','🧀','🥚','🍳','🥞','🧇','🥓','🥩','🍗','🍖','🌭','🍔','🍟','🍕','🌮','🌯','🥗','🥘','🍝','🍜','🍲','🍛','🍣','🍱','🥟','🍤','🍙','🍚','🍘','🍥','🥮','🍢','🍡','🍧','🍨','🍦','🥧','🧁','🍰','🎂','🍮','🍭','🍬','🍫','🍿','🍩','🍪'],
            activities: ['⚽','🏀','🏈','⚾','🎾','🏐','🏉','🎱','🏓','🏸','🏒','🏑','🥍','🏏','🥅','⛳','🏹','🎣','🥊','🥋','🎽','🛹','🛼','🛷','⛸️','🥌','🎿','⛷️','🏂','🏋️','🤼','🤸','🤺','🤾','🏌️','🏇','🧘','🏄','🚣','🏊','⛹️','🏃','💃','🕺','🚶','🧍','🧎','👯','🕴️'],
            travel: ['🚗','🚕','🚙','🚌','🚎','🏎️','🚓','🚑','🚒','🚐','🚚','🚛','🚜','🏍️','🛵','🛺','🚲','🛴','🚏','🚧','⚓','⛵','🚤','🛳️','🚢','✈️','🛩️','🛫','🛬','🚁','🚀','🛸','🌍','🌎','🌏','🌕','🌙','⭐','🌟','☀️','🌤️','⛅','🌧️','🌈','☔'],
            objects: ['💡','🔦','🏮','📔','📕','📖','📗','📘','📙','📚','📓','📒','📃','📜','📄','📰','💰','💴','💵','💶','💷','💸','💳','💎','🔧','🔨','⚒️','🔩','⚙️','🔫','💣','🔪','🗡️','🛡️','🔮','📿','💈','🔭','🔬','💊','💉','🩹'],
            symbols: ['❤️','🧡','💛','💚','💙','💜','🤎','🖤','🤍','💔','💕','💞','💓','💗','💖','💘','💝','💟','☮️','✝️','☪️','☸️','✡️','🔯','🕎','☯️','☦️','♈','♉','♊','♋','♌','♍','♎','♏','♐','♑','♒','♓','⚛️','☢️','☣️','🈶','🈚','🈸','🈺','🉐','㊙️','㊗️']
        };
        let currentCategory = 'smileys';
        
        // Функция обновления счетчика символов для создания поста
        function updateCharCount() {
            const textarea = document.getElementById('post-content');
            const countSpan = document.getElementById('char-count');
            if (textarea && countSpan) {
                const length = textarea.value.length;
                countSpan.textContent = length;
                if (length > 230) {
                    countSpan.style.color = 'var(--danger)';
                } else if (length > 200) {
                    countSpan.style.color = 'var(--warning)';
                } else {
                    countSpan.style.color = 'var(--text-dim)';
                }
            }
        }
        
        // Функция обновления счетчика символов для редактирования
        function updateEditCharCount() {
            const textarea = document.getElementById('edit-content');
            const countSpan = document.getElementById('edit-char-count');
            if (textarea && countSpan) {
                const length = textarea.value.length;
                countSpan.textContent = length;
                if (length > 230) {
                    countSpan.style.color = 'var(--danger)';
                } else if (length > 200) {
                    countSpan.style.color = 'var(--warning)';
                } else {
                    countSpan.style.color = 'var(--text-dim)';
                }
            }
        }
        
        function initEmojiPicker() {
            const emojiBtn = document.getElementById('emoji-btn');
            const editEmojiBtn = document.getElementById('edit-emoji-btn');
            const emojiPicker = document.getElementById('simple-emoji-picker');
            const postContent = document.getElementById('post-content');
            const editContent = document.getElementById('edit-content');
            
            if (!emojiPicker) return;
            
            function loadEmojis(category) {
                const grid = document.getElementById('emoji-grid');
                const emojis = emojisByCategory[category] || emojisByCategory.smileys;
                grid.innerHTML = emojis.map(emoji => `<span class="emoji-item">${emoji}</span>`).join('');
                document.querySelectorAll('.emoji-cat').forEach(btn => {
                    btn.classList.remove('active');
                    if (btn.dataset.cat === category) btn.classList.add('active');
                });
                
                grid.querySelectorAll('.emoji-item').forEach(emoji => {
                    emoji.addEventListener('click', () => {
                        if (document.activeElement === postContent && postContent) {
                            const start = postContent.selectionStart;
                            const end = postContent.selectionEnd;
                            const text = postContent.value;
                            postContent.value = text.substring(0, start) + emoji.textContent + text.substring(end);
                            postContent.selectionStart = postContent.selectionEnd = start + emoji.textContent.length;
                            postContent.focus();
                            updateCharCount();
                        } 
                        else if (document.activeElement === editContent && editContent) {
                            const start = editContent.selectionStart;
                            const end = editContent.selectionEnd;
                            const text = editContent.value;
                            editContent.value = text.substring(0, start) + emoji.textContent + text.substring(end);
                            editContent.selectionStart = editContent.selectionEnd = start + emoji.textContent.length;
                            editContent.focus();
                            updateEditCharCount();
                        }
                        else if (postContent) {
                            postContent.value += emoji.textContent;
                            updateCharCount();
                            postContent.focus();
                        }
                        emojiPicker.style.display = 'none';
                    });
                });
            }
            
            function showPicker(button) {
                const rect = button.getBoundingClientRect();
                const pickerWidth = 400;
                const pickerHeight = 350;
                
                let top = rect.bottom + window.scrollY + 5;
                let left = rect.left + window.scrollX;
                
                if (left + pickerWidth > window.innerWidth) {
                    left = window.innerWidth - pickerWidth - 10;
                }
                if (left < 10) left = 10;
                
                if (top + pickerHeight > window.innerHeight + window.scrollY) {
                    top = rect.top + window.scrollY - pickerHeight - 5;
                }
                if (top < window.scrollY + 10) top = window.scrollY + 10;
                
                emojiPicker.style.top = `${top}px`;
                emojiPicker.style.left = `${left}px`;
                emojiPicker.style.display = 'block';
                loadEmojis(currentCategory);
            }
            
            if (emojiBtn) {
                emojiBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    e.preventDefault();
                    if (emojiPicker.style.display === 'block') {
                        emojiPicker.style.display = 'none';
                    } else {
                        showPicker(emojiBtn);
                    }
                });
            }
            
            if (editEmojiBtn) {
                editEmojiBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    e.preventDefault();
                    if (emojiPicker.style.display === 'block') {
                        emojiPicker.style.display = 'none';
                    } else {
                        showPicker(editEmojiBtn);
                    }
                });
            }
            
            document.querySelectorAll('.emoji-cat').forEach(btn => {
                btn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    currentCategory = btn.dataset.cat;
                    loadEmojis(currentCategory);
                });
            });
            
            document.addEventListener('click', (e) => {
                if (!emojiPicker.contains(e.target) && 
                    e.target !== emojiBtn && 
                    e.target !== editEmojiBtn) {
                    emojiPicker.style.display = 'none';
                }
            });
        }
        
        document.addEventListener('DOMContentLoaded', () => {
            loadFeed();
            loadUserStats();
            loadUnreadCount();
            loadSuggestions();
            loadTrendingTopics();
            initEmojiPicker();
            
            // Счетчик символов для создания поста
            const postContent = document.getElementById('post-content');
            if (postContent) {
                postContent.addEventListener('input', updateCharCount);
                updateCharCount();
            }
            
            // Счетчик символов для редактирования
            const editContent = document.getElementById('edit-content');
            if (editContent) {
                editContent.addEventListener('input', updateEditCharCount);
                updateEditCharCount();
            }
            
            // Отображение имени файла
            const postImageInput = document.getElementById('post-image');
            if (postImageInput) {
                postImageInput.addEventListener('change', function() {
                    const nameEl = document.getElementById('image-name');
                    if (this.files && this.files[0]) {
                        nameEl.textContent = this.files[0].name;
                        nameEl.style.color = 'var(--success)';
                    } else {
                        nameEl.textContent = '';
                    }
                });
            }
            
            // Закрытие меню при клике вне
            document.addEventListener('click', function(e) {
                if (!e.target.closest('.post-menu-dropdown')) {
                    document.querySelectorAll('.post-menu-items').forEach(menu => {
                        menu.style.display = 'none';
                    });
                }
            });
        });
        
        function switchFeedType(type, btn) {
            if (currentFeedType === type || isLoading) return;
            currentFeedType = type;
            currentPage = 1;
            hasMorePosts = true;
            document.querySelectorAll('.feed-tab-btn').forEach(tab => tab.classList.remove('active'));
            btn.classList.add('active');
            document.getElementById('posts-container').innerHTML = `<div class="loading-spinner"><i class="fas fa-circle-notch fa-spin"></i><span>Загрузка...</span></div>`;
            document.getElementById('load-more-container').style.display = 'none';
            loadFeed();
        }
        
        function loadFeed() {
            if (isLoading) return;
            isLoading = true;
            fetch(`api/posts.php?action=feed&type=${currentFeedType}&page=${currentPage}`)
                .then(r => r.json())
                .then(data => {
                    const container = document.getElementById('posts-container');
                    if (currentPage === 1) container.innerHTML = '';
                    if (data.posts && data.posts.length > 0) {
                        let html = container.innerHTML;
                        data.posts.forEach(post => { html += createPostHTML(post); });
                        container.innerHTML = html;
                        hasMorePosts = data.posts.length >= 20;
                        document.getElementById('load-more-container').style.display = hasMorePosts ? 'block' : 'none';
                    } else if (currentPage === 1) {
                        container.innerHTML = currentFeedType === 'following' 
                            ? `<div class="empty-state"><i class="fas fa-user-friends"></i><p>Вы еще ни на кого не подписаны</p><a href="search.php" class="btn-primary">Найти пользователей</a></div>`
                            : `<div class="empty-state"><i class="fas fa-inbox"></i><p>Пока нет ни одного поста</p><button class="btn-primary" onclick="document.getElementById('post-content').focus()">Создать первый пост</button></div>`;
                    }
                    isLoading = false;
                })
                .catch(() => { isLoading = false; });
        }
        
        function loadMorePosts() {
            if (isLoading || !hasMorePosts) return;
            currentPage++;
            loadFeed();
        }
        
        function createPostHTML(post) {
    const currentUserId = getCurrentUserId();
    const isOwner = currentUserId && currentUserId == post.user_id;
    const isEdited = post.is_edited ? `<span class="post-edited-badge" onclick="showEditHistory(${post.id})">(ред.)</span>` : '';
    const repostInfo = post.repost_id ? `<div class="repost-info"><i class="fas fa-retweet"></i> Репост от <a href="profile.php?u=${post.repost_username}">${escapeHtml(post.repost_display_name || post.repost_username)}</a> <span class="repost-original-link">| <a href="#" onclick="goToOriginalPost(${post.repost_id})">Посмотреть оригинал</a></span></div>` : '';
    
    // Для своих постов показываем редактирование и удаление, но не репост
    // Для чужих постов показываем репост и жалобу
    let menuItems = '';
    
    if (isOwner) {
        // Свой пост - только редактирование и удаление (без репоста)
        menuItems = `
            <button onclick="openEditModal(${post.id}, '${escapeHtml(post.content).replace(/'/g, "\\'")}', '${escapeHtml(post.image || '')}')">
                <i class="fas fa-edit"></i> Редактировать
            </button>
            <button onclick="deletePost(${post.id})">
                <i class="fas fa-trash"></i> Удалить
            </button>
        `;
    } else {
        // Чужой пост - репост и жалоба
        menuItems = `
            <button onclick="openRepostModal(${post.id})">
                <i class="fas fa-retweet"></i> Репостнуть
            </button>
            <button onclick="openReportModal(${post.id})">
                <i class="fas fa-flag"></i> Пожаловаться
            </button>
        `;
    }
    
    // Кнопка репоста внизу также должна скрываться для своих постов
    const repostButton = !isOwner ? `
        <button class="post-button" onclick="openRepostModal(${post.id})">
            <i class="fas fa-retweet"></i>
            <span>${post.repost_count || 0}</span>
        </button>
    ` : '';
    
    return `
        <div class="post-card" data-post-id="${post.id}">
            <div class="post-header">
                <img src="${escapeHtml(post.user_avatar || 'assets/images/default-avatar.png')}" class="post-avatar" onclick="window.location.href='profile.php?u=${escapeHtml(post.username)}'">
                <div class="post-meta">
                    <a href="profile.php?u=${escapeHtml(post.username)}" class="post-author">${escapeHtml(post.display_name || post.username)}</a>
                    <span class="post-time">${escapeHtml(post.time_ago)}</span> ${isEdited}
                    ${!isOwner && currentFeedType === 'all' && !post.is_following ? `<button class="btn-follow-small" onclick="toggleFollowFromPost(${post.user_id}, this)"><i class="fas fa-user-plus"></i> Подписаться</button>` : ''}
                </div>
                <div class="post-menu-dropdown">
                    <button class="post-menu-btn" onclick="togglePostMenu(${post.id})"><i class="fas fa-ellipsis-h"></i></button>
                    <div class="post-menu-items" id="post-menu-${post.id}" style="display:none">${menuItems}</div>
                </div>
            </div>
            ${repostInfo}
            <div class="post-content">${formatPostContent(escapeHtml(post.content))}</div>
            ${post.image ? `<div class="post-image"><img src="${escapeHtml(post.image)}" alt=""></div>` : ''}
            <div class="post-actions-row">
                <div class="post-buttons">
                    <button class="post-button like-btn ${post.user_liked ? 'liked' : ''}" onclick="toggleLike(${post.id}, this)">
                        <i class="fas fa-heart"></i>
                        <span class="likes-count">${post.likes_count || 0}</span>
                    </button>
                    <button class="post-button" onclick="showComments(${post.id})">
                        <i class="fas fa-comment"></i>
                        <span class="comments-count">${post.comments_count || 0}</span>
                    </button>
                    ${repostButton}
                </div>
                <div class="post-views">
                    <i class="fas fa-eye"></i>
                    <span>${post.views_count || 0}</span>
                </div>
            </div>
        </div>
    `;
}
        
        function togglePostMenu(postId) {
            document.querySelectorAll('.post-menu-items').forEach(menu => { if (menu.id !== `post-menu-${postId}`) menu.style.display = 'none'; });
            const menu = document.getElementById(`post-menu-${postId}`);
            if (menu) menu.style.display = menu.style.display === 'none' ? 'flex' : 'none';
        }
        
        function goToOriginalPost(originalPostId) {
            const originalPost = document.querySelector(`.post-card[data-post-id="${originalPostId}"]`);
            if (originalPost) {
                originalPost.scrollIntoView({ behavior: 'smooth', block: 'center' });
                originalPost.style.border = '2px solid var(--primary)';
                setTimeout(() => originalPost.style.border = '', 2000);
            } else {
                showNotification('Загрузка...', 'info');
                fetch(`api/posts.php?action=single&id=${originalPostId}`).then(r => r.json()).then(data => {
                    if (data.post) {
                        const container = document.getElementById('posts-container');
                        container.insertAdjacentHTML('afterbegin', createPostHTML(data.post));
                        container.firstElementChild.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                });
            }
        }
        
        function openEditModal(postId, content, imageUrl) {
            currentEditPostId = postId;
            currentEditImageUrl = imageUrl;
            currentEditHasImage = imageUrl && imageUrl !== '';
            currentEditRemoveImageFlag = false;
            currentEditNewImageFile = null;
            
            document.getElementById('edit-content').value = content;
            updateEditCharCount();
            
            document.getElementById('edit-image').value = '';
            document.getElementById('edit-image-preview').style.display = 'none';
            document.getElementById('edit-image-upload-area').classList.remove('has-image');
            document.getElementById('edit-image-remove-check').style.display = 'none';
            
            if (currentEditHasImage) {
                document.getElementById('edit-current-image-container').style.display = 'block';
                document.getElementById('edit-current-image').src = imageUrl;
                document.getElementById('edit-remove-image-btn').innerHTML = '<i class="fas fa-trash-alt"></i> Удалить изображение';
                document.getElementById('edit-remove-image-btn').classList.remove('confirm');
            } else {
                document.getElementById('edit-current-image-container').style.display = 'none';
            }
            
            document.getElementById('edit-modal').style.display = 'flex';
        }
        
        function toggleRemoveImage() {
            const btn = document.getElementById('edit-remove-image-btn');
            const checkDiv = document.getElementById('edit-image-remove-check');
            
            if (!currentEditRemoveImageFlag) {
                btn.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Подтвердите удаление';
                btn.classList.add('confirm');
                checkDiv.style.display = 'block';
                currentEditRemoveImageFlag = true;
            } else {
                btn.innerHTML = '<i class="fas fa-trash-alt"></i> Удалить изображение';
                btn.classList.remove('confirm');
                checkDiv.style.display = 'none';
                currentEditRemoveImageFlag = false;
            }
        }
        
        function cancelNewImage() {
            currentEditNewImageFile = null;
            document.getElementById('edit-image').value = '';
            document.getElementById('edit-image-preview').style.display = 'none';
            document.getElementById('edit-image-upload-area').classList.remove('has-image');
            document.getElementById('edit-image-name').textContent = '';
        }
        
        document.getElementById('edit-image')?.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (!file) return;
            
            if (file.size > 5 * 1024 * 1024) {
                showNotification('Файл слишком большой. Максимум 5MB', 'error');
                this.value = '';
                return;
            }
            
            const allowedTypes = ['image/png', 'image/jpeg', 'image/gif', 'image/webp'];
            if (!allowedTypes.includes(file.type)) {
                showNotification('Неподдерживаемый формат. Используйте PNG, JPG, GIF или WebP', 'error');
                this.value = '';
                return;
            }
            
            currentEditNewImageFile = file;
            document.getElementById('edit-image-name').textContent = file.name;
            
            const reader = new FileReader();
            reader.onload = function(e) {
                const preview = document.getElementById('edit-image-preview-img');
                preview.src = e.target.result;
                document.getElementById('edit-image-preview').style.display = 'block';
                document.getElementById('edit-image-upload-area').classList.add('has-image');
            };
            reader.readAsDataURL(file);
        });
        
        async function saveEdit() {
            const content = document.getElementById('edit-content').value.trim();
            if (!content) {
                showNotification('Текст поста не может быть пустым', 'error');
                return;
            }
            
            const formData = new FormData();
            formData.append('post_id', currentEditPostId);
            formData.append('content', content);
            formData.append('remove_image', currentEditRemoveImageFlag ? '1' : '0');
            
            if (currentEditNewImageFile) {
                formData.append('image', currentEditNewImageFile);
            }
            
            const btn = document.querySelector('#edit-modal .btn-primary');
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Сохранение...';
            
            try {
                const res = await fetch('api/posts.php?action=edit', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();
                
                if (data.success) {
                    closeModal('edit-modal');
                    showNotification('Пост обновлен', 'success');
                    currentPage = 1;
                    hasMorePosts = true;
                    document.getElementById('posts-container').innerHTML = '<div class="loading-spinner"><i class="fas fa-circle-notch fa-spin"></i><span>Загрузка...</span></div>';
                    loadFeed();
                } else {
                    showNotification(data.error || 'Ошибка обновления', 'error');
                }
            } catch (err) {
                showNotification('Ошибка соединения', 'error');
            } finally {
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
        }
        
        async function showEditHistory(postId) {
            const modal = document.getElementById('history-modal');
            const content = document.getElementById('history-content');
            modal.style.display = 'flex';
            content.innerHTML = '<div class="loading-spinner"><i class="fas fa-circle-notch fa-spin"></i> Загрузка...</div>';
            try {
                const res = await fetch(`api/posts.php?action=edit_history&post_id=${postId}`);
                const data = await res.json();
                if (data.history && data.history.length > 0) {
                    content.innerHTML = data.history.map(item => `<div class="history-item"><div class="history-header"><strong>${escapeHtml(item.display_name)}</strong><span class="history-time">${item.time_ago}</span></div><div class="history-old"><strong>Было:</strong><p>${escapeHtml(item.old_content)}</p></div><div class="history-new"><strong>Стало:</strong><p>${escapeHtml(item.new_content)}</p></div></div>`).join('');
                } else content.innerHTML = '<p class="text-muted" style="text-align:center;padding:20px;">Нет истории правок</p>';
            } catch (err) { content.innerHTML = '<p class="text-muted">Ошибка загрузки</p>'; }
        }
        
function openRepostModal(postId) {
    if (!isLoggedIn()) {
        window.location.href = 'login.php';
        return;
    }
    
    // Показываем загрузку
    const previewDiv = document.getElementById('repost-preview');
    const originalAuthorSpan = document.getElementById('repost-original-author');
    const originalContentDiv = document.getElementById('repost-original-content');
    
    if (previewDiv) {
        originalAuthorSpan.textContent = 'Загрузка...';
        originalContentDiv.innerHTML = '<div class="loading-spinner-small"><i class="fas fa-circle-notch fa-spin"></i> Загрузка поста...</div>';
        previewDiv.style.display = 'block';
    }
    
    // Получаем данные поста
    fetch(`api/posts.php?action=single&id=${postId}`)
        .then(r => r.json())
        .then(data => {
            if (data.post) {
                if (data.post.user_id == getCurrentUserId()) {
                    showNotification('Нельзя сделать репост своего поста', 'error');
                    return;
                }
                currentRepostId = postId;
                
                // Обновляем превью
                if (originalAuthorSpan) {
                    originalAuthorSpan.innerHTML = `<a href="profile.php?u=${escapeHtml(data.post.username)}" target="_blank">${escapeHtml(data.post.display_name || data.post.username)}</a>`;
                }
                if (originalContentDiv) {
                    originalContentDiv.innerHTML = `<p>${escapeHtml(data.post.content.substring(0, 150))}${data.post.content.length > 150 ? '...' : ''}</p>`;
                    if (data.post.image) {
                        originalContentDiv.innerHTML += `<div class="repost-image-preview"><img src="${escapeHtml(data.post.image)}" alt=""></div>`;
                    }
                }
                
                document.getElementById('repost-content').value = '';
                updateRepostCharCount();
                document.getElementById('repost-modal').style.display = 'flex';
            } else {
                showNotification('Пост не найден', 'error');
            }
        })
        .catch(() => {
            showNotification('Ошибка загрузки поста', 'error');
        });
}
        
async function submitRepost() {
    const content = document.getElementById('repost-content').value.trim();
    
    const formData = new FormData();
    formData.append('post_id', currentRepostId);
    formData.append('content', content);
    
    const btn = document.querySelector('#repost-modal .btn-primary');
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Отправка...';
    
    try {
        const res = await fetch('api/posts.php?action=repost', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        
        if (data.success) {
            closeModal('repost-modal');
            showNotification('Репост сделан!', 'success');
            currentPage = 1;
            hasMorePosts = true;
            document.getElementById('posts-container').innerHTML = '<div class="loading-spinner"><i class="fas fa-circle-notch fa-spin"></i><span>Загрузка...</span></div>';
            loadFeed();
        } else {
            showNotification(data.error || 'Ошибка репоста', 'error');
        }
    } catch (err) {
        showNotification('Ошибка соединения', 'error');
    } finally {
        btn.disabled = false;
        btn.innerHTML = originalText;
    }
}
        
        function openReportModal(postId) {
            if (!isLoggedIn()) { window.location.href = 'login.php'; return; }
            currentReportPostId = postId;
            document.getElementById('report-comment').value = '';
            document.querySelectorAll('input[name="report_reason"]').forEach(r => r.checked = false);
            document.getElementById('report-modal').style.display = 'flex';
        }
        
        function submitReport() {
            const selectedReason = document.querySelector('input[name="report_reason"]:checked');
            const comment = document.getElementById('report-comment').value.trim();
            if (!selectedReason) { showNotification('Выберите причину жалобы', 'error'); return; }
            const submitBtn = document.querySelector('#report-modal .btn-primary');
            const originalText = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Отправка...';
            fetch('api/posts.php?action=report', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ post_id: currentReportPostId, reason: selectedReason.value, comment: comment })
            }).then(r => r.json()).then(data => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
                if (data.success) {
                    closeModal('report-modal');
                    showNotification('Жалоба отправлена', 'success');
                } else showNotification(data.error || 'Ошибка', 'error');
            }).catch(() => { submitBtn.disabled = false; submitBtn.innerHTML = originalText; showNotification('Ошибка соединения', 'error'); });
        }
        
function updateRepostCharCount() {
    const textarea = document.getElementById('repost-content');
    const countSpan = document.getElementById('repost-char-count');
    if (textarea && countSpan) {
        const length = textarea.value.length;
        countSpan.textContent = length;
        if (length > 230) {
            countSpan.style.color = 'var(--danger)';
        } else if (length > 200) {
            countSpan.style.color = 'var(--warning)';
        } else {
            countSpan.style.color = 'var(--text-dim)';
        }
    }
}

document.getElementById('repost-content')?.addEventListener('input', updateRepostCharCount);

        function toggleLike(postId, btn) {
            if (!isLoggedIn()) { window.location.href = 'login.php'; return; }
            fetch('api/posts.php?action=like', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ post_id: postId })
            }).then(r => r.json()).then(data => {
                if (data.success) {
                    const countSpan = btn.querySelector('.likes-count');
                    let currentCount = parseInt(countSpan.textContent);
                    if (data.liked) { btn.classList.add('liked'); countSpan.textContent = currentCount + 1; }
                    else { btn.classList.remove('liked'); countSpan.textContent = currentCount - 1; }
                }
            });
        }
        
        function showComments(postId) {
            currentPostId = postId;
            const modal = document.getElementById('comment-modal');
            const commentsList = document.getElementById('comments-list');
            commentsList.innerHTML = '<div class="loading-spinner"><i class="fas fa-circle-notch fa-spin"></i> Загрузка...</div>';
            modal.style.display = 'flex';
            fetch(`api/posts.php?action=comments&post_id=${postId}`).then(r => r.json()).then(data => {
                if (data.comments && data.comments.length > 0) {
                    commentsList.innerHTML = data.comments.map(comment => `
                        <div class="comment-item">
                            <img src="${comment.avatar || 'assets/images/default-avatar.png'}" class="comment-avatar">
                            <div class="comment-content">
                                <div class="comment-header">
                                    <a href="profile.php?u=${comment.username}" class="comment-author">${escapeHtml(comment.display_name || comment.username)}</a>
                                    <span class="comment-time">${comment.time_ago}</span>
                                    ${comment.can_delete ? `<button class="comment-delete" onclick="deleteComment(${comment.id}, ${postId})"><i class="fas fa-trash"></i></button>` : ''}
                                </div>
                                <p class="comment-text">${escapeHtml(comment.content)}</p>
                            </div>
                        </div>
                    `).join('');
                } else commentsList.innerHTML = '<div class="empty-state"><i class="fas fa-comment-slash"></i><p>Нет комментариев</p></div>';
            });
        }
        
        function submitComment() {
            const content = document.getElementById('comment-content').value.trim();
            if (!content) { showNotification('Напишите комментарий', 'error'); return; }
            fetch('api/posts.php?action=add_comment', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ post_id: currentPostId, content: content })
            }).then(r => r.json()).then(data => {
                if (data.success) {
                    document.getElementById('comment-content').value = '';
                    showComments(currentPostId);
                    const postCard = document.querySelector(`[data-post-id="${currentPostId}"]`);
                    if (postCard) {
                        const commentsSpan = postCard.querySelector('.comments-count');
                        if (commentsSpan) commentsSpan.textContent = parseInt(commentsSpan.textContent) + 1;
                    }
                }
            });
        }
        
        function deleteComment(commentId, postId) {
            if (!confirm('Удалить комментарий?')) return;
            fetch('api/posts.php?action=delete_comment', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ comment_id: commentId })
            }).then(() => showComments(postId));
        }
        
        function toggleFollowFromPost(userId, btn) {
            if (!isLoggedIn()) { window.location.href = 'login.php'; return; }
            const originalHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i>';
            fetch('api/follows.php?action=toggle', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ user_id: userId })
            }).then(r => r.json()).then(data => {
                if (data.success) {
                    btn.innerHTML = '<i class="fas fa-user-check"></i> Подписан';
                    btn.classList.add('following');
                    btn.disabled = false;
                    if (currentFeedType === 'following') { currentPage = 1; hasMorePosts = true; document.getElementById('posts-container').innerHTML = '<div class="loading-spinner"><i class="fas fa-circle-notch fa-spin"></i><span>Загрузка...</span></div>'; loadFeed(); }
                    loadUserStats(); loadSuggestions();
                } else { btn.innerHTML = originalHtml; btn.disabled = false; }
            });
        }
        
        function loadSuggestions() {
            fetch('api/follows.php?action=suggestions').then(r => r.json()).then(data => {
                const container = document.getElementById('suggestions-list');
                if (data.users && data.users.length > 0) {
                    container.innerHTML = data.users.map(user => `
                        <div class="suggestion-item">
                            <img src="${user.avatar || 'assets/images/default-avatar.png'}" class="suggestion-avatar">
                            <div class="suggestion-info">
                                <a href="profile.php?u=${user.username}" class="suggestion-name">${escapeHtml(user.display_name || user.username)}</a>
                                <span class="suggestion-username">@${escapeHtml(user.username)}</span>
                            </div>
                            <button class="btn-follow-small" onclick="toggleFollowFromSuggestions(${user.id}, this)"><i class="fas fa-user-plus"></i></button>
                        </div>
                    `).join('');
                } else container.innerHTML = '<p class="text-muted" style="text-align:center;padding:20px;">Нет рекомендаций</p>';
            });
        }
        
        function toggleFollowFromSuggestions(userId, btn) {
            fetch('api/follows.php?action=toggle', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ user_id: userId })
            }).then(r => r.json()).then(data => {
                if (data.success) {
                    btn.innerHTML = '<i class="fas fa-check"></i>';
                    btn.classList.add('following');
                    setTimeout(() => { const item = btn.closest('.suggestion-item'); if (item) item.remove(); loadSuggestions(); }, 300);
                    loadUserStats();
                }
            });
        }
        
        function loadTrendingTopics() {
            fetch('api/posts.php?action=trending').then(r => r.json()).then(data => {
                if (data.topics && data.topics.length > 0) {
                    document.getElementById('trending-topics').innerHTML = data.topics.map(topic => `<div class="trend-item"><span class="trend-tag">#${escapeHtml(topic.hashtag)}</span><span class="trend-count">${topic.count} постов</span></div>`).join('');
                }
            });
        }
        
        function formatPostContent(content) {
            content = content.replace(/(https?:\/\/[^\s]+)/g, '<a href="$1" target="_blank" rel="noopener noreferrer">$1</a>');
            content = content.replace(/@([a-zA-Z0-9_]+)/g, '<a href="profile.php?u=$1">@$1</a>');
            content = content.replace(/#([a-zA-Z0-9_\u0400-\u04FF]+)/g, '<a href="search.php?q=%23$1">#$1</a>');
            content = content.replace(/\n/g, '<br>');
            return content;
        }
        
        function createPost() {
            const contentInput = document.getElementById('post-content');
            const imageInput = document.getElementById('post-image');
            const content = contentInput.value.trim();
            
            if (!content && (!imageInput.files || !imageInput.files[0])) {
                showNotification('Напишите что-нибудь или добавьте изображение', 'error');
                return;
            }
            
            const formData = new FormData();
            formData.append('content', content);
            if (imageInput.files && imageInput.files[0]) {
                formData.append('image', imageInput.files[0]);
            }
            
            const btn = document.querySelector('.btn-post');
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i>';
            
            fetch('api/posts.php?action=create', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = originalText;
                
                if (data.success) {
                    contentInput.value = '';
                    imageInput.value = '';
                    document.getElementById('image-name').textContent = '';
                    updateCharCount();
                    currentPage = 1;
                    hasMorePosts = true;
                    document.getElementById('posts-container').innerHTML = '<div class="loading-spinner"><i class="fas fa-circle-notch fa-spin"></i><span>Загрузка...</span></div>';
                    loadFeed();
                    showNotification('Пост опубликован!', 'success');
                } else {
                    showNotification(data.error || 'Ошибка публикации', 'error');
                }
            })
            .catch((error) => {
                console.error('Error:', error);
                btn.disabled = false;
                btn.innerHTML = originalText;
                showNotification('Ошибка соединения', 'error');
            });
        }
        
        function deletePost(postId) {
            if (!confirm('Удалить этот пост?')) return;
            fetch('api/posts.php?action=delete', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ post_id: postId })
            }).then(r => r.json()).then(data => {
                if (data.success) {
                    const post = document.querySelector(`[data-post-id="${postId}"]`);
                    if (post) { post.style.opacity = '0'; post.style.transform = 'translateY(-10px)'; setTimeout(() => post.remove(), 300); }
                    showNotification('Пост удален', 'success');
                }
            });
        }
        
        function loadUserStats() {
            if (!isLoggedIn()) return;
            fetch('api/auth.php?action=me').then(r => r.json()).then(data => {
                if (data.user) {
                    document.getElementById('sidebar-following').textContent = data.user.following_count || 0;
                    document.getElementById('sidebar-followers').textContent = data.user.followers_count || 0;
                }
            });
        }
        
        function loadUnreadCount() {
            if (!isLoggedIn()) return;
            fetch('api/messages.php?action=unread_count').then(r => r.json()).then(data => {
                const badge = document.getElementById('nav-msg-badge');
                if (badge) { badge.style.display = data.count > 0 ? 'inline' : 'none'; if (data.count > 0) badge.textContent = data.count; }
            });
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        window.addEventListener('scroll', function() {
            if (window.innerHeight + window.scrollY > document.body.offsetHeight - 500 && !isLoading && hasMorePosts) loadMorePosts();
        });
        
        function showNotification(message, type) {
            let container = document.getElementById('notification-container');
            if (!container) {
                container = document.createElement('div');
                container.id = 'notification-container';
                container.style.cssText = `position:fixed;top:80px;right:20px;z-index:9999;display:flex;flex-direction:column;gap:8px;`;
                document.body.appendChild(container);
            }
            const notif = document.createElement('div');
            const colors = { success: 'rgba(34,197,94,0.9)', error: 'rgba(239,68,68,0.9)', info: 'rgba(99,102,241,0.9)' };
            notif.style.cssText = `padding:12px 20px;background:${colors[type] || colors.info};color:white;border-radius:8px;font-size:14px;font-weight:500;animation:slideIn 0.3s ease;`;
            notif.textContent = message;
            container.appendChild(notif);
            setTimeout(() => { notif.style.opacity = '0'; setTimeout(() => notif.remove(), 300); }, 3000);
        }
        
        function escapeHtml(text) { if (!text) return ''; const div = document.createElement('div'); div.textContent = text; return div.innerHTML; }
        function isLoggedIn() { return !!localStorage.getItem('shnepe_user'); }
        function getCurrentUserId() { const user = localStorage.getItem('shnepe_user'); return user ? JSON.parse(user).id : null; }
    </script>
</body>
</html>