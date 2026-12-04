<?php
// debug_telegram.php — Диагностика подключения к Telegram API

header('Content-Type: text/html; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>🔍 Диагностика Telegram</h1>";
echo "<hr>";

// 1. Проверка allow_url_fopen
echo "<h2>1. allow_url_fopen</h2>";
echo "<p>" . (ini_get('allow_url_fopen') ? '✅ ON' : '❌ OFF') . "</p>";

// 2. Проверка cURL
echo "<h2>2. cURL</h2>";
if (function_exists('curl_init')) {
    echo "<p>✅ cURL загружен (версия " . curl_version()['version'] . ")</p>";
} else {
    echo "<p>❌ cURL не загружен</p>";
}

// 3. Проверка OpenSSL
echo "<h2>3. OpenSSL</h2>";
echo "<p>" . (extension_loaded('openssl') ? '✅ Загружен' : '❌ Не загружен') . "</p>";

// 4. Проверка DNS
echo "<h2>4. DNS api.telegram.org</h2>";
$dns = gethostbynamel('api.telegram.org');
if ($dns) {
    echo "<p>✅ DNS разрешён: " . implode(', ', $dns) . "</p>";
} else {
    echo "<p>❌ DNS не разрешается</p>";
}

// 5. Проверка подключения (TCP)
echo "<h2>5. TCP подключение к api.telegram.org:443</h2>";
$fp = @fsockopen('api.telegram.org', 443, $errno, $errstr, 5);
if ($fp) {
    echo "<p>✅ Подключение успешно</p>";
    fclose($fp);
} else {
    echo "<p>❌ Ошибка: {$errno} - {$errstr}</p>";
}

echo "<hr><h2>6. Тест через cURL</h2>";

if (function_exists('curl_init')) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://api.telegram.org/bot8116706372:AAFZIA2pTKEhm6dWPaf2Nw-4UrDIBAPiHGM/getMe');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $result = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    $curlErrno = curl_errno($ch);
    curl_close($ch);
    
    echo "<p>HTTP код: {$httpCode}</p>";
    if ($curlErrno > 0) {
        echo "<p style='color:red;'>cURL ошибка (#{$curlErrno}): " . htmlspecialchars($curlError) . "</p>";
    }
    echo "<pre>" . htmlspecialchars($result) . "</pre>";
} else {
    echo "<p>cURL не доступен</p>";
}

echo "<hr><h2>7. Установка webhook</h2>";

if (function_exists('curl_init')) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://api.telegram.org/bot8116706372:AAFZIA2pTKEhm6dWPaf2Nw-4UrDIBAPiHGM/setWebhook');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        'url' => 'https://namahata.ru/api/telegram-webhook.php',
        'allowed_updates' => ['message', 'callback_query']
    ], JSON_UNESCAPED_UNICODE));
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $result = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    echo "<p>HTTP код: {$httpCode}</p>";
    if ($curlError) {
        echo "<p style='color:red;'>cURL ошибка: " . htmlspecialchars($curlError) . "</p>";
    }
    echo "<pre>" . htmlspecialchars($result) . "</pre>";
}

echo "<hr><p><i>Открой эту страницу в браузере и покажи результат</i></p>";
