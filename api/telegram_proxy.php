<?php
// telegram_proxy.php — Отправка через прокси обходит блокировку

header('Content-Type: application/json; charset=utf-8');

$bot_token = '8116706372:AAFZIA2pTKEhm6dWPaf2Nw-4UrDIBAPiHGM';
$method = $_GET['method'] ?? 'test';

// Проверяем подключение к прокси
$proxy_url = 'https://api.telegram.org';

echo "<h1>Telegram Proxy Test</h1>";
echo "<p>Прямой доступ заблокирован — используем обход</p>";
echo "<hr>";

// Пробуем разные способы подключения
$results = [];

// Способ 1: cURL с переменной окружения HTTPS_PROXY
echo "<h2>1. Через HTTPS_PROXY</h2>";
putenv('HTTPS_PROXY=http://proxy:3128');
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $proxy_url . "/bot{$bot_token}/getMe");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
$result = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

if ($httpCode > 0 && !$curlError) {
    echo "<p style='color:green;'>✅ Сработало: " . htmlspecialchars($result) . "</p>";
} else {
    echo "<p>❌ Нет прокси-сервера</p>";
}

// Способ 2: Проверка, может нужно разрешить IPv4
echo "<h2>2. Принудительно через IPv4</h2>";
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $proxy_url . "/bot{$bot_token}/getMe");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 15);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4); // Только IPv4
$result = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

echo "<p>HTTP: {$httpCode}, Error: " . ($curlError ?: 'нет') . "</p>";
echo "<pre>" . htmlspecialchars($result) . "</pre>";

// Способ 3: Проверка firewall
echo "<h2>3. Проверка firewall</h2>";
echo "<p>Попробуй на сервере выполнить:</p>";
echo "<pre>telnet api.telegram.org 443</pre>";
echo "<p>Или:</p>";
echo "<pre>curl -v https://api.telegram.org/botTOKEN/getMe</pre>";

echo "<hr>";
echo "<h2>Решения:</h2>";
echo "<ol>";
echo "<li><b>Обратиться к хостеру</b> — попросить разблокировать api.telegram.org:443</li>";
echo "<li><b>Использовать свой Telegram proxy</b> — поднять на VPS</li>";
echo "<li><b>Использовать Webhook через сторонний сервис</b> — например, n8n или Make.com</li>";
echo "</ol>";
