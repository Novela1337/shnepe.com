<?php
header('Content-Type: application/json');

function getUserCountry() {
    // Получаем IP пользователя
    $ip = $_SERVER['REMOTE_ADDR'];
    
    // Для локальной разработки используем тестовый IP
    if ($ip === '::1' || $ip === '127.0.0.1') {
        // Можно вернуть тестовую страну или использовать внешний API
        return ['code' => 'RU', 'name' => 'Russia', 'flag' => '🇷🇺'];
    }
    
    // Используем бесплатный API ip-api.com
    $url = "http://ip-api.com/json/{$ip}?fields=status,country,countryCode";
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200 && $response) {
        $data = json_decode($response, true);
        if ($data && $data['status'] === 'success') {
            return [
                'code' => $data['countryCode'],
                'name' => $data['country'],
                'flag' => getFlagEmoji($data['countryCode'])
            ];
        }
    }
    
    return ['code' => 'UN', 'name' => 'Unknown', 'flag' => '🌍'];
}

function getFlagEmoji($countryCode) {
    // Преобразуем код страны в эмодзи флага
    $code = strtoupper($countryCode);
    if (strlen($code) !== 2) return '🏳️';
    
    $flag = '';
    for ($i = 0; $i < 2; $i++) {
        $flag .= mb_chr(127397 + ord($code[$i]));
    }
    return $flag;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $country = getUserCountry();
    jsonResponse($country);
}

function jsonResponse($data) {
    echo json_encode($data);
    exit;
}
?>