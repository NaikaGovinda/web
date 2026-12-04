<?php
// api/sadhana/sadhana_db_helper.php — автосоздание таблиц садханы при их отсутствии на боевом сервере

function ensureSadhanaTablesExist($pdo) {
    static $checked = false;
    if ($checked) return;

    try {
        // Создаём таблицы БЕЗ foreign keys (они могут не поддерживаться на некоторых хостингах)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `sadhana_cards` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `user_id` int(11) NOT NULL,
              `name` varchar(255) NOT NULL,
              `type` enum('COUNT','DURATION') NOT NULL DEFAULT 'COUNT',
              `target_value` int(11) NOT NULL DEFAULT 1,
              `unit` varchar(50) DEFAULT '',
              `is_archived` tinyint(1) NOT NULL DEFAULT 0,
              `created_at` timestamp NULL DEFAULT current_timestamp(),
              `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
              PRIMARY KEY (`id`),
              KEY `idx_user_archived` (`user_id`, `is_archived`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS `sadhana_daily_logs` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `user_id` int(11) NOT NULL,
              `card_id` int(11) NOT NULL,
              `date` date NOT NULL,
              `actual_value` int(11) NOT NULL DEFAULT 0,
              `books` text DEFAULT NULL,
              `created_at` timestamp NULL DEFAULT current_timestamp(),
              `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
              PRIMARY KEY (`id`),
              UNIQUE KEY `unique_user_card_date` (`user_id`, `card_id`, `date`),
              KEY `idx_user_date` (`user_id`, `date`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS `sadhana_sleep_logs` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `user_id` int(11) NOT NULL,
              `date` date NOT NULL,
              `bed_time` time NOT NULL,
              `wake_time` time NOT NULL,
              `created_at` timestamp NULL DEFAULT current_timestamp(),
              `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
              PRIMARY KEY (`id`),
              UNIQUE KEY `unique_user_sleep_date` (`user_id`, `date`),
              KEY `idx_user_date` (`user_id`, `date`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
        
        error_log('Sadhana tables ensured successfully');
        $checked = true;
    } catch (Exception $e) {
        error_log('ensureSadhanaTablesExist ERROR: ' . $e->getMessage());
        // Не прерываем выполнение — таблицы могут уже существовать
        $checked = true;
    }
}
