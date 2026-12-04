-- Миграция: Поддержка клиентских голосовых сообщений (Base64)
ALTER TABLE `group_messages`
ADD COLUMN IF NOT EXISTS `media_type` VARCHAR(20) DEFAULT 'text',
ADD COLUMN IF NOT EXISTS `media_url` LONGTEXT DEFAULT NULL,
ADD COLUMN IF NOT EXISTS `duration` INT DEFAULT 0;
