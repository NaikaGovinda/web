<?php
// api/sadhana/sadhana_init.php — общая инициализация для всех endpoint'ов садханы

// Включаем логирование ошибок
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../sadhana_error.log');

// Подключаем auth_helper ОДИН раз
if (!function_exists('requireAuth')) {
    require_once __DIR__ . '/../auth_helper.php';
}

function initSadhana($pdo) {
    static $initialized = false;
    if ($initialized) return true;
    
    try {
        require_once __DIR__ . '/sadhana_db_helper.php';
        ensureSadhanaTablesExist($pdo);
        $initialized = true;
        return true;
    } catch (Exception $e) {
        error_log('Sadhana init ERROR: ' . $e->getMessage());
        $initialized = true; // Всё равно помечаем как инициализированное
        return true;
    }
}

function getSadhanaUserId($pdo) {
    try {
        $user_id = getAuthUserId($pdo);
        if (!$user_id) {
            return null;
        }
        return $user_id;
    } catch (Exception $e) {
        error_log('Sadhana auth ERROR: ' . $e->getMessage());
        return null;
    }
}
