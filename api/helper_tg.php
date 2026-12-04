<?php
// helper_tg.php — Вспомогательная функция для отправки в Telegram через прокси
// Подключать: require_once __DIR__ . '/helper_tg.php';

/**
 * Отправить сообщение в Telegram (через cURL с поддержкой прокси)
 * 
 * @param string $token Токен бота
 * @param int $chat_id ID чата
 * @param string $text Текст сообщения
 * @param string $proxy Прокси в формате 'ip:port' (пустая строка = без прокси)
 */
function _tg_send($token, $chat_id, $text, $proxy = '') {
    $url = "https://api.telegram.org/bot{$token}/sendMessage";
    $data = [
        'chat_id' => $chat_id,
        'text' => $text,
        'parse_mode' => 'HTML'
    ];
    
    if (!function_exists('curl_init')) return;
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data, JSON_UNESCAPED_UNICODE));
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    if (!empty($proxy)) {
        curl_setopt($ch, CURLOPT_PROXY, $proxy);
        curl_setopt($ch, CURLOPT_PROXYTYPE, CURLPROXY_HTTP);
    }
    
    curl_exec($ch);
    curl_close($ch);
}
