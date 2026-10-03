<?php

namespace app\Controller;

use InvalidArgumentException;

class TrackingSosController extends \app\Controller
{
    public function IndexApi($Request, $Session, $blade)
    {
        if (!TrackingSupport::featureOrRespond()) return;
        try {
            $where = ['1=1'];
            $values = [];
            if (!empty($Request->status) && in_array((string) $Request->status, TrackingSupport::SOS_STATUSES, true)) { $where[] = 's.status = ?'; $values[] = (string) $Request->status; }
            if (!empty($Request->unitId)) { $where[] = 's.unitId = ?'; $values[] = (string) $Request->unitId; }
            $rows = $this->GetDB()->safeQuery('SELECT s.* FROM tracking_sos_alerts s WHERE ' . implode(' AND ', $where) . ' ORDER BY s.triggeredAt DESC LIMIT 1000', $values);
            $data = array_map([$this, 'normalizeSos'], $rows);
            TrackingSupport::response(true, ['fields' => [], 'data' => $data, 'meta' => ['page' => 1, 'limit' => count($data), 'total' => count($data), 'totalPages' => 1], 'filter' => [], 'primary' => 'id', 'request' => get_object_vars($Request), 'tambahan' => ['tracking' => true]]);
        } catch (\Throwable $error) {
            TrackingSupport::error($this, 'Tracking SOS read failed', $error, 503);
        }
    }

    public function CRUD($Request, $Session, $blade)
    {
        if (!TrackingSupport::featureOrRespond()) return;
        if (!in_array(TrackingSupport::role($Session), ['admin', 'member'], true)) {
            TrackingSupport::response(false, ['msg' => 'Akses SOS ditolak.'], 403);
            return;
        }
        try {
            $input = TrackingSupport::input($Request);
            $action = strtolower(trim((string) TrackingSupport::value($input, 'action', 'trigger')));
            if ($action === 'trigger') { $this->trigger($input, $Session); return; }
            if ($action === 'acknowledge' || $action === 'resolve') { $this->changeStatus($input, $Session, $action === 'acknowledge' ? 'acknowledged' : 'resolved'); return; }
            throw new InvalidArgumentException('Aksi SOS tidak valid.');
        } catch (InvalidArgumentException $error) {
            TrackingSupport::response(false, ['msg' => $error->getMessage()], 422);
        } catch (\Throwable $error) {
            TrackingSupport::error($this, 'Tracking SOS mutation failed', $error);
        }
    }

    private function trigger(object $input, $session): void
    {
        $sessionId = TrackingSupport::id($input, 'sessionId');
        $user = TrackingSupport::user($session);
        $userId = (string) ($user->id ?? '');
        $db = $this->GetDB();
        $tracker = $db->run('SELECT * FROM tracking_sessions WHERE id = ? AND userId = ? AND status = ? LIMIT 1', $sessionId, $userId, 'active')[0] ?? null;
        if (!$tracker) throw new InvalidArgumentException('Session tracker aktif tidak ditemukan.');
        $position = $db->run('SELECT latitude, longitude, accuracyM FROM tracking_positions WHERE sessionId = ? ORDER BY receivedAt DESC LIMIT 1', $sessionId)[0] ?? null;
        if (!$position) throw new InvalidArgumentException('SOS membutuhkan posisi GPS terakhir.');
        if ($db->run('SELECT id FROM tracking_sos_alerts WHERE unitId = ? AND userId = ? AND status IN (\'active\', \'acknowledged\') LIMIT 1', $tracker->unitId, $userId)) throw new InvalidArgumentException('SOS aktif untuk unit ini sudah ada.');

        $now = TrackingSupport::now();
        $id = TrackingSupport::generatedId('SOS-');
        $db->insert('tracking_sos_alerts', [
            'id' => $id,
            'unitId' => $tracker->unitId,
            'userId' => $userId,
            'latitude' => (float) $position->latitude,
            'longitude' => (float) $position->longitude,
            'accuracyM' => $position->accuracyM === null ? null : (float) $position->accuracyM,
            'status' => 'active',
            'triggeredAt' => $now,
            'note' => TrackingSupport::nullableString($input, 'note', 2000),
            'createdAt' => $now,
            'updatedAt' => $now,
        ]);
        TrackingSupport::response(true, ['msg' => 'SOS aktif dan dikirim ke operator.', 'data' => $this->normalizeSos($db->run('SELECT * FROM tracking_sos_alerts WHERE id = ? LIMIT 1', $id)[0])]);
    }

    private function changeStatus(object $input, $session, string $status): void
    {
        $id = TrackingSupport::id($input, 'id');
        if (TrackingSupport::role($session) !== 'admin') throw new InvalidArgumentException('Hanya admin yang dapat memproses SOS.');
        if (!$this->GetDB()->run('SELECT id FROM tracking_sos_alerts WHERE id = ? LIMIT 1', $id)) throw new InvalidArgumentException('SOS tidak ditemukan.');
        $now = TrackingSupport::now();
        $actor = TrackingSupport::actor($session)['id'];
        $data = ['status' => $status, 'updatedAt' => $now];
        if ($status === 'acknowledged') { $data['acknowledgedBy'] = $actor; $data['acknowledgedAt'] = $now; }
        if ($status === 'resolved') { $data['resolvedBy'] = $actor; $data['resolvedAt'] = $now; }
        $this->GetDB()->update('tracking_sos_alerts', $data, ['id' => $id]);
        TrackingSupport::response(true, ['msg' => 'Status SOS diperbarui.', 'data' => ['id' => $id, 'status' => $status]]);
    }

    private function normalizeSos($row): array
    {
        return [
            'id' => (string) $row->id,
            'unitId' => (string) $row->unitId,
            'userId' => (string) $row->userId,
            'latitude' => (float) $row->latitude,
            'longitude' => (float) $row->longitude,
            'accuracyM' => $row->accuracyM === null ? null : (float) $row->accuracyM,
            'status' => (string) $row->status,
            'triggeredAt' => $row->triggeredAt,
            'acknowledgedBy' => $row->acknowledgedBy,
            'acknowledgedAt' => $row->acknowledgedAt,
            'resolvedBy' => $row->resolvedBy,
            'resolvedAt' => $row->resolvedAt,
            'note' => $row->note,
            'createdAt' => $row->createdAt,
            'updatedAt' => $row->updatedAt,
        ];
    }
}
