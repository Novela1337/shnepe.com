<?php 
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth_check.php';

if (!isLoggedIn()) { 
    header('Location: login.php'); 
    exit; 
}

$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Настройки — shnepe</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
    <?php include __DIR__ . '/includes/header.php'; ?>
    
    <main class="main-container">
        <div class="settings-layout">
            <aside class="settings-sidebar">
                <h3><i class="fas fa-cog"></i> Настройки</h3>
                <nav class="settings-nav">
                    <a href="#profile" class="settings-nav-item active" onclick="showSettingsTab('profile', this)">
                        <i class="fas fa-user"></i> Профиль
                    </a>
                    <a href="#privacy" class="settings-nav-item" onclick="showSettingsTab('privacy', this)">
                        <i class="fas fa-lock"></i> Приватность
                    </a>
                    <a href="#notifications" class="settings-nav-item" onclick="showSettingsTab('notifications', this)">
                        <i class="fas fa-bell"></i> Уведомления
                    </a>
                    <a href="#security" class="settings-nav-item" onclick="showSettingsTab('security', this)">
                        <i class="fas fa-shield-alt"></i> Безопасность
                    </a>
                    <a href="#sessions" class="settings-nav-item" onclick="showSettingsTab('sessions', this)">
                        <i class="fas fa-laptop"></i> Сеансы
                    </a>
                    <a href="#data" class="settings-nav-item" onclick="showSettingsTab('data', this)">
                        <i class="fas fa-database"></i> Данные
                    </a>
                    <a href="#danger" class="settings-nav-item" onclick="showSettingsTab('danger', this)">
                        <i class="fas fa-exclamation-triangle"></i> Опасная зона
                    </a>
                </nav>
            </aside>
            
            <div class="settings-content">
                <!-- Profile Settings -->
                <div class="settings-section" id="tab-profile">
                    <h2><i class="fas fa-user"></i> Редактировать профиль</h2>
                    
                    <div class="avatar-upload">
                        <img src="<?php echo htmlspecialchars($user['avatar'] ?? 'assets/images/default-avatar.png'); ?>" 
                             alt="avatar" id="settings-avatar-preview">
                        <label class="btn-upload">
                            <i class="fas fa-camera"></i> Сменить аватар
                            <input type="file" id="avatar-upload" accept="image/png,image/jpeg,image/gif,image/webp,image/svg+xml" 
                                   onchange="uploadAvatar(this)" style="display:none">
                        </label>
                        <small>PNG, JPG, GIF, WebP, SVG. Макс. 5MB</small>
                    </div>
                    
                    <form id="profile-form" onsubmit="updateProfile(event)">
                        <div class="form-group">
                            <label>Отображаемое имя</label>
                            <input type="text" name="display_name" 
                                   value="<?php echo htmlspecialchars($user['display_name'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
    <label>О себе</label>
    <div class="textarea-with-counter">
        <textarea name="bio" rows="4" maxlength="50" 
                  placeholder="Расскажите о себе..." style="resize: none;"><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
        <div class="char-counter">
            <span id="bio-counter"><?php echo 50 - (strlen($user['bio'] ?? '')); ?></span>/50
        </div>
    </div>
</div>
<div class="form-group">
    <label>Страна</label>
    <div class="country-select-wrapper">
        <select name="country" id="country-select" class="country-select">
            <option value="">🌍 Не указано</option>
            <option value="Russia" data-flag="🇷🇺">🇷🇺 Россия</option>
            <option value="USA" data-flag="🇺🇸">🇺🇸 США</option>
            <option value="Ukraine" data-flag="🇺🇦">🇺🇦 Украина</option>
            <option value="Germany" data-flag="🇩🇪">🇩🇪 Германия</option>
            <option value="France" data-flag="🇫🇷">🇫🇷 Франция</option>
            <option value="United Kingdom" data-flag="🇬🇧">🇬🇧 Великобритания</option>
            <option value="Italy" data-flag="🇮🇹">🇮🇹 Италия</option>
            <option value="Spain" data-flag="🇪🇸">🇪🇸 Испания</option>
            <option value="Poland" data-flag="🇵🇱">🇵🇱 Польша</option>
            <option value="Turkey" data-flag="🇹🇷">🇹🇷 Турция</option>
            <option value="Kazakhstan" data-flag="🇰🇿">🇰🇿 Казахстан</option>
            <option value="Belarus" data-flag="🇧🇾">🇧🇾 Беларусь</option>
            <option value="Uzbekistan" data-flag="🇺🇿">🇺🇿 Узбекистан</option>
            <option value="China" data-flag="🇨🇳">🇨🇳 Китай</option>
            <option value="Japan" data-flag="🇯🇵">🇯🇵 Япония</option>
            <option value="India" data-flag="🇮🇳">🇮🇳 Индия</option>
            <option value="Brazil" data-flag="🇧🇷">🇧🇷 Бразилия</option>
            <option value="Canada" data-flag="🇨🇦">🇨🇦 Канада</option>
            <option value="Australia" data-flag="🇦🇺">🇦🇺 Австралия</option>
            <option value="Israel" data-flag="🇮🇱">🇮🇱 Израиль</option>
            <option value="UAE" data-flag="🇦🇪">🇦🇪 ОАЭ</option>
            <option value="Egypt" data-flag="🇪🇬">🇪🇬 Египет</option>
            <option value="South Korea" data-flag="🇰🇷">🇰🇷 Южная Корея</option>
            <option value="Netherlands" data-flag="🇳🇱">🇳🇱 Нидерланды</option>
            <option value="Sweden" data-flag="🇸🇪">🇸🇪 Швеция</option>
            <option value="Norway" data-flag="🇳🇴">🇳🇴 Норвегия</option>
            <option value="Finland" data-flag="🇫🇮">🇫🇮 Финляндия</option>
            <option value="Denmark" data-flag="🇩🇰">🇩🇰 Дания</option>
            <option value="Switzerland" data-flag="🇨🇭">🇨🇭 Швейцария</option>
            <option value="Austria" data-flag="🇦🇹">🇦🇹 Австрия</option>
            <option value="Belgium" data-flag="🇧🇪">🇧🇪 Бельгия</option>
            <option value="Portugal" data-flag="🇵🇹">🇵🇹 Португалия</option>
            <option value="Greece" data-flag="🇬🇷">🇬🇷 Греция</option>
            <option value="Czech Republic" data-flag="🇨🇿">🇨🇿 Чехия</option>
            <option value="Hungary" data-flag="🇭🇺">🇭🇺 Венгрия</option>
            <option value="Romania" data-flag="🇷🇴">🇷🇴 Румыния</option>
            <option value="Bulgaria" data-flag="🇧🇬">🇧🇬 Болгария</option>
            <option value="Serbia" data-flag="🇷🇸">🇷🇸 Сербия</option>
            <option value="Croatia" data-flag="🇭🇷">🇭🇷 Хорватия</option>
            <option value="Georgia" data-flag="🇬🇪">🇬🇪 Грузия</option>
            <option value="Armenia" data-flag="🇦🇲">🇦🇲 Армения</option>
            <option value="Azerbaijan" data-flag="🇦🇿">🇦🇿 Азербайджан</option>
            <option value="Kyrgyzstan" data-flag="🇰🇬">🇰🇬 Кыргызстан</option>
            <option value="Tajikistan" data-flag="🇹🇯">🇹🇯 Таджикистан</option>
            <option value="Turkmenistan" data-flag="🇹🇲">🇹🇲 Туркменистан</option>
            <option value="Moldova" data-flag="🇲🇩">🇲🇩 Молдова</option>
            <option value="Latvia" data-flag="🇱🇻">🇱🇻 Латвия</option>
            <option value="Lithuania" data-flag="🇱🇹">🇱🇹 Литва</option>
            <option value="Estonia" data-flag="🇪🇪">🇪🇪 Эстония</option>
            <option value="Mexico" data-flag="🇲🇽">🇲🇽 Мексика</option>
            <option value="Argentina" data-flag="🇦🇷">🇦🇷 Аргентина</option>
            <option value="Chile" data-flag="🇨🇱">🇨🇱 Чили</option>
            <option value="Peru" data-flag="🇵🇪">🇵🇪 Перу</option>
            <option value="Colombia" data-flag="🇨🇴">🇨🇴 Колумбия</option>
            <option value="Venezuela" data-flag="🇻🇪">🇻🇪 Венесуэла</option>
            <option value="South Africa" data-flag="🇿🇦">🇿🇦 ЮАР</option>
            <option value="Nigeria" data-flag="🇳🇬">🇳🇬 Нигерия</option>
            <option value="Morocco" data-flag="🇲🇦">🇲🇦 Марокко</option>
            <option value="Saudi Arabia" data-flag="🇸🇦">🇸🇦 Саудовская Аравия</option>
            <option value="Qatar" data-flag="🇶🇦">🇶🇦 Катар</option>
            <option value="Kuwait" data-flag="🇰🇼">🇰🇼 Кувейт</option>
            <option value="Bahrain" data-flag="🇧🇭">🇧🇭 Бахрейн</option>
            <option value="Oman" data-flag="🇴🇲">🇴🇲 Оман</option>
            <option value="Jordan" data-flag="🇯🇴">🇯🇴 Иордания</option>
            <option value="Lebanon" data-flag="🇱🇧">🇱🇧 Ливан</option>
            <option value="Cyprus" data-flag="🇨🇾">🇨🇾 Кипр</option>
            <option value="Malaysia" data-flag="🇲🇾">🇲🇾 Малайзия</option>
            <option value="Singapore" data-flag="🇸🇬">🇸🇬 Сингапур</option>
            <option value="Thailand" data-flag="🇹🇭">🇹🇭 Таиланд</option>
            <option value="Vietnam" data-flag="🇻🇳">🇻🇳 Вьетнам</option>
            <option value="Indonesia" data-flag="🇮🇩">🇮🇩 Индонезия</option>
            <option value="Philippines" data-flag="🇵🇭">🇵🇭 Филиппины</option>
            <option value="Pakistan" data-flag="🇵🇰">🇵🇰 Пакистан</option>
            <option value="Bangladesh" data-flag="🇧🇩">🇧🇩 Бангладеш</option>
            <option value="Sri Lanka" data-flag="🇱🇰">🇱🇰 Шри-Ланка</option>
            <option value="Nepal" data-flag="🇳🇵">🇳🇵 Непал</option>
            <option value="Mongolia" data-flag="🇲🇳">🇲🇳 Монголия</option>
            <option value="New Zealand" data-flag="🇳🇿">🇳🇿 Новая Зеландия</option>
            <option value="Ireland" data-flag="🇮🇪">🇮🇪 Ирландия</option>
            <option value="Iceland" data-flag="🇮🇸">🇮🇸 Исландия</option>
        </select>
    </div>
</div>
                        <div class="form-group">
                            <label>Сайт</label>
                            <input type="url" name="website" 
                                   value="<?php echo htmlspecialchars($user['website'] ?? ''); ?>"
                                   placeholder="https://your-site.com">
                        </div>
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-save"></i> Сохранить изменения
                        </button>
                    </form>
                </div>
                
                <!-- Privacy Settings -->
                <div class="settings-section" id="tab-privacy" style="display:none">
                    <h2><i class="fas fa-lock"></i> Приватность</h2>
                    
                    <div id="privacy-notification"></div>
                    
                    <form id="privacy-form" onsubmit="updatePrivacy(event)">
                        <div class="privacy-option">
                            <div class="privacy-option-info">
                                <h3><i class="fas fa-user-secret"></i> Закрытый аккаунт</h3>
                                <p>Только ваши подписчики смогут видеть ваши посты</p>
                            </div>
                            <label class="switch">
                                <input type="checkbox" name="is_private" value="1" <?php echo ($user['is_private'] ?? 0) ? 'checked' : ''; ?>>
                                <span class="slider round"></span>
                            </label>
                        </div>
                        
                        <div class="privacy-option">
                            <div class="privacy-option-info">
                                <h3><i class="fas fa-envelope"></i> Показывать email</h3>
                                <p>Отображать ваш email в профиле</p>
                            </div>
                            <label class="switch">
                                <input type="checkbox" name="show_email" value="1" <?php echo ($user['show_email'] ?? 0) ? 'checked' : ''; ?>>
                                <span class="slider round"></span>
                            </label>
                        </div>
                        
                        <div class="privacy-option">
                            <div class="privacy-option-info">
                                <h3><i class="fas fa-users"></i> Показывать подписчиков</h3>
                                <p>Разрешить другим видеть список ваших подписчиков</p>
                            </div>
                            <label class="switch">
                                <input type="checkbox" name="show_followers" value="1" <?php echo ($user['show_followers'] ?? 1) ? 'checked' : ''; ?>>
                                <span class="slider round"></span>
                            </label>
                        </div>
                        
                        <div class="privacy-option">
                            <div class="privacy-option-info">
                                <h3><i class="fas fa-comment-dots"></i> Разрешить сообщения</h3>
                                <p>Кто может отправлять вам личные сообщения</p>
                                <select name="allow_messages" class="privacy-select">
                                    <option value="1" <?php echo ($user['allow_messages'] ?? 1) == 1 ? 'selected' : ''; ?>>Все пользователи</option>
                                    <option value="2" <?php echo ($user['allow_messages'] ?? 1) == 2 ? 'selected' : ''; ?>>Только подписчики</option>
                                    <option value="0" <?php echo ($user['allow_messages'] ?? 1) == 0 ? 'selected' : ''; ?>>Никто</option>
                                </select>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-save"></i> Сохранить настройки
                        </button>
                    </form>
                </div>
                
                <!-- Notifications Settings -->
                <div class="settings-section" id="tab-notifications" style="display:none">
                    <h2><i class="fas fa-bell"></i> Уведомления</h2>
                    
                    <div id="notifications-notification"></div>
                    
                    <form id="notifications-form" onsubmit="updateNotifications(event)">
                        <div class="privacy-option">
                            <div class="privacy-option-info">
                                <h3><i class="fas fa-heart"></i> Лайки</h3>
                                <p>Уведомлять о новых лайках на ваших постах</p>
                            </div>
                            <label class="switch">
                                <input type="checkbox" name="notify_likes" <?php echo ($user['notify_likes'] ?? 1) ? 'checked' : ''; ?>>
                                <span class="slider round"></span>
                            </label>
                        </div>
                        
                        <div class="privacy-option">
                            <div class="privacy-option-info">
                                <h3><i class="fas fa-comment"></i> Комментарии</h3>
                                <p>Уведомлять о новых комментариях</p>
                            </div>
                            <label class="switch">
                                <input type="checkbox" name="notify_comments" <?php echo ($user['notify_comments'] ?? 1) ? 'checked' : ''; ?>>
                                <span class="slider round"></span>
                            </label>
                        </div>
                        
                        <div class="privacy-option">
                            <div class="privacy-option-info">
                                <h3><i class="fas fa-user-plus"></i> Новые подписчики</h3>
                                <p>Уведомлять о новых подписчиках</p>
                            </div>
                            <label class="switch">
                                <input type="checkbox" name="notify_followers" <?php echo ($user['notify_followers'] ?? 1) ? 'checked' : ''; ?>>
                                <span class="slider round"></span>
                            </label>
                        </div>
                        
                        <div class="privacy-option">
                            <div class="privacy-option-info">
                                <h3><i class="fas fa-envelope"></i> Сообщения</h3>
                                <p>Уведомлять о новых сообщениях</p>
                            </div>
                            <label class="switch">
                                <input type="checkbox" name="notify_messages" <?php echo ($user['notify_messages'] ?? 1) ? 'checked' : ''; ?>>
                                <span class="slider round"></span>
                            </label>
                        </div>
                        
                        <div class="privacy-option">
                            <div class="privacy-option-info">
                                <h3><i class="fas fa-envelope"></i> Email уведомления</h3>
                                <p>Получать уведомления на email</p>
                            </div>
                            <label class="switch">
                                <input type="checkbox" name="email_notifications" <?php echo ($user['email_notifications'] ?? 0) ? 'checked' : ''; ?>>
                                <span class="slider round"></span>
                            </label>
                        </div>
                        
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-save"></i> Сохранить настройки
                        </button>
                    </form>
                </div>
                
                <!-- Security Settings -->
                <div class="settings-section" id="tab-security" style="display:none">
                    <h2><i class="fas fa-shield-alt"></i> Безопасность</h2>
                    
                    <form id="password-form" onsubmit="changePassword(event)">
                        <div class="form-group">
                            <label>Текущий пароль</label>
                            <div class="password-input">
                                <input type="password" name="current_password" id="curr-pass" required>
                                <button type="button" class="toggle-password" onclick="togglePassword('curr-pass', this)">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Новый пароль</label>
                            <div class="password-input">
                                <input type="password" name="new_password" id="new-pass" minlength="6" required>
                                <button type="button" class="toggle-password" onclick="togglePassword('new-pass', this)">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <small>Минимум 6 символов</small>
                        </div>
                        <div class="form-group">
                            <label>Подтвердите новый пароль</label>
                            <div class="password-input">
                                <input type="password" name="confirm_password" id="confirm-pass" minlength="6" required>
                                <button type="button" class="toggle-password" onclick="togglePassword('confirm-pass', this)">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="security-tips">
                            <h4><i class="fas fa-shield-alt"></i> Советы по безопасности:</h4>
                            <ul>
                                <li>Используйте надежный пароль (минимум 8 символов)</li>
                                <li>Не используйте один пароль на нескольких сайтах</li>
                                <li>Регулярно меняйте пароль</li>
                                <li>Включите двухфакторную аутентификацию (скоро)</li>
                            </ul>
                        </div>
                        
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-key"></i> Обновить пароль
                        </button>
                    </form>
                </div>
                
                <!-- Sessions -->
                <div class="settings-section" id="tab-sessions" style="display:none">
                    <h2><i class="fas fa-laptop"></i> Активные сеансы</h2>
                    
                    <div id="sessions-list" class="sessions-list">
                        <div class="loading-spinner">
                            <i class="fas fa-circle-notch fa-spin"></i>
                            <span>Загрузка...</span>
                        </div>
                    </div>
                    
                    <button class="btn-danger" onclick="logoutAllDevices()" style="margin-top: 20px;">
                        <i class="fas fa-sign-out-alt"></i> Выйти на всех устройствах
                    </button>
                </div>
                
                <!-- Data Management -->
                <div class="settings-section" id="tab-data" style="display:none">
                    <h2><i class="fas fa-database"></i> Управление данными</h2>
                    
                    <div class="data-options">
                        <div class="privacy-option">
                            <div class="privacy-option-info">
                                <h3><i class="fas fa-download"></i> Экспорт данных</h3>
                                <p>Скачать все ваши данные (посты, комментарии, сообщения)</p>
                            </div>
                            <button type="button" class="btn-secondary" onclick="exportData()">
                                <i class="fas fa-download"></i> Экспорт
                            </button>
                        </div>
                        
                        <div class="privacy-option">
                            <div class="privacy-option-info">
                                <h3><i class="fas fa-chart-line"></i> Статистика аккаунта</h3>
                                <p>Просмотреть статистику вашего аккаунта</p>
                            </div>
                            <button type="button" class="btn-secondary" onclick="showAccountStats()">
                                <i class="fas fa-chart-line"></i> Статистика
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Danger Zone -->
                <div class="settings-section" id="tab-danger" style="display:none">
                    <h2><i class="fas fa-exclamation-triangle"></i> Опасная зона</h2>
                    
                    <div class="danger-zone">
                        <div class="danger-option">
                            <div class="danger-info">
                                <h3><i class="fas fa-trash-alt"></i> Очистить все посты</h3>
                                <p>Удалить все ваши посты. Это действие необратимо.</p>
                            </div>
                            <button type="button" class="btn-danger" onclick="clearAllPosts()">
                                <i class="fas fa-trash-alt"></i> Очистить
                            </button>
                        </div>
                        
                        <div class="danger-option">
                            <div class="danger-info">
                                <h3><i class="fas fa-user-slash"></i> Деактивировать аккаунт</h3>
                                <p>Ваш профиль будет скрыт, но данные сохранятся</p>
                            </div>
                            <button type="button" class="btn-warning" onclick="deactivateAccount()">
                                <i class="fas fa-user-slash"></i> Деактивировать
                            </button>
                        </div>
                        
                        <div class="danger-option">
                            <div class="danger-info">
                                <h3><i class="fas fa-skull-crosswalk"></i> Удалить аккаунт</h3>
                                <p>Все ваши данные будут удалены навсегда</p>
                            </div>
                            <button type="button" class="btn-danger" onclick="showDeleteConfirm()">
                                <i class="fas fa-skull-crosswalk"></i> Удалить аккаунт
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <!-- Delete Account Modal -->
    <div class="modal" id="delete-modal" style="display:none">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-exclamation-triangle"></i> Удаление аккаунта</h3>
                <button class="modal-close" onclick="closeModal('delete-modal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <p>Вы уверены, что хотите удалить свой аккаунт? Это действие необратимо.</p>
                <p>Все ваши посты, комментарии и сообщения будут удалены навсегда.</p>
                <form id="delete-account-form" onsubmit="deleteAccount(event)">
                    <div class="form-group">
                        <label>Введите пароль для подтверждения</label>
                        <input type="password" name="password" id="delete-password" required>
                    </div>
                    <button type="submit" class="btn-danger" style="width: 100%; margin-top: 10px;">
                        <i class="fas fa-skull-crosswalk"></i> Навсегда удалить аккаунт
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Account Stats Modal -->
    <div class="modal" id="stats-modal" style="display:none">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-chart-line"></i> Статистика аккаунта</h3>
                <button class="modal-close" onclick="closeModal('stats-modal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body" id="stats-content">
                <div class="loading-spinner">
                    <i class="fas fa-circle-notch fa-spin"></i>
                </div>
            </div>
        </div>
    </div>
    
    <script src="assets/js/app.js"></script>
    <script>
        function showSettingsTab(tab, link) {
            document.querySelectorAll('.settings-section').forEach(s => s.style.display = 'none');
            document.getElementById('tab-' + tab).style.display = 'block';
            document.querySelectorAll('.settings-nav-item').forEach(i => i.classList.remove('active'));
            link.classList.add('active');
            
            // Load sessions when opening sessions tab
            if (tab === 'sessions') {
                loadSessions();
            }
        }
        
        async function uploadAvatar(input) {
            if (!input.files || !input.files[0]) return;
            
            const formData = new FormData();
            formData.append('avatar', input.files[0]);
            
            try {
                const res = await fetch('api/auth.php?action=upload_avatar', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();
                
                if (data.success) {
                    document.getElementById('settings-avatar-preview').src = data.avatar + '?t=' + Date.now();
                    showNotification('Аватар обновлен', 'success');
                } else {
                    showNotification(data.error || 'Ошибка загрузки', 'error');
                }
            } catch (err) {
                showNotification('Ошибка соединения', 'error');
            }
        }
        
async function updateProfile(e) {
    e.preventDefault();
    const form = e.target;
    
    // Получаем значение из select
    const countrySelect = document.getElementById('country-select');
    const country = countrySelect ? countrySelect.value : '';
    
    try {
        const res = await fetch('api/auth.php?action=update_profile', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                display_name: form.display_name.value,
                bio: form.bio.value,
                country: country,
                website: form.website ? form.website.value : ''
            })
        });
        const data = await res.json();
        
        if (data.success) {
            showNotification('Профиль обновлен', 'success');
        } else {
            showNotification(data.error || 'Ошибка обновления', 'error');
        }
    } catch (err) {
        showNotification('Ошибка соединения', 'error');
    }
}
        
        async function updatePrivacy(e) {
    e.preventDefault();
    
    const formData = {
        is_private: document.querySelector('input[name="is_private"]')?.checked ? 1 : 0,
        show_email: document.querySelector('input[name="show_email"]')?.checked ? 1 : 0,
        show_followers: document.querySelector('input[name="show_followers"]')?.checked ? 1 : 0,
        allow_messages: document.querySelector('select[name="allow_messages"]')?.value || 1
    };
    
    console.log('Sending privacy data:', formData); // Для отладки
    
    try {
        const res = await fetch('api/auth.php?action=update_privacy', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(formData)
        });
        const data = await res.json();
        console.log('Response:', data); // Для отладки
        
        if (data.success) {
            showNotification('Настройки приватности сохранены', 'success');
        } else {
            showNotification(data.error || 'Ошибка сохранения', 'error');
        }
    } catch (err) {
        console.error('Error:', err);
        showNotification('Ошибка соединения', 'error');
    }
}
        
        async function updateNotifications(e) {
            e.preventDefault();
            
            const formData = {
                notify_likes: document.querySelector('input[name="notify_likes"]')?.checked || false,
                notify_comments: document.querySelector('input[name="notify_comments"]')?.checked || false,
                notify_followers: document.querySelector('input[name="notify_followers"]')?.checked || false,
                notify_messages: document.querySelector('input[name="notify_messages"]')?.checked || false,
                email_notifications: document.querySelector('input[name="email_notifications"]')?.checked || false
            };
            
            try {
                const res = await fetch('api/auth.php?action=update_notifications', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(formData)
                });
                const data = await res.json();
                
                if (data.success) {
                    showNotification('Настройки уведомлений сохранены', 'success');
                } else {
                    showNotification(data.error || 'Ошибка сохранения', 'error');
                }
            } catch (err) {
                showNotification('Ошибка соединения', 'error');
            }
        }
        
        async function changePassword(e) {
            e.preventDefault();
            const form = e.target;
            
            if (form.new_password.value !== form.confirm_password.value) {
                showNotification('Пароли не совпадают', 'error');
                return;
            }
            
            try {
                const res = await fetch('api/auth.php?action=change_password', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({
                        current_password: form.current_password.value,
                        new_password: form.new_password.value
                    })
                });
                const data = await res.json();
                
                if (data.success) {
                    showNotification('Пароль изменен', 'success');
                    form.reset();
                } else {
                    showNotification(data.error || 'Ошибка смены пароля', 'error');
                }
            } catch (err) {
                showNotification('Ошибка соединения', 'error');
            }
        }
        
        async function loadSessions() {
            const sessionsList = document.getElementById('sessions-list');
            sessionsList.innerHTML = '<div class="loading-spinner"><i class="fas fa-circle-notch fa-spin"></i> Загрузка...</div>';
            
            try {
                const res = await fetch('api/auth.php?action=sessions');
                const data = await res.json();
                
                if (data.sessions && data.sessions.length > 0) {
                    sessionsList.innerHTML = data.sessions.map(session => `
                        <div class="session-item ${session.is_current ? 'current' : ''}">
                            <div class="session-info">
                                <i class="fas fa-${session.is_current ? 'laptop' : 'mobile-alt'}"></i>
                                <div>
                                    <strong>${session.is_current ? 'Текущая сессия' : session.device?.substring(0, 50) || 'Неизвестное устройство'}</strong>
                                    <p>IP: ${session.ip || 'Неизвестно'}</p>
                                    <small>Активна: ${session.last_active || session.created_at}</small>
                                </div>
                            </div>
                            ${!session.is_current ? '<button class="btn-sm" onclick="logoutSession(\'' + session.id + '\')">Завершить</button>' : '<span class="session-badge current">Текущий</span>'}
                        </div>
                    `).join('');
                } else {
                    sessionsList.innerHTML = '<p class="text-muted" style="text-align:center;padding:20px;">Нет активных сессий</p>';
                }
            } catch (err) {
                sessionsList.innerHTML = '<p class="text-muted" style="text-align:center;padding:20px;">Ошибка загрузки сессий</p>';
            }
        }
        
        function logoutAllDevices() {
            if (confirm('Выйти на всех устройствах? Вам придется войти снова на всех устройствах.')) {
                fetch('api/auth.php?action=logout_all', { method: 'POST' })
                    .then(() => {
                        localStorage.clear();
                        window.location.href = 'login.php';
                    });
            }
        }
        
        async function exportData() {
            showNotification('Подготовка данных для экспорта...', 'info');
            try {
                const res = await fetch('api/auth.php?action=export_data');
                const data = await res.json();
                const blob = new Blob([JSON.stringify(data, null, 2)], {type: 'application/json'});
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = `shnepe_data_${Date.now()}.json`;
                a.click();
                URL.revokeObjectURL(url);
                showNotification('Данные экспортированы', 'success');
            } catch (err) {
                showNotification('Ошибка экспорта', 'error');
            }
        }
        
        async function showAccountStats() {
            const modal = document.getElementById('stats-modal');
            const content = document.getElementById('stats-content');
            modal.style.display = 'flex';
            content.innerHTML = '<div class="loading-spinner"><i class="fas fa-circle-notch fa-spin"></i> Загрузка...</div>';
            
            try {
                const res = await fetch('api/auth.php?action=stats');
                const data = await res.json();
                content.innerHTML = `
                    <div class="stats-info">
                        <div class="stat-row">
                            <span>Всего постов:</span>
                            <strong>${data.total_posts || 0}</strong>
                        </div>
                        <div class="stat-row">
                            <span>Всего комментариев:</span>
                            <strong>${data.total_comments || 0}</strong>
                        </div>
                        <div class="stat-row">
                            <span>Всего лайков (получено):</span>
                            <strong>${data.total_likes_received || 0}</strong>
                        </div>
                        <div class="stat-row">
                            <span>Всего лайков (отправлено):</span>
                            <strong>${data.total_likes_given || 0}</strong>
                        </div>
                        <div class="stat-row">
                            <span>Подписчиков:</span>
                            <strong>${data.followers_count || 0}</strong>
                        </div>
                        <div class="stat-row">
                            <span>Подписок:</span>
                            <strong>${data.following_count || 0}</strong>
                        </div>
                        <div class="stat-row">
                            <span>Дата регистрации:</span>
                            <strong>${new Date(data.created_at).toLocaleDateString('ru-RU')}</strong>
                        </div>
                    </div>
                `;
            } catch (err) {
                content.innerHTML = '<p class="error">Ошибка загрузки статистики</p>';
            }
        }
        
        async function clearAllPosts() {
            if (!confirm('Удалить все ваши посты? Это действие необратимо!')) return;
            if (!confirm('ПОДТВЕРДИТЕ: Вы действительно хотите удалить ВСЕ свои посты?')) return;
            
            try {
                const res = await fetch('api/auth.php?action=clear_posts', { method: 'POST' });
                const data = await res.json();
                if (data.success) {
                    showNotification('Все посты удалены', 'success');
                } else {
                    showNotification(data.error || 'Ошибка', 'error');
                }
            } catch (err) {
                showNotification('Ошибка соединения', 'error');
            }
        }
        
        function deactivateAccount() {
            if (!confirm('Деактивировать аккаунт? Ваш профиль будет скрыт. Вы сможете восстановить его позже.')) return;
            if (!confirm('ПОДТВЕРДИТЕ: Деактивировать аккаунт?')) return;
            
            fetch('api/auth.php?action=deactivate', { method: 'POST' })
                .then(() => {
                    localStorage.clear();
                    window.location.href = 'login.php?deactivated=1';
                });
        }
        
        async function deleteAccount(e) {
            e.preventDefault();
            const password = document.getElementById('delete-password').value;
            
            if (!password) {
                showNotification('Введите пароль', 'error');
                return;
            }
            
            try {
                const res = await fetch('api/auth.php?action=delete_account', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ password: password })
                });
                const data = await res.json();
                
                if (data.success) {
                    localStorage.clear();
                    window.location.href = 'register.php?deleted=1';
                } else {
                    showNotification(data.error || 'Неверный пароль', 'error');
                }
            } catch (err) {
                showNotification('Ошибка соединения', 'error');
            }
        }
        
        function showDeleteConfirm() {
            document.getElementById('delete-modal').style.display = 'flex';
            document.getElementById('delete-password').value = '';
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
function updateBioCounter() {
    const bio = document.querySelector('textarea[name="bio"]');
    const counter = document.getElementById('bio-counter');
    if (bio && counter) {
        const remaining = 50 - bio.value.length;
        counter.textContent = remaining;
        if (remaining < 0) {
            counter.style.color = 'var(--danger)';
        } else if (remaining < 10) {
            counter.style.color = 'var(--warning)';
        } else {
            counter.style.color = 'var(--text-dim)';
        }
    }
}

document.querySelector('textarea[name="bio"]')?.addEventListener('input', updateBioCounter);
updateBioCounter();

        function showNotification(message, type) {
            let container = document.getElementById('notification-container');
            if (!container) {
                container = document.createElement('div');
                container.id = 'notification-container';
                container.style.cssText = `position:fixed;top:80px;right:20px;z-index:9999;display:flex;flex-direction:column;gap:8px;`;
                document.body.appendChild(container);
            }
            
            const notif = document.createElement('div');
            const colors = {
                success: 'rgba(34,197,94,0.9)',
                error: 'rgba(239,68,68,0.9)',
                info: 'rgba(99,102,241,0.9)'
            };
            
            notif.style.cssText = `padding:12px 20px;background:${colors[type] || colors.info};color:white;border-radius:8px;font-size:14px;font-weight:500;animation:slideIn 0.3s ease;backdrop-filter:blur(10px);`;
            notif.textContent = message;
            
            container.appendChild(notif);
            
            setTimeout(() => {
                notif.style.opacity = '0';
                notif.style.transform = 'translateX(100%)';
                setTimeout(() => notif.remove(), 300);
            }, 3000);
        }
        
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
        
// Установка выбранной страны при загрузке
document.addEventListener('DOMContentLoaded', function() {
    const countrySelect = document.getElementById('country-select');
    const currentCountry = "<?php echo htmlspecialchars($user['country'] ?? ''); ?>";
    
    if (countrySelect && currentCountry) {
        for (let i = 0; i < countrySelect.options.length; i++) {
            if (countrySelect.options[i].value === currentCountry) {
                countrySelect.selectedIndex = i;
                break;
            }
        }
    }
});

        // Close modals on backdrop click
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('modal')) {
                e.target.style.display = 'none';
            }
        });
    </script>
</body>
</html>