<?php 
require_once __DIR__ . '/includes/functions.php';

// Если пользователь уже авторизован - перенаправляем на основной сайт
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>shnepe — Социальная сеть</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        .landing-page {
            min-height: 100vh;
            background: linear-gradient(135deg, #0f0f1a 0%, #1a1a2e 50%, #0f0f1a 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }
        
        .landing-container {
            max-width: 1200px;
            width: 100%;
            margin: 0 auto;
        }
        
        .hero-section {
            text-align: center;
            margin-bottom: 60px;
        }
        
        .hero-logo {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            font-size: 48px;
            font-weight: 800;
            color: var(--text);
            margin-bottom: 20px;
        }
        
        .hero-logo i {
            font-size: 56px;
            color: var(--primary-light);
        }
        
        .hero-title {
            font-size: 48px;
            font-weight: 800;
            margin-bottom: 20px;
            background: linear-gradient(135deg, #818cf8, #ec4899);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .hero-subtitle {
            font-size: 20px;
            color: var(--text-muted);
            margin-bottom: 40px;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .hero-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .btn-hero {
            padding: 14px 32px;
            border-radius: 40px;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        
        .btn-hero-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-hero-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(99,102,241,0.3);
        }
        
        .btn-hero-secondary {
            background: transparent;
            border: 2px solid var(--border);
            color: var(--text);
        }
        
        .btn-hero-secondary:hover {
            border-color: var(--primary);
            color: var(--primary);
            transform: translateY(-2px);
        }
        
        .features-section {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
            margin-top: 60px;
            padding: 40px 0;
        }
        
        .feature-card {
            background: rgba(26,26,46,0.6);
            backdrop-filter: blur(10px);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 30px;
            text-align: center;
            transition: all 0.3s ease;
        }
        
        .feature-card:hover {
            transform: translateY(-5px);
            border-color: var(--primary);
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        
        .feature-icon {
            width: 70px;
            height: 70px;
            background: rgba(99,102,241,0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 32px;
            color: var(--primary-light);
        }
        
        .feature-card h3 {
            font-size: 20px;
            margin-bottom: 15px;
            color: var(--text);
        }
        
        .feature-card p {
            color: var(--text-muted);
            line-height: 1.6;
        }
        
        @media (max-width: 768px) {
            .hero-title {
                font-size: 32px;
            }
            
            .hero-logo {
                font-size: 36px;
            }
            
            .hero-logo i {
                font-size: 42px;
            }
            
            .hero-subtitle {
                font-size: 16px;
            }
            
            .features-section {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body class="landing-page">
    <div class="landing-container">
        <div class="hero-section">
            <div class="hero-logo">
                <i class="fas fa-moon"></i>
                <span>shnepe</span>
            </div>
            <h1 class="hero-title">Новое поколение социальных сетей</h1>
            <p class="hero-subtitle">
                Присоединяйтесь к shnepe - современной социальной сети, где вы можете делиться моментами, 
                общаться с друзьями и находить новых интересных людей.
            </p>
            <div class="hero-buttons">
                <a href="register.php" class="btn-hero btn-hero-primary">
                    <i class="fas fa-user-plus"></i> Создать аккаунт
                </a>
                <a href="login.php" class="btn-hero btn-hero-secondary">
                    <i class="fas fa-sign-in-alt"></i> Войти
                </a>
            </div>
        </div>
        
        <div class="features-section">
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-newspaper"></i>
                </div>
                <h3>Лента новостей</h3>
                <p>Делитесь мыслями, фотографиями и следите за обновлениями ваших друзей в удобной ленте.</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-comments"></i>
                </div>
                <h3>Личные сообщения</h3>
                <p>Общайтесь в реальном времени с друзьями через удобную систему личных сообщений.</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-users"></i>
                </div>
                <h3>Сообщество</h3>
                <p>Подписывайтесь на интересных людей, ставьте лайки и будьте в курсе всех событий.</p>
            </div>
        </div>
    </div>
</body>
</html>