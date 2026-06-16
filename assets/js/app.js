/* ============================================
   shnepe — Social Network JavaScript
   ============================================ */

// Utility: Escape HTML to prevent XSS
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Utility: Check if user is logged in
function isLoggedIn() {
    return !!localStorage.getItem('shnepe_user');
}

// Utility: Get current user ID
function getCurrentUserId() {
    const user = localStorage.getItem('shnepe_user');
    return user ? JSON.parse(user).id : null;
}

// Toggle user menu dropdown
function toggleUserMenu() {
    const dropdown = document.getElementById('user-menu-dropdown');
    if (dropdown) {
        dropdown.classList.toggle('show');
    }
}

// Close dropdown when clicking outside
document.addEventListener('click', function(e) {
    const menu = document.querySelector('.user-menu');
    if (menu && !menu.contains(e.target)) {
        const dropdown = document.getElementById('user-menu-dropdown');
        if (dropdown) dropdown.classList.remove('show');
    }
});

// Toggle password visibility
function togglePassword(inputId, btn) {
    const input = document.getElementById(inputId);
    const icon = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

// Logout
function logout() {
    fetch('api/auth.php?action=logout', { method: 'POST' })
        .then(() => {
            localStorage.removeItem('shnepe_user');
            window.location.href = 'index.php';
        })
        .catch(() => {
            localStorage.removeItem('shnepe_user');
            window.location.href = 'index.php';
        });
}

// Search from header
function searchFromHeader() {
    const query = document.getElementById('header-search-input').value.trim();
    if (query) {
        window.location.href = 'search.php?q=' + encodeURIComponent(query);
    }
}

// ============================================
// FEED FUNCTIONS
// ============================================

let postsPage = 1;
let isLoadingPosts = false;

function loadFeed() {
    const container = document.getElementById('posts-container');
    if (!container || isLoadingPosts) return;
    
    isLoadingPosts = true;
    
    fetch(`api/posts.php?action=feed&page=${postsPage}`)
        .then(r => r.json())
        .then(data => {
            if (postsPage === 1) {
                container.innerHTML = '';
            }
            
            if (data.posts && data.posts.length > 0) {
                data.posts.forEach(post => {
                    container.innerHTML += renderPost(post);
                });
            } else if (postsPage === 1) {
                container.innerHTML = `
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>Лента пуста. Подпишитесь на пользователей или создайте первый пост!</p>
                    </div>
                `;
            }
            isLoadingPosts = false;
        })
        .catch(() => {
            if (postsPage === 1) {
                container.innerHTML = `
                    <div class="empty-state">
                        <i class="fas fa-exclamation-triangle"></i>
                        <p>Ошибка загрузки ленты</p>
                    </div>
                `;
            }
            isLoadingPosts = false;
        });
}

function renderPost(post) {
    const currentUserId = getCurrentUserId();
    const isOwner = currentUserId && currentUserId == post.user_id;
    
    return `
        <div class="post-card" data-post-id="${post.id}">
            <div class="post-header">
                <img src="${escapeHtml(post.user_avatar || 'assets/images/default-avatar.png')}" 
                     alt="" class="post-avatar" onclick="window.location.href='profile.php?u=${escapeHtml(post.username)}'">
                <div class="post-meta">
                    <a href="profile.php?u=${escapeHtml(post.username)}" class="post-author">${escapeHtml(post.display_name || post.username)}</a>
                    <span class="post-time">${escapeHtml(post.time_ago)}</span>
                </div>
                ${isOwner ? `
                <button class="post-menu" onclick="deletePost(${post.id})" title="Удалить">
                    <i class="fas fa-trash"></i>
                </button>
                ` : ''}
            </div>
            <div class="post-content">${formatPostContent(escapeHtml(post.content))}</div>
            ${post.image ? `
            <div class="post-image">
                <img src="${escapeHtml(post.image)}" alt="" loading="lazy">
            </div>
            ` : ''}
            <div class="post-actions">
                <button class="post-action ${post.user_liked ? 'liked' : ''}" onclick="toggleLike(${post.id}, this)">
                    <i class="fas ${post.user_liked ? 'fa-heart' : 'fa-heart'}"></i>
                    <span class="likes-count">${post.likes_count}</span>
                </button>
                <a href="profile.php?u=${escapeHtml(post.username)}" class="post-action">
                    <i class="fas fa-user"></i>
                    <span>Профиль</span>
                </a>
            </div>
        </div>
    `;
}

function formatPostContent(content) {
    // Convert URLs to links
    content = content.replace(/(https?:\/\/[^\s]+)/g, '<a href="$1" target="_blank" rel="noopener">$1</a>');
    // Convert @mentions
    content = content.replace(/@([a-zA-Z0-9_]+)/g, '<a href="profile.php?u=$1">@$1</a>');
    // Convert #hashtags
    content = content.replace(/#([a-zA-Z0-9_]+)/g, '<a href="search.php?q=%23$1">#$1</a>');
    // Convert newlines
    content = content.replace(/\n/g, '<br>');
    return content;
}

function createPost() {
    const contentInput = document.getElementById('post-content');
    const imageInput = document.getElementById('post-image');
    const content = contentInput.value.trim();
    
    if (!content && (!imageInput.files || !imageInput.files[0])) {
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
    .then(r => r.json())
    .then(data => {
        btn.disabled = false;
        btn.innerHTML = originalText;
        
        if (data.success) {
            contentInput.value = '';
            imageInput.value = '';
            document.getElementById('image-name').textContent = '';
            
            const container = document.getElementById('posts-container');
            const emptyState = container.querySelector('.empty-state');
            if (emptyState) emptyState.remove();
            
            container.insertAdjacentHTML('afterbegin', renderPost(data.post));
        }
    })
    .catch(() => {
        btn.disabled = false;
        btn.innerHTML = originalText;
    });
}

function toggleLike(postId, btn) {
    if (!isLoggedIn()) {
        window.location.href = 'login.php';
        return;
    }
    
    fetch('api/posts.php?action=like', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({post_id: postId})
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            const icon = btn.querySelector('i');
            const count = btn.querySelector('.likes-count');
            
            if (data.liked) {
                btn.classList.add('liked');
                icon.classList.remove('fa-heart-o');
                icon.classList.add('fa-heart');
            } else {
                btn.classList.remove('liked');
            }
            
            // Update count
            fetch(`api/posts.php?action=single&id=${postId}`)
                .then(r => r.json())
                .then(d => {
                    if (d.post) count.textContent = d.post.likes_count;
                });
        }
    });
}

function deletePost(postId) {
    if (!confirm('Удалить этот пост?')) return;
    
    fetch('api/posts.php?action=delete', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({post_id: postId})
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            const post = document.querySelector(`[data-post-id="${postId}"]`);
            if (post) {
                post.style.opacity = '0';
                post.style.transform = 'translateY(-10px)';
                setTimeout(() => post.remove(), 300);
            }
        }
    });
}

// Image preview for post creation
document.addEventListener('DOMContentLoaded', () => {
    const imageInput = document.getElementById('post-image');
    if (imageInput) {
        imageInput.addEventListener('change', function() {
            const nameEl = document.getElementById('image-name');
            if (this.files && this.files[0]) {
                nameEl.textContent = this.files[0].name;
            } else {
                nameEl.textContent = '';
            }
        });
    }
});

// ============================================
// FOLLOW FUNCTIONS
// ============================================

function toggleFollow(userId) {
    if (!isLoggedIn()) {
        window.location.href = 'login.php';
        return Promise.resolve();
    }
    
    return fetch('api/follows.php?action=toggle', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({user_id: userId})
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            // Update button
            const btn = document.getElementById('follow-btn');
            if (btn) {
                if (data.following) {
                    btn.classList.add('following');
                    btn.innerHTML = '<i class="fas fa-user-check"></i> <span>Подписан</span>';
                } else {
                    btn.classList.remove('following');
                    btn.innerHTML = '<i class="fas fa-user-plus"></i> <span>Подписаться</span>';
                }
            }
            
            // Update counters
            const followersEl = document.getElementById('followers-count');
            if (followersEl) followersEl.textContent = data.followers_count;
            
            // Update sidebar if present
            loadUserStats();
        }
        return data;
    });
}

function loadUserStats() {
    if (!isLoggedIn()) return;
    
    fetch('api/auth.php?action=me')
        .then(r => r.json())
        .then(data => {
            if (data.user) {
                const followingEl = document.getElementById('sidebar-following');
                const followersEl = document.getElementById('sidebar-followers');
                if (followingEl) followingEl.textContent = data.user.following_count || 0;
                if (followersEl) followersEl.textContent = data.user.followers_count || 0;
            }
        });
}

// ============================================
// MESSAGES FUNCTIONS
// ============================================

function loadUnreadCount() {
    if (!isLoggedIn()) return;
    
    fetch('api/messages.php?action=unread_count')
        .then(r => r.json())
        .then(data => {
            const badge = document.getElementById('nav-msg-badge');
            if (badge) {
                if (data.count > 0) {
                    badge.textContent = data.count;
                    badge.style.display = 'inline';
                } else {
                    badge.style.display = 'none';
                }
            }
        });
}

// ============================================
// MODAL FUNCTIONS
// ============================================

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) modal.style.display = 'none';
}

// Close modal on backdrop click
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal')) {
        e.target.style.display = 'none';
    }
});

// ============================================
// NOTIFICATIONS
// ============================================

function showNotification(message, type = 'info') {
    let container = document.getElementById('notification-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'notification-container';
        container.style.cssText = `
            position: fixed;
            top: 80px;
            right: 20px;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            gap: 8px;
        `;
        document.body.appendChild(container);
    }
    
    const notif = document.createElement('div');
    const colors = {
        success: 'rgba(34,197,94,0.9)',
        error: 'rgba(239,68,68,0.9)',
        info: 'rgba(99,102,241,0.9)'
    };
    
    notif.style.cssText = `
        padding: 12px 20px;
        background: ${colors[type] || colors.info};
        color: white;
        border-radius: 8px;
        font-size: 14px;
        font-weight: 500;
        animation: slideIn 0.3s ease;
        backdrop-filter: blur(10px);
    `;
    notif.textContent = message;
    
    container.appendChild(notif);
    
    setTimeout(() => {
        notif.style.opacity = '0';
        notif.style.transform = 'translateX(100%)';
        setTimeout(() => notif.remove(), 300);
    }, 3000);
}

// Add slide-in animation
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from { opacity: 0; transform: translateX(100%); }
        to { opacity: 1; transform: translateX(0); }
    }
`;
document.head.appendChild(style);
// Create post function override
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
    .then(r => r.json())
    .then(data => {
        btn.disabled = false;
        btn.innerHTML = originalText;
        
        if (data.success) {
            contentInput.value = '';
            imageInput.value = '';
            document.getElementById('image-name').textContent = '';
            
            // Reload feed to show new post
            if (typeof currentFeedType !== 'undefined') {
                currentPage = 1;
                hasMorePosts = true;
                document.getElementById('posts-container').innerHTML = `
                    <div class="loading-spinner">
                        <i class="fas fa-circle-notch fa-spin"></i>
                        <span>Загрузка...</span>
                    </div>
                `;
                loadFeed();
            } else {
                location.reload();
            }
            
            showNotification('Пост опубликован!', 'success');
        } else {
            showNotification(data.error || 'Ошибка публикации', 'error');
        }
    })
    .catch(() => {
        btn.disabled = false;
        btn.innerHTML = originalText;
        showNotification('Ошибка соединения', 'error');
    });
}