<?php
// search_users.php
header('Content-Type: application/json; charset=utf8mb4');

$pdo = require __DIR__ . '/db.php';
require_once __DIR__ . '/auth_helper.php';

// Проверяем авторизацию
$user_id = getAuthUserId($pdo);
if (!$user_id || $user_id <= 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Не авторизован'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Получаем параметр поиска
$q = $_GET['q'] ?? $_POST['q'] ?? '';

if (strlen($q) < 2) {
    echo json_encode(['success' => true, 'users' => []], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    // Ищем пользователей по имени или фамилии
    // Исключаем текущего пользователя и уже назначенных лидеров
    $group_id = $_GET['group_id'] ?? null;
    
    $sql = "
        SELECT 
            u.id,
            u.first_name,
            u.last_name,
            u.avatar_url
        FROM users u
        WHERE (u.first_name LIKE ? OR u.last_name LIKE ? OR CONCAT(u.first_name, ' ', u.last_name) LIKE ?)
          AND u.id != ?
    ";
    
    $params = ["%$q%", "%$q%", "%$q%", $user_id];
    
    // Если указана группа, исключаем уже назначенных лидеров
    if ($group_id) {
        $group_id = (int)$group_id;
        $sql .= " AND u.id NOT IN (SELECT user_id FROM group_leaders WHERE group_id = ?)";
        $params[] = $group_id;
    }
    
    $sql .= " ORDER BY u.first_name ASC LIMIT 20";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll();
    
    // Проверяем аватары
    $config = require __DIR__ . '/config.php';
    $rootDir = $config['paths']['root_dir'];
    
    foreach ($users as &$user) {
        $user['id'] = (int)$user['id'];
        
        if (!empty($user['avatar_url'])) {
            $avatarPath = $rootDir . '/' . ltrim($user['avatar_url'], '/');
            if (!file_exists($avatarPath)) {
                $user['avatar_url'] = null;
            }
        }
    }
    unset($user);
    
    echo json_encode([
        'success' => true,
        'users' => $users
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
