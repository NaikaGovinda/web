<?php
// assign_group_leader.php
header('Content-Type: application/json; charset=utf8mb4');

$pdo = require __DIR__ . '/db.php';
require_once __DIR__ . '/auth_helper.php';

$user_id = getAuthUserId($pdo);
if (!$user_id || $user_id <= 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Не авторизован'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Проверяем, является ли пользователь лидером или админом группы
$group_id = null;
$input = json_decode(file_get_contents('php://input'), true);

if ($input) {
    $group_id = $input['group_id'] ?? null;
} else {
    $group_id = $_POST['group_id'] ?? null;
}

if (!$group_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Не указан group_id'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Проверяем права
$stmt = $pdo->prepare("SELECT is_admin, role FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

$is_admin_global = ((int)($user['is_admin'] ?? 0) === 1 || ($user['role'] ?? '') === 'admin');

if (!$is_admin_global) {
    // Проверяем, является ли пользователь лидером этой группы
    $stmt = $pdo->prepare("SELECT 1 FROM group_leaders WHERE group_id = ? AND user_id = ?");
    $stmt->execute([$group_id, $user_id]);
    if (!$stmt->fetch()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Нет прав'], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

$group_id = (int)$group_id;

// Проверяем, не превышает ли количество лидеров 2
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM group_leaders WHERE group_id = ?");
$stmt->execute([$group_id]);
$result = $stmt->fetch();

if ($result && $result['count'] >= 2) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'В группе уже есть два лидера'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Получаем данные из запроса
$user_id_to_assign = $input['user_id'] ?? null;

if (!$user_id_to_assign) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Не указан user_id для назначения'], JSON_UNESCAPED_UNICODE);
    exit;
}

$user_id_to_assign = (int)$user_id_to_assign;

// Проверяем, существует ли пользователь
$stmt = $pdo->prepare("SELECT id, first_name, last_name FROM users WHERE id = ?");
$stmt->execute([$user_id_to_assign]);
$user_to_assign = $stmt->fetch();

if (!$user_to_assign) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Пользователь не найден'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Проверяем, не является ли уже лидером
$stmt = $pdo->prepare("SELECT 1 FROM group_leaders WHERE group_id = ? AND user_id = ?");
$stmt->execute([$group_id, $user_id_to_assign]);
if ($stmt->fetch()) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Этот пользователь уже является лидером'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    // Назначаем лидера
    $stmt = $pdo->prepare("
        INSERT INTO group_leaders (group_id, user_id, phone, max_contact, vk_contact)
        VALUES (?, ?, NULL, NULL, NULL)
    ");
    
    $stmt->execute([$group_id, $user_id_to_assign]);
    
    // Получаем данные назначенного лидера
    $stmt = $pdo->prepare("
        SELECT 
            gl.user_id as id,
            gl.phone,
            gl.max_contact,
            gl.vk_contact,
            u.first_name,
            u.last_name
        FROM group_leaders gl
        LEFT JOIN users u ON gl.user_id = u.id
        WHERE gl.group_id = ? AND gl.user_id = ?
    ");
    $stmt->execute([$group_id, $user_id_to_assign]);
    $leader = $stmt->fetch();
    
    echo json_encode([
        'success' => true,
        'message' => 'Лидер успешно назначен',
        'leader' => $leader
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
