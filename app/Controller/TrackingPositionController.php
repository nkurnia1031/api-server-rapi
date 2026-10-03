<?php

namespace app\Controller;

use InvalidArgumentException;

class TrackingPositionController extends \app\Controller
{
    public function IndexApi($Request, $Session, $blade)
    {
        if (!TrackingSupport::featureOrRespond()) return;
        try {
            $db = $this->GetDB();
            $where = ['1=1'];
            $values = [];
            if (!empty($Request->unitId)) { $where[] = 'p.unitId = ?'; $values[] = (string) $Request->unitId; }
            if (!empty($Request->sessionId)) { $where[] = 'p.sessionId = ?'; $values[] = (string) $Request->sessionId; }
            $limit = max(1, min(1000, (int) ($Request->limit ?? 1000)));
            $rows = $db->safeQuery('SELECT p.* FROM tracking_positions p WHERE ' . implode(' AND ', $where) . ' ORDER BY p.receivedAt DESC LIMIT ' . $limit, $values);
            $data = array_map([$this, 'normalizePosition'], $rows);
            TrackingSupport::response(true, ['fields' => [], 'data' => $data, 'meta' => ['page' => 1, 'limit' => $limit, 'total' => count($data), 'totalPages' => 1], 'filter' => [], 'primary' => 'id', 'request' => get_object_vars($Request), 'tambahan' => ['tracking' => true]]);
        } catch (\Throwable $error) {
            TrackingSupport::error($this, 'Tracking positions read failed', $error, 503);
        }
    }

    public function CRUD($Request, $Session, $blade)
    {
        if (!TrackingSupport::featureOrRespond()) return;
        if (!in_array(TrackingSupport::role($Session), ['admin', 'member'], true)) {
            TrackingSupport::response(false, ['msg' => 'Akses posisi tracking ditolak.'], 403);
            return;
        }
        try {
            if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'POST')) !== 'POST') throw new InvalidArgumentException('Heartbeat tracking hanya menerima POST.');
            $this->store(TrackingSupport::input($Request), $Session);
        } catch (InvalidArgumentException $error) {
            TrackingSupport::response(false, ['msg' => $error->getMessage()], 422);
        } catch (\Throwable $error) {
            TrackingSupport::error($this, 'Tracking position mutation failed', $error);
        }
    }

    private function store(object $input, $session): void
    {
        $sessionId = TrackingSupport::id($input, 'sessionId');
        $user = TrackingSupport::user($session);
        $userId = (string) ($user->id ?? '');
        $db = $this->GetDB();
        $tracker = $db->run('SELECT * FROM tracking_sessions WHERE id = ? AND status = ? LIMIT 1', $sessionId, 'active')[0] ?? null;
        if (!$tracker || (string) $tracker->userId !== $userId) throw new InvalidArgumentException('Session tracker tidak valid.');

        $latitude = TrackingSupport::number($input, 'latitude', -90, 90);
        $longitude = TrackingSupport::number($input, 'longitude', -180, 180);
        if ($latitude === null || $longitude === null) throw new InvalidArgumentException('Koordinat GPS wajib diisi.');
        $accuracy = TrackingSupport::number($input, 'accuracyM', 0, 100000);
        $altitude = TrackingSupport::number($input, 'altitudeM', -1000, 10000);
        $speed = TrackingSupport::number($input, 'speedKph', 0, 1000);
        $heading = TrackingSupport::number($input, 'headingDeg', 0, 360);
        $capturedAt = $this->normalizeCapturedAt(TrackingSupport::value($input, 'capturedAt', null));
        $idempotencyKey = TrackingSupport::nullableString($input, 'idempotencyKey', 160);
        if (!$idempotencyKey) $idempotencyKey = hash('sha256', $sessionId . '|' . $capturedAt . '|' . $latitude . '|' . $longitude);

        $existing = $db->run('SELECT * FROM tracking_positions WHERE idempotencyKey = ? LIMIT 1', $idempotencyKey);
        if ($existing) {
            TrackingSupport::response(true, ['msg' => 'Heartbeat sudah diterima.', 'data' => ['position' => $this->normalizePosition($existing[0]), 'duplicate' => true]]);
            return;
        }

        $now = TrackingSupport::now();
        $positionId = TrackingSupport::generatedId('POS-');
        $db->beginTransaction();
        try {
            $db->insert('tracking_positions', [
                'id' => $positionId,
                'unitId' => $tracker->unitId,
                'trackerUserId' => $userId,
                'sessionId' => $sessionId,
                'idempotencyKey' => $idempotencyKey,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'accuracyM' => $accuracy,
                'altitudeM' => $altitude,
                'speedKph' => $speed,
                'headingDeg' => $heading,
                'capturedAt' => $capturedAt,
                'receivedAt' => $now,
                'source' => 'browser_geolocation',
            ]);
            $db->update('tracking_units', [
                'lastLatitude' => $latitude,
                'lastLongitude' => $longitude,
                'lastAccuracyM' => $accuracy,
                'lastSpeedKph' => $speed,
                'lastHeadingDeg' => $heading,
                'lastCapturedAt' => $capturedAt,
                'lastReceivedAt' => $now,
                'lastSessionId' => $sessionId,
                'lastTrackerUserId' => $userId,
                'updatedAt' => $now,
            ], ['id' => $tracker->unitId]);
            $db->update('tracking_sessions', ['lastHeartbeatAt' => $now, 'updatedAt' => $now], ['id' => $sessionId]);
            $db->commit();
        } catch (\Throwable $error) {
            if ($db->inTransaction()) $db->rollBack();

            // A concurrent retry may win the unique idempotency race after the
            // pre-insert lookup. Treat that outcome as the same successful
            // heartbeat instead of leaking a duplicate-key 500 to the client.
            $existing = $db->run('SELECT * FROM tracking_positions WHERE idempotencyKey = ? LIMIT 1', $idempotencyKey);
            if ($existing) {
                TrackingSupport::response(true, ['msg' => 'Heartbeat sudah diterima.', 'data' => ['position' => $this->normalizePosition($existing[0]), 'duplicate' => true]]);
                return;
            }
            throw $error;
        }

        $position = $db->run('SELECT * FROM tracking_positions WHERE id = ? LIMIT 1', $positionId)[0];
        TrackingSupport::response(true, ['msg' => 'Heartbeat diterima.', 'data' => ['position' => $this->normalizePosition($position), 'duplicate' => false, 'serverTime' => $now]]);
    }

    private function normalizeCapturedAt($value): string
    {
        if ($value === null || trim((string) $value) === '') return TrackingSupport::now();
        $timestamp = strtotime((string) $value);
        if ($timestamp === false) throw new InvalidArgumentException('Waktu GPS tidak valid.');
        if ($timestamp < time() - 300 || $timestamp > time() + 60) throw new InvalidArgumentException('Waktu GPS sudah kedaluwarsa atau terlalu jauh di masa depan.');
        return date('Y-m-d H:i:s', $timestamp);
    }

    private function normalizePosition($row): array
    {
        return [
            'id' => (string) $row->id,
            'unitId' => (string) $row->unitId,
            'trackerUserId' => (string) $row->trackerUserId,
            'sessionId' => (string) $row->sessionId,
            'latitude' => (float) $row->latitude,
            'longitude' => (float) $row->longitude,
            'accuracyM' => $row->accuracyM === null ? null : (float) $row->accuracyM,
            'altitudeM' => $row->altitudeM === null ? null : (float) $row->altitudeM,
            'speedKph' => $row->speedKph === null ? null : (float) $row->speedKph,
            'headingDeg' => $row->headingDeg === null ? null : (float) $row->headingDeg,
            'capturedAt' => $row->capturedAt,
            'receivedAt' => $row->receivedAt,
            'source' => (string) $row->source,
        ];
    }
}
