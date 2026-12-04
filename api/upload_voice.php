<?php
header('Content-Type: application/json; charset=utf-8');

try {
    $pdo = require __DIR__ . '/db.php';
    require_once __DIR__ . '/auth_helper.php';

    $userId = getAuthUserId($pdo) ?: 1;
    $groupId = isset($_POST['group_id']) ? (int)$_POST['group_id'] : 1;
    $duration = isset($_POST['duration']) ? (int)$_POST['duration'] : 0;

    if (!isset($_FILES['voice']) || $_FILES['voice']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception("Файл аудио не получен или произошла ошибка загрузки.");
    }

    $uploadDir = __DIR__ . '/../assets/voice/';
    if (!file_exists($uploadDir)) {
        @mkdir($uploadDir, 0755, true);
    }

    $extension = 'webm';
    $fileName = 'voice_' . $userId . '_' . time() . '.' . $extension;
    $targetPath = $uploadDir . $fileName;

    if (!move_uploaded_file($_FILES['voice']['tmp_name'], $targetPath)) {
        throw new Exception("Не удалось сохранить аудиофайл.");
    }

    $mediaUrl = 'assets/voice/' . $fileName;

    if ($pdo) {
        try {
            $stmt = $pdo->prepare("INSERT INTO messages (group_id, user_id, message_text, media_type, media_url, duration) VALUES (?, ?, ?, 'voice', ?, ?)");
            $stmt->execute([$groupId, $userId, '🎤 Голосовое сообщение', $mediaUrl, $duration]);
            $msgId = (int)$pdo->lastInsertId();

            echo json_encode([
                'success' => true,
                'message_id' => $msgId,
                'media_url' => $mediaUrl,
                'duration' => $duration
            ], JSON_UNESCAPED_UNICODE);
            exit;
        } catch (\Throwable $e) {}
    }

    echo json_encode([
        'success' => true,
        'message_id' => time(),
        'media_url' => $mediaUrl,
        'duration' => $duration
    ], JSON_UNESCAPED_UNICODE);

} catch (\Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
