<?php
// Массовое обновление API файлов для работы с PDO wrapper
$apiDir = __DIR__;
$files = glob($apiDir . '/*.php');

$count = 0;
foreach ($files as $file) {
    $filename = basename($file);
    
    // Пропускаем служебные файлы
    if (in_array($filename, ['db.php', 'config.php', 'auth_helper.php', 'auth_tokens.php', 'rate_limiter.php', 'email_helper.php', 'notifications_helper.php'])) {
        continue;
    }
    
    $content = file_get_contents($file);
    
    // Ищем pattern: $pdoWrapper = require __DIR__ . '/db.php';
$pdoConnected = $pdoWrapper->isConnected();

if (!$pdoConnected) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database connection failed']);
    exit;
}

$pdo = $pdoWrapper;
    if (preg_match('/\$pdo\s*=\s*require\s+__DIR__\s*\.\s*\'\/db\.php\'\s*;/i', $content)) {
        $original = $content;
        
        // Заменяем на wrapper
        $content = preg_replace(
            '/\$pdo\s*=\s*require\s+__DIR__\s*\.\s*\'\/db\.php\'\s*;/',
            '$pdoWrapper = require __DIR__ . \'/db.php\';' . "\n" . '$pdoConnected = $pdoWrapper->isConnected();' . "\n\n" . 'if (!$pdoConnected) {' . "\n" . '    http_response_code(500);' . "\n" . '    echo json_encode([\'success\' => false, \'error\' => \'Database connection failed\']);' . "\n" . '    exit;' . "\n" . '}' . "\n\n" . '$pdo = $pdoWrapper;',
            $content
        );
        
        if ($content !== $original) {
            file_put_contents($file, $content);
            $count++;
            echo "✓ Updated: $filename\n";
        }
    }
}

echo "\nTotal updated: $count files\n";
