<?php
// Теперь пользователь всегда авторизован на этой странице
$currentUser = getCurrentUser();
$unreadMessages = getUnreadMessagesCount($currentUser['id']);
?>
<header class="main-header">
    <div class="header-container">
        <a href="index.php" class="logo">
            <i class="fas fa-moon"></i>
            <span>shnepe</span>
        </a>
        
        <div class="header-search">
            <i class="fas fa-search"></i>
            <input type="text" placeholder="Поиск пользователей..." id="header-search-input" onkeypress="if(event.key==='Enter') searchFromHeader()">
        </div>
        
        <nav class="header-nav">
            <a href="index.php" class="nav-link" title="Лента">
                <i class="fas fa-home"></i>
            </a>
            <a href="messages.php" class="nav-link" title="Сообщения">
                <i class="fas fa-envelope"></i>
                <?php if ($unreadMessages > 0): ?>
                <span class="nav-badge"><?php echo $unreadMessages; ?></span>
                <?php endif; ?>
            </a>
            <a href="search.php" class="nav-link" title="Поиск">
                <i class="fas fa-search"></i>
            </a>
            <div class="user-menu">
                <button class="user-menu-btn" onclick="toggleUserMenu()">
                    <img src="<?php echo htmlspecialchars($currentUser['avatar'] ?? 'assets/images/default-avatar.png'); ?>" alt="avatar">
                    <span><?php echo htmlspecialchars($currentUser['display_name'] ?? $currentUser['username']); ?></span>
                    <i class="fas fa-chevron-down"></i>
                </button>
                <div class="user-menu-dropdown" id="user-menu-dropdown">
                    <a href="profile.php">
                        <i class="fas fa-user"></i> Мой профиль
                    </a>
                    <a href="settings.php">
                        <i class="fas fa-cog"></i> Настройки
                    </a>
                    <?php if (isAdmin()): ?>
                    <a href="admin/index.php">
                        <i class="fas fa-shield-alt"></i> Админ панель
                    </a>
                    <?php endif; ?>
                    <hr>
                    <a href="#" onclick="logout(); return false;">
                        <i class="fas fa-sign-out-alt"></i> Выйти
                    </a>
                </div>
            </div>
        </nav>
    </div>
</header>