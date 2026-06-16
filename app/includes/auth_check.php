<?php
/**
 * Middleware для проверки авторизации
 * Перенаправляет неавторизованных пользователей на страницу входа
 */

// Проверяем, авторизован ли пользователь
if (!isLoggedIn()) {
    // Список страниц, которые доступны без авторизации
    $public_pages = [
        'login.php',
        'register.php', 
        'forgot-password.php',
        'index.html'  // установочная страница
    ];
    
    // Получаем текущую страницу
    $current_page = basename($_SERVER['PHP_SELF']);
    
    // Если страница не в списке публичных - перенаправляем на login
    if (!in_array($current_page, $public_pages)) {
        header('Location: login.php');
        exit;
    }
}

// Если пользователь авторизован и пытается зайти на страницы входа/регистрации
if (isLoggedIn()) {
    $auth_pages = ['login.php', 'register.php', 'forgot-password.php'];
    $current_page = basename($_SERVER['PHP_SELF']);
    
    if (in_array($current_page, $auth_pages)) {
        header('Location: index.php');
        exit;
    }
}
?>