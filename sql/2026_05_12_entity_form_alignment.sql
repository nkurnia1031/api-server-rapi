-- Aligns dashboard/entity forms with stored RAPI operational fields.
-- Safe to re-run: columns and indexes are added only when missing.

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

DROP PROCEDURE IF EXISTS rapi_add_index_if_missing$$
CREATE PROCEDURE rapi_add_index_if_missing(
    IN p_table_name VARCHAR(64),
    IN p_index_name VARCHAR(64),
    IN p_index_definition TEXT
)
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = p_table_name
          AND INDEX_NAME = p_index_name
    ) THEN
        SET @ddl = CONCAT('ALTER TABLE `', p_table_name, '` ADD INDEX `', p_index_name, '` ', p_index_definition);
        PREPARE stmt FROM @ddl;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END$$

DELIMITER ;

CALL rapi_add_column_if_missing('activity_logs', 'referenceId', '`referenceId` VARCHAR(64) NULL COMMENT ''Related entity id'' AFTER `type`');
CALL rapi_add_column_if_missing('victims', 'groupedIdentifier', '`groupedIdentifier` VARCHAR(255) NULL COMMENT ''Family/group identifier'' AFTER `fullName`');
CALL rapi_add_column_if_missing('victims', 'createdBy', '`createdBy` VARCHAR(64) NULL COMMENT ''Creator user/member id'' AFTER `notes`');
CALL rapi_add_column_if_missing('needs', 'createdBy', '`createdBy` VARCHAR(64) NULL COMMENT ''Creator user/member id'' AFTER `notes`');
CALL rapi_add_column_if_missing('shelters', 'closedAt', '`closedAt` VARCHAR(40) NULL COMMENT ''Shelter closed timestamp'' AFTER `activeSince`');
CALL rapi_add_column_if_missing('shelters', 'taggedMemberIds', '`taggedMemberIds` JSON NULL COMMENT ''Tagged Member Ids'' AFTER `coordinatorMemberId`');
CALL rapi_add_column_if_missing('evacuation_points', 'taggedMemberIds', '`taggedMemberIds` JSON NULL COMMENT ''Tagged Member Ids'' AFTER `contactPhone`');

CALL rapi_add_index_if_missing('activity_logs', 'idx_activity_logs_reference_id', '(`referenceId`)');
CALL rapi_add_index_if_missing('victims', 'idx_victims_created_by', '(`createdBy`)');
CALL rapi_add_index_if_missing('needs', 'idx_needs_created_by', '(`createdBy`)');
CALL rapi_add_index_if_missing('shelters', 'idx_shelters_closed_at', '(`closedAt`)');

UPDATE `shelters`
SET `taggedMemberIds` = JSON_ARRAY()
WHERE `taggedMemberIds` IS NULL;

UPDATE `evacuation_points`
SET `taggedMemberIds` = JSON_ARRAY()
WHERE `taggedMemberIds` IS NULL;

DROP PROCEDURE IF EXISTS rapi_add_column_if_missing;
DROP PROCEDURE IF EXISTS rapi_add_index_if_missing;
