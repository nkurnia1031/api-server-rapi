-- Additive schema for the Emergency Live Tracking web MVP.
--
-- This migration does not alter or backfill existing incident data. Apply only
-- after a verified database backup stored outside the web root.

CREATE TABLE IF NOT EXISTS `tracking_units` (
  `id` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Server generated unit id',
  `code` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Human readable unit code',
  `name` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Unit display name',
  `type` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'fire_truck, fire_personnel, ambulance, sar, rapi, police, other',
  `status` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'available' COMMENT 'Canonical operational status',
  `isActive` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'Whether the unit may be tracked',
  `description` text COLLATE utf8mb4_unicode_ci,
  `lastLatitude` decimal(10,7) DEFAULT NULL,
  `lastLongitude` decimal(10,7) DEFAULT NULL,
  `lastAccuracyM` decimal(10,2) DEFAULT NULL,
  `lastSpeedKph` decimal(10,2) DEFAULT NULL,
  `lastHeadingDeg` decimal(6,2) DEFAULT NULL,
  `lastCapturedAt` datetime DEFAULT NULL,
  `lastReceivedAt` datetime DEFAULT NULL,
  `lastSessionId` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lastTrackerUserId` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `createdBy` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updatedBy` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `createdAt` datetime NOT NULL,
  `updatedAt` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tracking_units_code` (`code`),
  KEY `idx_tracking_units_status_active` (`status`, `isActive`),
  KEY `idx_tracking_units_last_received` (`lastReceivedAt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tracking_unit_assignments` (
  `id` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `unitId` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `userId` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `assignmentRole` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'personnel',
  `isActive` tinyint(1) NOT NULL DEFAULT 1,
  `startsAt` datetime NOT NULL,
  `endsAt` datetime DEFAULT NULL,
  `createdBy` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updatedBy` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `createdAt` datetime NOT NULL,
  `updatedAt` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tracking_assignments_unit_active` (`unitId`, `isActive`),
  KEY `idx_tracking_assignments_user_active` (`userId`, `isActive`),
  KEY `idx_tracking_assignments_dates` (`startsAt`, `endsAt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tracking_positions` (
  `id` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `unitId` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `trackerUserId` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sessionId` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `idempotencyKey` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `latitude` decimal(10,7) NOT NULL,
  `longitude` decimal(10,7) NOT NULL,
  `accuracyM` decimal(10,2) DEFAULT NULL,
  `altitudeM` decimal(10,2) DEFAULT NULL,
  `speedKph` decimal(10,2) DEFAULT NULL,
  `headingDeg` decimal(6,2) DEFAULT NULL,
  `capturedAt` datetime NOT NULL,
  `receivedAt` datetime NOT NULL,
  `source` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'browser_geolocation',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tracking_positions_idempotency` (`idempotencyKey`),
  KEY `idx_tracking_positions_unit_received` (`unitId`, `receivedAt`),
  KEY `idx_tracking_positions_captured` (`capturedAt`),
  KEY `idx_tracking_positions_session` (`sessionId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tracking_sessions` (
  `id` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `unitId` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `userId` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `startedAt` datetime NOT NULL,
  `lastHeartbeatAt` datetime NOT NULL,
  `endedAt` datetime DEFAULT NULL,
  `createdAt` datetime NOT NULL,
  `updatedAt` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tracking_sessions_unit_status` (`unitId`, `status`),
  KEY `idx_tracking_sessions_user_status` (`userId`, `status`),
  KEY `idx_tracking_sessions_heartbeat` (`lastHeartbeatAt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tracking_dispatches` (
  `id` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `incidentId` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `unitId` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'requested',
  `distanceM` decimal(12,2) DEFAULT NULL,
  `etaSeconds` int unsigned DEFAULT NULL,
  `routeProvider` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `requestedBy` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `acknowledgedBy` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requestedAt` datetime NOT NULL,
  `acknowledgedAt` datetime DEFAULT NULL,
  `arrivedAt` datetime DEFAULT NULL,
  `completedAt` datetime DEFAULT NULL,
  `cancelledAt` datetime DEFAULT NULL,
  `createdAt` datetime NOT NULL,
  `updatedAt` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tracking_dispatches_incident_status` (`incidentId`, `status`),
  KEY `idx_tracking_dispatches_unit_status` (`unitId`, `status`),
  KEY `idx_tracking_dispatches_requested` (`requestedAt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tracking_sos_alerts` (
  `id` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `unitId` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `userId` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `latitude` decimal(10,7) NOT NULL,
  `longitude` decimal(10,7) NOT NULL,
  `accuracyM` decimal(10,2) DEFAULT NULL,
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `triggeredAt` datetime NOT NULL,
  `acknowledgedBy` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `acknowledgedAt` datetime DEFAULT NULL,
  `resolvedBy` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `resolvedAt` datetime DEFAULT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `createdAt` datetime NOT NULL,
  `updatedAt` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tracking_sos_unit_status` (`unitId`, `status`),
  KEY `idx_tracking_sos_triggered` (`triggeredAt`),
  KEY `idx_tracking_sos_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Manual rollback only, after a verified backup and clone rehearsal:
-- DROP TABLE `tracking_sos_alerts`;
-- DROP TABLE `tracking_dispatches`;
-- DROP TABLE `tracking_sessions`;
-- DROP TABLE `tracking_positions`;
-- DROP TABLE `tracking_unit_assignments`;
-- DROP TABLE `tracking_units`;
