<?php

namespace app\Controller;

use InvalidArgumentException;

class TrackingUnitsController extends \app\Controller
{
    public function IndexApi($Request, $Session, $blade)
    {
        if (!TrackingSupport::featureOrRespond()) return;

        try {
            $db = $this->GetDB();
            $where = ['1=1'];
            $values = [];
            $query = trim((string) ($Request->q ?? ''));
            if ($query !== '') {
                $where[] = '(u.code LIKE ? OR u.name LIKE ? OR u.type LIKE ?)';
                $pattern = '%' . $query . '%';
                array_push($values, $pattern, $pattern, $pattern);
            }
            if (!empty($Request->type) && in_array((string) $Request->type, TrackingSupport::UNIT_TYPES, true)) {
                $where[] = 'u.type = ?';
                $values[] = (string) $Request->type;
            }
            if (!empty($Request->status) && in_array((string) $Request->status, TrackingSupport::UNIT_STATUSES, true)) {
                $where[] = 'u.status = ?';
                $values[] = (string) $Request->status;
            }

            $now = TrackingSupport::now();
            $rows = $db->safeQuery(
                'SELECT u.*, (SELECT COUNT(*) FROM tracking_unit_assignments a WHERE a.unitId = u.id AND a.isActive = 1 AND a.startsAt <= ? AND (a.endsAt IS NULL OR a.endsAt > ?)) AS rosterCount FROM tracking_units u WHERE u.isActive = 1 AND ' . implode(' AND ', $where) . ' ORDER BY u.name ASC',
                array_merge([$now, $now], $values)
            );

            $data = array_map([$this, 'normalizeUnit'], $rows);
            $this->respondIndex($data, $Request);
        } catch (\Throwable $error) {
            TrackingSupport::error($this, 'Tracking units read failed', $error, 503);
        }
    }

    public function CRUD($Request, $Session, $blade)
    {
        if (!TrackingSupport::featureOrRespond()) return;
        if (TrackingSupport::role($Session) !== 'admin') {
            TrackingSupport::response(false, ['msg' => 'Hanya admin yang dapat mengelola unit tracking.'], 403);
            return;
        }

        try {
            $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'POST'));
            if ($method === 'POST') {
                $this->create(TrackingSupport::input($Request), $Session);
                return;
            }
            if ($method === 'PUT') {
                $this->updateUnit($Request, TrackingSupport::input($Request), $Session);
                return;
            }
            if ($method === 'DELETE') {
                $this->archive($Request);
                return;
            }
            TrackingSupport::response(false, ['msg' => 'Metode tracking unit tidak didukung.'], 405);
        } catch (InvalidArgumentException $error) {
            TrackingSupport::response(false, ['msg' => $error->getMessage()], 422);
        } catch (\Throwable $error) {
            TrackingSupport::error($this, 'Tracking unit mutation failed', $error);
        }
    }

    private function create(object $input, $session): void
    {
        $db = $this->GetDB();
        $code = TrackingSupport::requiredString($input, 'code', 80);
        $name = TrackingSupport::requiredString($input, 'name', 191);
        $type = TrackingSupport::enum($input, 'type', TrackingSupport::UNIT_TYPES, 'other');
        $now = TrackingSupport::now();
        $id = TrackingSupport::generatedId('UNT-');

        if ($db->run('SELECT id FROM tracking_units WHERE code = ? LIMIT 1', $code)) {
            throw new InvalidArgumentException('Kode unit sudah digunakan.');
        }

        $db->insert('tracking_units', [
            'id' => $id,
            'code' => $code,
            'name' => $name,
            'type' => $type,
            'status' => TrackingSupport::enum($input, 'status', TrackingSupport::UNIT_STATUSES, 'available'),
            'isActive' => TrackingSupport::bool($input, 'isActive', true) ? 1 : 0,
            'description' => TrackingSupport::nullableString($input, 'description', 2000),
            'createdBy' => TrackingSupport::actor($session)['id'],
            'updatedBy' => TrackingSupport::actor($session)['id'],
            'createdAt' => $now,
            'updatedAt' => $now,
        ]);

        $created = $this->findUnit($id);
        TrackingSupport::response(true, ['msg' => 'Unit tracking berhasil dibuat.', 'data' => $created ? $this->normalizeUnit($created) : null]);
    }

    private function updateUnit($request, object $input, $session): void
    {
        $id = TrackingSupport::id($request, 'key');
        $current = $this->findUnit($id);
        if (!$current) throw new InvalidArgumentException('Unit tracking tidak ditemukan.');

        $data = [
            'updatedBy' => TrackingSupport::actor($session)['id'],
            'updatedAt' => TrackingSupport::now(),
        ];
        foreach (['code', 'name'] as $key) {
            if (property_exists($input, $key)) $data[$key] = TrackingSupport::requiredString($input, $key, $key === 'code' ? 80 : 191);
        }
        if (property_exists($input, 'type')) $data['type'] = TrackingSupport::enum($input, 'type', TrackingSupport::UNIT_TYPES, $current->type);
        if (property_exists($input, 'status')) $data['status'] = TrackingSupport::enum($input, 'status', TrackingSupport::UNIT_STATUSES, $current->status);
        if (property_exists($input, 'isActive')) $data['isActive'] = TrackingSupport::bool($input, 'isActive', (bool) $current->isActive) ? 1 : 0;
        if (property_exists($input, 'description')) $data['description'] = TrackingSupport::nullableString($input, 'description', 2000);

        $db = $this->GetDB();
        if (isset($data['code']) && $data['code'] !== $current->code && $db->run('SELECT id FROM tracking_units WHERE code = ? AND id <> ? LIMIT 1', $data['code'], $id)) {
            throw new InvalidArgumentException('Kode unit sudah digunakan.');
        }
        $db->update('tracking_units', $data, ['id' => $id]);
        $updated = $this->findUnit($id);
        TrackingSupport::response(true, ['msg' => 'Unit tracking berhasil diperbarui.', 'data' => $updated ? $this->normalizeUnit($updated) : null]);
    }

    private function archive($request): void
    {
        $id = TrackingSupport::id($request, 'key');
        $unit = $this->findUnit($id);
        if (!$unit) throw new InvalidArgumentException('Unit tracking tidak ditemukan.');
        $this->GetDB()->update('tracking_units', ['isActive' => 0, 'updatedAt' => TrackingSupport::now()], ['id' => $id]);
        TrackingSupport::response(true, ['msg' => 'Unit tracking dinonaktifkan.', 'data' => ['id' => $id, 'isActive' => false]]);
    }

    public function findUnit(string $id): ?object
    {
        $rows = $this->GetDB()->run('SELECT * FROM tracking_units WHERE id = ? LIMIT 1', $id);
        return $rows[0] ?? null;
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

    private function respondIndex(array $data, $request): void
    {
        TrackingSupport::response(true, [
            'fields' => [],
            'data' => $data,
            'meta' => ['page' => 1, 'limit' => count($data), 'total' => count($data), 'totalPages' => 1, 'offset' => 0, 'allLimitedTo' => null],
            'filter' => [],
            'primary' => 'id',
            'request' => is_object($request) ? get_object_vars($request) : [],
            'tambahan' => ['tracking' => true, 'pollIntervalMs' => 10000, 'offlineAfterMs' => 30000],
        ]);
    }
}
