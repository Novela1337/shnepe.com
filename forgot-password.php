<?php require_once __DIR__ . '/includes/functions.php'; 
if (isLoggedIn()) { header('Location: index.php'); exit; }

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    if (empty($login) || empty($newPassword)) {
        $error = 'Все поля обязательны';
    } elseif (strlen($newPassword) < 6) {
        $error = 'Пароль минимум 6 символов';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'Пароли не совпадают';
    } else {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1");
        $stmt->execute([$login, $login]);
        $user = $stmt->fetch();
        
        if ($user) {
            $hash = password_hash($newPassword, PASSWORD_BCRYPT);
            $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $stmt->execute([$hash, $user['id']]);
            $message = 'Пароль успешно изменен! Теперь вы можете войти.';
        } else {
            $error = 'Пользователь не найден';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Сброс пароля — shnepe</title>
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
            <h2>Сменить пароль</h2>
            <p class="auth-subtitle">Введите username/email и новый пароль</p>
            
            <?php if ($message): ?>
            <div class="auth-success">
                <i class="fas fa-check-circle"></i> <?php echo $message; ?>
            </div>
            <a href="login.php" class="btn-auth-submit" style="display:block;text-align:center;margin-top:15px">
                <i class="fas fa-sign-in-alt"></i> Войти
            </a>
            <?php else: ?>
            
            <?php if ($error): ?>
            <div class="auth-error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label>Username или Email</label>
                    <input type="text" name="login" placeholder="@username или email" required 
                           value="<?php echo htmlspecialchars($_POST['login'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Новый пароль</label>
                    <div class="password-input">
                        <input type="password" name="new_password" placeholder="Минимум 6 символов" minlength="6" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Подтвердите пароль</label>
                    <div class="password-input">
                        <input type="password" name="confirm_password" placeholder="Повторите пароль" minlength="6" required>
                    </div>
                </div>
                <button type="submit" class="btn-auth-submit">
                    <i class="fas fa-key"></i> Сменить пароль
                </button>
            </form>
            
            <p class="auth-footer" style="margin-top:20px">
                <a href="login.php"><i class="fas fa-arrow-left"></i> Вернуться ко входу</a>
            </p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
