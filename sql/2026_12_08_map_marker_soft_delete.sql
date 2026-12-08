-- Preserve deleted map entities for audit and allow the map reset action to
-- hide all stored marker layers without physically removing their records.
-- Apply this migration once before deploying the API changes.

ALTER TABLE `incidents`
  ADD COLUMN `deletedAt` datetime DEFAULT NULL,
  ADD KEY `idx_incidents_deleted_at` (`deletedAt`);

ALTER TABLE `shelters`
  ADD COLUMN `deletedAt` datetime DEFAULT NULL,
  ADD KEY `idx_shelters_deleted_at` (`deletedAt`);

ALTER TABLE `evacuation_points`
  ADD COLUMN `deletedAt` datetime DEFAULT NULL,
  ADD KEY `idx_evacuation_points_deleted_at` (`deletedAt`);

ALTER TABLE `custom_markers`
  ADD COLUMN `deletedAt` datetime DEFAULT NULL,
  ADD KEY `idx_custom_markers_deleted_at` (`deletedAt`);
