-- Adds explicit member-relation fields while keeping manual contact inputs separate.
-- Run this after 2026_05_11_rapi_mock_data.sql on existing RAPI databases.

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

CALL rapi_add_column_if_missing('incidents', 'reporterMemberId', '`reporterMemberId` VARCHAR(64) NULL COMMENT ''Reporter Member Id'' AFTER `victimsSummary`');
CALL rapi_add_column_if_missing('incidents', 'reporterManualName', '`reporterManualName` VARCHAR(255) NULL COMMENT ''Manual Reporter Name'' AFTER `reporterMemberId`');
CALL rapi_add_column_if_missing('incidents', 'reporterManualCallsign', '`reporterManualCallsign` VARCHAR(80) NULL COMMENT ''Manual Reporter Callsign'' AFTER `reporterManualName`');
CALL rapi_add_column_if_missing('incidents', 'reporterManualPhone', '`reporterManualPhone` VARCHAR(80) NULL COMMENT ''Manual Reporter Phone'' AFTER `reporterManualCallsign`');

CALL rapi_add_column_if_missing('shelters', 'coordinatorMemberId', '`coordinatorMemberId` VARCHAR(64) NULL COMMENT ''Coordinator Member Id'' AFTER `contact`');

CALL rapi_add_column_if_missing('evacuation_points', 'coordinatorMemberId', '`coordinatorMemberId` VARCHAR(64) NULL COMMENT ''Coordinator Member Id'' AFTER `facilities`');
CALL rapi_add_column_if_missing('evacuation_points', 'contactCallsign', '`contactCallsign` VARCHAR(80) NULL COMMENT ''Manual Contact Callsign'' AFTER `contactPerson`');

CALL rapi_add_index_if_missing('incidents', 'idx_incidents_reporter_member', '(`reporterMemberId`)');
CALL rapi_add_index_if_missing('shelters', 'idx_shelters_coordinator_member', '(`coordinatorMemberId`)');
CALL rapi_add_index_if_missing('evacuation_points', 'idx_evacuation_points_coordinator_member', '(`coordinatorMemberId`)');

UPDATE `incidents`
SET
  `reporterManualName` = COALESCE(NULLIF(`reporterManualName`, ''), `reporterName`),
  `reporterManualCallsign` = COALESCE(NULLIF(`reporterManualCallsign`, ''), `reporterCallsign`)
WHERE (`reporterManualName` IS NULL OR `reporterManualName` = '')
   OR (`reporterManualCallsign` IS NULL OR `reporterManualCallsign` = '');

DROP PROCEDURE IF EXISTS rapi_add_column_if_missing;
DROP PROCEDURE IF EXISTS rapi_add_index_if_missing;
