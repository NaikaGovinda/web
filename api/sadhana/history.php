<?php
// api/sadhana/history.php — история садханы по дням
header('Content-Type: application/json; charset=utf-8');

$pdo = require __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth_helper.php';
require_once __DIR__ . '/sadhana_db_helper.php';

ensureSadhanaTablesExist($pdo);
$user_id = requireAuth($pdo);

$limit = min(max((int)($_GET['limit'] ?? 30), 1), 100);

try {
    // 1. Получаем все записи сна для данного пользователя
    $stmtSleep = $pdo->prepare("
        SELECT date, bed_time, wake_time
        FROM sadhana_sleep_logs
        WHERE user_id = ?
    ");
    $stmtSleep->execute([$user_id]);
    $sleepMap = [];
    foreach ($stmtSleep->fetchAll() as $s) {
        $sleepMap[$s['date']] = [
            'bedTime' => $s['bed_time'] ? substr($s['bed_time'], 0, 5) : null,
            'wakeTime' => $s['wake_time'] ? substr($s['wake_time'], 0, 5) : null
        ];
    }

    // 2. Получаем все дневные логи и карточки пользователя
    $stmtLogs = $pdo->prepare("
        SELECT
            sdl.date,
            sdl.card_id,
            sc.name as card_name,
            sc.type,
            sc.unit,
            sc.target_value,
            sdl.actual_value,
            sdl.books
        FROM sadhana_daily_logs sdl
        JOIN sadhana_cards sc ON sdl.card_id = sc.id
        WHERE sdl.user_id = ?
        ORDER BY sdl.date DESC, sc.created_at ASC
    ");
    $stmtLogs->execute([$user_id]);
    $allLogs = $stmtLogs->fetchAll();

    // 3. Группируем данные по датам
    $historyByDate = [];
    foreach ($allLogs as $log) {
        $d = $log['date'];
        if (!isset($historyByDate[$d])) {
            $historyByDate[$d] = [
                'date' => $d,
                'practices' => [],
                'bedTime' => $sleepMap[$d]['bedTime'] ?? null,
                'wakeTime' => $sleepMap[$d]['wakeTime'] ?? null
            ];
        }
        $historyByDate[$d]['practices'][] = [
            'cardId' => (int)$log['card_id'],
            'name' => $log['card_name'],
            'type' => $log['type'],
            'unit' => $log['unit'],
            'targetValue' => (int)$log['target_value'],
            'actualValue' => (int)$log['actual_value'],
            'books' => $log['books'] ? json_decode($log['books'], true) : []
        ];
    }

    // Добавляем даты, в которые был только сон (без практик)
    foreach ($sleepMap as $d => $sleep) {
        if (!isset($historyByDate[$d])) {
            $historyByDate[$d] = [
                'date' => $d,
                'practices' => [],
                'bedTime' => $sleep['bedTime'],
                'wakeTime' => $sleep['wakeTime']
            ];
        }
    }

    // Сортируем даты по убыванию (свежие даты первыми)
    krsort($historyByDate);

    // 4. Формируем финальный массив истории
    $history = [];
    foreach ($historyByDate as $d => $data) {
        $totalCards = count($data['practices']);
        $completedCards = 0;
        $sumPercent = 0;

        foreach ($data['practices'] as $p) {
            $target = $p['targetValue'] > 0 ? $p['targetValue'] : 1;
            $actual = $p['actualValue'];
            if ($actual >= $target && $target > 0 && $actual > 0) {
                $completedCards++;
            }
            $sumPercent += min($actual / $target, 1.0);
        }

        $completionPercent = $totalCards > 0 ? (int)round(($sumPercent / $totalCards) * 100) : 0;

        $history[] = [
            'date' => $d,
            'totalCards' => $totalCards,
            'completedCards' => $completedCards,
            'completionPercent' => $completionPercent,
            'bedTime' => $data['bedTime'],
            'wakeTime' => $data['wakeTime'],
            'practices' => $data['practices']
        ];

        if (count($history) >= $limit) break;
    }

    echo json_encode(['success' => true, 'history' => $history], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    if (strpos($e->getMessage(), 'sadhana') !== false) {
        echo json_encode(['success' => true, 'history' => []], JSON_UNESCAPED_UNICODE);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Ошибка сервера: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
}
