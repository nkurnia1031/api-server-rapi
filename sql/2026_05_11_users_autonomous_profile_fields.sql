-- Add autonomous user profile fields.
-- These fields are general-purpose and make sense for admin/staff users
-- without any linked panel.rapi member record.

SET @db_name = DATABASE();

SET @sql = (
  SELECT IF(
    COUNT(*) = 0,
    'ALTER TABLE `users` ADD COLUMN `name` VARCHAR(191) NULL COMMENT ''Name'' AFTER `role`',
    'SELECT 1'
  )
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db_name
    AND TABLE_NAME = 'users'
    AND COLUMN_NAME = 'name'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = (
  SELECT IF(
    COUNT(*) = 0,
    'ALTER TABLE `users` ADD COLUMN `avatar` VARCHAR(255) NULL COMMENT ''Avatar'' AFTER `name`',
    'SELECT 1'
  )
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db_name
    AND TABLE_NAME = 'users'
    AND COLUMN_NAME = 'avatar'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = (
  SELECT IF(
    COUNT(*) = 0,
    'ALTER TABLE `users` ADD COLUMN `display_label` VARCHAR(191) NULL COMMENT ''Display Label'' AFTER `avatar`',
    'SELECT 1'
  )
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db_name
    AND TABLE_NAME = 'users'
    AND COLUMN_NAME = 'display_label'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

UPDATE `users`
SET
  `name` = COALESCE(NULLIF(`name`, ''), `email`, `id`),
  `display_label` = COALESCE(NULLIF(`display_label`, ''), NULLIF(`name`, ''), `email`, `id`);

UPDATE `users`
SET `memberId` = NULL
WHERE LOWER(COALESCE(`role`, '')) IN ('admin', 'staff')
  AND `memberId` IS NOT NULL;

UPDATE `users`
SET `memberId` = CAST(CAST(SUBSTRING(`memberId`, 5) AS UNSIGNED) AS CHAR)
WHERE `memberId` REGEXP '^MBR-[0-9]+$';
