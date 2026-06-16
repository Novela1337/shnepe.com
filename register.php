<?php 
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) { 
    header('Location: index.php'); 
    exit; 
}

// Определение страны по IP
$defaultCountry = '';
$defaultFlag = '🌍';
$ip = $_SERVER['REMOTE_ADDR'];

if ($ip !== '::1' && $ip !== '127.0.0.1') {
    $url = "http://ip-api.com/json/{$ip}?fields=status,country,countryCode";
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 3);
    $response = curl_exec($ch);
    curl_close($ch);
    
    if ($response) {
        $data = json_decode($response, true);
        if ($data && $data['status'] === 'success') {
            $defaultCountry = $data['country'];
            $defaultFlag = getFlagEmoji($data['countryCode']);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация — shnepe</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-logo">
                <i class="fas fa-moon"></i>
                <span>shnepe</span>
            </div>
            <h2>Создать аккаунт</h2>
            <p class="auth-subtitle">Присоединяйтесь к shnepe</p>
            
            <form id="register-form" onsubmit="handleRegister(event)">
                <div class="form-group">
                    <label>Username <span class="required">*</span></label>
                    <input type="text" name="username" placeholder="@username" 
                           pattern="[a-zA-Z0-9_]{3,50}" 
                           title="3-50 символов: буквы, цифры, подчеркивание"
                           required>
                    <small>Только буквы, цифры и подчеркивание. 3-50 символов.</small>
                </div>
                <div class="form-group">
                    <label>Email <span class="required">*</span></label>
                    <input type="email" name="email" placeholder="email@example.com" required>
                </div>
                <div class="form-group">
                    <label>Отображаемое имя <span class="required">*</span></label>
                    <input type="text" name="display_name" placeholder="Ваше имя" required>
                </div>
                <div class="form-group">
                    <label>Страна</label>
                    <div class="country-input">
                        <span class="country-flag" id="country-flag"><?php echo $defaultFlag; ?></span>
                        <input type="text" name="country" id="country-input" 
                               placeholder="Ваша страна" value="<?php echo htmlspecialchars($defaultCountry); ?>">
                    </div>
                    <small>Автоматически определено по вашему IP. Вы можете изменить.</small>
                </div>
                <div class="form-group">
                    <label>Пароль <span class="required">*</span></label>
                    <div class="password-input">
                        <input type="password" name="password" id="reg-password" 
                               placeholder="Минимум 6 символов" minlength="6" required>
                        <button type="button" class="toggle-password" onclick="togglePassword('reg-password', this)">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="form-group">
                    <label>Подтвердите пароль <span class="required">*</span></label>
                    <div class="password-input">
                        <input type="password" name="password_confirm" id="reg-password-confirm" 
                               placeholder="Повторите пароль" minlength="6" required>
                        <button type="button" class="toggle-password" onclick="togglePassword('reg-password-confirm', this)">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                <button type="submit" class="btn-auth-submit">
                    <i class="fas fa-user-plus"></i> Создать аккаунт
                </button>
            </form>
            
            <div class="auth-separator">
                <span>или</span>
            </div>
            
            <p class="auth-footer">
                Уже есть аккаунт? <a href="login.php">Войти</a>
            </p>
        </div>
    </div>
    
    <script src="assets/js/app.js"></script>
    <script>
        // Функция для обновления флага при вводе страны
        const countryInput = document.getElementById('country-input');
        const countryFlag = document.getElementById('country-flag');
        
        if (countryInput && countryFlag) {
            const flagMap = {
                'россия': '🇷🇺', 'russia': '🇷🇺', 'russian': '🇷🇺',
                'сша': '🇺🇸', 'usa': '🇺🇸', 'america': '🇺🇸',
                'украина': '🇺🇦', 'ukraine': '🇺🇦',
                'германия': '🇩🇪', 'germany': '🇩🇪',
                'франция': '🇫🇷', 'france': '🇫🇷',
                'англия': '🇬🇧', 'uk': '🇬🇧', 'britain': '🇬🇧',
                'италия': '🇮🇹', 'italy': '🇮🇹',
                'испания': '🇪🇸', 'spain': '🇪🇸',
                'польша': '🇵🇱', 'poland': '🇵🇱',
                'турция': '🇹🇷', 'turkey': '🇹🇷',
                'казахстан': '🇰🇿', 'kazakhstan': '🇰🇿',
                'беларусь': '🇧🇾', 'belarus': '🇧🇾',
                'китай': '🇨🇳', 'china': '🇨🇳',
                'япония': '🇯🇵', 'japan': '🇯🇵',
                'индия': '🇮🇳', 'india': '🇮🇳',
                'бразилия': '🇧🇷', 'brazil': '🇧🇷'
            };
            
            countryInput.addEventListener('input', function() {
                const country = this.value.toLowerCase();
                for (let [key, flag] of Object.entries(flagMap)) {
                    if (country.includes(key)) {
                        countryFlag.textContent = flag;
                        return;
                    }
                }
                countryFlag.textContent = '🌍';
            });
        }
        
        async function handleRegister(e) {
            e.preventDefault();
            const form = e.target;
            
            if (form.password.value !== form.password_confirm.value) {
                showError('Пароли не совпадают');
                return;
            }
            
            const btn = form.querySelector('.btn-auth-submit');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Создание...';
            
            try {
                const res = await fetch('api/auth.php?action=register', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({
                        username: form.username.value,
                        email: form.email.value,
                        display_name: form.display_name.value,
                        country: form.country.value,
                        password: form.password.value
                    })
                });
                const data = await res.json();
                
                if (data.success) {
                    localStorage.setItem('shnepe_user', JSON.stringify(data.user));
                    window.location.href = 'index.php';
                } else {
                    showError(data.error || 'Ошибка регистрации');
                }
            } catch (err) {
                showError('Ошибка соединения');
            }
            
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-user-plus"></i> Создать аккаунт';
        }
        
        function showError(msg) {
            let err = document.querySelector('.auth-error');
            if (!err) {
                err = document.createElement('div');
                err.className = 'auth-error';
                document.getElementById('register-form').insertBefore(err, document.getElementById('register-form').firstChild);
            }
            err.textContent = msg;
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
    </script>
</body>
</html>