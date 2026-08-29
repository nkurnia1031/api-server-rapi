-- Additive incident impact/media contract.
--
-- Safety: this migration adds nullable columns only. It does not backfill,
-- rewrite, or infer values for existing incidents. Take and verify a full
-- database backup outside the web root before applying it.
--
-- Apply after the base schema and existing entity-alignment migrations.

DELIMITER $$

DROP PROCEDURE IF EXISTS rapi_add_column_if_missing$$
CREATE PROCEDURE rapi_add_column_if_missing(
    IN p_table_name VARCHAR(64),
    IN p_column_name VARCHAR(64),
    IN p_column_definition TEXT
)
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = p_table_name
          AND COLUMN_NAME = p_column_name
    ) THEN
        SET @ddl = CONCAT('ALTER TABLE `', p_table_name, '` ADD COLUMN ', p_column_definition);
        PREPARE stmt FROM @ddl;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END$$

DELIMITER ;

CALL rapi_add_column_if_missing(
    'incidents',
    'damagedFacilities',
    '`damagedFacilities` JSON NULL COMMENT ''Structured damaged facility items'' AFTER `taggedMemberIds`'
);
CALL rapi_add_column_if_missing(
    'incidents',
    'impactedLivelihoods',
    '`impactedLivelihoods` JSON NULL COMMENT ''Structured impacted livelihood items'' AFTER `damagedFacilities`'
);
CALL rapi_add_column_if_missing(
    'incidents',
    'conditionUpdates',
    '`conditionUpdates` JSON NULL COMMENT ''Append-only condition update items'' AFTER `impactedLivelihoods`'
);

CALL rapi_add_column_if_missing(
    'photos',
    'mediaType',
    '`mediaType` VARCHAR(16) NULL COMMENT ''Media discriminator: photo or video'' AFTER `caption`'
);
CALL rapi_add_column_if_missing(
    'photos',
    'mimeType',
    '`mimeType` VARCHAR(128) NULL COMMENT ''Uploaded media MIME type'' AFTER `mediaType`'
);
CALL rapi_add_column_if_missing(
    'photos',
    'durationSeconds',
    '`durationSeconds` DECIMAL(10,2) NULL COMMENT ''Video duration in seconds'' AFTER `mimeType`'
);
CALL rapi_add_column_if_missing(
    'photos',
    'thumbnailUrl',
    '`thumbnailUrl` TEXT NULL COMMENT ''Optional video thumbnail'' AFTER `durationSeconds`'
);
CALL rapi_add_column_if_missing(
    'photos',
    'uploadState',
    '`uploadState` VARCHAR(32) NULL COMMENT ''Media upload lifecycle state'' AFTER `thumbnailUrl`'
);

DROP PROCEDURE IF EXISTS rapi_add_column_if_missing;

-- Manual rollback (after a verified backup; do not run automatically):
-- ALTER TABLE `incidents`
--   DROP COLUMN `conditionUpdates`,
--   DROP COLUMN `impactedLivelihoods`,
--   DROP COLUMN `damagedFacilities`;
-- ALTER TABLE `photos`
--   DROP COLUMN `uploadState`,
--   DROP COLUMN `thumbnailUrl`,
--   DROP COLUMN `durationSeconds`,
--   DROP COLUMN `mimeType`,
--   DROP COLUMN `mediaType`;
