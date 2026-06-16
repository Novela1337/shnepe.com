<?php require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth_check.php';
if (!isLoggedIn()) { header('Location: login.php'); exit; }
$chatUserId = (int) ($_GET['user'] ?? 0);
$chatUser = $chatUserId ? getUserById($chatUserId) : null;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Сообщения — shnepe</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
    <?php include __DIR__ . '/includes/header.php'; ?>
    
    <main class="main-container">
        <div class="messages-layout">
            <!-- Conversations List -->
            <aside class="conversations-sidebar">
                <div class="conversations-header">
                    <h2><i class="fas fa-envelope"></i> Сообщения</h2>
                </div>
                <div id="conversations-list" class="conversations-list">
                    <div class="loading-spinner">
                        <i class="fas fa-circle-notch fa-spin"></i>
                    </div>
                </div>
            </aside>
            
            <!-- Chat Area -->
            <section class="chat-area" id="chat-area">
                <?php if ($chatUser): ?>
                <div class="chat-header">
                    <img src="<?php echo htmlspecialchars($chatUser['avatar'] ?? 'assets/images/default-avatar.png'); ?>" alt="">
                    <div class="chat-header-info">
                        <a href="profile.php?u=<?php echo $chatUser['username']; ?>">
                            <?php echo htmlspecialchars($chatUser['display_name'] ?? $chatUser['username']); ?>
                        </a>
                        <span>@<?php echo htmlspecialchars($chatUser['username']); ?></span>
                    </div>
                </div>
                <div class="chat-messages" id="chat-messages"></div>
                <div class="chat-input-area">
                    <textarea id="message-input" placeholder="Напишите сообщение..." 
                              onkeypress="if(event.key==='Enter'&&!event.shiftKey){event.preventDefault();sendMessage();}"></textarea>
                    <button onclick="sendMessage()" id="send-btn">
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </div>
                <?php else: ?>
                <div class="chat-empty">
                    <i class="fas fa-comments"></i>
                    <h3>Выберите диалог</h3>
                    <p>Начните переписку с другим пользователем</p>
                </div>
                <?php endif; ?>
            </section>
        </div>
    </main>
    
    <script src="assets/js/app.js"></script>
    <script>
        let currentChatUserId = <?php echo $chatUserId; ?>;
        let chatPollInterval = null;
        
        document.addEventListener('DOMContentLoaded', () => {
            loadConversations();
            if (currentChatUserId) {
                loadChat(currentChatUserId);
            }
        });
        
        function loadConversations() {
            fetch('api/messages.php?action=conversations')
                .then(r => r.json())
                .then(data => {
                    const list = document.getElementById('conversations-list');
                    if (data.conversations && data.conversations.length > 0) {
                        list.innerHTML = data.conversations.map(conv => `
                            <div class="conversation-item ${conv.unread_count > 0 ? 'unread' : ''} ${conv.id == currentChatUserId ? 'active' : ''}" 
                                 onclick="openChat(${conv.id})">
                                <img src="${conv.avatar || 'assets/images/default-avatar.png'}" alt="" class="conv-avatar">
                                <div class="conv-info">
                                    <span class="conv-name">${escapeHtml(conv.display_name || conv.username)}</span>
                                    <span class="conv-preview">${conv.last_message ? escapeHtml(conv.last_message.substring(0, 50)) : ''}</span>
                                </div>
                                <div class="conv-meta">
                                    <span class="conv-time">${conv.time_ago}</span>
                                    ${conv.unread_count > 0 ? `<span class="conv-badge">${conv.unread_count}</span>` : ''}
                                </div>
                            </div>
                        `).join('');
                    } else {
                        list.innerHTML = `
                            <div class="empty-conversations">
                                <i class="fas fa-inbox"></i>
                                <p>Нет сообщений</p>
                                <a href="search.php" class="btn-sm">Найти пользователей</a>
                            </div>
                        `;
                    }
                });
        }
        
        function openChat(userId) {
            currentChatUserId = userId;
            window.location.href = `messages.php?user=${userId}`;
        }
        
        function loadChat(userId) {
            fetch(`api/messages.php?action=chat&user_id=${userId}`)
                .then(r => r.json())
                .then(data => {
                    if (data.messages) {
                        renderMessages(data.messages);
                        // Poll for new messages
                        if (chatPollInterval) clearInterval(chatPollInterval);
                        chatPollInterval = setInterval(() => pollMessages(userId), 5000);
                    }
                });
        }
        
        function renderMessages(messages) {
            const container = document.getElementById('chat-messages');
            if (!container) return;
            
            const currentUserId = getCurrentUserId();
            container.innerHTML = messages.map(msg => `
                <div class="message ${msg.sender_id == currentUserId ? 'message-own' : 'message-other'}">
                    ${msg.sender_id != currentUserId ? `
                    <img src="${msg.sender_avatar || 'assets/images/default-avatar.png'}" alt="" class="message-avatar">
                    ` : ''}
                    <div class="message-bubble">
                        <p>${escapeHtml(msg.content)}</p>
                        <span class="message-time">${msg.time_ago}</span>
                    </div>
                </div>
            `).join('');
            
            container.scrollTop = container.scrollHeight;
        }
        
        function pollMessages(userId) {
            if (!currentChatUserId || currentChatUserId != userId) return;
            fetch(`api/messages.php?action=chat&user_id=${userId}`)
                .then(r => r.json())
                .then(data => {
                    if (data.messages) renderMessages(data.messages);
                });
        }
        
        function sendMessage() {
            const input = document.getElementById('message-input');
            const content = input.value.trim();
            if (!content || !currentChatUserId) return;
            
            const btn = document.getElementById('send-btn');
            btn.disabled = true;
            
            fetch('api/messages.php?action=send', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({receiver_id: currentChatUserId, content: content})
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    input.value = '';
                    pollMessages(currentChatUserId);
                    loadConversations();
                }
                btn.disabled = false;
            })
            .catch(() => { btn.disabled = false; });
        }
        
        // Cleanup on page unload
        window.addEventListener('beforeunload', () => {
            if (chatPollInterval) clearInterval(chatPollInterval);
        });
    </script>
</body>
</html>
