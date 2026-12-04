<?php
// setup_telegram_webhook.php
// Запуск: http://твой-домен/api/setup_telegram_webhook.php

header('Content-Type: text/html; charset=utf-8');

$bot_token = '8116706372:AAFZIA2pTKEhm6dWPaf2Nw-4UrDIBAPiHGM';
$webhook_url = 'https://namahata.ru/api/telegram-webhook.php'; // ← ЗАМЕНИ НА СВОЙ ДОМЕН!

echo "<h1>Настройка Telegram Webhook</h1>";
echo "<p>Bot Token: " . substr($bot_token, 0, 15) . "...</p>";
echo "<p>Webhook URL: <b>{$webhook_url}</b></p>";
echo "<hr>";

// Проверяем, нужно ли менять URL
echo "<h2>Шаг 1: Проверка текущего webhook</h2>";
$current_url = "https://api.telegram.org/bot{$bot_token}/getWebhookInfo";
$current_info = @file_get_contents($current_url);
$current_data = json_decode($current_info, true);

if ($current_data && isset($current_data['result'])) {
    $result = $current_data['result'];
    if (empty($result)) {
        echo "<p style='color: orange;'>⚠️ Webhook не установлен</p>";
    } else {
        echo "<p style='color: orange;'>⚠️ Текущий webhook: <b>" . htmlspecialchars($result['url'] ?? 'не указан') . "</b></p>";
        if (!empty($result['last_error_time'])) {
            echo "<p>Последняя ошибка: " . htmlspecialchars($result['last_error_message'] ?? 'неизвестно') . "</p>";
        }
    }
} else {
    echo "<p style='color: red;'>❌ Ошибка получения информации: " . htmlspecialchars($current_info) . "</p>";
}

echo "<hr>";
echo "<h2>Шаг 2: Установка webhook</h2>";

$set_url = "https://api.telegram.org/bot{$bot_token}/setWebhook";
$set_data = [
    'url' => $webhook_url,
    'allowed_updates' => ['message', 'callback_query', 'channel_post', 'edited_message']
];

$set_options = [
    'http' => [
        'method' => 'POST',
        'header' => 'Content-Type: application/json',
        'content' => json_encode($set_data, JSON_UNESCAPED_UNICODE),
        'timeout' => 10.0
    ]
];

$set_result = @file_get_contents($set_url, false, stream_context_create($set_options));
$set_response = json_decode($set_result, true);

if ($set_response && $set_response['ok'] === true) {
    echo "<p style='color: green; font-weight: bold;'>✅ Webhook успешно установлен!</p>";
    echo "<p>URL: <b>" . htmlspecialchars($webhook_url) . "</b></p>";
} else {
    echo "<p style='color: red; font-weight: bold;'>❌ Ошибка установки webhook:</p>";
    echo "<pre>" . print_r($set_response, true) . "</pre>";
}

echo "<hr>";
echo "<h2>Шаг 3: Проверка</h2>";
echo "<p>Теперь сделай проверку:</p>";
echo "<ol>";
echo "<li>Замени <code>https://yourdomain.com</code> на свой домен в строке 10 этого файла</li>";
echo "<li>Открой этот файл в браузере ещё раз</li>";
echo "<li>Напиши боту <code>/start</code> в Telegram</li>";
echo "</ol>";

echo "<hr>";
echo "<p style='color: gray;'><i>⚠️ ВАЖНО: Если у тебя нет домена и HTTPS, webhook не сработает!</i></p>";
echo "<p style='color: gray;'><i>Для локальной разработки используй ngrok или similar:</i></p>";
echo "<pre>ngrok http 80</pre>";
echo "<p>И используй https URL от ngrok вместо yourdomain.com</p>";
