<?php

namespace app\Controller;

use InvalidArgumentException;

class TrackingSessionController extends \app\Controller
{
    public function CRUD($Request, $Session, $blade)
    {
        if (!TrackingSupport::featureOrRespond()) return;
        if (!in_array(TrackingSupport::role($Session), ['admin', 'member'], true)) {
            TrackingSupport::response(false, ['msg' => 'Akses tracker ditolak.'], 403);
            return;
        }

        try {
            $input = TrackingSupport::input($Request);
            $action = strtolower(trim((string) TrackingSupport::value($input, 'action', 'start')));
            if ($action === 'start') {
                $this->start($input, $Session);
                return;
            }
            if ($action === 'stop') {
                $this->stop($input, $Session);
                return;
            }
            throw new InvalidArgumentException('Aksi session tracker tidak valid.');
        } catch (InvalidArgumentException $error) {
            TrackingSupport::response(false, ['msg' => $error->getMessage()], 422);
        } catch (\Throwable $error) {
            TrackingSupport::error($this, 'Tracking session mutation failed', $error);
        }
    }

    private function start(object $input, $session): void
    {
        $user = TrackingSupport::user($session);
        $userId = (string) ($user->id ?? '');
        $unitId = TrackingSupport::id($input, 'unitId');
        $db = $this->GetDB();
        $now = TrackingSupport::now();
        $unit = $db->run('SELECT id, isActive FROM tracking_units WHERE id = ? LIMIT 1', $unitId)[0] ?? null;
        if (!$unit || !(bool) $unit->isActive) throw new InvalidArgumentException('Unit aktif tidak ditemukan.');

        if (TrackingSupport::role($session) === 'member') {
            $assigned = $db->run('SELECT id FROM tracking_unit_assignments WHERE unitId = ? AND userId = ? AND isActive = 1 AND startsAt <= ? AND (endsAt IS NULL OR endsAt > ?) LIMIT 1', $unitId, $userId, $now, $now);
            if (!$assigned) throw new InvalidArgumentException('Akun ini tidak memiliki assignment ke unit tersebut.');
        }

        $existing = $db->run('SELECT * FROM tracking_sessions WHERE userId = ? AND status = ? ORDER BY startedAt DESC LIMIT 1', $userId, 'active');
        if ($existing) {
            TrackingSupport::response(true, ['msg' => 'Session tracker sudah aktif.', 'data' => $this->normalizeSession($existing[0])]);
            return;
        }

        $id = TrackingSupport::generatedId('TRK-');
        $db->insert('tracking_sessions', [
            'id' => $id,
            'unitId' => $unitId,
            'userId' => $userId,
            'status' => 'active',
            'startedAt' => $now,
            'lastHeartbeatAt' => $now,
            'createdAt' => $now,
            'updatedAt' => $now,
        ]);
        TrackingSupport::response(true, ['msg' => 'Tracking dimulai.', 'data' => $this->normalizeSession($db->run('SELECT * FROM tracking_sessions WHERE id = ? LIMIT 1', $id)[0])]);
    }

    private function stop(object $input, $session): void
    {
        $id = TrackingSupport::id($input, 'sessionId');
        $user = TrackingSupport::user($session);
        $db = $this->GetDB();
        $rows = $db->run('SELECT * FROM tracking_sessions WHERE id = ? LIMIT 1', $id);
        $current = $rows[0] ?? null;
        if (!$current) throw new InvalidArgumentException('Session tracker tidak ditemukan.');
        if (TrackingSupport::role($session) !== 'admin' && (string) $current->userId !== (string) ($user->id ?? '')) throw new InvalidArgumentException('Session tracker bukan milik akun ini.');

        $now = TrackingSupport::now();
        $db->update('tracking_sessions', ['status' => 'stopped', 'endedAt' => $now, 'updatedAt' => $now], ['id' => $id]);
        TrackingSupport::response(true, ['msg' => 'Tracking dihentikan.', 'data' => ['id' => $id, 'status' => 'stopped', 'endedAt' => $now]]);
    }

    private function normalizeSession($row): array
    {
        return [
            'id' => (string) $row->id,
            'unitId' => (string) $row->unitId,
            'userId' => (string) $row->userId,
            'status' => (string) $row->status,
            'startedAt' => $row->startedAt,
            'lastHeartbeatAt' => $row->lastHeartbeatAt,
            'endedAt' => $row->endedAt,
            'createdAt' => $row->createdAt,
            'updatedAt' => $row->updatedAt,
        ];
    }
}
