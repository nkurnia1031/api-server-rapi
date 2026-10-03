<?php

namespace app\Controller;

/**
 * Single read endpoint for the live map. Keeping the polling payload together
 * prevents the browser from opening one request per tracking collection.
 */
class TrackingLiveController extends \app\Controller
{
    public function IndexApi($Request, $Session, $blade)
    {
        if (!TrackingSupport::featureOrRespond()) return;
        if (!in_array(TrackingSupport::role($Session), ['admin', 'member', 'viewer'], true)) {
            TrackingSupport::response(false, ['msg' => 'Akses live tracking ditolak.'], 403);
            return;
        }

        try {
            $db = $this->GetDB();
            $now = TrackingSupport::now();
            $units = $db->safeQuery(
                'SELECT u.*, (SELECT COUNT(*) FROM tracking_unit_assignments a WHERE a.unitId = u.id AND a.isActive = 1 AND a.startsAt <= ? AND (a.endsAt IS NULL OR a.endsAt > ?)) AS rosterCount FROM tracking_units u WHERE u.isActive = 1 ORDER BY u.name ASC',
                [$now, $now]
            );
            $dispatches = $db->safeQuery(
                'SELECT d.*, u.code AS unitCode, u.name AS unitName, i.title AS incidentTitle FROM tracking_dispatches d LEFT JOIN tracking_units u ON u.id = d.unitId LEFT JOIN incidents i ON i.id = d.incidentId WHERE d.status IN (?, ?, ?, ?) ORDER BY d.updatedAt DESC',
                ['requested', 'acknowledged', 'responding', 'on_scene']
            );
            $sos = $db->safeQuery(
                'SELECT s.*, u.code AS unitCode, u.name AS unitName FROM tracking_sos_alerts s LEFT JOIN tracking_units u ON u.id = s.unitId WHERE s.status IN (?, ?) ORDER BY s.triggeredAt DESC',
                ['active', 'acknowledged']
            );

            TrackingSupport::response(true, [
                'units' => array_map([$this, 'normalizeUnit'], $units),
                'dispatches' => array_map([$this, 'normalizeDispatch'], $dispatches),
                'sosAlerts' => array_map([$this, 'normalizeSos'], $sos),
                'serverTime' => $now,
                'pollIntervalMs' => 10000,
                'offlineAfterMs' => 30000,
            ]);
        } catch (\Throwable $error) {
            TrackingSupport::error($this, 'Tracking live read failed', $error, 503);
        }
    }

    private function normalizeUnit($row): array
    {
        $lastReceived = $row->lastReceivedAt ?? null;
        $lastTimestamp = $lastReceived ? strtotime((string) $lastReceived) : false;
        $online = $row->status !== 'offline' && $lastTimestamp !== false && (time() - $lastTimestamp) < 30;
        $status = $online ? (string) $row->status : 'offline';
        $latest = null;
        if ($row->lastLatitude !== null && $row->lastLongitude !== null) {
            $latest = [
                'latitude' => (float) $row->lastLatitude,
                'longitude' => (float) $row->lastLongitude,
                'accuracyM' => $row->lastAccuracyM === null ? null : (float) $row->lastAccuracyM,
                'speedKph' => $row->lastSpeedKph === null ? null : (float) $row->lastSpeedKph,
                'headingDeg' => $row->lastHeadingDeg === null ? null : (float) $row->lastHeadingDeg,
                'capturedAt' => $row->lastCapturedAt,
                'receivedAt' => $lastReceived,
                'sessionId' => $row->lastSessionId,
                'source' => 'browser_geolocation',
            ];
        }
        return [
            'id' => (string) $row->id,
            'code' => (string) $row->code,
            'name' => (string) $row->name,
            'type' => (string) $row->type,
            'status' => $status,
            'configuredStatus' => (string) $row->status,
            'isActive' => (bool) $row->isActive,
            'isOnline' => $online,
            'lastSeenAt' => $lastReceived,
            'description' => $row->description,
            'rosterCount' => (int) ($row->rosterCount ?? 0),
            'latestPosition' => $latest,
            'createdBy' => $row->createdBy,
            'updatedBy' => $row->updatedBy,
            'createdAt' => $row->createdAt,
            'updatedAt' => $row->updatedAt,
        ];
    }

    private function normalizeDispatch($row): array
    {
        return [
            'id' => (string) $row->id,
            'incidentId' => (string) $row->incidentId,
            'unitId' => (string) $row->unitId,
            'unitCode' => $row->unitCode,
            'unitName' => $row->unitName,
            'incidentTitle' => $row->incidentTitle,
            'status' => (string) $row->status,
            'distanceM' => $row->distanceM === null ? null : (float) $row->distanceM,
            'etaSeconds' => $row->etaSeconds === null ? null : (int) $row->etaSeconds,
            'routeProvider' => $row->routeProvider,
            'notes' => $row->notes,
            'requestedAt' => $row->requestedAt,
            'acknowledgedAt' => $row->acknowledgedAt,
            'completedAt' => $row->completedAt,
            'cancelledAt' => $row->cancelledAt,
            'createdAt' => $row->createdAt,
            'updatedAt' => $row->updatedAt,
        ];
    }

    private function normalizeSos($row): array
    {
        return [
            'id' => (string) $row->id,
            'unitId' => (string) $row->unitId,
            'unitCode' => $row->unitCode,
            'unitName' => $row->unitName,
            'userId' => (string) $row->userId,
            'latitude' => (float) $row->latitude,
            'longitude' => (float) $row->longitude,
            'accuracyM' => $row->accuracyM === null ? null : (float) $row->accuracyM,
            'status' => (string) $row->status,
            'note' => $row->note,
            'triggeredAt' => $row->triggeredAt,
            'acknowledgedAt' => $row->acknowledgedAt,
            'resolvedAt' => $row->resolvedAt,
            'createdAt' => $row->createdAt,
            'updatedAt' => $row->updatedAt,
        ];
    }
}
