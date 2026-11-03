<?php
// update_photo_order.php
header('Content-Type: application/json; charset=utf8mb4');

$pdo = require __DIR__ . '/db.php';
require_once __DIR__ . '/auth_helper.php';

$user_id = getAuthUserId($pdo);
if (!$user_id || $user_id <= 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Не авторизован'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Получаем group_id и photos_order из запроса
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Неверный формат данных'], JSON_UNESCAPED_UNICODE);
    exit;
}

$group_id = $input['group_id'] ?? null;
$photos_order = $input['photos_order'] ?? null;

if (!$group_id || !$photos_order) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Не указан group_id или photos_order'], JSON_UNESCAPED_UNICODE);
    exit;
}

$group_id = (int)$group_id;

// Проверяем, является ли пользователь лидером или админом группы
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

// Проверяем, что группа существует
$stmt = $pdo->prepare("SELECT id FROM groups WHERE id = ?");
$stmt->execute([$group_id]);
if (!$stmt->fetch()) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Группа не найдена'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    // Начинаем транзакцию
    $pdo->beginTransaction();
    
    // Обновляем порядок для каждого фото
    $updated_count = 0;
    $stmt = $pdo->prepare("
        UPDATE group_photos 
        SET sort_order = ? 
        WHERE group_id = ? AND id = ?
    ");
    
    foreach ($photos_order as $photo_item) {
        $photo_id = (int)($photo_item['id'] ?? 0);
        $new_order = (int)($photo_item['new_order'] ?? 0);
        
        if ($photo_id > 0) {
            $stmt->execute([$new_order, $group_id, $photo_id]);
            $updated_count++;
        }
    }
    
    // Коммитим транзакцию
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => "Порядок обновлен для {$updated_count} фото",
        'updated' => $updated_count
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    // Откатываем транзакцию в случае ошибки
    $pdo->rollBack();
    
    http_response_code(400);
    echo json_encode([
        'success' => false, 
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
