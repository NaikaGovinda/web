# Технический план: Голосовые сообщения (019-voice-messages)

## 1. Схема базы данных
Добавление столбца `media_type` и `media_url` в таблицу `messages` / `group_messages`:

```sql
ALTER TABLE `messages` 
ADD COLUMN `media_type` ENUM('text', 'image', 'voice') DEFAULT 'text' AFTER `message_text`,
ADD COLUMN `media_url` VARCHAR(255) DEFAULT NULL AFTER `media_type`,
ADD COLUMN `duration` INT DEFAULT 0 AFTER `media_url`;
```

---

## 2. Архитектура Бэкенда (`api/upload_voice.php`)

1. **Проверка авторизации:** получение `user_id` из сессии или `X-Auth-Token`.
2. **Прием файла:** `$_FILES['voice']` в формате `.webm` / `.ogg` / `.m4a`.
3. **Сохранение:** сохранение файла в `assets/voice/voice_{user_id}_{timestamp}.webm`.
4. **Запись в БД:** сохранение строки сообщения с `media_type = 'voice'`, `media_url = '/assets/voice/...'`, `duration = SECONDS`.
5. **Ответ:** JSON `{ "success": true, "message_id": 123, "media_url": "..." }`.

---

## 3. Архитектура Фронтенда

1. **Микрофон в панели ввода:**
   - При нажатии на 🎙️ запускается `navigator.mediaDevices.getUserMedia({ audio: true })`.
   - Создается объект `MediaRecorder`.
   - Отображается таймер записи (`00:05`) и кнопка «Отмена» (❌) / «Отправить» (➤).
2. **Отправка:**
   - На остановке записи формируется `Blob`.
   - `FormData` отправляется методом POST на `/api/upload_voice.php`.
3. **Плеер в ленте сообщений:**
   - Если `media_type === 'voice'`, вместо простого текста рендерится кастомный мини-плеер:
     - Кнопка ▶ / ❚❚
     - Полоса воспроизведения (progress bar)
     - Длительность (например, `0:15`)
