
<?php

// === НАСТРОЙКИ СИСТЕМЫ БЕЗОПАСНОСТИ ===
if (!defined('MAX_REQUESTS_PER_SECOND')) define('MAX_REQUESTS_PER_SECOND', 10); 
if (!defined('CACHE_DIR'))               define('CACHE_DIR', __DIR__ . '/ip_cache'); 
if (!defined('BAN_DIR'))                 define('BAN_DIR', __DIR__ . '/ban_list'); 
if (!defined('CLEANUP_CHANCE'))          define('CLEANUP_CHANCE', 5); 

$user_ip = $_SERVER['REMOTE_ADDR'];
$ban_file = BAN_DIR . '/' . md5($user_ip) . '.lock';

// 1. ПРОВЕРКА НА БАН С АВТО-АМНИСТИЕЙ (24 ЧАСА)
if (file_exists($ban_file)) {
    $now = time();
    // 86400 секунд = 24 часа. Если файл блокировки старше суток — удаляем его
    if ($now - @filemtime($ban_file) > 86400) {
        @unlink($ban_file);
    } else {
        // Если сутки еще не прошли — жестко сбрасываем бота / заблокированного
        header('HTTP/1.1 403 Forbidden');
        header('Content-Type: text/html; charset=utf-8');
        echo "<h1>403 Forbidden</h1>Access denied by firewall. Your IP has been blacklisted.";
        exit();
    }
}

// Извлекаем путь запроса
$request_path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$is_static = preg_match('/\.(jpg|jpeg|png|gif|css|js|ico|webp|woff|woff2|ttf|svg)$/i', $request_path);

if (!$is_static) {
    // Создаем папку кэша, если её нет
    if (!is_dir(CACHE_DIR)) {
        @mkdir(CACHE_DIR, 0777, true);
    }

    // АВТОМАТИЧЕСКАЯ ОЧИСТКА СТАРЫХ ФАЙЛОВ КЭША
    if (rand(1, 100) <= CLEANUP_CHANCE) {
        $files = glob(CACHE_DIR . '/*.json');
        $now = time();
        if ($files) {
            foreach ($files as $file) {
                if ($now - @filemtime($file) > 10) {
                    @unlink($file);
                }
            }
        }
    }

    // 2. ЗАЩИТА ОТ ФЛУДА (RATE LIMITING)
    // === НАСТРОЙКИ СИСТЕМЫ БЕЗОПАСНОСТИ ===
	if (!defined('FLOOD_WINDOW'))        define('FLOOD_WINDOW', 5); 
	if (!defined('MAX_REQS_IN_WINDOW'))  define('MAX_REQS_IN_WINDOW', 25);

	$ip_file = CACHE_DIR . '/' . md5($user_ip) . '.json';
	$current_time = time();

	$ip_data = ['history' => []];

	if (file_exists($ip_file)) {
		$file_content = @file_get_contents($ip_file);
		if ($file_content) {
			$decoded = json_decode($file_content, true);
			if (isset($decoded['history']) && is_array($decoded['history'])) {
				$ip_data['history'] = $decoded['history'];
			}
		}
	}

	// Добавляем текущий клик (таймстамп) в историю
	$ip_data['history'][] = $current_time;

	// Очищаем историю от кликов, которые были старше нашего окна (5 секунд назад)
	$ip_data['history'] = array_filter($ip_data['history'], function($timestamp) use ($current_time) {
		return ($current_time - $timestamp) <= FLOOD_WINDOW;
	});

	// Сохраняем обновленную историю
	@file_put_contents($ip_file, json_encode(['history' => array_values($ip_data['history'])]));
	
	// Если флудят — отправляем в бан-лист
	if (count($ip_data['history']) > MAX_REQS_IN_WINDOW) {
		
		// Инициализируем сессию, чтобы у пользователя гарантированно появилась кука PHPSESSID
		if (session_status() === PHP_SESSION_NONE) {
			@session_start();
		}

		// 1. У реального пользователя ВСЕГДА есть User-Agent
		$user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
		
		// 2. Проверяем, пустые ли куки
		$has_cookies = !empty($_COOKIE);
		
		if (empty($user_agent) || !$has_cookies) {
			// ЖЕСТКИЙ БАН ДЛЯ БОТОВ (нет UA или нет кук)
			if (!is_dir(BAN_DIR)) { 
				@mkdir(BAN_DIR, 0777, true); 
			}
			@file_put_contents($ban_file, json_encode(['reason' => 'flood', 'date' => date('Y-m-d H:i:s')]));
			
			header('HTTP/1.1 403 Forbidden'); // Для ботов лучше отдавать 403
			echo "<h1>403 Forbidden</h1>Access denied by firewall. Your IP has been blacklisted.";
			exit();
		} else {
			// МЯГКОЕ ПРЕДУПРЕЖДЕНИЕ ДЛЯ ЧЕЛОВЕКА (клиент сохраняет куки)
			header('HTTP/1.1 429 Too Many Requests');
			header('Retry-After: 5');
			echo "<h1>Слишком быстро!</h1>Пожалуйста, подождите 5 секунд перед следующим кликом.";
			exit();
		}
	}
}

// 3. ЗАЩИТА ОТ ВЗЛОМА (ЧЕРНЫЙ СПИСОК ПАТТЕРНОВ)
    // Используем точные правила с корректным экранированием слэшей для PHP
    $bad_patterns = [
			# Старые правила
		'/\.\.\//',
		'/\.%2e/i',
		'/%2e%2e/i',
		'/cgi-bin/i',
		'/\/bin\/(sh|bash|cmd)/i',
		'/<script/i',
		'/union\s+select/i',
		'/drop\s+table/i',
		'/insert\s+into/i', // <-- Здесь запятая была
		
		# НОВЫЕ ПРАВИЛА
		'#\.env(\.|$)#i',
		'#\.git\b#i',
		'#\.ht(access|passw)#i',
		'#wp-(load|config|settings|blog-header)#i',
		'#\.(sql|bak|old|ini|log)$#i',
		'#(xmlrpc|phpinfo)\.php#i',
		'#cgi-bin.*\b(sh|bash)\b#i', // <-- ВОТ ЗДЕСЬ ОБЯЗАТЕЛЬНО НУЖНА ЗАПЯТАЯ!

		# АВТОБАН ДЛЯ БОТОВ-СКАНЕРОВ
		'#\b(?:[a-z0-9]{1,4}|[0-9]+)\.php#i', 
		'#\.php\.php$#i',
		'#\b(?:admin(?:funs)?|wso|edit|ms-edit|setup)\.php#i',
		'#\b(?:classwithtostring|gelay|lock360|gecko-new|gecko|wicked|cah|ioxi-o|akcc|epinyins)\.php#i'
    ];

    $is_attack = false;

    // Проверяем параметры запроса и сам запрашиваемый путь (REQUEST_URI)
    $query_string = $_SERVER['QUERY_STRING'] ?? '';
    $request_uri = $_SERVER['REQUEST_URI'] ?? '';

    $decoded_query = urldecode($query_string);
    $decoded_uri = urldecode($request_uri);

    // Сканируем на атаки параметры и сам путь к файлу
    foreach ($bad_patterns as $pattern) {
        if (
            preg_match($pattern, $query_string) ||  
            preg_match($pattern, $decoded_query) ||
            preg_match($pattern, $request_uri) || 
            preg_match($pattern, $decoded_uri)
        ) {
            $is_attack = true;
            break;
        }
    }

    // Дополнительно сканируем входящий массив GET-параметров
    if (!$is_attack && !empty($_GET)) {
        foreach ($_GET as $key => $value) {
            if (is_string($value)) {
                foreach ($bad_patterns as $pattern) {
                    if (preg_match($pattern, $value)) {
                        $is_attack = true;
                        break 2;
                    }
                }
            }
        }
    }

    // ЕСЛИ ОБНАРУЖЕНА НАСТОЯЩАЯ АТАКA — ВНОСИМ В БАН И ОСТАНАВЛИВАЕМ
    if ($is_attack) {
        if (!is_dir(BAN_DIR)) {
            @mkdir(BAN_DIR, 0777, true);
        }

        // Создаем файл блокировки для этого IP
        $full_request = $_SERVER['REQUEST_URI'];
        $ban_info = ['reason' => 'exploit_scan', 'request' => $full_request, 'date' => date('Y-m-d H:i:s')];
        @file_put_contents($ban_file, json_encode($ban_info));

        // Пишем запись в общий лог файлов безопасности
        $log_file = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'firewall_blocked.log';
        $log_message = "[" . date('Y-m-d H:i:s') . "] PERM BAN: IP " . $user_ip . " заблокирован за запрос " . $full_request . "\n";
        @file_put_contents($log_file, $log_message, FILE_APPEND);

        header('HTTP/1.1 403 Forbidden');
        header('Content-Type: text/html; charset=utf-8');
        echo "<h1>403 Forbidden</h1>Access denied by firewall. Your IP has been blacklisted.";
        exit();
    }

