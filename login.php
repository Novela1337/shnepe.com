<?php require_once __DIR__ . '/includes/functions.php'; 
if (isLoggedIn()) { header('Location: index.php'); exit; }
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход — shnepe</title>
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
            <h2>Вход в аккаунт</h2>
            <p class="auth-subtitle">Войдите через email или username</p>
            
            <form id="login-form" onsubmit="handleLogin(event)">
                <div class="form-group">
                    <label>Username или Email</label>
                    <input type="text" name="login" placeholder="@username или email@example.com" required>
                </div>
                <div class="form-group">
                    <label>Пароль</label>
                    <div class="password-input">
                        <input type="password" name="password" id="login-password" placeholder="Введите пароль" required>
                        <button type="button" class="toggle-password" onclick="togglePassword('login-password', this)">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="form-options">
                    <label class="checkbox-label">
                        <input type="checkbox" name="remember">
                        <span>Запомнить меня</span>
                    </label>
                    <a href="forgot-password.php" class="forgot-link">Забыли пароль?</a>
                </div>
                <button type="submit" class="btn-auth-submit">
                    <i class="fas fa-sign-in-alt"></i> Войти
                </button>
            </form>
            
            <div class="auth-separator">
                <span>или</span>
            </div>
            
            <p class="auth-footer">
                Еще нет аккаунта? <a href="register.php">Зарегистрироваться</a>
            </p>
        </div>
    </div>
    
    <script src="assets/js/app.js"></script>
    <script>
        async function handleLogin(e) {
            e.preventDefault();
            const form = e.target;
            const btn = form.querySelector('.btn-auth-submit');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Вход...';
            
            try {
                const res = await fetch('api/auth.php?action=login', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({
                        login: form.login.value,
                        password: form.password.value
                    })
                });
                const data = await res.json();
                
                if (data.success) {
                    localStorage.setItem('shnepe_user', JSON.stringify(data.user));
                    window.location.href = 'index.php';
                } else {
                    showError(data.error || 'Ошибка входа');
                }
            } catch (err) {
                showError('Ошибка соединения');
            }
            
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-sign-in-alt"></i> Войти';
        }
        
        function showError(msg) {
            let err = document.querySelector('.auth-error');
            if (!err) {
                err = document.createElement('div');
                err.className = 'auth-error';
                document.getElementById('login-form').insertBefore(err, document.getElementById('login-form').firstChild);
            }
            err.textContent = msg;
        }
    </script>
</body>
</html>
