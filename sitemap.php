<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/db.php';

header('Content-Type: application/xml; charset=utf-8');

$db = Database::getInstance();

// Получаем всех пользователей
$stmt = $db->query("SELECT id, username, updated_at FROM users WHERE is_active = 1 ORDER BY id");
$users = $stmt->fetchAll();

// Получаем все посты
$stmt = $db->query("SELECT id, updated_at FROM posts ORDER BY id");
$posts = $stmt->fetchAll();

// Статические страницы
$staticPages = [
    ['loc' => SITE_URL . '/index.php', 'priority' => '1.0', 'changefreq' => 'daily'],
    ['loc' => SITE_URL . '/search.php', 'priority' => '0.8', 'changefreq' => 'weekly'],
    ['loc' => SITE_URL . '/login.php', 'priority' => '0.5', 'changefreq' => 'monthly'],
    ['loc' => SITE_URL . '/register.php', 'priority' => '0.5', 'changefreq' => 'monthly'],
];

// Формируем XML
$xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
$xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

// Статические страницы
foreach ($staticPages as $page) {
    $xml .= '  <url>' . "\n";
    $xml .= '    <loc>' . htmlspecialchars($page['loc']) . '</loc>' . "\n";
    $xml .= '    <lastmod>' . date('Y-m-d') . '</lastmod>' . "\n";
    $xml .= '    <changefreq>' . $page['changefreq'] . '</changefreq>' . "\n";
    $xml .= '    <priority>' . $page['priority'] . '</priority>' . "\n";
    $xml .= '  </url>' . "\n";
}

// Профили пользователей
foreach ($users as $user) {
    $xml .= '  <url>' . "\n";
    $xml .= '    <loc>' . SITE_URL . '/profile.php?u=' . htmlspecialchars($user['username']) . '</loc>' . "\n";
    $xml .= '    <lastmod>' . date('Y-m-d', strtotime($user['updated_at'])) . '</lastmod>' . "\n";
    $xml .= '    <changefreq>weekly</changefreq>' . "\n";
    $xml .= '    <priority>0.7</priority>' . "\n";
    $xml .= '  </url>' . "\n";
}

// Посты
foreach ($posts as $post) {
    $xml .= '  <url>' . "\n";
    $xml .= '    <loc>' . SITE_URL . '/index.php#post-' . $post['id'] . '</loc>' . "\n";
    $xml .= '    <lastmod>' . date('Y-m-d', strtotime($post['updated_at'])) . '</lastmod>' . "\n";
    $xml .= '    <changefreq>daily</changefreq>' . "\n";
    $xml .= '    <priority>0.6</priority>' . "\n";
    $xml .= '  </url>' . "\n";
}

$xml .= '</urlset>';

// Сохраняем как sitemap.xml
file_put_contents(__DIR__ . '/sitemap.xml', $xml);

echo $xml;
?>