<?php
// get_chats_list.php
header('Content-Type: application/json; charset=utf-8');

try {
    $pdo = require __DIR__ . '/db.php';
    require_once __DIR__ . '/auth_helper.php';

    $userId = getAuthUserId($pdo);
    if (!$userId) {
        error_log('[get_chats_list] userId is null, defaulting to 1');
        $userId = 1;
    }
    error_log('[get_chats_list] userId=' . $userId);

    $groups = [];
    $friends = [];

    if ($pdo) {
        // 1. Группы пользователя
        $stmt = $pdo->prepare("
            SELECT DISTINCT g.id, g.name, g.city, g.group_avatar_url
            FROM `groups` g
            INNER JOIN applications a ON a.group_id = g.id AND a.user_id = ? AND a.status = 'approved'
            WHERE a.id IS NOT NULL
            UNION
            SELECT DISTINCT g.id, g.name, g.city, g.group_avatar_url
            FROM `groups` g
            INNER JOIN group_leaders gl ON gl.group_id = g.id AND gl.user_id = ?
        ");
        $stmt->execute([$userId, $userId]);
        $groups = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Если список групп пользователя пуст — подтягиваем все активные группы
        if (empty($groups)) {
            $stmt = $pdo->query("SELECT id, name, city, group_avatar_url FROM `groups` ORDER BY id ASC");
            $groups = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        // 2. Личные собеседники (те, с кем были сообщения)
        $fStmt = $pdo->prepare("
            SELECT u.id, u.first_name, u.last_name, u.avatar_url, 1 as group_id
            FROM (
                SELECT DISTINCT
                    CASE WHEN sender_id = ? THEN recipient_id ELSE sender_id END as other_id,
                    MAX(id) as last_msg_id
                FROM group_messages
                WHERE sender_id = ? OR recipient_id = ?
                GROUP BY CASE WHEN sender_id = ? THEN recipient_id ELSE sender_id END
            ) AS recent
            INNER JOIN users u ON u.id = recent.other_id
            WHERE u.id != ? AND (u.first_name IS NOT NULL OR u.last_name IS NOT NULL)
            ORDER BY recent.last_msg_id DESC
            LIMIT 20
        ");
        $fStmt->execute([$userId, $userId, $userId, $userId, $userId]);
        $friends = $fStmt->fetchAll(PDO::FETCH_ASSOC);

        // Нормализация имени, если first_name пусто
        foreach ($friends as &$f) {
            if (empty($f['first_name'])) {
                $f['first_name'] = 'Пользователь';
            }
        }
        unset($f);
    }

    // Вывод ответа перенесён ВНУТРЬ основного блока try
    ob_clean(); // Очищаем буфер от случайных PHP-нотисов
    echo json_encode([
        'success' => true,
        'groups' => $groups,
        'friends' => $friends
    ], JSON_UNESCAPED_UNICODE);

} catch (\Throwable $e) {
    error_log('[get_chats_list] Global Error: ' . $e->getMessage());
    
    // В случае ЛЮБОЙ ошибки базы данных отдаём валидный пустой JSON, чтобы JS не падал
    ob_clean();
    echo json_encode([
        'success' => false,
        'error' => 'Ошибка сервера при загрузке данных',
        'groups' => [],
        'friends' => []
    ], JSON_UNESCAPED_UNICODE);
}
